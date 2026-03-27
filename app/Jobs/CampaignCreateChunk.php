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
        Log::info('CampaignCreateChunk: handle() STARTING', [
            'campaign_id' => $this->message->campaign_id,
            'message_id' => $this->message->id,
            'to_numbers_count' => count($this->to_numbers),
            'offset' => $this->offset,
            'daily_sent_limit' => $this->daily_sent_limit
        ]);
        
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
        
        if (!$toNumber) {
            Log::info("CampaignCreateChunk: No to numbers to process");
            return;
        }
        
        // MEMORY FIX 2026-02-02: Process contacts in small batches to avoid OOM on 100k+ campaigns
        // Instead of loading all contacts into memory, we process 2000 at a time
        $processedNumbers = []; // Track which numbers we've already processed (prevent duplicates)
        $batchSize = 5000; // Process 5000 contacts at a time
        $totalProcessed = 0;
        
        Log::info('CampaignCreateChunk: Starting batch processing', [
            'campaign_id' => $this->message->campaign_id,
            'total_to_numbers' => count($toNumber),
            'batch_size' => $batchSize
        ]);
        
        foreach (array_chunk($toNumber, $batchSize) as $batchIndex => $numberBatch) {
            // Clear sms_queue for this batch
            $this->sms_queue = [];
            
            // Get phone numbers without country code for this batch
            $batchNumbersWithoutCode = [];
            foreach ($numberBatch as $to) {
                $batchNumbersWithoutCode[] = getPhoneNumberWithoutDialCode($to);
            }
            
            // Load contacts for this batch only
            $contacts = Contact::where('customer_id', $this->user->id)
                ->whereIn('number', $batchNumbersWithoutCode)
                ->orderBy('id', 'desc')
                ->get()
                ->unique('number');
            
            // Process each contact in this batch
            foreach ($contacts as $contact) {
                if ($this->dynamic_gateway_id && !isset($processedNumbers[$contact->number])) {
                    $templates = json_decode($this->message->body);
                    $templateBody = $templates;
                    $templateBody = str_replace('contact__id', $contact->id, $templateBody);
                    $templateBody = str_replace('{first_name}', $contact->first_name ?: ' ', $templateBody);
                    $templateBody = str_replace('{last_name}', $contact->last_name ?: ' ', $templateBody);
                    $templateBody = str_replace('{address}', $contact->address ?: ' ', $templateBody);
                    $templateBody = str_replace('{city}', $contact->city ?: ' ', $templateBody);
                    $templateBody = str_replace('{state}', $contact->state ?: ' ', $templateBody);
                    $templateBody = str_replace('{zip_code}', $contact->zip_code ?: ' ', $templateBody);
                    $templateBody = str_replace('{email}', $contact->email ?: ' ', $templateBody);

                    // Normalize phone number to prevent double country code
                    $cleanDialCode = ltrim($contact->contact_dial_code, '+');
                    if (substr($contact->number, 0, strlen($cleanDialCode)) === $cleanDialCode) {
                        $toNumberNormalized = $contact->number;
                    } else {
                        $toNumberNormalized = $cleanDialCode . $contact->number;
                    }
                    
                    $others = '';
                    if (isset($this->other_data['dlt_template_id']) && isset($this->other_data['dlt_entity_id']) 
                        && $this->other_data['dlt_template_id'] && $this->other_data['dlt_entity_id']) {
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
                        'to' => $toNumberNormalized,
                        'dynamic_gateway_id' => $this->dynamic_gateway_id,
                        'schedule_datetime' => null,
                        'body' => $templateBody,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'dlt_data' => json_encode($others),
                    ];
                    $processedNumbers[$contact->number] = true;
                }
            }
            
            // Free memory from this batch's contacts
            unset($contacts);
            
            // Insert this batch's queue entries immediately
            if (!empty($this->sms_queue)) {
                $this->insertBatchAndDispatchJobs($this->sms_queue);
                $totalProcessed += count($this->sms_queue);
            }
            
            // Log progress every 10 batches
            if ($batchIndex % 10 === 0) {
                Log::info('CampaignCreateChunk: Batch progress', [
                    'campaign_id' => $this->message->campaign_id,
                    'batches_completed' => $batchIndex + 1,
                    'total_processed' => $totalProcessed
                ]);
            }
        }
        
        Log::info('CampaignCreateChunk: Completed all batches', [
            'campaign_id' => $this->message->campaign_id,
            'total_processed' => $totalProcessed
        ]);
    }
    
    /**
     * Insert a batch of queue entries and dispatch send jobs
     */
    private function insertBatchAndDispatchJobs(array $smsQueueBatch)
    {
        foreach (array_chunk($smsQueueBatch, $this->take_count) as $key => $daily_sms_queues) {
            $final_sms_queue = [];

            foreach ($daily_sms_queues as $queue) {
                $addSeconds = floor($this->send_speed) < 1 ? 1 : floor($this->send_speed);
                $final_sms_queue[] = [
                    'message_id' => $queue['message_id'],
                    'campaign_id' => $queue['campaign_id'],
                    'message_files' => $queue['message_files'],
                    'from_type' => $queue['from_type'],
                    'from' => $queue['from'],
                    'to' => $queue['to'],
                    'dynamic_gateway_id' => $queue['dynamic_gateway_id'],
                    'schedule_datetime' => null,
                    'body' => $queue['body'],
                    'created_at' => now(),
                    'updated_at' => now(),
                    'type' => 'sent',
                    'sms_gateway_value' => $queue['dlt_data'],
                ];
            }
            
            if ($final_sms_queue) {
                $createdEntries = $this->user->sms_queues()->createMany($final_sms_queue);

                $messageBody = $this->message->body ?? '';
                $hasTags = preg_match('/\{[a-z_]+\}/i', $messageBody);
                // Link tracking replaces URLs with unique per-contact links (contact__id placeholder)
                // These must also be sent individually since each message body is unique
                $hasLinkTracking = str_contains($messageBody, 'contact__id');

                if ($hasTags || $hasLinkTracking) {
                    Log::info('CampaignCreateChunk: Using individual API (personalized tags or link tracking detected)', [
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
                    $messageIds = $createdEntries->pluck('id')->toArray();
                    if (!empty($messageIds)) {
                        $gatewayId = $final_sms_queue[0]['dynamic_gateway_id'] ?? 1;

                        Log::info('CampaignCreateChunk: Using bulk processing (no tags)', [
                            'message_count' => count($messageIds),
                            'gateway_id' => $gatewayId,
                            'estimated_api_calls' => ceil(count($messageIds) / 1000) . ' (vs ' . count($messageIds) . ' individual)'
                        ]);

                        \App\Jobs\BatchSendSms::dispatch(
                            $messageIds,
                            $gatewayId,
                            'sent',
                            1000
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
    }

    public function failed(\Throwable $exception)
    {
        Campaign::where('id',$this->message->campaign_id)->update(['import_fail_message'=>substr($exception->getMessage(), 0, 191)]);
    }

    /**
     * The number of seconds the job can run before timing out.
     * Increased to 30 minutes for large 100k+ campaigns
     *
     * @var int
     */
    public $timeout = 1800;
}
