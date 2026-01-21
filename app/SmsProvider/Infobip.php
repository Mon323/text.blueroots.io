<?php

namespace App\SmsProvider;

use App\Models\MessageLog;
use App\Services\MmsFileConverter;
use Illuminate\Support\Facades\Log;

class Infobip
{

    protected $credentials;
    protected $to_numbers;
    protected $body;
    protected $from_number;
    protected $mms_files;
    protected $message;
    protected $message_log;
    protected $queue;
    protected $sms_type;
    protected $send_fail=[];

    public function __construct($credentials)
    {
        $this->credentials=$credentials;
    }

    public function setTo($to)
    {
        $this->to_numbers = $to;
        return $this;
    }

    public function setBody($body)
    {
        $this->body = $body;
        return $this;
    }

    public function setFrom($from)
    {
        $this->from_number = $from;
        return $this;
    }
    public function setFiles($files){
        $this->mms_files=$files;

        // DEBUG: Log file setting for troubleshooting
        Log::info('Infobip setFiles() called', [
            'files_received' => $files,
            'files_count' => is_array($files) ? count($files) : 'not_array',
            'mms_files_set' => $this->mms_files
        ]);

        return $this;
    }

    public function setMessage($message){
        $this->message=$message;
        return $this;
    }
    public function setQueue($queue){
        $this->queue=$queue;
        return $this;
    }

    public function setType($response){
        $this->sms_type=$response;
        return $this;
    }

