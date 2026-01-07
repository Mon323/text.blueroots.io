<?php

namespace App\SmsProvider;

use App\Models\Expense;
use App\Models\MessageLog;
use App\Models\SmsQueue;
use Illuminate\Support\Facades\Log;
use PHPUnit\Util\Exception;
use Vonage\Client\Credentials\Basic;

class ElitBuzzBD
{

    private $credentials;
    private $to_numbers;
    private $body;
    private $from_number;
    private $mms_files;
    private $message;
    private $send_fail=[];
    private $message_log;
    private $queue=null;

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
        if (!isset($this->credentials->elitBuzzBD_status) || $this->credentials->elitBuzzBD_status !='active'){
            throw new \Exception('This provider is not active. Please contact with the administrator');
        }
        if (!$this->credentials->elitBuzzBD_url || !$this->credentials->elitBuzzBD_api_key) {
            throw new \Exception('Please Set ElitBuzzBD Provider First');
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

                $parameters = [
                    'api_key'  => $this->credentials->elitBuzzBD_api_key,
                    'contacts' => $to,
                    'senderid' => $this->from_number,
                    'msg'      => $this->body,
                    'type'      => 'unicode'
                ];

                $parameters  = http_build_query($parameters);
                $gateway_url = $this->credentials->elitBuzzBD_url.'?'.$parameters;
                $responseCode=['1002','1003','1004','1005','1006','1007','1008','1009','1010','1011','1012','1013','1014','1015'];


                $client = new \GuzzleHttp\Client(['verify' => false]);
                $response = $client->get($gateway_url);
                $responseString=$response->getBody()->getContents();
                if (isset($responseString) && in_array($responseString, $responseCode)){
                    throw new Exception('Error code '.$responseString);
                }
                if($this->message_log){
                    $messageLog=$this->message_log;
                    $messageLog->updated_at=now()->addSeconds(2);
                    $messageLog->save();
                }

            } catch (\Exception $ex) {
                if($this->message_log){
                    $this->message_log->update(['status'=>'failed']);
                }
                if ($this->queue){
                    $this->queue->update(['status'=>'failed']);
                }
                if (isset($type) && isset($to) && $type=='sent') {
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
