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
use App\Services\CustomerQueueRouter;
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
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Events\AfterImport;
use Maatwebsite\Excel\Events\BeforeImport;
use Maatwebsite\Excel\Events\ImportFailed;

class CampaignContactsImport implements ToCollection, WithHeadingRow, SkipsOnError, WithChunkReading, WithEvents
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

    public function __construct($customer, $campaign_id, $group_id, $from,$find_gateway_id, $body, $start_date, $end_date, $start_time, $end_time, $from_selected_type = 'sms', $message_files = [], $csv_mapping = null)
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
    }


    /**
     * @param Collection $rows
     * @throws \Throwable
     */
    public function collection(Collection $rows)
    {

        $rows=$rows->unique('number');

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

        foreach ($rows as $key => $row) {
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
                        // 11-digit number starting with 1 (e.g., 12149575957)
                        $finalNumber = $cleanNumber; // Keep the full 11-digit with 1
                        $dialCode = '1';
                    } elseif (strlen($cleanNumber) == 10) {
                        // 10-digit number (e.g., 2149575957) - ADD the country code 1
                        $finalNumber = '1' . $cleanNumber; // Add 1 to make it 11-digit
                        $dialCode = '1';
                    } else {
                        // Invalid number format, skip this contact
                        Log::warning('Invalid phone number format', ['number' => $phoneNumber, 'cleaned' => $cleanNumber]);
                        continue;
                    }


                    $data[$i]['contact_dial_code'] = $dialCode;
                    $data[$i]['number'] = $finalNumber;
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


        if($data){
            foreach (array_chunk($data, 1000) as $contactChunk) {
                Contact::insert($contactChunk);
            }
        }

        $contactIds=Contact::where('unique_random_number',$unique_random_number)->pluck('id');
        foreach ($contactIds as $contact_id) {
            $contactGroup[]=[
                'customer_id'=>$this->auth_user->id,
                'contact_id'=>$contact_id,
                'group_id'=>$this->group_id,
                'created_at'=>now(),
            ];
        }

        foreach (array_chunk($contactGroup, 1000) as $contactGroupChunk) {
            ContactGroup::insert($contactGroupChunk);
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
     */
    private function getMappedValue($row, $systemField)
    {
        if ($this->csv_mapping) {
            // CSV mapping is available - find which column maps to this system field
            foreach ($this->csv_mapping as $csvColumn => $mappedField) {
                if ($mappedField === $systemField) {
                    // First try exact case match
                    if (isset($row[$csvColumn])) {
                        return $row[$csvColumn];
                    }

                    // If exact match fails, try case-insensitive match
                    $rowArray = $row->toArray();
                    foreach ($rowArray as $actualColumn => $value) {
                        if (strtolower($actualColumn) === strtolower($csvColumn)) {
                            return $value ?? '';
                        }
                    }
                    return '';
                }
            }
            return ''; // Field not mapped
        } else {
            // No CSV mapping - fallback to direct column names
            return $row[$systemField] ?? '';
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
                Group::where('id', $this->group_id)->update(['import_status' => 'failed', 'import_fail_message' => substr($event->getException(), 0, 191)]);
                Campaign::where('id',  $this->campaign_id)->update(['status' => 'failed', 'import_fail_message' => substr($event->getException(), 0, 191)]);
            },
            BeforeImport::class => function (BeforeImport $event) {
                Group::where('id', $this->group_id)->update(['import_status' => 'running']);
            },
            AfterImport::class => function (AfterImport $event) {
                Group::where('id', $this->group_id)->update(['import_status' => 'completed']);
                
                // Update campaign status to running immediately after import
                Campaign::where('id', $this->campaign_id)->update(['status' => 'running']);
                
                // Dispatch the campaign creation job with error handling
                try {
                    XLSXCampaignCreateJob::dispatch($this->from,$this->auth_user->id,$this->group_id, $this->campaign_id, $this->find_gateway_id, $this->body,$this->start_date,$this->end_date,$this->start_time, $this->end_time, $this->from_selected_type, $this->message_files);
                    Log::info('XLSXCampaignCreateJob dispatched successfully', ['campaign_id' => $this->campaign_id, 'group_id' => $this->group_id]);
                } catch (\Exception $e) {
                    Log::error('Failed to dispatch XLSXCampaignCreateJob', ['error' => $e->getMessage(), 'campaign_id' => $this->campaign_id]);
                    
                    // Fallback: dispatch a simple job to process pending SMS
                    $this->processPendingSms();
                }
            }
        ];
    }
    
    /**
     * Fallback method to process pending SMS if campaign job fails
     */
    private function processPendingSms()
    {
        try {
            $pendingSms = \DB::table('sms_queues')
                ->where('campaign_id', $this->campaign_id)
                ->where('status', 'pending')
                ->get();
                
            // NEW: Use bulk processing instead of individual dispatches
            if ($pendingSms->count() > 0) {
                $smsIds = $pendingSms->pluck('id')->toArray();
                \DB::table('sms_queues')->whereIn('id', $smsIds)->update(['status' => 'queued']);

                Log::info('CampaignContactsImport: Using bulk processing for fallback', [
                    'campaign_id' => $this->campaign_id,
                    'message_count' => count($smsIds),
                    'estimated_api_calls' => ceil(count($smsIds) / 1000) . ' (vs ' . count($smsIds) . ' individual)'
                ]);

                // Get gateway ID from first message for bulk processing
                $gatewayId = $pendingSms->first()->dynamic_gateway_id ?? 1;
                $customerId = $pendingSms->first()->customer_id ?? $this->auth_user->id;
                $queueType = CustomerQueueRouter::inferQueueType($pendingSms->first()->message_files ?? null);
                CustomerQueueRouter::registerQueue($customerId, $queueType);
                \App\Jobs\BatchSendSms::dispatch($smsIds, $gatewayId, 'sent', 1000)
                    ->onQueue(CustomerQueueRouter::getQueue($customerId, $queueType));
            }
            
            Log::info('Processed pending SMS as fallback', ['campaign_id' => $this->campaign_id, 'count' => $pendingSms->count()]);
        } catch (\Exception $e) {
            Log::error('Fallback SMS processing failed', ['error' => $e->getMessage(), 'campaign_id' => $this->campaign_id]);
        }
    }

}
