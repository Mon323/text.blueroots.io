<?php

namespace App\Jobs;

use App\Models\Campaign;
use App\Models\Contact;
use App\Models\ConversationThread;
use App\Models\DynamicGateway;
use App\Models\MessageLog;
use App\Models\SmsQueue;
use App\Services\CustomerQueueRouter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use App\SmsProvider\InfobipCustom;
use App\Traits\ValidatesGatewayAuthorization;
use App\Models\PhoneFlag;

class SendSms implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, ValidatesGatewayAuthorization;

    public $timeout = 86400; // 1 day timeout (24 hours)
    public $tries = 3;

    public $customer_id;
    public $from;
    public $to;
    public $body;
    public $message_id;
    public $dynamic_gateway_id;
    public $sms_type;
    public $from_type;
    public $message_files;
    public $message;
    public $message_log;

    public function __construct($message, $sms_type)
    {
        $this->customer_id = $message->customer_id;
        $this->from = $message->from;
        $this->to = $message->to;
        $this->body = $message->body;
        $this->message_id = $message->message_id;
        $this->dynamic_gateway_id = $message->dynamic_gateway_id;
        $this->sms_type = $sms_type;
        $this->from_type = $message->from_type;
        $this->message_files = $message->message_files ? json_decode($message->message_files) : [];
        $this->message = $message;

        // Ensure per-customer queues are used even when dispatchers don't specify onQueue().
        // This keeps campaign concurrency fair across customers without touching duplicate prevention or gateway logic.
        try {
            $queueType = CustomerQueueRouter::inferQueueType($message->message_files ?? null);
            CustomerQueueRouter::registerQueue((int) $this->customer_id, $queueType);
            $this->onQueue(CustomerQueueRouter::getQueue((int) $this->customer_id, $queueType));
        } catch (\Throwable $e) {
            // If Redis isn't available during dispatch, fall back to the configured default queue.
        }
    }

    /**
     * Execute the job.
     *
     * @return void
     */

    public function handle()
    {
        try {
            // IDEMPOTENCY CHECK: Prevent duplicate sends if message already has Infobip ID
            // CRITICAL: Refresh from database to get latest infobip_message_id (job payload may be stale)
            if ($this->message && isset($this->message->id)) {
                $latestMessage = \App\Models\SmsQueue::find($this->message->id);
                if ($latestMessage && $latestMessage->infobip_message_id) {
                    Log::info('SendSms: Skipping already sent message', [
                        'queue_id' => $this->message->id,
                        'infobip_message_id' => $latestMessage->infobip_message_id,
                        'to' => $this->to
                    ]);
                    return; // Message already sent, skip to prevent duplicate
                }
            }

            // REACTIVE PHONE BLOCKING: Check if recipient is blocked (landline/invalid/VOIP)
            if (PhoneFlag::isBlocked($this->to)) {
                $phoneFlag = PhoneFlag::where('phone_number', $this->to)->first();

                Log::warning('SendSms: Blocked number detected - skipping send', [
                    'to' => $this->to,
                    'phone_type' => $phoneFlag->phone_type ?? 'unknown',
                    'blocked_reason' => $phoneFlag->blocked_reason ?? 'unknown',
                    'queue_id' => $this->message->id ?? 'unknown'
                ]);

                // Mark message as failed
                if ($this->message && isset($this->message->id)) {
                    \App\Models\SmsQueue::where('id', $this->message->id)->update([
                        'status' => 'failed',
                        'updated_at' => now()
                    ]);
                }

                // Update or create message log as failed
                MessageLog::updateOrCreate([
                    'queue_id' => $this->message->id,
                    'customer_id' => $this->customer_id,
                ], [
                    'to' => $this->to,
                    'from' => $this->from,
                    'body' => $this->body,
                    'message_id' => $this->message->message_id,
                    'campaign_id' => $this->message->campaign_id,
                    'type' => $this->sms_type == 'inbox' ? 'inbox' : 'sent',
                    'status' => 'failed'
                ]);

                return; // Skip sending to blocked number
            }

            $val = [
                'language' => 'en',
                'voice_type' => 'men'
            ];
            $dlt_template_id = '';
            $dlt_entity_id = '';
            if($this->message && isset($this->message->sms_gateway_value) && $this->message->sms_gateway_value){
                $decodedValue = json_decode($this->message->sms_gateway_value);
                $dlt_entity_id = $decodedValue->entity_id ?? '';
                $dlt_template_id = $decodedValue->dlt_template_id ?? '';
            }

            $to = $this->to;
            $from = $this->from;
            $body = $this->body;

            // Debug: Log gateway selection
            Log::info('SMS Send Job - Gateway Selection', [
                'dynamic_gateway_id' => $this->dynamic_gateway_id,
                'customer_id' => $this->customer_id,
                'message_id' => $this->message_id,
                'laravel_queue' => $this->queue ?? null,
                'to' => $to,
                'from' => $from,
                'sms_type' => $this->sms_type
            ]);

            $dynamicGateway = DynamicGateway::with('prefill')->where('id', $this->dynamic_gateway_id)->first();

            if (!$dynamicGateway) {
                Log::error('SMS Send Job - Invalid Gateway', [
                    'dynamic_gateway_id' => $this->dynamic_gateway_id,
                    'available_gateways' => DynamicGateway::pluck('id', 'name')->toArray()
                ]);
                throw new \Exception('Invalid Gateway');
            }

            // Security Check: Validate customer is authorized to use this gateway
            $authorizedGateway = $this->validateGatewayAuthorization($this->customer_id, $this->dynamic_gateway_id);
            if (!$authorizedGateway) {
                Log::error('SMS Send Job - Unauthorized Gateway Access', [
                    'customer_id' => $this->customer_id,
                    'dynamic_gateway_id' => $this->dynamic_gateway_id,
                    'gateway_name' => $dynamicGateway->name ?? 'unknown'
                ]);
                throw new \Exception('Unauthorized: Customer not authorized to use this gateway');
            }

            // Debug: Log gateway details
            Log::info('SMS Send Job - Gateway Found', [
                'gateway_id' => $dynamicGateway->id,
                'gateway_name' => $dynamicGateway->name ?? 'unknown',
                'prefill_name' => $dynamicGateway->prefill->name ?? 'unknown',
                'status' => $dynamicGateway->status ?? 'unknown'
            ]);

            //Create / Update MessageLog
            if ($this->sms_type && $this->sms_type == 'inbox') {
                $type = 'inbox';
            } else {
                $type = 'sent';
            }

            // FIX: Use queue_id as unique identifier to prevent duplicates
            $this->message_log = MessageLog::updateOrCreate([
                'queue_id' => $this->message->id, // Use queue ID as unique identifier
                'customer_id' => $this->customer_id,
            ], [
                'to' => $to,
                'from' => $from,
                'body' => $body,
                'message_id' => $this->message->message_id,
                'campaign_id' => $this->message->campaign_id,
                'type' => $type,
                'status' => 'succeed',
                'message_files' => $this->message->message_files // Add MMS files to message log
            ]);

            // FIX: Create conversation thread for outbound messages to show in chat
            try {
                // Normalize phone number for conversation threading
                $normalizedPhoneNumber = str_replace(['+', ' ', '-', '(', ')'], '', $to);
                if (substr($normalizedPhoneNumber, 0, 1) === '1' && strlen($normalizedPhoneNumber) === 11) {
                    $normalizedPhoneNumber = substr($normalizedPhoneNumber, 1); // Remove leading 1 for US numbers
                }

                ConversationThread::updateOrCreate([
                    'customer_id' => $this->customer_id,
                    'phone_number' => $normalizedPhoneNumber,
                    'direction' => 'outbound',
                    'message_text' => $body,
                    'thread_timestamp' => now(),
                ], [
                    'campaign_id' => $this->message->campaign_id,
                    'message_id' => $this->message_log->id,
                    'message_type' => 'sent',
                    'media_files' => $this->message->message_files ? json_decode($this->message->message_files) : null,
                    'is_read' => true, // Outbound messages are considered "read"
                ]);
            } catch (\Exception $e) {
                Log::warning('Failed to create conversation thread for outbound message', [
                    'queue_id' => $this->message->id,
                    'to' => $to,
                    'from' => $from,
                    'error' => $e->getMessage()
                ]);
            }

            try {

                // Check for InfoBip Custom first, before generic HTTP processing
                if ($dynamicGateway->prefill && $dynamicGateway->prefill->name == 'InfoBip Custom') {
                    // Use InfobipCustom PHP class instead of HTTP requests
                    Log::info('SMS Send Job - Using InfoBip Custom PHP Class', [
                        'gateway_id' => $dynamicGateway->id,
                        'gateway_name' => $dynamicGateway->name,
                        'to' => $to,
                        'from' => $from,
                        'message_length' => strlen($body ?? '')
                    ]);

                    try {
                        // Build credentials object from gateway inputs
                        $gatewayInputs = is_string($dynamicGateway->inputs) 
                            ? json_decode($dynamicGateway->inputs) 
                            : (object) $dynamicGateway->inputs;
                        $credentials = (object) [
                            'infobip_prefix_key' => $gatewayInputs->infobip_prefix_key ?? 'App',
                            'infobip_api_key' => $gatewayInputs->infobip_api_key ?? '',
                            'url_base_path' => $gatewayInputs->url_base_path ?? '',
                            'infobip_base_code' => $gatewayInputs->infobip_base_code ?? '',
                            'infobip_status' => 'active'
                        ];

                        // Log credentials check (without sensitive data)
                        Log::info('SMS Send Job - InfoBip Custom Credentials', [
                            'has_api_key' => !empty($credentials->infobip_api_key),
                            'has_url' => !empty($credentials->url_base_path),
                            'has_base_code' => !empty($credentials->infobip_base_code),
                            'prefix_key' => $credentials->infobip_prefix_key
                        ]);

                        // Create InfobipCustom instance
                        $infobipCustom = InfobipCustom::createWithGateway($credentials, $dynamicGateway);
                        
                        // Set message and queue objects for proper database logging
                        $infobipCustom->setMessage($this->message)
                                     ->setQueue($this->message)
                                     ->setType('sent');
                        
                        // Set message parameters
                        Log::info('SMS Send Job - InfoBip Custom Starting', [
                            'message_id' => $this->message ? $this->message->id : null,
                            'to' => $to,
                            'from' => $from,
                            'has_message_files' => !empty($this->message_files),
                            'message_files_debug' => $this->message_files
                        ]);
                        
                        $infobipCustom->setTo([$to])
                                     ->setBody($body)
                                     ->setFrom($from);

                        // Handle MMS files if present
                        if (!empty($this->message_files)) {
                            Log::info('Adding MMS files to InfoBip Custom', [
                                'files' => $this->message_files,
                                'message_id' => $this->message->id
                            ]);
                            $infobipCustom->setFiles($this->message_files);
                        }

                        // Send the message using the specialized class
                        $infobipCustom->send();

                        Log::info('SMS Send Job - InfoBip Custom Success', [
                            'gateway_id' => $dynamicGateway->id,
                            'to' => $to,
                            'from' => $from
                        ]);

                        // InfobipCustom handles database updates internally via parent class
                        Log::info('SMS Send Job - InfobipCustom Success', [
                            'sms_queue_id' => $this->message->id,
                            'infobip_message_id' => $infobipCustom->getMessageId()
                        ]);

                        // ✅ IMMEDIATE CAMPAIGN COMPLETION: Update campaign status if all messages sent
                        if ($this->message && $this->message->campaign_id) {
                            try {
                                $campaignId = $this->message->campaign_id;

                                // Count remaining pending messages for this campaign
                                $pendingCount = \DB::table('sms_queues')
                                    ->where('campaign_id', $campaignId)
                                    ->where('status', 'pending')
                                    ->count();

                                // If no pending messages remain, mark campaign as completed immediately
                                if ($pendingCount === 0) {
                                    $updated = \DB::table('campaigns')
                                        ->where('id', $campaignId)
                                        ->where('status', 'running')
                                        ->update([
                                            'status' => 'completed',
                                            'updated_at' => now()
                                        ]);

                                    if ($updated) {
                                        Log::info('✅ Campaign auto-completed (InfobipCustom - all messages sent)', [
                                            'campaign_id' => $campaignId,
                                            'last_message_id' => $this->message->id
                                        ]);
                                    }
                                }
                            } catch (\Exception $e) {
                                // Don't break message sending if campaign update fails
                                Log::warning('Failed to auto-update campaign status (InfobipCustom)', [
                                    'campaign_id' => $this->message->campaign_id ?? 'unknown',
                                    'error' => $e->getMessage()
                                ]);
                            }
                        }

                        return; // Exit early - message sent via InfobipCustom class

                    } catch (\Exception $e) {
                        Log::error('SMS Send Job - InfoBip Custom Failed', [
                            'gateway_id' => $dynamicGateway->id,
                            'error' => $e->getMessage(),
                            'to' => $to,
                            'from' => $from
                        ]);
                        
                        // Update message log as failed
                        if ($this->message_log) {
                            $this->message_log->update(['status' => 'failed']);
                        }

                        // Mark the SMS queue job as failed
                        if ($this->message && isset($this->message->id)) {
                            try {
                                \DB::table('sms_queues')
                                    ->where('id', $this->message->id)
                                    ->update(['status' => 'failed']);
                            } catch (\Exception $updateEx) {
                                Log::error('SMS Send Job - Failed Status Update Error', [
                                    'sms_queue_id' => $this->message->id,
                                    'error' => $updateEx->getMessage()
                                ]);
                            }
                        }

                        throw $e; // Re-throw to mark job as failed
                    }
                }

                $sendingUrl = json_decode($dynamicGateway->weblink)->url;
                $sendingUrlMethod = json_decode($dynamicGateway->weblink)->method;

                $parameters = [];
                if ($dynamicGateway->others) {
                    foreach (json_decode($dynamicGateway->others) as $key => $gt) {
                        $parameters[$key] = $gt;
                    }
                }
                $headers = [];
                if ($dynamicGateway->headers) {
                    foreach (json_decode($dynamicGateway->headers) as $key => $hd) {
                        $headers[$key] = $hd;
                    }
                }

                $templateBody = $body;
                //SMS Body
                $parameters[$dynamicGateway->message_key] = $templateBody;
                //From Number
                $parameters[$dynamicGateway->from_mobile_key] = $from;
                // To Number
                if ($dynamicGateway->name == 'Bulk360') {
                    $parameters[$dynamicGateway->to_mobile_key] = str_replace('+', '', $to);
                } else {
                    $parameters[$dynamicGateway->to_mobile_key] = $to;
                }

                if ($dynamicGateway->prefill && $dynamicGateway->prefill->name == 'InfoBip') {
                    $parameters['indiaDlt'] = [
                        'contentTemplateId' => $dlt_template_id,
                        'principalEntityId' => $dlt_entity_id,
                    ];
                }

                if ($this->from_type && $this->from_type == 'voicecall') {
                    $queue = $this->message;
                    $msg = $queue->message;
                    $voice_data = isset($msg->voice_obj) ? json_decode($msg->voice_obj) : '';
                    if (isset($dynamicGateway->voice_sms_lang_key) && isset($voice_data->language) && $voice_data->language && $dynamicGateway->voice_sms_lang_key) {
                        $parameters[$dynamicGateway->voice_sms_lang_key] = $voice_data->language;
                    }
                    if (isset($dynamicGateway->voice_sms_voice_key) && isset($voice_data->voice_type) && $voice_data->voice_type && $dynamicGateway->voice_sms_voice_key) {
                        $parameters[$dynamicGateway->voice_sms_voice_key] = $voice_data->voice_type;
                    }
                }


                if ($this->from_type == 'mms' || $this->from_type == 'whatsapp') {
                    if (isset($dynamicGateway->mms_mobile_key) && isset($this->message->message_files) && $this->message->message_files) {
                        $newMessageFiles = json_decode($this->message->message_files);
                        array_walk($newMessageFiles, function (&$value, $index) {
                            $value = asset('uploads/' . $value);
                        });
                        // MMS File
                        $parameters[$dynamicGateway->mms_mobile_key] = $newMessageFiles;
                    }
                }
                // $parameters['type']='';

                $param_type = 'form_params';
                if ($dynamicGateway->prefill && $dynamicGateway->prefill->name == 'Plivo') {
                    $param_type = 'json';
                } else {
                    $param_type = 'form_params';
                }

                if ($dynamicGateway->prefill && $dynamicGateway->prefill->name == 'SMS Noc') {
                    $parameters[$dynamicGateway->to_mobile_key] = str_replace('+', '', $to);
                    $param_type = 'json';

                    unset($parameters['noc_api_key']);
                }


                if ($dynamicGateway->prefill && $dynamicGateway->prefill->name == 'Call DXING TTS') {
                    $param_type = 'json';
                    //From Number
                    $parameters[$dynamicGateway->from_mobile_key] = str_replace('+', '', $from);
                }

                if ($dynamicGateway->prefill && $dynamicGateway->prefill->name == 'Ejointech') {
                    $param_type = 'json';

                    $parameters['type'] = 'send-sms';
                    $gen_task_parameters = [];
                    unset($parameters[$dynamicGateway->message_key]);
                    unset($parameters[$dynamicGateway->from_mobile_key]);
                    unset($parameters[$dynamicGateway->to_mobile_key]);
                    $gen_new_para = [];
                    if ($dynamicGateway->others) {
                        foreach (json_decode($dynamicGateway->others) as $key => $gt) {
                            unset($parameters[$key]);
                            $gen_new_para[$key] = $gt;
                        }
                    }
                    $sendingUrl = $sendingUrl . '?' . http_build_query($gen_new_para);

                    $gen_task_parameters[$dynamicGateway->message_key] = $templateBody;
                    $gen_task_parameters[$dynamicGateway->from_mobile_key] = str_replace('+', '', $from);
                    $gen_task_parameters[$dynamicGateway->to_mobile_key] = $to;
                    $gen_task_parameters['tid'] = $this->message->id;


                    $parameters['type'] = 'send-sms';
                    $parameters['tasks'] = [$gen_task_parameters];
                    $headers = [];
                    $headers['Content-Type'] = "application/json;charset=utf-8.";
                }



                if ($this->message->from_type == 'whatsapp' && $dynamicGateway->prefill && $dynamicGateway->prefill->name == 'Twilio') {
                    $parameters[$dynamicGateway->to_mobile_key] = 'whatsapp:' . $to;
                    $parameters[$dynamicGateway->from_mobile_key] = 'whatsapp:' . $from;
                }


                if ($dynamicGateway->prefill && $dynamicGateway->prefill->name == 'Konnect OBD') {
                    $parameters['id'] = Str::random(7);
                    $param_type = 'json';
                    $parameters[$dynamicGateway->to_mobile_key] = str_replace('+', '', $to);
                }


                if ($dynamicGateway->prefill && $dynamicGateway->prefill->name == 'InfoBip Custom') {
                    // Use InfobipCustom PHP class instead of HTTP requests
                    Log::info('SMS Send Job - Using InfoBip Custom PHP Class', [
                        'gateway_id' => $dynamicGateway->id,
                        'gateway_name' => $dynamicGateway->name,
                        'to' => $to,
                        'from' => $from,
                        'message_length' => strlen($templateBody ?? '')
                    ]);

                    try {
                        // Build credentials object from gateway inputs
                        $gatewayInputs = json_decode($dynamicGateway->inputs);
                        $credentials = (object) [
                            'infobip_prefix_key' => $gatewayInputs->infobip_prefix_key ?? 'App',
                            'infobip_api_key' => $gatewayInputs->infobip_api_key ?? '',
                            'url_base_path' => $gatewayInputs->url_base_path ?? '',
                            'infobip_base_code' => $gatewayInputs->infobip_base_code ?? '',
                            'infobip_status' => 'active'
                        ];

                        // Log credentials check (without sensitive data)
                        Log::info('SMS Send Job - InfoBip Custom Credentials', [
                            'has_api_key' => !empty($credentials->infobip_api_key),
                            'has_url' => !empty($credentials->url_base_path),
                            'has_base_code' => !empty($credentials->infobip_base_code),
                            'prefix_key' => $credentials->infobip_prefix_key
                        ]);

                        // Create InfobipCustom instance
                        $infobipCustom = InfobipCustom::createWithGateway($credentials, $dynamicGateway);
                        
                        // Set message parameters
                        Log::info('SMS Send Job - InfoBip Custom Starting', [
                            'message_id' => $this->message ? $this->message->id : null,
                            'to' => $to,
                            'from' => $from,
                            'has_message_files' => !empty($this->message_files),
                            'message_files_debug' => $this->message_files
                        ]);
                        
                        $infobipCustom->setTo([$to])
                                     ->setBody($templateBody)
                                     ->setFrom($from)
                                     ->setMessage($this->message)
                                     ->setQueue($this->message)
                                     ->setType($this->sms_type);

                        // Set MMS files if present
                        if (!empty($this->message_files)) {
                            Log::info('SMS Send Job - Setting MMS files', [
                                'message_files' => $this->message_files,
                                'files_type' => gettype($this->message_files),
                                'files_count' => is_array($this->message_files) ? count($this->message_files) : 'not_array'
                            ]);
                            $infobipCustom->setFiles($this->message_files);
                        }

                        // Send the message using the specialized class
                        $infobipCustom->send();

                        Log::info('SMS Send Job - InfoBip Custom Success', [
                            'gateway_id' => $dynamicGateway->id,
                            'to' => $to,
                            'from' => $from
                        ]);

                        // Mark job as completed - don't continue with HTTP sending
                        if ($this->message && isset($this->message->id)) {
                            try {
                                \DB::table('sms_queues')
                                    ->where('id', $this->message->id)
                                    ->update([
                                        'delivered_at' => now(),
                                        'status' => 'running', // Use 'running' since 'completed' not in ENUM
                                        'updated_at' => now()
                                    ]);
                                
                                Log::info('SMS Send Job - Queue Updated', [
                                    'queue_id' => $this->message->id,
                                    'status' => 'completed'
                                ]);
                            } catch (\Exception $e) {
                                Log::error('SMS Send Job - Failed to update queue', [
                                    'queue_id' => $this->message->id ?? 'unknown',
                                    'error' => $e->getMessage()
                                ]);
                            }
                        }

                        // ✅ IMMEDIATE CAMPAIGN COMPLETION: Update campaign status if all messages sent
                        if ($this->message && $this->message->campaign_id) {
                            try {
                                $campaignId = $this->message->campaign_id;

                                // Count remaining pending messages for this campaign
                                $pendingCount = \DB::table('sms_queues')
                                    ->where('campaign_id', $campaignId)
                                    ->where('status', 'pending')
                                    ->count();

                                // If no pending messages remain, mark campaign as completed immediately
                                if ($pendingCount === 0) {
                                    $updated = \DB::table('campaigns')
                                        ->where('id', $campaignId)
                                        ->where('status', 'running')
                                        ->update([
                                            'status' => 'completed',
                                            'updated_at' => now()
                                        ]);

                                    if ($updated) {
                                        Log::info('✅ Campaign auto-completed (InfobipCustom path 2 - all messages sent)', [
                                            'campaign_id' => $campaignId,
                                            'last_message_id' => $this->message->id
                                        ]);
                                    }
                                }
                            } catch (\Exception $e) {
                                // Don't break message sending if campaign update fails
                                Log::warning('Failed to auto-update campaign status (InfobipCustom path 2)', [
                                    'campaign_id' => $this->message->campaign_id ?? 'unknown',
                                    'error' => $e->getMessage()
                                ]);
                            }
                        }

                        return; // Exit early - message sent via InfobipCustom class

                    } catch (\Exception $e) {
                        Log::error('SMS Send Job - InfoBip Custom Failed', [
                            'gateway_id' => $dynamicGateway->id,
                            'error' => $e->getMessage(),
                            'to' => $to,
                            'from' => $from
                        ]);
                        
                        // Update message log as failed
                        if ($this->message_log) {
                            $this->message_log->update(['status' => 'failed']);
                        }
                        
                        throw $e; // Re-throw to mark job as failed
                    }
                }


                if ($dynamicGateway->prefill && $dynamicGateway->prefill->name == 'Bulk SMS') {
                    $prm=[
                        [
                            'to'=>$to,
                            'body'=>$body
                        ]
                    ];
                    $username=isset(json_decode($dynamicGateway->inputs)->username)?json_decode($dynamicGateway->inputs)->username:'';
                    $password=isset(json_decode($dynamicGateway->inputs)->password)?json_decode($dynamicGateway->inputs)->password:'';
                    if(!$username || !$password){
                        throw new \Exception('Gateway Not Configured');
                    }

                    $sending_url = $sendingUrl.'?auto-unicode=true&longMessageMaxParts=30';
                    $client = new \GuzzleHttp\Client(['verify' => false]);
                    $response = $client->post($sending_url, [
                        'headers' => [
                            'Content-Type' => 'application/json',
                            'Authorization' => 'Basic ' . base64_encode("$username:$password"),
                        ],
                        'body' => json_encode($prm),
                        'timeout' => 20,
                        'connect_timeout' => 10,
                    ]);
                    $responseString = $response->getBody()->getContents();

                }elseif ($sendingUrlMethod == 'post') {
                    $sending_url = $sendingUrl;

                    // Debug: Log POST request details
                    Log::info('SMS Send Job - POST Request', [
                        'sending_url' => $sending_url,
                        'param_type' => $param_type,
                        'parameters' => $parameters,
                        'headers' => $headers,
                        'gateway_name' => $dynamicGateway->name ?? 'unknown',
                        'prefill_name' => $dynamicGateway->prefill->name ?? 'unknown'
                    ]);

                    $client = new \GuzzleHttp\Client(['verify' => false]);
                    
                    try {
                        $response = $client->post($sending_url, [
                            $param_type => $parameters,
                            'headers' => $headers,
                        ]);
                        
                        $statusCode = $response->getStatusCode();
                        $responseString = $response->getBody()->getContents();

                        // Debug: Log POST response
                        Log::info('SMS Send Job - POST Response', [
                            'status_code' => $statusCode,
                            'response_length' => strlen($responseString),
                            'response_body' => $responseString
                        ]);

                        $responseString = '';
                    } catch (\GuzzleHttp\Exception\RequestException $e) {
                        Log::error('SMS Send Job - POST Request Failed', [
                            'error_message' => $e->getMessage(),
                            'status_code' => $e->getCode(),
                            'response_body' => $e->hasResponse() ? $e->getResponse()->getBody()->getContents() : 'No response body',
                            'sending_url' => $sending_url
                        ]);
                        throw $e;
                    }
                } else {
                    $sending_url = $sendingUrl . '?' . http_build_query($parameters);
                    $client = new \GuzzleHttp\Client(['verify' => false]);
                    $response = $client->get($sending_url, [
                        'headers' => $headers,
                    ]);
                    $responseString = $response->getBody()->getContents();

                    $responseString = json_decode($responseString);

                    // if(!$responseString || !isset($responseString->code) || $responseString->code !='200'){
                    //     throw new \Exception('Failed Message');
                    // }

                    // Log::info($responseString);
                }
                if ($this->message) {
                    $sms_queue = $this->message;
                    $sms_queue->delivered_at = now();
                    $sms_queue->save();

                    // ✅ IMMEDIATE CAMPAIGN COMPLETION: Update campaign status if all messages sent
                    if ($this->message->campaign_id) {
                        try {
                            $campaignId = $this->message->campaign_id;

                            // Count remaining pending messages for this campaign
                            $pendingCount = \DB::table('sms_queues')
                                ->where('campaign_id', $campaignId)
                                ->where('status', 'pending')
                                ->count();

                            // If no pending messages remain, mark campaign as completed immediately
                            if ($pendingCount === 0) {
                                $updated = \DB::table('campaigns')
                                    ->where('id', $campaignId)
                                    ->where('status', 'running')
                                    ->update([
                                        'status' => 'completed',
                                        'updated_at' => now()
                                    ]);

                                if ($updated) {
                                    Log::info('✅ Campaign auto-completed (all messages sent)', [
                                        'campaign_id' => $campaignId,
                                        'last_message_id' => $this->message->id
                                    ]);
                                }
                            }
                        } catch (\Exception $e) {
                            // Don't break message sending if campaign update fails
                            Log::warning('Failed to auto-update campaign status', [
                                'campaign_id' => $this->message->campaign_id ?? 'unknown',
                                'error' => $e->getMessage()
                            ]);
                        }
                    }
                }
                if ($this->message_log && $responseString) {
                    $sms_log = $this->message_log;
                    $sms_log->updated_at = now()->addSeconds(3);
                    if ($dynamicGateway->prefill->name == 'clicksend') {
                        $xml_file = simplexml_load_string($responseString);
                        $json = json_encode($xml_file);
                        $array = json_decode($json, TRUE);
                        if (isset($array['messages']) && isset($array['messages']['message']) && isset($array['messages']['message']['messageid'])) {
                            $sms_log->response_code = $array['messages']['message']['messageid'];
                        }
                    }
                    $sms_log->save();
                }
            } catch (\Exception $ex) {
                throw new \Exception($ex->getMessage());
            }
        } catch (\Exception $ex) {
            // Enhanced debugging for SMS sending failures
            \Log::error('SMS Send Job Failed', [
                'error_message' => $ex->getMessage(),
                'error_file' => $ex->getFile(),
                'error_line' => $ex->getLine(),
                'stack_trace' => $ex->getTraceAsString(),
                'sms_queue_id' => $this->message ? $this->message->id : 'unknown',
                'message_log_id' => $this->message_log ? $this->message_log->id : 'unknown',
                'timestamp' => now()->toDateTimeString()
            ]);


            $sms_queue = $this->message;
            $sms_queue->status = 'failed';
            $sms_queue->save();

            $failed_message_log = $this->message_log;
            $failed_message_log->status = 'failed';
            $failed_message_log->save();

            $totalCount = 0;
            $characters = mb_strlen($sms_queue->body, "UTF-8");
            if (strlen($sms_queue->body) != strlen(utf8_decode($sms_queue->body))) {
                if ($characters && $characters > 70) {
                    $grandTotal = ceil($characters / 70);
                    if ($grandTotal > 1)
                        $totalCount = $grandTotal;
                }
            } else {
                if ($characters && $characters > 155) {
                    $grandTotal = ceil($characters / 155);
                    if ($grandTotal > 1)
                        $totalCount = $grandTotal;
                }
            }

            $reverseCreditUserWallet = $sms_queue->user->wallet;

            if ($reverseCreditUserWallet) {
                $reverseCreditUserWallet->credit = $reverseCreditUserWallet->credit + $totalCount;
                $reverseCreditUserWallet->save();
            }
        }
    }


    public function failed(\Throwable $exception)
    {
        if ($this->message_log && isset($this->message_log->id)) {
            MessageLog::where('id', $this->message_log->id)->update(['status' => 'failed']);
        }
        if ($this->message && isset($this->message->id)) {
            SmsQueue::where('id', $this->message->id)->update(['status' => 'failed', 'delivered_at' => null]);
        }
    }

}
