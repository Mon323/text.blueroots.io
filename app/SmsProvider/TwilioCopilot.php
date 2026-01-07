<?php

namespace App\SmsProvider;

use App\Models\MessageLog;
use Illuminate\Support\Facades\Log;
use Twilio\Rest\Client;

class TwilioCopilot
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
        $sid = $this->credentials->twilio_copilot_sid;
        $token = $this->credentials->twilio_copilot_auth_token;

        if (!isset($this->credentials->twilio_copilot_status) || $this->credentials->twilio_copilot_status !='active'){
            throw new \Exception('This provider is not active. Please contact with the administrator');
        }


        foreach ($this->to_numbers as $to) {
            try {
                if ($this->sms_type && $this->sms_type=='inbox') {
                    $type = 'inbox';
                }else{
                    $type = 'sent';
                }

                if($this->queue){
                    $this->message_log=MessageLog::updateOrCreate([
                        'to'=>$to,
                        'from'=>$this->from_number,
                        'body'=>$this->body,
                        'message_id'=>$this->message->id,
                        'customer_id'=>$this->message->customer_id,
                        'type'=>'sent',
                    ],['status'=>'succeed','queue_id'=>$this->queue->id]);
                }else{
                    $this->message_log=MessageLog::create([
                        'to'=>$to,
                        'from'=>$this->from_number,
                        'body'=>$this->body,
                        'message_id'=>$this->message->id,
                        'customer_id'=>$this->message->customer_id,
                        'type'=> $type,
                        'status'=>'succeed'
                    ]);
                }

                    $client   = new Client($sid, $token);
                    $get_response = $client->messages->create($to, [
                        'messagingServiceSid' => $this->from_number,
                        'body'                => $this->body,
                    ]);

                    if ($get_response->status == 'queued' || $get_response->status == 'accepted') {
                        $get_sms_status = 'Delivered|'.$get_response->sid;
                    } else {
                        throw new \Exception($get_response->status.'|'.$get_response->sid);
                    }

            } catch (\Exception $ex) {
                Log::error($ex);
                if ($type && $type=='sent') {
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
    }

    public function getSendFail(){
        return $this->send_fail;
    }

    private function setSendFail($sendFailArray){
        $this->send_fail[]=$sendFailArray;
    }
}
