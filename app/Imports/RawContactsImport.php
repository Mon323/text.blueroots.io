<?php

namespace App\Imports;

use App\Models\Contact;
use App\Models\ContactGroup;
use App\Models\Group;
use App\Models\Label;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\SkipsErrors;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterImport;
use Maatwebsite\Excel\Events\BeforeImport;
use Maatwebsite\Excel\Events\ImportFailed;

/**
 * RAW Contacts Import - NO WithHeadingRow trait
 * Handles large files with 20+ columns by manually parsing headers
 * Uses CSV mapping to extract values from correct columns
 */
class RawContactsImport implements ToCollection, SkipsOnError, WithChunkReading, WithEvents
{
    use SkipsErrors;

    public $group_id = '';
    public $auth_user;
    public $csv_mapping;

    private $headerRow = null;
    private $headerMapping = [];
    private $isFirstChunk = true;
    private $processedPhoneNumbers = []; // Track phone numbers across ALL chunks
    private $totalRowsProcessed = 0; // Total rows with phone numbers
    private $totalRowsReadFromExcel = 0; // Total rows read by Excel library (including header)
    private $duplicatesRemovedWithinChunks = 0; // Duplicates removed by unique() within each chunk
    private $duplicatesRemovedAcrossChunks = 0; // Duplicates removed across different chunks
    private $invalidPhoneNumbers = 0; // Invalid phone numbers
    private $emptyPhoneNumbers = 0; // Empty phone number cells

    public function __construct($customer, $group_id, $csv_mapping = null)
    {
        $this->auth_user = $customer;
        $this->group_id = $group_id;
        $this->csv_mapping = $csv_mapping;

        Log::info('RawContactsImport initialized', [
            'group_id' => $group_id,
            'customer_id' => $customer->id,
            'has_csv_mapping' => !empty($csv_mapping),
            'csv_mapping' => $csv_mapping
        ]);
    }

