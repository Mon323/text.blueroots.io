<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SmsProcessed
{
    use Dispatchable, InteractsWithSockets, SerializesModels;
        public $customer_id;
        public $from;
        public $to;
        public $body;
        public $message_id;
        public $dynamic_gateway_id;
        public $sms_type;
        public $from_type;
        public $message_files;
        public $message;

    public function __construct($message,$sms_type)
    {
        $this->customer_id=$message->customer_id;
        $this->from=$message->from;
        $this->to=$message->to;
        $this->body=$message->body;
        $this->message_id=$message->id;
        $this->dynamic_gateway_id=$message->dynamic_gateway_id;
        $this->sms_type=$sms_type;
        $this->from_type=$message->from_type;
        $this->message_files=$message->message_files?json_decode($message->message_files):[];
        $this->message=$message;

    }


    public function broadcastOn()
    {
        return new PrivateChannel('channel-name');
    }
}
