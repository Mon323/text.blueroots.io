<?php

namespace App\SmsProvider;

use App\Models\MessageLog;
use App\Models\SmsQueue;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class HutchLk
{

    private $credentials;
    private $to_numbers;
    private $body;
    private $from_number;
    private $mms_files;
    private $message;
    private $send_fail = [];
    private $message_log;
    private $queue = null;

    public function __construct($credentials)
    {
        $this->credentials = $credentials;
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

    public function setFiles($files)
    {
        $this->mms_files = $files;
        return $this;
    }

    public function setMessage($message)
    {
        $this->message = $message;
        return $this;
    }

    public function setQueue($queue)
    {
        $this->queue = $queue;
        return $this;
    }

    public function setType($response)
    {
        $this->sms_type = $response;
        return $this;
    }


    public function send()
    {
        if (!isset($this->credentials->hutchlk_status) || $this->credentials->hutchlk_status != 'active') {
            throw new \Exception('This provider is not active. Please contact with the administrator');
        }
        if (!$this->credentials->hutchlk_url) {
            throw new \Exception('Please Set HutchLk URL First');
        }
        $accessToken = $this->getToken();
        if (!$accessToken) {
            throw new \Exception('Invalid API Credentials');
        }

        foreach ($this->to_numbers as $to) {
            try {
                if ($this->sms_type && $this->sms_type == 'inbox') {
                    $type = 'inbox';
                } else {
                    $type = 'sent';
                }
                if ($this->queue) {
                    $this->message_log = MessageLog::updateOrCreate([
                        'to' => $to,
                        'from' => $this->from_number,
                        'body' => $this->body,
                        'message_id' => $this->message->id,
                        'customer_id' => $this->message->customer_id,
                        'type' => 'sent',
                    ], ['status' => 'succeed', 'queue_id' => $this->queue->id]);
                } else {
                    $this->message_log = MessageLog::create([
                        'to' => $to,
                        'from' => $this->from_number,
                        'body' => $this->body,
                        'message_id' => $this->message->id,
                        'customer_id' => $this->message->customer_id,
                        'type' => $type,
                        'status' => 'succeed'
                    ]);
                }
            } catch (\Exception $ex) {
                if ($this->message_log) {
                    $this->message_log->update(['status' => 'failed']);
                }
                if ($this->queue) {
                    $this->queue->update(['status' => 'failed']);
                }
                if ($type && $type == 'sent') {
                    $this->setSendFail([
                        'message_id' => $this->message->id,
                        'from_number' => $this->from_number,
                        'to_number' => $to,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'reason' => $ex->getMessage(),
                    ]);
                }
            }
        }

        $headers = [
            "Content-Type" => 'application/json',
            "X-API-VERSION" => 'v1',
            "Authorization" => "Bearer ".$accessToken
        ];

        $data = [
            "campaignName" => $this->message->id??'N/A',
            "mask" => $this->from_number,
            "numbers" => implode(",",$this->to_numbers),
            "content" => $this->body,
        ];
        $client = new \GuzzleHttp\Client(['verify' => false]);
        $response = $client->post(rtrim($this->credentials->hutchlk_url, '/\\') . "/api/sendsms", [
            'headers' => $headers,
            'json' => $data,
        ]);

        if($response->getStatusCode()!=200){
            throw new \Exception('Sorry! SMS can not be send');
        }

    }

    public function getSendFail()
    {
        return $this->send_fail;
    }

    private function setSendFail($sendFailArray)
    {
        $this->send_fail[] = $sendFailArray;
    }

    protected function getToken()
    {
        $headers = [
            'Content-Type' => 'application/json',
            'X-API-VERSION' => 'v1'
        ];

        $data = [
            "username" => $this->credentials->hutchlk_username,
            "password" => $this->credentials->hutchlk_password
        ];
        $client = new \GuzzleHttp\Client(['verify' => false]);
        $response = $client->post(rtrim($this->credentials->hutchlk_url, '/\\') . "/api/login", [
            'headers' => $headers,
            'json' => $data,
        ]);

        $response = json_decode($response->getBody());
        return $response->accessToken ?? null;
    }
}