    public function collection(Collection $rows)
    {
        // Count total rows received from Excel library in this chunk
        $chunkRowCount = $rows->count();
        $this->totalRowsReadFromExcel += $chunkRowCount;

        Log::info('RawContactsImport: Chunk received from Excel', [
            'rows_in_this_chunk' => $chunkRowCount,
            'total_rows_read_so_far' => $this->totalRowsReadFromExcel
        ]);

        // First chunk: extract header row
        if ($this->isFirstChunk && $rows->count() > 0) {
            $this->headerRow = $rows->first();

            // Build header mapping
            foreach ($this->headerRow as $index => $header) {
                $cleanHeader = trim((string)$header);
                if ($cleanHeader) {
                    $this->headerMapping[$cleanHeader] = $index;
                }
            }

            Log::info('RawContactsImport: Headers extracted', [
                'headers' => array_keys($this->headerMapping),
                'total_columns' => count($this->headerMapping),
                'csv_mapping' => $this->csv_mapping
            ]);

            // Remove header row from processing
            $rows = $rows->slice(1);
            $this->isFirstChunk = false;
        }

        // Convert rows to associative arrays using header mapping
        $processedRows = collect();
        foreach ($rows as $row) {
            $rowArray = is_array($row) ? $row : $row->toArray();
            $associativeRow = [];

            // Map each value to its header name
            foreach ($this->headerMapping as $headerName => $index) {
                $associativeRow[$headerName] = $rowArray[$index] ?? null;
            }

            $processedRows->push(collect($associativeRow));
        }

        Log::info('RawContactsImport: Rows converted to associative arrays', [
            'rows_after_conversion' => $processedRows->count(),
            'chunk_size_received' => $chunkRowCount
        ]);

        // Log sample of first 5 rows in first chunk for debugging
        if ($this->totalRowsProcessed === 0 && $processedRows->count() > 0) {
            $sample = $processedRows->take(5)->map(function($row) {
                return [
                    'phone_extracted' => $this->getMappedValue($row, 'number'),
                    'first_name' => $this->getMappedValue($row, 'first_name'),
                    'all_columns' => is_array($row) ? array_keys($row->toArray()) : 'not_array'
                ];
            });
            Log::info('RawContactsImport: Sample of first 5 rows', [
                'sample' => $sample->toArray()
            ]);
        }

        // Remove duplicates by phone number - both within chunk AND across all chunks
        // BUT don't treat empty phone numbers as duplicates (we need to count each one)
        $rowsBeforeUnique = $processedRows->count();
        $processedRows = $processedRows->unique(function($row) {
            $number = $this->getMappedValue($row, 'number');
            // Don't treat empty/null numbers as duplicates - let each one be tracked individually
            if (!$number || trim($number) === '') {
                return uniqid('empty_', true); // Generate unique ID for each empty row
            }
            return $number;
        });
        $rowsAfterUnique = $processedRows->count();
        $duplicatesInThisChunk = $rowsBeforeUnique - $rowsAfterUnique;
        $this->duplicatesRemovedWithinChunks += $duplicatesInThisChunk;

        Log::info('RawContactsImport: After unique() deduplication', [
            'rows_before_unique' => $rowsBeforeUnique,
            'rows_after_unique' => $rowsAfterUnique,
            'rows_removed_by_unique' => $duplicatesInThisChunk,
            'total_duplicates_removed_so_far' => $this->duplicatesRemovedWithinChunks
        ]);

        DB::beginTransaction();

        try {
            $label = $this->auth_user->labels()->where('title', 'new')->first();
            if (!$label) {
                $label = new Label();
                $label->title = 'new';
                $label->status = 'active';
                $label->customer_id = $this->auth_user->id;
                $label->color = 'red';
                $label->save();
            }

            $i = 0;
            $contactGroup = [];
            $data = [];
            $unique_random_number = Str::random(16);

            $rowsBeforeForeach = $processedRows->count();
            $rowsSeenInForeach = 0;

            foreach ($processedRows as $key => $row) {
                $rowsSeenInForeach++;

                // Get phone number using CSV mapping
                $phoneNumber = $this->getMappedValue($row, 'number');

                if (!$phoneNumber || trim($phoneNumber) === '') {
                    $this->emptyPhoneNumbers++; // Track empty cells
                    continue;
                }

                $this->totalRowsProcessed++; // Count every row with a phone number

                // Clean and normalize US phone number
                $cleanNumber = preg_replace('/[^0-9]/', '', $phoneNumber);

                // Handle US phone numbers - always ensure we have the "1" country code
                if (strlen($cleanNumber) == 11 && substr($cleanNumber, 0, 1) == '1') {
                    $finalNumber = $cleanNumber; // Keep full 11-digit with 1
                    $dialCode = '1';
                } elseif (strlen($cleanNumber) == 10) {
                    $finalNumber = '1' . $cleanNumber; // Add 1 to make it 11-digit
                    $dialCode = '1';
                } else {
                    $this->invalidPhoneNumbers++; // Track invalid formats
                    continue;
                }

                // CRITICAL: Skip if we already processed this phone number in a previous chunk
                if (isset($this->processedPhoneNumbers[$finalNumber])) {
                    $this->duplicatesRemovedAcrossChunks++; // Count duplicates across chunks
                    continue; // Skip duplicate from previous chunk
                }

                // Mark this phone number as processed
                $this->processedPhoneNumbers[$finalNumber] = true;

                $data[$i]['contact_dial_code'] = $dialCode;
                $data[$i]['number'] = $finalNumber;
                $data[$i]['unique_id'] = $this->getMappedValue($row, 'unique_id');
                $data[$i]['first_name'] = $this->getMappedValue($row, 'first_name');
                $data[$i]['last_name'] = $this->getMappedValue($row, 'last_name');
                $data[$i]['email'] = $this->getMappedValue($row, 'email');
                $data[$i]['company'] = $this->getMappedValue($row, 'company');
                $data[$i]['address'] = $this->getMappedValue($row, 'address');
                $data[$i]['city'] = $this->getMappedValue($row, 'city');
                $data[$i]['state'] = $this->getMappedValue($row, 'state');
                $data[$i]['zip_code'] = $this->getMappedValue($row, 'zip_code');
                $data[$i]['note'] = $this->getMappedValue($row, 'note');
                $data[$i]['label_id'] = $label ? $label->id : '';
                $data[$i]['customer_id'] = $this->auth_user->id;
                $data[$i]['unique_random_number'] = $unique_random_number;
                $i++;
            }

            Log::info('RawContactsImport: Foreach loop completed', [
                'rows_before_foreach' => $rowsBeforeForeach,
                'rows_seen_in_foreach' => $rowsSeenInForeach,
                'empty_phone_numbers' => $this->emptyPhoneNumbers,
                'rows_difference' => $rowsBeforeForeach - $rowsSeenInForeach
            ]);

            // SIMPLE: Just insert all contacts from the file
            // Duplicates within the file are already removed by unique() above
            if ($data) {
                foreach (array_chunk($data, 1000) as $contactChunk) {
                    Contact::insert($contactChunk);
                }
            }

            // Get IDs of all newly inserted contacts
            $contactIds = Contact::where('unique_random_number', $unique_random_number)->pluck('id');

            // Link ALL of them to this group
            foreach ($contactIds as $contact_id) {
                $contactGroup[] = [
                    'customer_id' => $this->auth_user->id,
                    'contact_id' => $contact_id,
                    'group_id' => $this->group_id,
                    'created_at' => now(),
                ];
            }

            foreach (array_chunk($contactGroup, 1000) as $contactGroupChunk) {
                ContactGroup::insert($contactGroupChunk);
            }

            DB::commit();

            Log::info('RawContactsImport: Chunk processed', [
                'contacts_added' => count($data),
                'group_id' => $this->group_id
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('RawContactsImport: Error processing chunk', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * Get mapped value from row using CSV mapping data
     * Always trims whitespace from values AND column names
     * IMPORTANT: Trims CSV column keys to handle frontend/backend whitespace differences
     */
    private function getMappedValue($row, $systemField)
    {
        if ($this->csv_mapping) {
            foreach ($this->csv_mapping as $csvColumn => $mappedField) {
                if ($mappedField === $systemField) {
                    // CRITICAL: Trim the CSV column name - frontend may include leading/trailing spaces
                    // that the backend Excel parser strips from headers
                    $trimmedCsvColumn = trim($csvColumn);

                    if (isset($row[$trimmedCsvColumn])) {
                        return trim((string)$row[$trimmedCsvColumn]);
                    }

                    $rowArray = is_array($row) ? $row : $row->toArray();
                    foreach ($rowArray as $actualColumn => $value) {
                        if (strtolower(trim($actualColumn)) === strtolower($trimmedCsvColumn)) {
                            return trim((string)($value ?? ''));
                        }
                    }
                    return '';
                }
            }
            return '';
        } else {
            return trim((string)($row[$systemField] ?? ''));
        }
    }

    public function chunkSize(): int
    {
        return 10000; // Optimized for large imports - 10k rows per chunk
    }

    public function registerEvents(): array
    {
        return [
            ImportFailed::class => function (ImportFailed $event) {
                Log::error('RawContactsImport failed', [
                    'error' => $event->getException()->getMessage(),
                    'group_id' => $this->group_id
                ]);
                Group::where('id', $this->group_id)->update(['import_status' => 'failed']);
            },
            BeforeImport::class => function (BeforeImport $event) {
                Log::info('RawContactsImport starting', ['group_id' => $this->group_id]);
                Group::where('id', $this->group_id)->update(['import_status' => 'running']);
            },
            AfterImport::class => function (AfterImport $event) {
                $totalDuplicates = $this->duplicatesRemovedWithinChunks + $this->duplicatesRemovedAcrossChunks;
                $dataRowsInExcel = $this->totalRowsReadFromExcel - 1; // Subtract header row

                Log::info('RawContactsImport completed', [
                    'group_id' => $this->group_id,
                    'total_rows_in_excel_file' => $this->totalRowsReadFromExcel,
                    'data_rows_in_excel' => $dataRowsInExcel,
                    'total_rows_processed' => $this->totalRowsProcessed,
                    'duplicates_within_chunks' => $this->duplicatesRemovedWithinChunks,
                    'duplicates_across_chunks' => $this->duplicatesRemovedAcrossChunks,
                    'total_duplicates_removed' => $totalDuplicates,
                    'empty_phone_numbers' => $this->emptyPhoneNumbers,
                    'invalid_phone_numbers' => $this->invalidPhoneNumbers,
                    'unique_contacts_imported' => $dataRowsInExcel - $totalDuplicates - $this->emptyPhoneNumbers - $this->invalidPhoneNumbers,
                    'total_rows_skipped' => $this->emptyPhoneNumbers + $this->invalidPhoneNumbers + $totalDuplicates
                ]);
                Group::where('id', $this->group_id)->update(['import_status' => 'completed']);
            }
        ];
    }
}
