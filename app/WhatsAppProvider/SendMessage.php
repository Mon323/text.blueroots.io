<?php

namespace App\WhatsAppProvider;

class SendMessage
{
    public $provider;

    public function __construct(SendMessageInterface $provider)
    {
        $this->provider=$provider;
    }

    public function trigger(){
        $this->provider->process();
        return $this;
    }

}
