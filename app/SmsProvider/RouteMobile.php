<?php

namespace App\SmsProvider;

use App\Models\MessageLog;
use Illuminate\Support\Facades\Log;

class RouteMobile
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
        try {
            if (!isset($this->credentials->route_mobile_status) || $this->credentials->route_mobile_status !='active'){
                throw new \Exception('This provider is not active. Please contact with the administrator');
            }
            if (!$this->credentials->route_mobile_url){
                throw new \Exception('Please Set Route Mobile URL First');
            }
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
            $to = urlencode(implode(',', $this->to_numbers));
            $messageLog=$this->message_log;


            $url=$this->credentials->route_mobile_url."?username=".$this->credentials->route_mobile_username."&password=".$this->credentials->route_mobile_password."&type=0&dlr=1&destination=".$to."&source=".$this->from_number."&message=".$this->body;
            $client=new \GuzzleHttp\Client(['verify' => false ]);
            $response=$client->get($url);
           $responseString=$response->getBody()->getContents();
           $responseArray=explode('|',$responseString);
            if($this->message_log){
                $messageLog->updated_at=now()->addSeconds(2);
                $messageLog->save();
            }

           if(isset($responseArray[0]) && $responseArray[0]!=1701){
               if($this->message_log){
                   $messageLog->status='failed';
                   $messageLog->save();

               }
               throw new \Exception($responseArray[0]);
           }
        } catch (\Exception $ex) {
            Log::error($ex);
            if($this->message_log){
                $this->message_log->update(['status'=>'failed','response_code'=>$ex->getMessage()]);
            }
            if ($this->queue){
                $this->queue->update(['status'=>'failed','response_code'=>$ex->getMessage()]);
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

    public function getSendFail(){
        return $this->send_fail;
    }

    private function setSendFail($sendFailArray){
        $this->send_fail[]=$sendFailArray;
    }
}
