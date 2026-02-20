<?php

namespace App\Imports;

use App\Jobs\CampaignCreateJob;
use App\Jobs\XLSXCampaignCreateJob;
use App\Jobs\BatchSendSms;
use App\Models\Campaign;
use App\Models\Contact;
use App\Models\ContactGroup;
use App\Models\Group;
use App\Models\Label;
use Illuminate\Contracts\Queue\ShouldQueue;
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
 * RAW Campaign Contacts Import - NO WithHeadingRow trait
 * Handles large files with 20+ columns by manually parsing headers
 * Uses CSV mapping to extract values from correct columns
 */
class RawCampaignContactsImport implements ToCollection, SkipsOnError, WithChunkReading, WithEvents
{
    use SkipsErrors;

    public $group_id = '';
    public $from;
    public $campaign_id;
    public $auth_user;
    public $find_gateway_id;
    public $body;
    public $start_date;
    public $end_date;
    public $start_time;
    public $end_time;
    public $from_selected_type;
    public $message_files;
    public $csv_mapping;
    public $suppressed_contacts;  // Array of phone numbers to exclude (from suppression list feature)

    private $headerRow = null;
    private $headerMapping = [];
    private $isFirstChunk = true;
    private $processedPhoneNumbers = []; // Track phone numbers across ALL chunks to prevent duplicates

    public function __construct($customer, $campaign_id, $group_id, $from,$find_gateway_id, $body, $start_date, $end_date, $start_time, $end_time, $from_selected_type = 'sms', $message_files = [], $csv_mapping = null, $suppressed_contacts = [])
    {
        $this->auth_user = $customer;
        $this->campaign_id = $campaign_id;
        $this->group_id = $group_id;
        $this->from = $from;
        $this->find_gateway_id = $find_gateway_id;
        $this->body = $body;
        $this->start_date = $start_date;
        $this->end_date = $end_date;
        $this->start_time = $start_time;
        $this->end_time = $end_time;
        $this->from_selected_type = $from_selected_type;
        $this->message_files = $message_files;
        $this->csv_mapping = $csv_mapping;
        $this->suppressed_contacts = is_array($suppressed_contacts) ? $suppressed_contacts : [];

        Log::info('RawCampaignContactsImport initialized', [
            'campaign_id' => $campaign_id,
            'group_id' => $group_id,
            'has_csv_mapping' => !empty($csv_mapping),
            'csv_mapping' => $csv_mapping,
            'suppressed_contacts_count' => count($this->suppressed_contacts)
        ]);
    }


