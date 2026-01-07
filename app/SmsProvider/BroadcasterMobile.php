<?php

namespace App\SmsProvider;

use App\Models\Expense;
use App\Models\MessageLog;
use App\Models\SmsQueue;
use Illuminate\Support\Facades\Log;
use Vonage\Client\Credentials\Basic;

class BroadcasterMobile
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
        if (!isset($this->credentials->broadcaster_mobile_status) || $this->credentials->broadcaster_mobile_status !='active'){
            throw new \Exception('This provider is not active. Please contact with the administrator');
        }
        if (!$this->credentials->broadcaster_mobile_url) {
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
                    'apiKey'  => (int) $this->credentials->broadcaster_mobile_api_key,
                    'country' => $this->credentials->broadcaster_mobile_api_keycountry,
                    'dial'    => (int) $this->from_number,
                    'tag'     => $this->credentials->broadcaster_mobile_tag,
                    'message' => $this->body,
                    'msisdns' => [$to],
                ];
                $parameters  = http_build_query($parameters);
                $gateway_url = $this->credentials->teletopia_url.'?'.$parameters;

                $client = new \GuzzleHttp\Client(['base_uri' => $this->credentials->broadcaster_mobile_url]);

                $guzzleResponse = $client->request('POST', 'auth/keys', [
                    'data'=>$parameters,
                    'headers' => [
                        'Content-Type' => 'application/json',
                        'Authorization'       => $this->credentials->broadcaster_mobile_api_token,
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
