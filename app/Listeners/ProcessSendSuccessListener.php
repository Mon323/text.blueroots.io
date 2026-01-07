<?php

namespace App\Listeners;

use App\Events\ProcessSendFailEvent;
use App\Events\ProcessSendSuccessEvent;
use App\Models\Expense;
use App\Models\Message;
use App\Models\MessageLog;
use App\Models\SmsQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Log;

class ProcessSendSuccessListener implements ShouldQueue
{
    use InteractsWithQueue;
    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     *
     * @param  \App\Events\ProcessSendSuccessEvent  $event
     * @return void
     */
    public function handle(ProcessSendSuccessEvent $event)
    {
        try{
            SmsQueue::batchUpdate($event->success_queues,'id');
        }catch(\Exception $ex){
            \Log::info($ex->getMessage());
        }
    }
}
