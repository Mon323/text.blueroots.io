<?php

namespace App\SmsProvider;

use App\Models\MessageLog;
use Illuminate\Support\Facades\Log;

class ThinQ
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
        if (!isset($this->credentials->thinq_status) || $this->credentials->thinq_status !='active'){
            throw new \Exception('This provider is not active. Please contact with the administrator');
        }

        if (!$this->credentials->thinq_account_id || !$this->credentials->thinq_username || !$this->credentials->thinq_auth_token) {
            throw new \Exception('Please setup your API configuration');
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
                $fromNumber=str_replace('+1','',$this->from_number);
                $toNumber=str_replace('+1','',$this->from_number);
                if ($this->mms_files) {
                    $newMessageFiles = $this->mms_files;

                    array_walk($newMessageFiles, function (&$value, $index) {
                        $value = asset('uploads/'. $value);
                    });
                    $parameters = '{
                      "from_did": "'.$fromNumber.'",
                      "to_did": "'.$toNumber.'",
                      "message": "'.$this->body.'",
                     "file": "'.$newMessageFiles.'",
                    }';
                } else {
                    $parameters = '{
                      "from_did": "'.$fromNumber.'",
                      "to_did": "'.$toNumber.'",
                      "message": "'.$this->body.'"
                    }';
                }

                $account_id=$this->credentials->thinq_account_id;
                $curl = curl_init();
                curl_setopt_array($curl, array(
                    CURLOPT_URL => "https://api.thinq.com/account/$account_id/product/origination/sms/send",
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => '',
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 0,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST => 'POST',
                    CURLOPT_POSTFIELDS =>$parameters,
                    CURLOPT_HTTPHEADER => array(
                        'Authorization: Basic '.base64_encode($this->credentials->thinq_username.":".$this->credentials->thinq_auth_token),
                        'Content-Type: application/json'
                    ),
                ));

                $response = curl_exec($curl);
                $httpcode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

                curl_close($curl);
                if($httpcode && $httpcode != 200){
                    $this->message_log->update(['status'=>'failed']);
                    if($this->queue){
                        $this->queue->update(['status'=>'failed']);
                    }
                    throw new \Exception($response);
                }

            } catch (\Exception $ex) {
                $this->message_log->update(['status'=>'failed']);
                if($this->queue){
                    $this->queue->update(['status'=>'failed']);
                }
                Log::error($ex);
                if (isset($type) && $type=='sent') {
                    if(isset($to)){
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

    }

    public function getSendFail(){
        return $this->send_fail;
    }

    private function setSendFail($sendFailArray){
        $this->send_fail[]=$sendFailArray;
    }
}
