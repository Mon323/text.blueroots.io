<?php

namespace App\SmsProvider;

use App\Models\MessageLog;
use Illuminate\Support\Facades\Log;
use Twilio\Rest\Client;

class SmsMkt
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
        $apiKey = $this->credentials->sms_mkt_api_key;
        $secretKey = $this->credentials->sms_mkt_secret_key;
        $url = $this->credentials->sms_mkt_url;

        if (!isset($this->credentials->sms_mkt_status) || $this->credentials->sms_mkt_status !='active'){
            throw new \Exception('This provider is not active. Please contact with the administrator');
        }

        if ($this->sms_type && $this->sms_type=='inbox') {
            $type = 'inbox';
        }else{
            $type = 'sent';
        }

        foreach ($this->to_numbers as $to) {
            try {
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
                $curl = curl_init();
                curl_setopt_array($curl, array(
                    CURLOPT_URL => 'https://portal-otp.smsmkt.com/api/send-message',
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => '',
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 0,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST => 'POST',
                    CURLOPT_HTTPHEADER => array(
                        "Content-Type: application/json",
                        "api_key:$apiKey",
                        "secret_key:$secretKey",
                    ),
                    CURLOPT_POSTFIELDS =>json_encode(array(
                        "message"=>$this->body,
                        "phone"=>$to,
                        "sender"=>$this->from_number,
                    )),
                ));
                $response = curl_exec($curl);
                curl_close($curl);
                throw new \Exception(json_decode($response)->detail);

            } catch (\Exception $ex) {
                $this->message_log->update(['status'=>'failed']);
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