    /**
     * @param Collection $rows
     * @throws \Throwable
     */
    public function collection(Collection $rows)
    {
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

            Log::info('RawCampaignContactsImport: Headers extracted', [
                'headers' => array_keys($this->headerMapping),
                'total_columns' => count($this->headerMapping)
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

        // Remove duplicates by phone number - but don't treat empty numbers as duplicates
        $processedRows = $processedRows->unique(function($row) {
            $number = $this->getMappedValue($row, 'number');
            // Don't treat empty/null numbers as duplicates - let each one be tracked individually
            if (!$number || trim($number) === '') {
                return uniqid('empty_', true); // Generate unique ID for each empty row
            }
            return $number;
        });

        $errorMsg = "";
        DB::beginTransaction();
        $label= $this->auth_user->labels()->where('title', 'new')->first();
        if (!$label) {
            $label = new Label();
            $label->title = 'new';
            $label->status = 'active';
            $label->customer_id = $this->auth_user->id;
            $label->color = 'red';
            $label->save();
        }


        $current_plan = $this->auth_user->plan;
        $pre_contacts=$this->auth_user->contacts()->count();

        $available_limit=$current_plan->max_contact - $pre_contacts;

        $i = 0;
        $contactGroup = [];
        $data = [];

        $unique_random_number=Str::random(16);

        foreach ($processedRows as $key => $row) {
            if($current_plan->unlimited_contact=='no' && $available_limit =='0') {
                Log::info('Contact Limit Extend');
                throw new \Exception('Contact Limit Extend');
            }else {
                // Get phone number using CSV mapping or fallback to default column names
                $phoneNumber = $this->getMappedValue($row, 'number');

                if ($phoneNumber) {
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
                        // Invalid number format, skip this contact
                        Log::warning('Invalid phone number format', ['number' => $phoneNumber, 'cleaned' => $cleanNumber]);
                        continue;
                    }

                    // CRITICAL: Skip if we already processed this phone number in a previous chunk
                    if (isset($this->processedPhoneNumbers[$finalNumber])) {
                        continue; // Skip duplicate from previous chunk
                    }
                    // Mark this phone number as processed
                    $this->processedPhoneNumbers[$finalNumber] = true;

                    // Check if this number is in the suppressed contacts list
                    if (!empty($this->suppressed_contacts) && in_array($finalNumber, $this->suppressed_contacts)) {
                        Log::info('Skipping suppressed contact', ['number' => $finalNumber, 'phone' => $phoneNumber]);
                        continue; // Skip this contact - it's in the suppression list
                    }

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
            }
        }


        // Split data into new contacts (need insert) and existing contacts (just link to group)
        if($data){
            // Get all phone numbers from this chunk
            $chunkNumbers = array_column($data, 'number');

            // Find which numbers already exist for this customer
            $existingContacts = Contact::where('customer_id', $this->auth_user->id)
                ->whereIn('number', $chunkNumbers)
                ->select('id', 'number')
                ->get()
                ->keyBy('number');

            $newData = [];
            $existingContactIds = [];

            foreach ($data as $row) {
                if ($existingContacts->has($row['number'])) {
                    // Contact already exists - just need to link to group
                    $existingContactIds[] = $existingContacts->get($row['number'])->id;
                } else {
                    // New contact - needs insert
                    $newData[] = $row;
                }
            }

            // Insert only genuinely new contacts
            if (!empty($newData)) {
                foreach (array_chunk($newData, 1000) as $contactChunk) {
                    Contact::insert($contactChunk);
                }
            }

            // Get IDs of newly inserted contacts
            $newContactIds = Contact::where('unique_random_number', $unique_random_number)->pluck('id')->toArray();

            // Combine new + existing contact IDs for group linking
            $allContactIds = array_merge($newContactIds, $existingContactIds);

            // Link all contacts to this group (skip if already linked)
            $existingGroupLinks = DB::table('contact_groups')
                ->where('group_id', $this->group_id)
                ->whereIn('contact_id', $allContactIds)
                ->pluck('contact_id')
                ->toArray();

            foreach ($allContactIds as $contact_id) {
                if (!in_array($contact_id, $existingGroupLinks)) {
                    $contactGroup[] = [
                        'customer_id' => $this->auth_user->id,
                        'contact_id' => $contact_id,
                        'group_id' => $this->group_id,
                        'created_at' => now(),
                    ];
                }
            }

            if (!empty($contactGroup)) {
                foreach (array_chunk($contactGroup, 1000) as $contactGroupChunk) {
                    ContactGroup::insert($contactGroupChunk);
                }
            }
        }


        if (!empty($errorMsg)) {
            // Rollback in case there is error
            DB::rollBack();
        } else {
            // Commit to database
            DB::commit();
        }
    }

    /**
     * Get mapped value from row using CSV mapping data
     * IMPORTANT: Trims CSV column names to handle frontend/backend whitespace differences
     */
    private function getMappedValue($row, $systemField)
    {
        if ($this->csv_mapping) {
            // CSV mapping is available - find which column maps to this system field
            foreach ($this->csv_mapping as $csvColumn => $mappedField) {
                if ($mappedField === $systemField) {
                    // CRITICAL: Trim the CSV column name - frontend may include leading/trailing spaces
                    // that the backend Excel parser strips from headers
                    $trimmedCsvColumn = trim($csvColumn);

                    // Try to get value from row using trimmed column name
                    if (isset($row[$trimmedCsvColumn])) {
                        return trim((string)$row[$trimmedCsvColumn]);
                    }

                    // If exact match fails, try case-insensitive match
                    $rowArray = is_array($row) ? $row : $row->toArray();
                    foreach ($rowArray as $actualColumn => $value) {
                        if (strtolower(trim($actualColumn)) === strtolower($trimmedCsvColumn)) {
                            return trim((string)($value ?? ''));
                        }
                    }
                    return '';
                }
            }
            return ''; // Field not mapped
        } else {
            // No CSV mapping - fallback to direct column names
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
                Log::error('RawCampaignContactsImport failed', [
                    'error' => $event->getException()->getMessage(),
                    'group_id' => $this->group_id,
                    'campaign_id' => $this->campaign_id
                ]);
                Group::where('id', $this->group_id)->update(['import_status' => 'failed', 'import_fail_message' => substr($event->getException(), 0, 191)]);
                Campaign::where('id',  $this->campaign_id)->update(['status' => 'failed', 'import_fail_message' => substr($event->getException(), 0, 191)]);
            },
            BeforeImport::class => function (BeforeImport $event) {
                Log::info('RawCampaignContactsImport starting', [
                    'group_id' => $this->group_id,
                    'campaign_id' => $this->campaign_id
                ]);
                Group::where('id', $this->group_id)->update(['import_status' => 'running']);
            },
            AfterImport::class => function (AfterImport $event) {
                Log::info('RawCampaignContactsImport completed', [
                    'group_id' => $this->group_id,
                    'campaign_id' => $this->campaign_id
                ]);
                Group::where('id', $this->group_id)->update(['import_status' => 'completed']);

                // Update campaign status to running and clear any stale failure message
                Campaign::where('id', $this->campaign_id)->update([
                    'status' => 'running',
                    'import_fail_message' => null
                ]);

                // Dispatch job to create campaign messages
                XLSXCampaignCreateJob::dispatch(
                    $this->from,
                    $this->auth_user->id,
                    $this->group_id,
                    $this->campaign_id,
                    $this->find_gateway_id,
                    $this->body,
                    $this->start_date,
                    $this->end_date,
                    $this->start_time,
                    $this->end_time,
                    $this->from_selected_type,
                    $this->message_files
                )->onQueue('default');
            }
        ];
    }
}
