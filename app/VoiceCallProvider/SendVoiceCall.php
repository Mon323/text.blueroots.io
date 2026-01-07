<?php

namespace App\VoiceCallProvider;

class SendVoiceCall
{
    public $provider;

    public function __construct(SendVoiceCallInterface $provider)
    {
        $this->provider=$provider;
    }

    public function trigger(){
        $this->provider->process();
        return $this;
    }

}
