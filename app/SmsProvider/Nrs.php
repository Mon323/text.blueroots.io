<?php

namespace App\SmsProvider;

use App\Models\MessageLog;
use Illuminate\Support\Facades\Log;

class Nrs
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
        if (!isset($this->credentials->nrs_status) || $this->credentials->nrs_status !='active'){
            throw new \Exception('This provider is not active. Please contact with the administrator');
        }
        $curl = curl_init();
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

            $parameters = [
                'to' => $this->to_numbers,
                'from' => $this->from_number,
                'message' => $this->body
            ];
            $headers = [
                'Content-Type: application/json',
                "Authorization:".$this->credentials->nrs_auth_token
            ];

            $client = new \GuzzleHttp\Client(['verify' => false]);
            $response = $client->post('https://dashboard.360nrs.com/api/rest/sms', [
                'body' => $parameters,
                'headers' => $headers,
            ]);
            $responseString = $response->getBody()->getContents();
            Log::info($responseString);
}
        } catch (\Exception $ex) {
            Log::error($ex);
        }

    }

    public function getSendFail(){
        return $this->send_fail;
    }

    private function setSendFail($sendFailArray){
        $this->send_fail[]=$sendFailArray;
    }
}
