<?php

namespace App\SmsProvider;

use App\WhatsAppProvider\Textlocal;

class SendSMS extends SMS
{

    public $message;
    private $to_number;
    private $sms_type;


    public function __construct()
    {
    }
    public function setMessage($message)
    {
        $this->message = $message;
        return $this;
    }

    public function setType($type)
    {
        $this->sms_type = $type;
        return $this;
    }



    public function process()
    {
        $custom_sms = new CustomSmsSend();
        $custom_sms->setType($this->sms_type)
            ->setMessage($this->message)
            ->send();
        $this->failed_sms = $custom_sms->getSendFail();

    }

    public function get_failed_sms()
    {
        return $this->failed_sms;

    }
}
