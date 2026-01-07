<?php

namespace App\SmsProvider;

use App\Models\MessageLog;
use Illuminate\Support\Facades\Log;
use SignalWire\Rest\Client;

class Hutch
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

    public function __construct($username, $password, $url, $hutch_status)
    {
        $this->username=$username;
        $this->password=$password;
        $this->url=$url;
        $this->hutch_status=$hutch_status;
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
        if (!isset($this->hutch_status) || $this->hutch_status !='active'){
            throw new \Exception('This provider is not active. Please contact with the administrator');
        }
        if (!$this->url) {
            throw new \Exception('Please Set Hutch URL First');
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

                $client=new \GuzzleHttp\Client(['verify' => false ]);
              $clientResponse =  $client->post($this->url.'/api/login',[
                  'form_params'=>[
                      'username'=> $this->username,
                      'password'=> $this->password,
                  ]
                ]);

              if (isset($clientResponse) && isset($clientResponse->access_token)) {
                  $sendMessage = $client->post($this->url.'/api/sendsms', [
                      'headers' => [
                          'content-type' => 'application/json',
                          'Authorization' => 'Bearer '.$clientResponse->access_token
                      ],
                      'form_params'=>[
                          'campaignName'=> 'No Campaign',
                          'mask'=> $this->from_number,
                          'numbers'=> $to,
                          'content'=> $this->body,
                      ]
                  ]);
              }

            } catch (\Exception $ex) {
                $this->message_log->update(['status'=>'failed']);
                Log::error($ex);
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
