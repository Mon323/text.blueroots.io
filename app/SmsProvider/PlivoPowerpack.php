<?php

namespace App\SmsProvider;

use App\Models\MessageLog;
use Illuminate\Support\Facades\Log;
use Plivo\RestClient;

class PlivoPowerpack
{

    private $credentials;
    private $to_numbers;
    private $body;
    private $from_number;
    private $mms_files;
    private $message;
    private $send_fail = [];
    private $message_log;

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
        if (!isset($this->credentials->powerprek_status) || $this->credentials->powerprek_status != 'active') {
            throw new \Exception('This provider is not active. Please contact with the administrator');
        }
        if ($this->sms_type && $this->sms_type == 'inbox') {
            $type = 'inbox';
        } else {
            $type = 'sent';
        }
        $toNumber=null;
        try {
            foreach ($this->to_numbers as $to) {
                $toNumber=$to;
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
            }

            $body = $this->body;
            $client = new RestClient($this->credentials->powerprek_auth_id, $this->credentials->powerprek_auth_token);

            $response = $client->messages->create(
                null,
                $this->to_numbers,
                $body,
                [],
                $this->from_number
            );

        } catch (\Exception $ex) {
            Log::error($ex->getMessage());
            $this->message_log->update(['status' => 'failed']);
            if ($type == 'sent') {
                $this->setSendFail([
                    'message_id' => $this->message->id,
                    'from_number' => $this->from_number,
                    'to_number' => $toNumber,
                    'created_at' => now(),
                    'updated_at' => now(),
                    'reason' => $ex->getMessage(),
                ]);
            }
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
}
