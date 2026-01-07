<?php
namespace App\WhatsAppProvider;

class Credentials{

    public $provider;

    public function get_credentials(){
        $credentials = json_decode(get_settings($this->provider));
        return $credentials;

    }
}
