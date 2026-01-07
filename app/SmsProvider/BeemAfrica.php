<?php

namespace App\SmsProvider;

use App\Models\Expense;
use App\Models\MessageLog;
use App\Models\SmsQueue;
use Illuminate\Support\Facades\Log;
use Vonage\Client\Credentials\Basic;

class BeemAfrica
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
        if (!isset($this->credentials->beemAfrica_status) || $this->credentials->beemAfrica_status !='active'){
            throw new \Exception('This provider is not active. Please contact with the administrator');
        }
        if (!$this->credentials->beemAfrica_url) {
            throw new \Exception('Please Set BroadcastMobile URL First');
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
                    'source_addr'   => $this->from_number,
                    'encoding'      => 0,
                    'schedule_time' => '',
                    'message'       => $this->body,
                    'recipients'    => [['recipient_id' => rand(1000, 99999), 'dest_addr' => $to]],
                ];

                $client = new \GuzzleHttp\Client(['base_uri' => $this->credentials->beemAfrica_url]);
                $guzzleResponse = $client->request('POST', 'auth/keys', [
                    'data'=>$parameters,
                    'headers' => [
                        'Authorization:Basic '.base64_encode("$this->credentials->beemAfrica_api_key:$this->credentials->beemAfrica_secret_key"),
                        'Content-Type' => 'application/json',
                    ]
                ]);
                $response =$guzzleResponse->getBody()->getContents();

                Log::info($response);

            } catch (\Exception $ex) {
                if($this->message_log){
                    $this->message_log->update(['status'=>'failed']);
                }
                if ($this->queue){
                    $this->queue->update(['status'=>'failed']);
                }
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

    public function getSendFail(){
        return $this->send_fail;
    }

    private function setSendFail($sendFailArray){
        $this->send_fail[]=$sendFailArray;
    }
}
