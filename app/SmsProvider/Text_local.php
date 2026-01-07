<?php

namespace App\SmsProvider;

use App\Models\MessageLog;
use Illuminate\Support\Facades\Log;
use Textlocal;

class Text_local
{

    private $credentials;
    private $to_numbers;
    private $body;
    private $from_number;
    private $mms_files;
    private $message;
    private $send_fail=[];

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
        return $this;
    }
    public function setQueue($queue){
        $this->queue=$queue;
        return $this;
    }
    public function setMessage($message){
        $this->message=$message;
        return $this;
    }

    public function setType($response){
        $this->sms_type=$response;
        return $this;
    }

    public function send()
    {
        if (!isset($this->credentials->text_local_status) || $this->credentials->text_local_status !='active'){
            throw new \Exception('This provider is not active. Please contact with the administrator');
        }
        if (!$this->credentials->text_local_url) {
            throw new \Exception('Please Set TextLocal URL First');
        }

        foreach ($this->to_numbers as $to) {
            if ($this->sms_type && $this->sms_type=='inbox') {
                $type = 'inbox';
            }else{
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
                    'type' =>  $type,
                    'status' => 'succeed'
                ]);
            }
        }
        $unique_id = time();
        $parameters = [
            'apikey'      => $this->credentials->text_local_api_key,
            'numbers'     => $to,
            'sender'      => $this->from_number,
            'receipt_url' => '',
            'custom'      => $unique_id,
        ];

        $parameters['message'] = $this->body;
        $sending_url = $this->credentials->text_local_url;
        $client = new \GuzzleHttp\Client(['verify' => false]);
        $response = $client->post($sending_url, [
            'data' => $parameters,
        ]);
        $responseString = $response->getBody()->getContents();
        Log::info($responseString);

    }

    public function getSendFail(){
        return $this->send_fail;
    }

    private function setSendFail($sendFailArray){
        $this->send_fail[]=$sendFailArray;
    }
}
