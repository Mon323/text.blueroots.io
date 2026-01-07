<?php

namespace App\Listeners;

use App\Events\DeleteSmsData;
use App\Models\Expense;
use App\Models\Message;
use App\Models\MessageLog;
use App\Models\SmsQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class ProcessDeleteData implements ShouldQueue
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
     * @param  \App\Events\DeleteSmsData  $event
     * @return void
     */
    public function handle(DeleteSmsData $event)
    {
        try{
            $id=$event->id;
            SmsQueue::whereIn('message_id', $id)->delete();
            MessageLog::whereIn('message_id', $id)->forceDelete();
            Expense::whereIn('message_log_id', $id)->delete();
            Message::whereIn('id', $id)->forceDelete();
        }catch(\Exception $ex){
            \Log::info($ex->getMessage());
        }
    }
}
