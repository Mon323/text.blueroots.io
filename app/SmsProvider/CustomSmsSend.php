<?php

namespace App\SmsProvider;

use App\Models\Customer;
use App\Models\DynamicGateway;
use App\Models\Message;
use App\Models\MessageLog;
use Illuminate\Support\Facades\Log;

class CustomSmsSend {

    private $send_fail=[];

    private $message;

    private $sms_type;

    public function __construct()
    {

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

        \App\Jobs\SendSms::dispatch(
            $this->message,$this->sms_type
        );
        // ->onQueue("".random_int(1,4))
        return $this;
    }

    public function getSendFail(){
        return $this->send_fail;
    }

    private function setSendFail($sendFailArray){
        $this->send_fail[]=$sendFailArray;
    }


}
