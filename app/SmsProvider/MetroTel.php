<?php

namespace App\SmsProvider;

use App\Models\MessageLog;
use Illuminate\Support\Facades\Log;

class MetroTel {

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

       try{

           if (!isset($this->credentials->metro_tel_status) || $this->credentials->metro_tel_status !='active'){
               throw new \Exception('This provider is not active. Please contact with the administrator');
           }

           if (!isset($this->credentials->metro_tel_api_key) || !isset($this->credentials->metro_tel_url) || !isset($this->credentials->metro_tel_type)){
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
                   'api_key'=>$this->credentials->metro_tel_api_key,
                   'type'=>$this->textType(),
                   'contacts'=>$item,
                   'msg'=>$text,
                   'senderid'=>$this->from_number,
               );

               $sending_url = $this->credentials->metro_tel_url;
               $client = new \GuzzleHttp\Client(['verify' => false]);
               $response = $client->post($sending_url, [
                   'form_params' => $parameters,
               ]);
               $responseString = $response->getBody()->getContents();
               $responseString = json_decode($responseString);

           }
       }catch(\Exception $ex){
           Log::info($ex->getMessage());
       }

    }

    function textType(){
        $characters=mb_strlen($this->body, "UTF-8");
        $textType='';
        if (strlen($this->body) != strlen(utf8_decode($this->body))) {
            $textType='unicode';
        }else {
            $textType='text';
        }
        return $textType;
    }

    public function getSendFail(){
        return $this->send_fail;
    }

    private function setSendFail($sendFailArray){
        $this->send_fail[]=$sendFailArray;
    }


}
