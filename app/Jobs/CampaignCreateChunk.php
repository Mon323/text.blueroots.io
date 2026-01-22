<?php

namespace App\Jobs;

use App\Models\Campaign;
use App\Models\Contact;
use App\Jobs\BatchSendSms;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\CustomerQueueRouter;

class CampaignCreateChunk implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $daily_sent_limit;
    public $send_speed;
    public $campaign_running_date;
    public $user;
    public $offset;
    public $take_count = 5000;
    public $message;
    public $to_numbers;
    public $from_number;
    public $sms_queue;
    /**
     * @var mixed
     */
    public $dynamic_gateway_id;
    public $other_data;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($message,$to_numbers, $dailySentLimit, $campaignRunningDate, $sendSpeed, $user, $offset,$dynamic_gateway_id,$other_data)
    {
        $this->message = $message;
        $this->daily_sent_limit = $dailySentLimit;
        $this->campaign_running_date = $campaignRunningDate;
        $this->send_speed = $sendSpeed;
        $this->user = $user;
        $this->offset = $offset;
        $numberArray = json_decode($message->numbers);
        $this->to_numbers = $to_numbers ?? [];
        $this->from_number = $numberArray->from ?? [];
        $this->sms_queue = [];
        sort($this->to_numbers);
        $this->dynamic_gateway_id=$dynamic_gateway_id;
        $this->other_data=$other_data;
    }

    /**
     * Execute the job.
     *
     * @return void
     */

    public function handle()
    {
        // IDEMPOTENCY CHECK: Prevent duplicate processing after queue worker restarts
        $existingEntries = DB::table('sms_queues')
            ->where('campaign_id', $this->message->campaign_id)
            ->where('message_id', $this->message->id)
            ->count();

        if ($existingEntries > 0) {
            Log::info('CampaignCreateChunk: Skipping duplicate processing', [
                'campaign_id' => $this->message->campaign_id,
                'message_id' => $this->message->id,
                'existing_entries' => $existingEntries,
                'offset' => $this->offset
            ]);
            return; // Job already processed, skip to prevent duplicates
        }

        $campaignRunningDate=Carbon::parse($this->campaign_running_date);
        $toNumber = array_slice($this->to_numbers, $this->offset, ($this->daily_sent_limit));
        if ($toNumber) {
            $generatedToNumbers = [];
            $all_to_numbers_without_country_code=[];
            foreach ($toNumber as $to){
                $all_to_numbers_without_country_code[]=getPhoneNumberWithoutDialCode($to);
            }

            // FIXED: Order by id DESC to get the NEWEST contact for each phone number
            // This ensures recently imported contacts (with updated fields like address) are used
            // instead of older contacts that may be missing data
            $contacts = Contact::where('customer_id', $this->user->id)->whereIn('number', $all_to_numbers_without_country_code)->orderBy('id', 'desc')->get()->unique('number');
            foreach ($contacts as $contact) {
                if ($this->dynamic_gateway_id) {
                    $templates = json_decode($this->message->body);
                    $templateBody = $templates;
                    $templateBody = str_replace('contact__id', $contact->id, $templateBody);
                    if ($contact->first_name) {
                        $templateBody = str_replace('{first_name}', $contact->first_name, $templateBody);
                    } else {
                        $templateBody = str_replace('{first_name}', ' ', $templateBody);
                    }
                    if ($contact->last_name) {
                        $templateBody = str_replace('{last_name}', $contact->last_name, $templateBody);
                    } else {
                        $templateBody = str_replace('{last_name}', ' ', $templateBody);
                    }
                    if ($contact->address) {
                        $templateBody = str_replace('{address}', $contact->address, $templateBody);
                    } else {
                        $templateBody = str_replace('{address}', ' ', $templateBody);
                    }
                    if ($contact->city) {
                        $templateBody = str_replace('{city}', $contact->city, $templateBody);
                    } else {
                        $templateBody = str_replace('{city}', ' ', $templateBody);
                    }
                    if ($contact->state) {
                        $templateBody = str_replace('{state}', $contact->state, $templateBody);
                    } else {
                        $templateBody = str_replace('{state}', ' ', $templateBody);
                    }
                    if ($contact->zip_code) {
                        $templateBody = str_replace('{zip_code}', $contact->zip_code, $templateBody);
                    } else {
                        $templateBody = str_replace('{zip_code}', ' ', $templateBody);
                    }
                    if ($contact->email) {
                        $templateBody = str_replace('{email}', $contact->email, $templateBody);
                    } else {
                        $templateBody = str_replace('{email}', ' ', $templateBody);
                    }
                    if (!in_array($contact->number, $generatedToNumbers)) {

                        // Normalize phone number to prevent double country code
                        // Check if number already starts with country code
                        $cleanDialCode = ltrim($contact->contact_dial_code, '+'); // Remove + if present
                        if (substr($contact->number, 0, strlen($cleanDialCode)) === $cleanDialCode) {
                            // Number already has country code, use as-is
                            $toNumber = $contact->number;
                        } else {
                            // Add country code
                            $toNumber = $cleanDialCode . $contact->number;
                        }
                        $others = '';
                        if(isset($this->other_data) && isset($this->other_data['dlt_template_id']) &&  isset($this->other_data['dlt_entity_id']) && $this->other_data['dlt_template_id'] && $this->other_data['dlt_entity_id']){
                            $others = [
                                'dlt_template_id' => $this->other_data['dlt_template_id'],
                                'entity_id' => $this->other_data['dlt_entity_id']
                            ];
                        }
                        $this->sms_queue[] = [
                            'message_id' => $this->message->id,
                            'campaign_id' => $this->message->campaign_id,
                            'message_files' => $this->message->message_files,
                            'from_type' => $this->message->sender_type,
                            'from' => $this->from_number,
                            'to' => $toNumber,
                            'dynamic_gateway_id' => $this->dynamic_gateway_id,
                            'schedule_datetime' => null,
                            'body' => $templateBody,
                            'created_at' => now(),
                            'updated_at' => now(),
                            'dlt_data' => json_encode($others),
                        ];
                        $generatedToNumbers[] = $contact->number;
                    }
                }
            }

            foreach (array_chunk($this->sms_queue, $this->take_count) as $key => $daily_sms_queues) {
                $final_sms_queue = [];

                foreach ($daily_sms_queues as $queue) {
                    $addSeconds=floor($this->send_speed) < 1 ? 1 : floor($this->send_speed);
                    $final_sms_queue[] = [
                        'message_id' => $queue['message_id'],
                        'campaign_id' => $queue['campaign_id'],
                        'message_files' => $queue['message_files'],
                        'from_type' => $queue['from_type'],
                        'from' => $queue['from'],
                        'to' => $queue['to'],
                        'dynamic_gateway_id' => $queue['dynamic_gateway_id'],
                        'schedule_datetime' => null,  // FIXED: No scheduling - send immediately
                        'body' => $queue['body'],
                        'created_at' => now(),
                        'updated_at' => now(),
                        'type'=> 'sent',
                        'sms_gateway_value'=> $queue['dlt_data'],
                    ];
                }
                if ($final_sms_queue) {
                    // FIXED: Only create in sms_queues, not message_logs
                    // message_logs entries will be created by SendSms job after successful sending
                    $createdEntries = $this->user->sms_queues()->createMany($final_sms_queue);

                    // Check if message contains personalized tags
                    $messageBody = $this->message->body ?? '';
                    $hasTags = preg_match('/\{[a-z_]+\}/i', $messageBody);

                    if ($hasTags) {
                        // Use individual SendSms jobs for personalized messages
                        Log::info('CampaignCreateChunk: Using individual API (personalized tags detected)', [
                            'message_count' => count($createdEntries),
                            'tags_found' => 'yes',
                            'message_preview' => substr($messageBody, 0, 100)
                        ]);

                        foreach ($createdEntries as $queueEntry) {
                            $queueType = CustomerQueueRouter::inferQueueType($queueEntry->message_files ?? null);
                            CustomerQueueRouter::registerQueue($this->user->id, $queueType);
                            \App\Jobs\SendSms::dispatch($queueEntry, 'sms')
                                ->onQueue(CustomerQueueRouter::getQueue($this->user->id, $queueType));
                        }
                    } else {
                        // NEW: Use BatchSendSms for TRUE bulk processing (MUCH FASTER!)
                        // Instead of 1000 individual API calls, this does 1 bulk call (1000 recipients each)!
                        $messageIds = $createdEntries->pluck('id')->toArray();
                        if (!empty($messageIds)) {
                            // FIXED: Get gateway_id from the actual queue entries, not from campaign message
                            $gatewayId = $final_sms_queue[0]['dynamic_gateway_id'] ?? 1; // Default to gateway 1 if null

                            Log::info('CampaignCreateChunk: Using bulk processing (no tags)', [
                                'message_count' => count($messageIds),
                                'gateway_id' => $gatewayId,
                                'campaign_gateway_id' => $this->message->dynamic_gateway_id,
                                'estimated_api_calls' => ceil(count($messageIds) / 1000) . ' (vs ' . count($messageIds) . ' individual)'
                            ]);

                            \App\Jobs\BatchSendSms::dispatch(
                                $messageIds,
                                $gatewayId,  // FIXED: Use actual gateway_id from queue entries
                                'sent',
                                1000  // Process with 1000 recipients per API call (MAXIMUM SPEED!)
                            )->onQueue(CustomerQueueRouter::getQueue(
                                $this->user->id,
                                CustomerQueueRouter::inferQueueType($final_sms_queue[0]['message_files'] ?? null)
                            ));
                            CustomerQueueRouter::registerQueue(
                                $this->user->id,
                                CustomerQueueRouter::inferQueueType($final_sms_queue[0]['message_files'] ?? null)
                            );
                        }
                    }
                }
            }
        }else{
            Log::info("there is no to Numbers");
        }
    }


    public function failed(\Throwable $exception)
    {
        Campaign::where('id',$this->message->campaign_id)->update(['import_fail_message'=>substr($exception->getMessage(), 0, 191)]);
    }

    /**
     * The number of seconds the job can run before timing out.
     *
     * @var int
     */
    public $timeout = 300;
}
