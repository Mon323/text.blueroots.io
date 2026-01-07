<?php
namespace App\VoiceCallProvider;

class Credentials{

    public $provider;

    public function get_credentials(){
        $credentials = json_decode(get_settings($this->provider));
        return $credentials;
    }
}
