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
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\SkipsErrors;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Events\AfterImport;
use Maatwebsite\Excel\Events\BeforeImport;
use Maatwebsite\Excel\Events\ImportFailed;

class ContactsImport implements ToCollection, WithHeadingRow, SkipsOnError, WithChunkReading, WithEvents
{
    use SkipsErrors, Importable;

    public $group_id = '';
    public $this_group_contacts;
    public $custom_request_data;

    public function __construct($group_id, $auth_user,$this_group_contacts=null,$customRequestData=null)
    {
        $this->auth_user = $auth_user;
        $this->group_id = $group_id;
        $this->this_group_contacts = $this_group_contacts;
        $this->custom_request_data = $customRequestData;
    }


    /**
     * @param Collection $rows
     * @throws \Throwable
     */
    public function collection(Collection $rows)
    {
        Log::info("ContactsImport: Starting import for group {$this->group_id}, row count: " . $rows->count());

        $errorMsg = "";
        DB::beginTransaction();

        try {
        $label= $this->auth_user->labels()->where('title', 'new')->first();
        if (!$label) {
            $label = new Label();
            $label->title = 'new';
            $label->status = 'active';
            $label->customer_id = $this->auth_user->id;
            $label->color = 'red';
            $label->save();
        }

        // Billing restrictions removed - allow unlimited contact imports
        $available_limit = 999999;
        $custom_request_data=$this->custom_request_data;

        $this_group_contacts=$this->this_group_contacts;
        $this_group_contacts=collect($this_group_contacts);


        $i = 0;
        $contactGroup = [];
        $data = [];

        $unique_random_number=Str::random(16);

        foreach ($rows as $key => $row) {
            // Billing restrictions removed - always allow import
            {
                // Convert row to array for easier access (WithHeadingRow returns collections)
                $rowArray = $row->toArray();

                // Check if custom CSV mapping is provided
                $csvMapping = $this->custom_request_data['csv_mapping'] ?? null;
                Log::info("ContactsImport: Custom mapping data received: " . json_encode($csvMapping));
                Log::info("ContactsImport: Row {$key} data: " . json_encode($rowArray));

                if ($csvMapping) {
                    // Use custom mapping to extract fields
                    $numberField = null;
                    $countryField = null;

                    // Find mapped fields - try multiple variations of the column name
                    foreach ($csvMapping as $csvColumn => $systemField) {
                        if ($systemField === 'number') {
                            // Trim whitespace from column name for matching
                            $cleanColumn = trim($csvColumn);

                            // Try multiple variations of the column name
                            $numberField = $rowArray[strtolower($cleanColumn)] ??
                                          $rowArray[$cleanColumn] ??
                                          $rowArray[ucfirst(strtolower($cleanColumn))] ??
                                          $rowArray[strtoupper($cleanColumn)] ??
                                          $rowArray[strtolower($csvColumn)] ??
                                          $rowArray[$csvColumn] ?? null;

                            if ($numberField) {
                                Log::info("ContactsImport: Found number field '{$csvColumn}' = '{$numberField}'");
                                break;
                            }
                        } elseif ($systemField === 'country_code') {
                            // Trim whitespace from column name for matching
                            $cleanColumn = trim($csvColumn);

                            $countryField = $rowArray[strtolower($cleanColumn)] ??
                                           $rowArray[$cleanColumn] ??
                                           $rowArray[ucfirst(strtolower($cleanColumn))] ??
                                           $rowArray[strtoupper($cleanColumn)] ??
                                           $rowArray[strtolower($csvColumn)] ??
                                           $rowArray[$csvColumn] ?? null;
                        }
                    }

                    // Process phone number (require number field, country code is optional)
                    if ($numberField) {
                        Log::debug("ContactsImport: Processing row {$key} with custom mapping: number={$numberField}, country={$countryField}");

                        // Handle country code
                        if ($countryField) {
                            $cCode = "+" . str_replace('+', '', $countryField);
                        } else {
                            $cCode = "+1"; // Default to US
                        }

                        $rowNumberOnly = $numberField;

                        if(isset($custom_request_data['add_default_country_code']) && $custom_request_data['add_default_country_code']=='on') {
                            $fullNumber = "+1" . str_replace('+1', '', $rowNumberOnly);
                        } else {
                            $fullNumber = "+" . str_replace('+', '', $cCode . $rowNumberOnly);
                        }

                        $data[$i]['contact_dial_code'] = $cCode;
                        $data[$i]['number'] = str_replace('+','',getPhoneNumberWithoutDialCode($fullNumber));

                        // Map other fields using custom mapping
                        foreach ($csvMapping as $csvColumn => $systemField) {
                            if ($systemField !== 'number' && $systemField !== 'country_code' && $systemField !== 'skip') {
                                // Trim whitespace from column name for matching
                                $cleanColumn = trim($csvColumn);

                                $fieldValue = $rowArray[strtolower($cleanColumn)] ??
                                             $rowArray[$cleanColumn] ??
                                             $rowArray[ucfirst(strtolower($cleanColumn))] ??
                                             $rowArray[strtolower($csvColumn)] ??
                                             $rowArray[$csvColumn] ?? '';
                                $data[$i][$systemField] = $fieldValue;
                            }
                        }

                        $data[$i]['label_id'] = $label ? $label->id : '';
                        $data[$i]['customer_id'] = $this->auth_user->id;
                        $data[$i]['unique_random_number'] = $unique_random_number;
                        $i++;
                    } else {
                        Log::warning("ContactsImport: Skipping row {$key} with custom mapping - missing required number field");
                    }

                } else {
                    // Fallback to original case-insensitive header logic
                    $numberField = $rowArray['number'] ?? $rowArray['Number'] ?? $rowArray['NUMBER'] ?? null;
                    $countryField = $rowArray['country_code'] ?? $rowArray['Country_code'] ?? $rowArray['COUNTRY_CODE'] ?? $rowArray['country'] ?? null;

                    if ($numberField) {
                        Log::debug("ContactsImport: Processing row {$key}: number={$numberField}, country={$countryField}");

                        // Use case-insensitive field values - country code is optional
                        $cCode = $countryField ? "+" . str_replace('+', '', $countryField) : "+1";
                        $rowNumberOnly = $numberField;

                        if(isset($custom_request_data['add_default_country_code']) && $custom_request_data['add_default_country_code']=='on') {
                            $fullNumber = "+1" . str_replace('+1', '', $rowNumberOnly);
                        }else {
                            $fullNumber = "+" . str_replace('+', '', $cCode . $rowNumberOnly);
                        }

                        $data[$i]['contact_dial_code'] = $cCode ?? '';
                        $data[$i]['number'] = str_replace('+','',getPhoneNumberWithoutDialCode($fullNumber));
                        // Case-insensitive field mapping using row array
                        $data[$i]['first_name'] = $rowArray['first_name'] ?? $rowArray['First_name'] ?? $rowArray['FIRST_NAME'] ?? $rowArray['first name'] ?? '';
                        $data[$i]['last_name'] = $rowArray['last_name'] ?? $rowArray['Last_name'] ?? $rowArray['LAST_NAME'] ?? $rowArray['last name'] ?? '';
                        $data[$i]['email'] = $rowArray['email'] ?? $rowArray['Email'] ?? $rowArray['EMAIL'] ?? '';
                        $data[$i]['company'] = $rowArray['company'] ?? $rowArray['Company'] ?? $rowArray['COMPANY'] ?? '';
                        $data[$i]['address'] = $rowArray['address'] ?? $rowArray['Address'] ?? $rowArray['ADDRESS'] ?? '';
                        $data[$i]['city'] = $rowArray['city'] ?? $rowArray['City'] ?? $rowArray['CITY'] ?? '';
                        $data[$i]['state'] = $rowArray['state'] ?? $rowArray['State'] ?? $rowArray['STATE'] ?? '';
                        $data[$i]['zip_code'] = $rowArray['zip_code'] ?? $rowArray['Zip_code'] ?? $rowArray['ZIP_CODE'] ?? $rowArray['zip'] ?? '';
                        $data[$i]['note'] = $rowArray['note'] ?? $rowArray['Note'] ?? $rowArray['NOTE'] ?? '';
                        $data[$i]['label_id'] = $label ? $label->id : '';
                        $data[$i]['customer_id'] = $this->auth_user->id;
                        $data[$i]['unique_random_number'] = $unique_random_number;
                        $i++;

                    } else {
                        Log::warning("ContactsImport: Skipping row {$key} - missing required phone number field");
                    }
                }
            }
        }

        Log::info("ContactsImport: Processed {$i} valid rows");

        if($data){
            Log::info("ContactsImport: Inserting " . count($data) . " contacts");
            foreach (array_chunk($data, 1000) as $contactChunk) {
                Contact::insert($contactChunk);
            }
        } else {
            Log::warning("ContactsImport: No valid data to insert");
        }

        $contactIds=Contact::where('unique_random_number',$unique_random_number)->pluck('id');
        Log::info("ContactsImport: Found " . $contactIds->count() . " inserted contacts");

        $contactGroup = [];
        foreach ($contactIds as $contact_id) {
            $contactGroup[]=[
                'customer_id'=>$this->auth_user->id,
                'contact_id'=>$contact_id,
                'group_id'=>$this->group_id,
                'created_at'=>now(),
                'updated_at'=>now(),
            ];
        }

        if($contactGroup) {
            Log::info("ContactsImport: Creating " . count($contactGroup) . " contact-group relationships");
            foreach (array_chunk($contactGroup, 1000) as $contactGroupChunk) {
                ContactGroup::insert($contactGroupChunk);
            }
        }

        if (!empty($errorMsg)) {
            Log::error("ContactsImport: Rolling back due to error: " . $errorMsg);
            DB::rollBack();
            throw new \Exception($errorMsg);
        } else {
            DB::commit();
            Log::info("ContactsImport: Successfully imported " . count($data) . " contacts to group {$this->group_id}");
        }

        } catch (\Exception $e) {
            Log::error("ContactsImport: Exception during import: " . $e->getMessage());
            DB::rollBack();
            throw $e;
        }
    }

