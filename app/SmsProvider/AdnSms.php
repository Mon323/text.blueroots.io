<?php

namespace App\SmsProvider;

use App\Models\MessageLog;
use Illuminate\Support\Facades\Log;

class AdnSms
{

    private $credentials;
    private $to_numbers;
    private $body;
    private $from_number;
    private $mms_files;
    private $message;
    private $send_fail = [];

    public function __construct($credentials)
    {
        $this->credentials = $credentials;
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

    public function setFiles($files)
    {
        $this->mms_files = $files;
        return $this;
    }

    public function setMessage($message)
    {
        $this->message = $message;
        return $this;
    }

    public function setQueue($queue)
    {
        $this->queue = $queue;
        return $this;
    }

    public function setType($response)
    {
        $this->sms_type = $response;
        return $this;
    }


    public function send()
    {

            if (!isset($this->credentials->adn_sms_status) || $this->credentials->adn_sms_status != 'active') {
                throw new \Exception('This provider is not active. Please contact with the administrator');
            }

            if (!isset($this->credentials->adn_sms_api_key) || !isset($this->credentials->adn_sms_api_secret) || !isset($this->credentials->adn_sms_url)) {
                throw new \Exception('This provider is not configure. Please contact with the administrator');
            }


            foreach ($this->to_numbers as $number) {
                try {
                    if ($this->sms_type && $this->sms_type == 'inbox') {
                        $type = 'inbox';
                    } else {
                        $type = 'sent';
                    }
                    if ($this->queue) {
                        $this->message_log = MessageLog::updateOrCreate([
                            'to' => $number,
                            'from' => $this->from_number,
                            'body' => $this->body,
                            'message_id' => $this->message->id,
                            'customer_id' => $this->message->customer_id,
                            'type' => 'sent',
                        ], ['status' => 'succeed', 'queue_id' => $this->queue->id]);
                    } else {
                        $this->message_log = MessageLog::create([
                            'to' => $number,
                            'from' => $this->from_number,
                            'body' => $this->body,
                            'message_id' => $this->message->id,
                            'customer_id' => $this->message->customer_id,
                            'type' => $type,
                            'status' => 'succeed'
                        ]);
                    }

                    $formData = [
                        'api_key' => $this->credentials->adn_sms_api_key,
                        'api_secret' => $this->credentials->adn_sms_api_secret,
                        'request_type' => 'SINGLE_SMS',
                        'message_type' => $this->credentials->adn_sms_message_type,
                        'mobile' => $number,
                        'message_body' => $this->body,
                    ];

                    $url = $this->credentials->adn_sms_url . '/api/v1/secure/send-sms';
                    $client = new \GuzzleHttp\Client(['verify' => false]);
                    $response = $client->post($url, [
                        'form_params' => $formData
                    ]);
                    $responseString = $response->getBody()->getContents();
                    $responseString = isset($responseString)?json_decode($responseString):'';

                    if (isset($responseString->sms_uid) || isset($responseString->api_response_message) && $responseString->api_response_message == 'SUCCESS') {
                        $messageLog = $this->message_log;
                        if ($this->message_log) {
                            $messageLog->updated_at = now()->addSeconds(2);
                            $messageLog->save();
                        }
                    }
                }catch(\Exception $ex){
                    if ($this->message_log) {
                        $this->message_log->update(['status' => 'failed', 'response_code' => $ex->getMessage()]);
                    }
                    if ($this->queue) {
                        $this->queue->update(['status' => 'failed', 'response_code' => $ex->getMessage()]);
                    }
                    if ($type && $type == 'sent') {
                        $this->setSendFail([
                            'message_id' => $this->message->id,
                            'from_number' => $this->from_number,
                            'to_number' => $number,
                            'created_at' => now(),
                            'updated_at' => now(),
                            'reason' => $ex->getMessage(),
                        ]);
                    }
                }

            }
    }

    public function getSendFail()
    {
        return $this->send_fail;
    }

    private function setSendFail($sendFailArray)
    {
        $this->send_fail[] = $sendFailArray;
    }
}
