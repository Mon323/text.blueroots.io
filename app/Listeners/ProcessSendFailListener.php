<?php

namespace App\Listeners;

use App\Events\ProcessSendFailEvent;
use App\Models\Expense;
use App\Models\Message;
use App\Models\MessageLog;
use App\Models\SmsQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class ProcessSendFailListener implements ShouldQueue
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
     * @param  \App\Events\ProcessSendFailEvent  $event
     * @return void
     */
    public function handle(ProcessSendFailEvent $event)
    {
        try{
            $queues=collect($event->queues);
            
            $groups=$queues->groupBy('customer_id');
            $groupwithcount=$groups->map(function ($group){
                return [
                    'customer_id'=>$group->first()['customer_id'],
                    'sms_count'=>$group->sum('sms_count')
                ];
            });
            
            
            foreach($queues->chunk(50) as $queueChunks){
                $queuesFailed=[];
                foreach($queueChunks as $queue){
                    $queuesFailed[]=[
                        'id'=>$queue->queue_id,
                        'status'=>'failed'
                    ];
                }
                if($queuesFailed){
                    SmsQueue::batchUpdate($queuesFailed,'id');
                }
            }
            
        }catch(\Exception $ex){
            \Log::info($ex->getMessage());
        }
    }
}
