<?php

namespace App\SmsProvider;

use App\Models\MessageLog;
use Illuminate\Support\Facades\Log;
use MessageBird\Client;
use MessageBird\Objects\Message;

class Message_bird
{

    private $credentials;
    private $to_numbers;
    private $body;
    private $from_number;
    private $mms_files;
    private $message;
    private $send_fail=[];

    public function __construct($credentials, $message_bird_status, $message_bird_url)
    {

        $this->credentials=$credentials;
        $this->message_bird_status=$message_bird_status;
        $this->message_bird_url=$message_bird_url;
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
        if (!isset($this->message_bird_status) || $this->message_bird_status !='active'){
            throw new \Exception('This provider is not active. Please contact with the administrator');
        }
        if (!$this->message_bird_url){
            throw new \Exception('Need to setup MessageBird url first');
        }
        try {
            foreach ($this->to_numbers as $number){
                if ($this->sms_type && $this->sms_type=='inbox') {
                    $type = 'inbox';
                }else{
                    $type = 'sent';
                }

                if($this->queue){
                    $this->message_log=MessageLog::updateOrCreate([
                        'to'=>$number,
                        'from'=>$this->from_number,
                        'body'=>$this->body,
                        'message_id'=>$this->message->id,
                        'customer_id'=>$this->message->customer_id,
                        'type'=>'sent',
                    ],['status'=>'succeed','queue_id'=>$this->queue->id]);
                }else{
                    $this->message_log=MessageLog::create([
                        'to'=>$number,
                        'from'=>$this->from_number,
                        'body'=>$this->body,
                        'message_id'=>$this->message->id,
                        'customer_id'=>$this->message->customer_id,
                        'type'=> $type,
                        'status'=>'succeed'
                    ]);
                }
            }
            $parameters = [
                'recipients' => $number,
                'originator' => $this->from_number,
                'body'       => $this->body,
                'datacoding' => 'auto',
            ];
            $headers = [
                "Authorization: AccessKey ".$this->credentials,
                "Content-Type: application/x-www-form-urlencoded"
            ];

            $sending_url = $this->message_bird_url;
            $client = new \GuzzleHttp\Client(['verify' => false]);
            $response = $client->post($sending_url, [
                'body' => $parameters,
                'headers' => $headers,
            ]);
            $responseString = $response->getBody()->getContents();
            Log::info($responseString);

        } catch (\Exception $ex) {
            Log::error($ex);
            Log::info($ex->getMessage());
            if ($type && $type=='sent') {
                $this->setSendFail([
                    'message_id' => $this->message->id,
                    'from_number' => $this->from_number,
                    'to_number' => $this->to_numbers[0],
                    'created_at' => now(),
                    'updated_at' => now(),
                    'reason' => $ex->getMessage(),
                ]);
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
