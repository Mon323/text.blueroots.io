<?php

namespace App\WhatsAppProvider;

use App\Models\MessageLog;
use Illuminate\Support\Facades\Log;

class Twilio implements SendMessageInterface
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

    public function setMessage($message){
        $this->message=$message;
        return $this;
    }

    public function process()
    {
        $sid = $this->credentials->tw_sid;
        $token = $this->credentials->tw_token;
        $twilio = new \Twilio\Rest\Client($sid, $token);
        foreach ($this->to_numbers as $to) {
            $toNumber = '+'.str_replace('+','',$to);
            try {
                $this->message_log = MessageLog::create([
                    'to' => $to,
                    'from' => $this->from_number,
                    'body' => $this->body,
                    'message_id' => $this->message->id,
                    'customer_id' => $this->message->customer_id,
                    'type' => 'sent',
                ]);
                $newMessageFiles = $this->mms_files;
                if ($newMessageFiles) {
                    array_walk($newMessageFiles, function (&$value, $index) {
                        $value = asset('uploads/' . $value);
                    });
                    $message = $twilio->messages
                        ->create("whatsapp:$toNumber", // to
                            [
                                "from" => "whatsapp:$this->from_number",
                                "mediaUrl" => $newMessageFiles,
                                "body" => "$this->body"
                            ]
                        );
                } else {
                    $message = $twilio->messages
                        ->create("whatsapp:$toNumber", // to
                            [
                                "from" => "whatsapp:$this->from_number",
                                "body" => "$this->body"
                            ]
                        );
                }

            } catch (\Exception $ex) {
                if ($this->message_log) {
                    $this->message_log->update(['status' => 'failed']);
                }
                Log::error($ex);
                $this->setSendFail([
                    'message_id' => $this->message->id,
                    'from_number' => $this->from_number,
                    'to_number' => $to,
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