    public function chunkSize(): int
    {
        return 2000;
    }

    public function registerEvents(): array
    {
        return [
            ImportFailed::class => function (ImportFailed $event) {
                try {
                    Log::error("ContactsImport: Import failed for group {$this->group_id}: " . $event->getException());
                    Group::where('id', $this->group_id)->update([
                        'import_status' => 'failed',
                        'import_fail_message' => substr($event->getException(), 0, 191)
                    ]);
                } catch (\Exception $e) {
                    Log::error("ContactsImport: Failed to update group status on import failure: " . $e->getMessage());
                }
            },
            BeforeImport::class => function (BeforeImport $event) {
                try {
                    Log::info("ContactsImport: Starting import for group {$this->group_id}");
                    Group::where('id', $this->group_id)->update(['import_status' => 'running']);
                } catch (\Exception $e) {
                    Log::error("ContactsImport: Failed to update group status to running: " . $e->getMessage());
                }
            },
            AfterImport::class => function (AfterImport $event) {
                try {
                    Log::info("ContactsImport: Completing import for group {$this->group_id}");
                    Group::where('id', $this->group_id)->update(['import_status' => 'completed']);
                } catch (\Exception $e) {
                    Log::error("ContactsImport: Failed to update group status to completed: " . $e->getMessage());
                    // Force completion after 30 seconds to prevent stuck imports
                    \Illuminate\Support\Facades\Queue::later(30, function() {
                        try {
                            Group::where('id', $this->group_id)->update(['import_status' => 'completed']);
                        } catch (\Exception $e2) {
                            Log::error("ContactsImport: Failed delayed completion: " . $e2->getMessage());
                        }
                    });
                }
            }
        ];
    }

}
