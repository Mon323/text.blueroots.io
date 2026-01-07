<?php

namespace App\SmsProvider;

use App\Models\Expense;
use App\Models\MessageLog;
use App\Models\SmsQueue;
use Illuminate\Support\Facades\Log;
use Vonage\Client\Credentials\Basic;

class Solutions4mobiles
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
        if (!isset($this->credentials->solutions4mobiles_status) || $this->credentials->solutions4mobiles_status !='active'){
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


                $host         = 'sms.solutions4mobiles.com';
                $authEndpoint = "https://$host/apis/auth";
                $sendEndpoint = "https://$host/apis/sms/mt/v2/send";

                $auth_body = (object) [
                    "type"     => "access_token",
                    "username" => $this->credentials->solutions4mobiles_username,
                    "password" => $this->credentials->solutions4mobiles_password,
                ];

                $client=new \GuzzleHttp\Client(['verify' => false ]);
                $guzzleResponse = $client->post($authEndpoint, [
                    'body'=> json_encode($auth_body),
                    'headers' => [
                        "cache-control: no-cache",
                        "content-type: application/json"
                    ]
                ]);
                $response =$guzzleResponse->getBody()->getContents();
                $getStatusCode =$guzzleResponse->getStatusCode();

                $result = $response;

                if ($getStatusCode == 200) {
                    //Store access token - Valid for 30 minutes - We must log in every 30 minutes
                    $arr_res      = json_decode($result);
                    $access_token = $arr_res->payload->access_token;
                    //Setup body
                    $send_body = [
                        (object) [
                            'to'      => [$to],
                            'from'    => $this->from_number,
                            'message' => $this->body,
                        ],
                    ];

                    $parameters = json_encode($send_body);

                    $sendMessageGuzz=new \GuzzleHttp\Client(['verify' => false ]);
                    $messageResponse = $sendMessageGuzz->post($sendEndpoint, [
                        'body'=>$parameters,
                        'headers' => [
                            "cache-control: no-cache",
                            "content-type: application/json",
                            "Authorization: Bearer $access_token"
                        ]
                    ]);
                    Log::info($messageResponse);
                } else {
                    $get_sms_status = json_decode($result);
                    Log::info($get_sms_status);
                }

            } catch (\Exception $ex) {
                if($this->message_log){
                    $this->message_log->update(['status'=>'failed','response_code'=>$ex->getTelnyxCode()]);
                }
                if ($this->queue){
                    $this->queue->update(['status'=>'failed','response_code'=>$ex->getTelnyxCode()]);
                }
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
