<?php

namespace App\SmsProvider;

use App\Models\MessageLog;
use Illuminate\Support\Facades\Log;
use Vonage\Client\Credentials\Basic;

class Nexmo
{

    private $credentials;
    private $to_numbers;
    private $body;
    private $from_number;
    private $mms_files;
    private $message;
    private $send_fail=[];
    private $message_log;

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
        $api_key = $this->credentials->nx_api_key;
        $api_secret = $this->credentials->nx_api_secret;

        if (!isset($this->credentials->nx_status) || $this->credentials->nx_status !='active'){
            throw new \Exception('This provider is not active. Please contact with the administrator');
        }

        $client = new \Vonage\Client(new Basic($api_key, $api_secret));
        foreach ($this->to_numbers as $to) {
            if ($this->sms_type && $this->sms_type=='inbox') {
                $type = 'inbox';
            }else{
                $type = 'sent';
            }

            try {
                if($this->queue){
                    $this->message_log=MessageLog::updateOrCreate([
                        'to'=>$to,
                        'from'=>$this->from_number,
                        'body'=>$this->body,
                        'message_id'=>$this->message->id,
                        'customer_id'=>$this->message->customer_id,
                        'type'=>'sent',
                    ],['status'=>'pending','queue_id'=>$this->queue->id]);
                }else{
                    $this->message_log=MessageLog::create([
                        'to'=>$to,
                        'from'=>$this->from_number,
                        'body'=>$this->body,
                        'message_id'=>$this->message->id,
                        'customer_id'=>$this->message->customer_id,
                        'type'=> $type,
                        'status'=>'pending'
                    ]);
                }
                $message = $client->message()->send([
                    'to' => $to,
                    'from' => $this->from_number,
                    'text' => $this->body
                ]);
            } catch (\Exception $ex) {
                Log::error($ex);
                $this->message_log->update(['status'=>'failed']);
                if ($type && $type=='sent') {
                $this->setSendFail([
                    'message_id' => $this->message->id,
                    'from_number' =>$this->from_number,
                    'to_number' => $to,
                    'created_at' => now(),
                    'updated_at' => now(),
                    'reason' => $ex->getMessage(),
                ]);
            }
            }
        }

    }

    public function getSendFail(){
        return $this->send_fail;
    }

    private function setSendFail($sendFailArray){
        $this->send_fail[]=$sendFailArray;
    }
}
