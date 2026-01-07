<?php

namespace App\SmsProvider;

use App\Models\MessageLog;
use Illuminate\Support\Facades\Log;

class ClickSend {

    private $user_name;
    private $password;
    private $to_array;
    private $body;
    private $send_fail=[];

    public function __construct($credentials)
    {
        $this->credentials=$credentials;
    }

    public function setTo($to){
        $this->to_array=$to;
        return $this;
    }

    public function setBody($body){
        $this->body=$body;
        return $this;
    }
    public function setQueue($queue){
        $this->queue=$queue;
        return $this;
    }
    public function setFrom($from)
    {
        $this->from_number = $from;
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

    public function send(){

        if (!isset($this->credentials->click_send_status) || $this->credentials->click_send_status !='active'){
            throw new \Exception('This provider is not active. Please contact with the administrator');
        }

        if (!isset($this->credentials->click_send_password) || !isset($this->credentials->click_send_username)){
            throw new \Exception('This provider is not configured. Please contact with the administrator');
        }

        foreach ($this->to_array as $key=>$item){
            if ($this->sms_type && $this->sms_type=='inbox') {
                $type = 'inbox';
            }else{
                $type = 'sent';
            }
            if($this->queue){
                $this->message_log=MessageLog::updateOrCreate([
                    'to'=>$item,
                    'from'=>$this->from_number,
                    'body'=>$this->body,
                    'message_id'=>$this->message->id,
                    'customer_id'=>$this->message->customer_id,
                    'type'=>'sent',
                ],['status'=>'succeed','queue_id'=>$this->queue->id]);
            }else{
                $this->message_log=MessageLog::create([
                    'to'=>$item,
                    'from'=>$this->from_number,
                    'body'=>$this->body,
                    'message_id'=>$this->message->id,
                    'customer_id'=>$this->message->customer_id,
                    'type'=> $type,
                    'status'=>'succeed'
                ]);
            }


            $text=$this->body;
            $parameters= array(
                        'username'=>$this->credentials->click_send_username,
                        'key'=>$this->credentials->click_send_password,
                        'method'=>'http',
                        'message'=>$this->body,
                        'senderId'=>$item,
                        'to'=>$item,
            );
            $header= [
                "Content-Type"=> "application/x-www-form-urlencoded"
            ];


            $client = new \GuzzleHttp\Client(['verify' => false]);
            $response = $client->post("https://api-mapper.clicksend.com/http/v2/send.php", [
                'form_params' => $parameters,
                'header' => $header,
            ]);
            $responseString = $response->getBody()->getContents();
            $responseString = json_decode($responseString);

        }

    }

    public function getSendFail(){
        return $this->send_fail;
    }

    private function setSendFail($sendFailArray){
        $this->send_fail[]=$sendFailArray;
    }


}
