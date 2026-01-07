<?php

namespace App\WhatsAppProvider;

class SendMessageProcess extends Credentials
{
    public $provider;
    public $to;
    public $from;
    public $message_files;
    public $body;
    public $message;


    public function __construct()
    {

    }
    public function setMessage($message)
    {
        $this->message = $message;
        return $this;
    }

    public function setProvider($provider)
    {
        $this->provider = $provider;
        return $this;
    }

    public function setTo($to)
    {
        $this->to = $to;
        return $this;
    }
    public function setFrom($from){
        $this->from=$from;
        return $this;
    }

    public function getBody(){
        return $this->message->body;
    }

    public function getFiles()
    {
        return $this->message->message_files;
    }

    public function process()
    {
        $credentials = $this->get_credentials();
        if ($this->provider == 'whatsapp_twilio') {
            $provider = new Twilio($credentials);
            $provider->setTo($this->to);
            $provider->setFrom($this->from);
            $provider->setFiles($this->getFiles());
            $provider->setBody($this->getBody());
            $provider->setMessage($this->message);
            $this->failed_message = $provider->getSendFail();
        }else if ($this->provider == 'whatsapp_textlocal') {
            $provider = new Textlocal($credentials);
            $provider->setTo($this->to);
            $provider->setFrom($this->from);
            $provider->setFiles($this->getFiles());
            $provider->setBody($this->getBody());
            $provider->setMessage($this->message);
            $this->failed_message = $provider->getSendFail();
        }else if ($this->provider == 'whatsapp_soniyal') {
            $provider = new Soniyal($credentials);
            $provider->setTo($this->to);
            $provider->setFrom($this->from);
            $provider->setFiles($this->getFiles());
            $provider->setBody($this->getBody());
            $provider->setMessage($this->message);
            $this->failed_message = $provider->getSendFail();
        }

        $sendMail = new SendMessage($provider);
        $sendMail->trigger();

        return $this;

    }

    public function get_failed_message()
    {
        return $this->failed_message;

    }
}