    public function send()
    {
        try {

            $destinations=[];
            if (!isset($this->credentials->infobip_status) || $this->credentials->infobip_status !='active'){
                Log::error('Infobip SMS Send - Provider not active', [
                    'status' => $this->credentials->infobip_status ?? 'not_set'
                ]);
                throw new \Exception('This provider is not active. Please contact with the administrator');
            }
            if (!$this->credentials->url_base_path) {
                Log::error('Infobip SMS Send - URL not configured');
                throw new \Exception('Please Set Infobip URL First');
            }
            if (!$this->credentials->infobip_prefix_key) {
                Log::error('Infobip SMS Send - Prefix key not configured');
                throw new \Exception('Please Set Infobip prefix key');
            }


            foreach ($this->to_numbers as $number){
                if ($this->sms_type && $this->sms_type=='inbox') {
                    $type = 'inbox';
                }else{
                    $type = 'sent';
                }

                // FIX: Use same logic as SendSms job to prevent duplicates
                if($this->queue){
                    $this->message_log=MessageLog::updateOrCreate([
                        'queue_id' => $this->queue->id,
                        'customer_id' => $this->message ? $this->message->customer_id : null,
                    ],[
                        'to'=>$number,
                        'from'=>$this->from_number,
                        'body'=>$this->body,
                        'message_id'=>$this->message ? $this->message->id : null,
                        'campaign_id'=>$this->message ? $this->message->campaign_id : null,
                        'type'=>'sent',
                        'status'=>'succeed'
                    ]);
                }else{
                    $this->message_log=MessageLog::create([
                        'to'=>$number,
                        'from'=>$this->from_number,
                        'body'=>$this->body,
                        'message_id'=>$this->message ? $this->message->id : null,
                        'customer_id'=>$this->message ? $this->message->customer_id : null,
                        'campaign_id'=>$this->message ? $this->message->campaign_id : null,
                        'type'=> $type,
                        'status'=>'succeed'
                    ]);
                }
                $destinations[] = [
                    'to' => ltrim($number, '+'), // Remove + for v2 API compatibility
                ];
            }

            // Build correct Infobip API payload
            $messageContent = [];
            
            // Check if this is MMS with files
            if (!empty($this->mms_files) && is_array($this->mms_files)) {
                // For MMS, use different endpoint and structure
                $base_url = $this->credentials->url_base_path ?? ('https://' . $this->credentials->infobip_base_code . '.api.infobip.com');
                $sending_url = rtrim($base_url, '/\\')."/mms/2/messages";
                
                
                // MMS message structure with messageSegments
                $messageSegments = [];
                $textSegments = [];
                $mediaSegments = [];
                
                // Prepare text segments
                if (!empty($this->body)) {
                    $textSegments[] = [
                        'type' => 'TEXT',
                        'contentId' => 'text_main',    // Required field for MMS v2 API
                        'text' => $this->body
                    ];
                }
                
                // Add media files - now expecting CDN URLs from MmsFileProcessor
                Log::info('Infobip MMS - Processing files', [
                    'mms_files' => $this->mms_files,
                    'files_type' => gettype($this->mms_files),
                    'files_count' => is_array($this->mms_files) ? count($this->mms_files) : 'not_array'
                ]);
                
                foreach ($this->mms_files as $file) {
                    Log::info('Infobip MMS - Processing individual file', [
                        'file' => $file,
                        'file_type' => gettype($file),
                        'is_url' => is_string($file) ? filter_var($file, FILTER_VALIDATE_URL) : false
                    ]);
                    
                    if (is_string($file) && filter_var($file, FILTER_VALIDATE_URL)) {
                        // CDN URL - determine content type from file extension
                        $urlExtension = strtolower(pathinfo(parse_url($file, PHP_URL_PATH), PATHINFO_EXTENSION));
                        $contentType = $this->getContentTypeFromExtension($urlExtension);
                        
                        // Get MIME type for contentType
                        $mimeType = $this->getMimeTypeFromExtension($urlExtension);
                        
                        // Generate unique contentId less than 20 characters (Infobip requirement)
                        // Only basic letters/numbers, format like "example.jpg"
                        $filename = basename(parse_url($file, PHP_URL_PATH));
                        $extension = strtolower(pathinfo(parse_url($file, PHP_URL_PATH), PATHINFO_EXTENSION));
                        $contentId = 'mms' . substr(md5($filename . time()), 0, 11) . '.' . $extension; // mms + 11 chars + . + ext = ~18 total
                        
                        $messageSegment = [
                            'type' => 'LINK',
                            'contentId' => $contentId,    // Required field for MMS v2 API
                            'contentType' => $mimeType,
                            'contentUrl' => $file
                        ];
                        
                        Log::info('Infobip MMS - Adding message segment', [
                            'segment' => $messageSegment,
                            'url_extension' => $urlExtension,
                            'detected_content_type' => $contentType,
                            'mime_type' => $mimeType,
                            'filename_original' => $filename
                        ]);
                        
                        $mediaSegments[] = $messageSegment;
                        
                    } else {
                        Log::warning('Infobip MMS - Invalid file format, expected CDN URL', [
                            'file' => $file,
                            'type' => gettype($file),
                            'is_string' => is_string($file),
                            'is_valid_url' => is_string($file) ? filter_var($file, FILTER_VALIDATE_URL) : false
                        ]);
                    }
                }
                
                // Arrange segments: Images first by default, then text
                // TODO: Make this configurable via UI radio button
                $messageSegments = array_merge($mediaSegments, $textSegments);
                
                // Build the message structure using official Infobip MMS v2 format
                // FIXED: Remove title field to prevent duplicate message display
                // Title is optional in MMS v2 API - only messageSegments needed

                $messageContent = [
                    "sender" => ltrim($this->from_number, '+'), // Use sender field, remove +
                    "destinations" => $destinations,
                    "content" => [
                        // No title - prevents duplication on phones that display both title and body
                        "messageSegments" => $messageSegments
                    ],
                    "webhooks" => [
                        "delivery" => [
                            "url" => "https://text.blueroots.io/api/webhooks/infobip/mms/delivery",
                            "intermediateReport" => true,    // Real-time delivery reports
                            "notify" => true,                // Enable delivery notifications
                            "contentType" => "application/json"  // JSON format for webhooks
                        ]
                    ]
                ];
            } else {
                // Regular SMS - v3 API format
                $base_url = $this->credentials->url_base_path ?? ('https://' . $this->credentials->infobip_base_code . '.api.infobip.com');
                $sending_url = rtrim($base_url, '/\\')."/sms/3/messages";
                $messageContent = [
                    "sender" => $this->from_number,  // v3: 'from' becomes 'sender'
                    "destinations" => $destinations,
                    "content" => [                   // v3: 'text' becomes 'content.text'
                        "text" => $this->body
                    ],
                    "webhooks" => [                  // v3: 'notifyUrl' becomes 'webhooks.delivery.url'
                        "delivery" => [
                            "url" => "https://text.blueroots.io/api/webhooks/infobip/sms/delivery"
                        ]
                    ]
                ];
            }
            
            $parameters = [
                'messages' => [$messageContent]
            ];

            $speedLimitPerMinute = (int) config('services.infobip.sending_speed_limit_per_minute', 600);
            if ($speedLimitPerMinute < 1) {
                $speedLimitPerMinute = 600;
            }

            // Add speed control for both SMS v3 and MMS v2
            if (!empty($this->mms_files)) {
                // MMS v2 - conservative speed processing
                $parameters['options'] = [
                    'sendingSpeedLimit' => [
                        'amount' => $speedLimitPerMinute,
                        'timeUnit' => 'MINUTE'
                    ]
                ];
            } else {
                // SMS v3 - conservative speed processing
                $parameters['options'] = [
                    'sendingSpeedLimit' => [
                        'amount' => $speedLimitPerMinute,
                        'timeUnit' => 'MINUTE'
                    ]
                ];
            }

            // Build correct authorization header
            $authHeader = 'App ' . $this->credentials->infobip_api_key;
            
            $headers = [
                "Authorization" => $authHeader,
                "Content-Type" => "application/json",
                "Accept" => "application/json",
            ];

            // Debug logging - capture exact payload being sent
            $messageType = !empty($this->mms_files) ? 'MMS' : 'SMS';
            Log::info("Infobip {$messageType} Send - Request Payload", [
                'message_type' => $messageType,
                'sending_url' => $sending_url,
                'payload' => $parameters,
                'headers' => $headers
            ]);

            $client = new \GuzzleHttp\Client(['verify' => false]);
            
            // Retry logic for transient failures
            $maxRetries = 3;
            $retryDelay = 1; // seconds
            $lastException = null;
            
            for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
                try {
                    if ($attempt > 1) {
                        Log::info("Infobip {$messageType} Send - Retry Attempt", [
                            'message_type' => $messageType,
                            'attempt' => $attempt,
                            'max_retries' => $maxRetries,
                            'delay_seconds' => $retryDelay
                        ]);
                        sleep($retryDelay);
                        $retryDelay *= 2; // Exponential backoff
                    }
                    
                    $response = $client->post($sending_url, [
                        'json' => $parameters,
                        'headers' => $headers
                    ]);

                    $statusCode = $response->getStatusCode();
                    $responseString = $response->getBody()->getContents();
                    
                    // If we get here, the request succeeded
                    break;
                    
                } catch (\GuzzleHttp\Exception\ServerException $e) {
                    // 5xx errors - retry these
                    $lastException = $e;
                    if ($attempt === $maxRetries) {
                        throw $e;
                    }
                    continue;
                } catch (\GuzzleHttp\Exception\ConnectException $e) {
                    // Connection errors - retry these
                    $lastException = $e;
                    if ($attempt === $maxRetries) {
                        throw $e;
                    }
                    continue;
                } catch (\GuzzleHttp\Exception\ClientException $e) {
                    // 4xx errors - don't retry these (client errors)
                    throw $e;
                }
            }
                
                
                // Check if response indicates success
                $responseData = json_decode($responseString, true);
                if ($responseData && isset($responseData['messages'])) {
                    Log::info("Infobip {$messageType} Send - Success", [
                        'message_type' => $messageType,
                        'status_code' => $statusCode,
                        'messages_count' => count($responseData['messages']),
                        'response_data' => $responseData
                    ]);
                    
                    // Store Infobip message ID for webhook tracking
                    $this->storeInfobipMessageId($responseData['messages']);
                    
                } else {
                    Log::warning("Infobip {$messageType} Send - Unexpected Response Format", [
                        'message_type' => $messageType,
                        'raw_response' => $responseString
                    ]);
                }

            } catch (\GuzzleHttp\Exception\RequestException $e) {
                $responseBody = $e->hasResponse() ? $e->getResponse()->getBody()->getContents() : 'No response body';
                $statusCode = $e->hasResponse() ? $e->getResponse()->getStatusCode() : 0;
                
                Log::error("Infobip {$messageType} Send - HTTP Request Failed", [
                    'message_type' => $messageType,
                    'error_message' => $e->getMessage(),
                    'status_code' => $statusCode,
                    'response_body' => $responseBody,
                    'sending_url' => $sending_url,
                    'request_payload' => $parameters,
                    'to_numbers' => $this->to_numbers,
                    'from_number' => $this->from_number,
                    'has_files' => !empty($this->mms_files)
                ]);
                
                // Parse error response for specific Infobip errors
                $errorDetails = $this->parseInfobipError($responseBody);
                if ($errorDetails) {
                    Log::error("Infobip {$messageType} Send - Parsed Error Details", $errorDetails);
                }
                
                throw $e;

        } catch (\Exception $ex) {
            // Enhanced error logging for Infobip failures
            $messageType = !empty($this->mms_files) ? 'MMS' : 'SMS';
            Log::error("Infobip {$messageType} Send - Exception Caught", [
                'message_type' => $messageType,
                'error_message' => $ex->getMessage(),
                'error_file' => $ex->getFile(),
                'error_line' => $ex->getLine(),
                'error_code' => $ex->getCode(),
                'message_id' => $this->message ? $this->message->id : 'unknown',
                'from_number' => $this->from_number,
                'to_numbers' => $this->to_numbers,
                'credentials_check' => [
                    'has_url' => !empty($this->credentials->url_base_path ?? ''),
                    'has_prefix_key' => !empty($this->credentials->infobip_prefix_key ?? ''),
                    'has_api_key' => !empty($this->credentials->infobip_api_key ?? ''),
                    'status' => $this->credentials->infobip_status ?? 'not_set'
                ],
                'stack_trace' => $ex->getTraceAsString()
            ]);

            // Update message log status if available
            if($this->message_log && isset($this->message_log->id)){
                try {
                    \DB::table('message_logs')
                        ->where('id', $this->message_log->id)
                        ->update([
                            'status' => 'failed',
                            'updated_at' => now()
                        ]);
                } catch (\Exception $e) {
                    Log::error('Infobip MMS - Failed to update message log', [
                        'message_log_id' => $this->message_log->id ?? 'unknown',
                        'error' => $e->getMessage()
                    ]);
                }
            }
            
            // Update queue status if available
            if ($this->queue && isset($this->queue->id)){
                try {
                    \DB::table('sms_queues')
                        ->where('id', $this->queue->id)
                        ->update([
                            'status' => 'failed',
                            'updated_at' => now()
                        ]);
                } catch (\Exception $e) {
                    Log::error('Infobip MMS - Failed to update queue', [
                        'queue_id' => $this->queue->id ?? 'unknown',
                        'error' => $e->getMessage()
                    ]);
                }
            }
            if (isset($type) && $type=='sent') {
                $this->setSendFail([
                    'message_id' => $this->message->id,
                    'from_number' => $this->from_number,
                    'to_number' => isset($number) ? $number : 'unknown',
                    'created_at' => now(),
                    'updated_at' => now(),
                    'reason' => $ex->getMessage(),
                ]);
            }

            // Re-throw to ensure upstream error handling
            throw $ex;
        }
    }

    public function getSendFail(){
        return $this->send_fail;
    }

    private function setSendFail($sendFailArray){
        $this->send_fail[]=$sendFailArray;
    }

    private function findMmsFile($filename) {
        $possiblePaths = [
            storage_path('app/public/mms_files/' . $filename),
            storage_path('app/mms_files/' . $filename),
            public_path('uploads/' . $filename),
            public_path($filename),
            storage_path('app/public/' . $filename),
            base_path($filename)
        ];
        
        foreach ($possiblePaths as $path) {
            if (file_exists($path)) {
                Log::info('Infobip MMS - File found', [
                    'filename' => $filename,
                    'full_path' => $path
                ]);
                return $path;
            }
        }
        
        return null;
    }

    private function uploadMmsContent($filename, $baseUrl) {
        try {
            // Check if file exists
            if (!file_exists($filename)) {
                Log::error('Infobip MMS Upload - File not found', [
                    'filename' => $filename
                ]);
                return null;
            }

            $uploadUrl = rtrim($baseUrl, '/\\') . '/mms/1/content';
            
            // Build authorization header
            $authHeader = 'App ' . $this->credentials->infobip_api_key;
            
            $headers = [
                'Authorization' => $authHeader
            ];

            // Prepare multipart form data for file upload
            $multipart = [
                [
                    'name' => 'file',
                    'contents' => fopen($filename, 'r'),
                    'filename' => basename($filename)
                ]
            ];

            Log::info('Infobip MMS Upload - Starting file upload', [
                'filename' => $filename,
                'upload_url' => $uploadUrl,
                'file_size' => filesize($filename)
            ]);

            $client = new \GuzzleHttp\Client(['verify' => false]);
            
            $response = $client->post($uploadUrl, [
                'multipart' => $multipart,
                'headers' => $headers
            ]);

            $statusCode = $response->getStatusCode();
            $responseString = $response->getBody()->getContents();
            
            Log::info('Infobip MMS Upload - Response received', [
                'status_code' => $statusCode,
                'response_body' => $responseString
            ]);

            // Parse response to get the content URL
            $responseData = json_decode($responseString, true);
            if ($responseData && isset($responseData['url'])) {
                Log::info('Infobip MMS Upload - Success', [
                    'uploaded_url' => $responseData['url']
                ]);
                return $responseData['url'];
            } else {
                Log::warning('Infobip MMS Upload - No URL in response', [
                    'raw_response' => $responseString
                ]);
                return null;
            }

        } catch (\Exception $e) {
            Log::error('Infobip MMS Upload - Failed', [
                'filename' => $filename,
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine()
            ]);
            return null;
        }
    }
    
    /**
     * Create publicly accessible URL for converted file
     */
    private function createAccessibleFileUrl($convertedFilePath)
    {
        try {
            if (!file_exists($convertedFilePath)) {
                return null;
            }
            
            // Copy the converted file to public directory so it's accessible via URL
            $publicDir = public_path('uploads/mms_converted/');
            if (!file_exists($publicDir)) {
                mkdir($publicDir, 0755, true);
            }
            
            $fileName = basename($convertedFilePath);
            $publicFilePath = $publicDir . $fileName;
            
            // Copy converted file to public accessible location
            if (copy($convertedFilePath, $publicFilePath)) {
                // Generate accessible URL
                $baseUrl = env('APP_URL', 'http://localhost:8000');
                $accessibleUrl = rtrim($baseUrl, '/') . '/uploads/mms_converted/' . $fileName;
                
                Log::info('Infobip MMS - File made publicly accessible', [
                    'converted_path' => $convertedFilePath,
                    'public_path' => $publicFilePath,
                    'accessible_url' => $accessibleUrl,
                    'file_size' => filesize($publicFilePath)
                ]);
                
                return $accessibleUrl;
            } else {
                Log::error('Infobip MMS - Failed to copy file to public directory', [
                    'source' => $convertedFilePath,
                    'destination' => $publicFilePath
                ]);
                return null;
            }
            
        } catch (\Exception $e) {
            Log::error('Infobip MMS - Accessible URL creation failed', [
                'file_path' => $convertedFilePath,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }
    
    /**
     * Get MIME type for file extension
     */
    private function getMimeType($extension)
    {
        $mimeTypes = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'bmp' => 'image/bmp',
            'mp4' => 'video/mp4',
            'mov' => 'video/quicktime',
            '3gp' => 'video/3gpp',
            'avi' => 'video/x-msvideo',
            'webm' => 'video/webm'
        ];
        
        return $mimeTypes[$extension] ?? 'application/octet-stream';
    }
    
    /**
     * Determine content type from file extension for MMS
     */
    private function getContentTypeFromExtension(string $extension): string
    {
        $videoExtensions = ['mp4', 'mov', '3gp', 'avi', 'webm'];
        $audioExtensions = ['mp3', 'wav', 'aac', 'm4a'];
        
        if (in_array($extension, $videoExtensions)) {
            return 'VIDEO';
        } elseif (in_array($extension, $audioExtensions)) {
            return 'AUDIO';
        } else {
            return 'IMAGE'; // Default to image for jpg, png, gif, etc.
        }
    }
    
    private function getMimeTypeFromExtension(string $extension): string
    {
        $mimeTypes = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'mp4' => 'video/mp4',
            'mov' => 'video/quicktime',
            '3gp' => 'video/3gpp',
            'avi' => 'video/avi',
            'webm' => 'video/webm',
            'mp3' => 'audio/mpeg',
            'wav' => 'audio/wav',
            'aac' => 'audio/aac',
            'm4a' => 'audio/mp4'
        ];
        
        return $mimeTypes[$extension] ?? 'application/octet-stream';
    }
    
    /**
     * Parse Infobip error response for detailed error information
     */
    private function parseInfobipError(string $responseBody): ?array
    {
        try {
            $errorData = json_decode($responseBody, true);
            
            if (!$errorData) {
                return null;
            }
            
            $parsed = [
                'error_code' => $errorData['errorCode'] ?? 'unknown',
                'description' => $errorData['description'] ?? 'No description',
                'action' => $errorData['action'] ?? 'No action specified'
            ];
            
            // Parse violations if present
            if (isset($errorData['violations']) && is_array($errorData['violations'])) {
                $parsed['violations'] = [];
                foreach ($errorData['violations'] as $violation) {
                    $parsed['violations'][] = [
                        'property' => $violation['property'] ?? 'unknown',
                        'violation' => $violation['violation'] ?? 'unknown',
                        'description' => $violation['description'] ?? null
                    ];
                }
            }
            
            // Parse resources if present
            if (isset($errorData['resources']) && is_array($errorData['resources'])) {
                $parsed['resources'] = $errorData['resources'];
            }
            
            return $parsed;
            
        } catch (\Exception $e) {
            Log::warning('Failed to parse Infobip error response', [
                'response_body' => $responseBody,
                'parse_error' => $e->getMessage()
            ]);
            return null;
        }
    }
    
    /**
     * Store Infobip message ID from API response for webhook tracking
     */
    protected function storeInfobipMessageId($messages)
    {
        try {
            if (!$this->message || empty($messages)) {
                return;
            }
            
            // Get the first message's messageId from Infobip response
            $infobipMessageId = null;
            foreach ($messages as $msg) {
                if (isset($msg['messageId'])) {
                    $infobipMessageId = $msg['messageId'];
                    break;
                }
            }

            if (!$infobipMessageId) {
                Log::warning('No messageId found in Infobip response', [
                    'messages' => $messages
                ]);
                return;
            }

            // Store message ID in property for getMessageId() access
            $this->message_id = $infobipMessageId;
            
            // Update sms_queues table with Infobip message ID
            \DB::table('sms_queues')
                ->where('id', $this->message->id)
                ->update([
                    'infobip_message_id' => $infobipMessageId,
                    'status' => 'sent', // Change from completed to sent (waiting for delivery report)
                    'updated_at' => now()
                ]);
            
            // Update message_logs table
            \DB::table('message_logs')
                ->where('message_id', $this->message->id)
                ->update([
                    'infobip_message_id' => $infobipMessageId,
                    'status' => 'sent', // Change to sent status
                    'updated_at' => now()
                ]);
            
            Log::info('Stored Infobip message ID for webhook tracking', [
                'queue_id' => $this->message->id,
                'infobip_message_id' => $infobipMessageId
            ]);
            
        } catch (\Exception $e) {
            Log::error('Failed to store Infobip message ID: ' . $e->getMessage(), [
                'queue_id' => $this->message->id ?? 'unknown',
                'messages' => $messages
            ]);
        }
    }

    /**
     * Send bulk messages to multiple recipients in a single API call
     * Conservative batch size implementation (max 10 recipients)
     */
    public function sendBulk()
    {
        try {
            // Validate we have at least one recipient.
            // NOTE: The app can generate "bulk groups" of size 1 (e.g. per-contact tracking links make bodies unique),
            // and Infobip accepts a request with a single destination, so we must not fail locally.
            if (!is_array($this->to_numbers) || count($this->to_numbers) < 1) {
                Log::warning('Infobip Bulk Send - Invalid recipient count', [
                    'to_numbers' => $this->to_numbers,
                    'count' => is_array($this->to_numbers) ? count($this->to_numbers) : 'not_array'
                ]);
                throw new \Exception('Bulk send requires at least 1 recipient');
            }

            // Maximum bulk limit: 5000 recipients per API call (Updated for higher performance)
            if (count($this->to_numbers) > 5000) {
                Log::warning('Infobip Bulk Send - Too many recipients, limiting to 5000', [
                    'original_count' => count($this->to_numbers),
                    'limited_count' => 5000
                ]);
                $this->to_numbers = array_slice($this->to_numbers, 0, 5000);
            }

            Log::info('Infobip Bulk Send - Starting', [
                'recipient_count' => count($this->to_numbers),
                'message_type' => !empty($this->mms_files) ? 'MMS' : 'SMS',
                'from' => $this->from_number,
                'body_length' => strlen($this->body),
                'mms_files' => $this->mms_files, // DEBUG: Show what files we have
                'mms_files_empty' => empty($this->mms_files) // DEBUG: Check if empty
            ]);

            // Validate credentials and gateway settings
            if (!isset($this->credentials->infobip_api_key) || empty($this->credentials->infobip_api_key)) {
                throw new \Exception('Infobip API key not configured');
            }

            // Build destinations array for bulk messaging
            $destinations = [];
            foreach ($this->to_numbers as $number) {
                $destinations[] = [
                    'to' => ltrim($number, '+') // Remove + for API compatibility
                ];
            }

            // Build message content based on type (SMS vs MMS)
            $messageContent = [];
            $base_url = $this->credentials->url_base_path ?? ('https://' . $this->credentials->infobip_base_code . '.api.infobip.com');

            if (!empty($this->mms_files) && is_array($this->mms_files)) {
                // MMS Bulk Processing
                $sending_url = rtrim($base_url, '/\\')."/mms/2/messages";

                // Build MMS message segments
                $messageSegments = [];

                // Add text segment
                if (!empty($this->body)) {
                    $messageSegments[] = [
                        'type' => 'TEXT',
                        'text' => $this->body
                    ];
                }

                // Add media segments
                foreach ($this->mms_files as $index => $file) {
                    if (is_string($file) && filter_var($file, FILTER_VALIDATE_URL)) {
                        $urlExtension = strtolower(pathinfo(parse_url($file, PHP_URL_PATH), PATHINFO_EXTENSION));
                        $mimeType = $this->getMimeTypeFromExtension($urlExtension);

                        $messageSegments[] = [
                            'type' => 'LINK',
                            'contentType' => $mimeType,
                            'contentUrl' => $file
                        ];
                    }
                }

                $messageContent = [
                    "sender" => $this->from_number,
                    "destinations" => $destinations,
                    "content" => [
                        // No title - prevents duplication on phones that display both title and body
                        "messageSegments" => $messageSegments
                    ],
                    "webhooks" => [
                        "delivery" => [
                            "url" => "https://text.blueroots.io/api/webhooks/infobip/mms/delivery",
                            "intermediateReport" => true,
                            "notify" => true,
                            "contentType" => "application/json"
                        ]
                    ]
                ];
            } else {
                // SMS Bulk Processing
                $sending_url = rtrim($base_url, '/\\')."/sms/3/messages";

                $messageContent = [
                    "sender" => $this->from_number,
                    "destinations" => $destinations,
                    "content" => [
                        "text" => $this->body
                    ],
                    "webhooks" => [
                        "delivery" => [
                            "url" => "https://text.blueroots.io/api/webhooks/infobip/sms/delivery",
                            "intermediateReport" => true,
                            "notify" => true,
                            "contentType" => "application/json"
                        ]
                    ]
                ];
            }

            $speedLimitPerMinute = (int) config('services.infobip.sending_speed_limit_per_minute', 600);
            if ($speedLimitPerMinute < 1) {
                $speedLimitPerMinute = 600;
            }

            // Build parameters with speed control
            $parameters = [
                'messages' => [$messageContent],
                'options' => [
                    'sendingSpeedLimit' => [
                        'amount' => $speedLimitPerMinute,
                        'timeUnit' => 'MINUTE'
                    ]
                ]
            ];


            // Prepare headers
            $authHeader = 'App ' . $this->credentials->infobip_api_key;
            $headers = [
                "Authorization" => $authHeader,
                "Content-Type" => "application/json",
                "Accept" => "application/json",
            ];

            Log::info('Infobip Bulk Send - API Request', [
                'endpoint' => $sending_url,
                'recipient_count' => count($destinations),
                'message_type' => !empty($this->mms_files) ? 'MMS' : 'SMS'
            ]);

            // Send bulk request
            $client = new \GuzzleHttp\Client(['verify' => false]);
            $response = $client->post($sending_url, [
                'json' => $parameters,
                'headers' => $headers
            ]);

            $statusCode = $response->getStatusCode();
            $responseString = $response->getBody()->getContents();
            $responseData = json_decode($responseString, true);

            Log::info('Infobip Bulk Send - Success', [
                'status_code' => $statusCode,
                'recipient_count' => count($destinations),
                'response_messages' => count($responseData['messages'] ?? [])
            ]);

            // Return the response for further processing
            return [
                'success' => true,
                'recipient_count' => count($destinations),
                'infobip_response' => $responseData,
                'status_code' => $statusCode
            ];

        } catch (\GuzzleHttp\Exception\RequestException $e) {
            $responseBody = $e->hasResponse() ? $e->getResponse()->getBody()->getContents() : 'No response body';
            $statusCode = $e->hasResponse() ? $e->getResponse()->getStatusCode() : 0;

            Log::error('Infobip Bulk Send - HTTP Request Failed', [
                'error' => $e->getMessage(),
                'status_code' => $statusCode,
                'response_body' => $responseBody,
                'recipient_count' => count($this->to_numbers),
                'from' => $this->from_number
            ]);

            throw $e;

        } catch (\Exception $e) {
            Log::error('Infobip Bulk Send - Exception', [
                'error' => $e->getMessage(),
                'recipient_count' => count($this->to_numbers),
                'from' => $this->from_number,
                'trace' => $e->getTraceAsString()
            ]);

            throw $e;
        }
    }

    /**
     * Set multiple recipients for bulk messaging
     */
    public function setBulkRecipients($recipients)
    {
        if (!is_array($recipients)) {
            throw new \Exception('Recipients must be an array');
        }

        $this->to_numbers = $recipients;
        return $this;
    }

    /**
     * Get maximum allowed batch size for conservative processing
     */
    public static function getMaxBatchSize()
    {
        return 10; // Conservative batch size for reliable processing
    }
}
