<?php

namespace App\Providers;

use App\Events\ProcessSendFailEvent;
use App\Events\ProcessSendSuccessEvent;
use App\Events\SendMail;
use App\Events\SmsProcessed;
use App\Listeners\ProcessSendFailListener;
use App\Listeners\ProcessSendSuccessListener;
use App\Listeners\SendMailListener;
use App\Listeners\SendSmsListener;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event listener mappings for the application.
     *
     * @var array
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
        SendMail::class=>[
            SendMailListener::class
        ],
        SmsProcessed::class=>[
            SendSmsListener::class
        ],
        ProcessSendFailEvent::class=>[
            ProcessSendFailListener::class
        ],
        ProcessSendSuccessEvent::class=>[
            ProcessSendSuccessListener::class
        ]
    ];

    /**
     * Register any events for your application.
     *
     * @return void
     */
    public function boot()
    {
        parent::boot();

        //
    }
}
