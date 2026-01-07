<?php

namespace App\SmsProvider;

use App\Models\MessageLog;
use Illuminate\Support\Facades\Log;

class HablameV2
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
            if (!isset($this->credentials->hablameV2_status) || $this->credentials->hablameV2_status !='active'){
                throw new \Exception('This provider is not active. Please contact with the administrator');
            }
            if (!$this->credentials->hablameV2_url) {
                throw new \Exception('Please Set HablameV2 URL First');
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

            $parameters = [
                'account'           => $this->credentials->hablameV2_server_cl,
                'apiKey'            => $this->credentials->hablameV2_api_key,
                'token'             => $this->credentials->hablameV2_api_token,
                'toNumber'          => $number,
                'sms'               => $this->body,
                'isPriority'        => 1,
                'flash'             => 0,
                'request_dlvr_rcpt' => 0,
            ];
            $parameters['sc'] = $this->from_number;
            $sending_url = $this->credentials->hablameV2_url;
            $client = new \GuzzleHttp\Client(['verify' => false]);
            $response = $client->post($sending_url, [
                'form_params' => $parameters,
            ]);

            $responseString = $response->getBody()->getContents();
            Log::info($responseString);

        } catch (\Exception $ex) {
            Log::error($ex);
            if($this->message_log){
                $this->message_log->update(['status'=>'failed']);
            }
            if ($this->queue){
                $this->queue->update(['status'=>'failed']);
            }
            if ($type && $type=='sent') {
                $this->setSendFail([
                    'message_id' => $this->message->id,
                    'from_number' => $this->from_number,
                    'to_number' => $number,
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
