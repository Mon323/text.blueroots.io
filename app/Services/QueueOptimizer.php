<?php

namespace App\Services;

use App\Jobs\BatchSendSms;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use App\Services\CustomerQueueRouter;

class QueueOptimizer
{
    protected $batchSize;
    protected $maxBatchesPerRun;
    
    public function __construct($batchSize = 100, $maxBatchesPerRun = 10)
    {
        $this->batchSize = $batchSize;
        $this->maxBatchesPerRun = $maxBatchesPerRun;
    }

    /**
     * Process pending messages in optimized batches
     */
    public function processPendingMessages()
    {
        Log::info('QueueOptimizer: Starting batch processing');
        
        try {
            // Get pending messages grouped by type and gateway
            $pendingGroups = $this->getPendingMessageGroups();
            
            $totalBatches = 0;
            $totalMessages = 0;
            
            foreach ($pendingGroups as $group) {
                if ($totalBatches >= $this->maxBatchesPerRun) {
                    Log::info('QueueOptimizer: Reached max batches per run, stopping');
                    break;
                }
                
                $batches = $this->createBatches($group['messages'], $group);
                
                foreach ($batches as $batch) {
                    $queueType = $group['message_type'] === 'mms' ? 'mms' : 'sms';
                    CustomerQueueRouter::registerQueue($group['customer_id'], $queueType);
                    BatchSendSms::dispatch(
                        $batch,
                        $group['gateway_id'],
                        $group['message_type'],
                        $this->batchSize
                    )->onQueue(CustomerQueueRouter::getQueue($group['customer_id'], $queueType));
                    
                    $totalBatches++;
                    $totalMessages += count($batch);
                    
                    if ($totalBatches >= $this->maxBatchesPerRun) {
                        break;
                    }
                }
            }
            
            Log::info("QueueOptimizer: Dispatched $totalBatches batches with $totalMessages messages");
            
            // Update cache with processing stats
            $this->updateProcessingStats($totalBatches, $totalMessages);
            
            return [
                'batches_dispatched' => $totalBatches,
                'messages_processed' => $totalMessages
            ];
            
        } catch (\Exception $e) {
            Log::error('QueueOptimizer: Failed to process pending messages: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get pending messages grouped by gateway and message type
     */
    protected function getPendingMessageGroups()
    {
            $query = DB::table('sms_queues')
            ->where('status', 'pending')
            ->where(function ($query) {
                $query->whereNull('schedule_datetime')
                      ->orWhere('schedule_datetime', '<=', now());
            })
            ->select(
                'customer_id',
                'dynamic_gateway_id as gateway_id',
                'message_files',
                DB::raw('GROUP_CONCAT(id) as message_ids'),
                DB::raw('COUNT(*) as message_count')
            )
            ->groupBy('customer_id', 'dynamic_gateway_id', 'message_files')
            ->orderBy('message_count', 'desc')
            ->get();

        $groups = [];
        
        foreach ($query as $row) {
            $messageType = $row->message_files ? 'mms' : 'sms';
            $messageIds = explode(',', $row->message_ids);
            
            $groups[] = [
                'customer_id' => $row->customer_id,
                'gateway_id' => $row->gateway_id,
                'message_type' => $messageType,
                'message_count' => $row->message_count,
                'messages' => $messageIds
            ];
        }
        
        return $groups;
    }

    /**
     * Create optimized batches from message groups
     */
    protected function createBatches($messageIds, $group)
    {
        // Adjust batch size based on message type and gateway load
        $adjustedBatchSize = $this->calculateOptimalBatchSize($group);
        
        return array_chunk($messageIds, $adjustedBatchSize);
    }

    /**
     * Calculate optimal batch size based on various factors
     */
    protected function calculateOptimalBatchSize($group)
    {
        $baseBatchSize = $this->batchSize;
        
        // Reduce batch size for MMS (more resource intensive)
        if ($group['message_type'] === 'mms') {
            $baseBatchSize = max(25, intval($baseBatchSize * 0.5));
        }
        
        // Check gateway load and adjust
        $gatewayLoad = $this->getGatewayLoad($group['gateway_id']);
        
        if ($gatewayLoad > 0.8) {
            $baseBatchSize = max(25, intval($baseBatchSize * 0.7));
        } elseif ($gatewayLoad < 0.3) {
            $baseBatchSize = intval($baseBatchSize * 1.2);
        }
        
        // Check Redis queue depth
        $queueDepth = $this->getQueueDepth();
        
        if ($queueDepth > 1000) {
            $baseBatchSize = min(150, intval($baseBatchSize * 1.3));
        }
        
        return min(200, max(25, $baseBatchSize));
    }

    /**
     * Get current load for a specific gateway
     */
    protected function getGatewayLoad($gatewayId)
    {
        $cacheKey = "gateway_load:{$gatewayId}";
        
        return Cache::remember($cacheKey, 300, function () use ($gatewayId) {
            // Get pending messages for this gateway
            $pending = DB::table('sms_queues')
                ->where('dynamic_gateway_id', $gatewayId)
                ->where('status', 'pending')
                ->count();
            
            // Get processing messages for this gateway
            $processing = DB::table('sms_queues')
                ->where('dynamic_gateway_id', $gatewayId)
                ->where('status', 'processing')
                ->count();
            
            $total = $pending + $processing;
            
            // Calculate load as percentage (assuming 1000 messages = 100% load)
            return min(1.0, $total / 1000);
        });
    }

    /**
     * Get current Redis queue depth
     */
    protected function getQueueDepth()
    {
        try {
            $redis = Redis::connection();
            
            $smsDepth = $redis->llen('queues:sms');
            $mmsDepth = $redis->llen('queues:mms');
            $defaultDepth = $redis->llen('queues:default');
            
            return $smsDepth + $mmsDepth + $defaultDepth;
            
        } catch (\Exception $e) {
            Log::warning('QueueOptimizer: Failed to get queue depth: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Update processing statistics in cache
     */
    protected function updateProcessingStats($batches, $messages)
    {
        $cacheKey = 'queue_optimizer_stats:' . date('Y-m-d-H');
        
        $stats = Cache::get($cacheKey, [
            'batches_dispatched' => 0,
            'messages_processed' => 0,
            'runs' => 0,
            'last_run' => null
        ]);
        
        $stats['batches_dispatched'] += $batches;
        $stats['messages_processed'] += $messages;
        $stats['runs']++;
        $stats['last_run'] = now()->toDateTimeString();
        
        Cache::put($cacheKey, $stats, now()->addHours(25));
    }

    /**
     * Clean up old queue entries and optimize database
     */
    public function cleanupQueues()
    {
        Log::info('QueueOptimizer: Starting queue cleanup');
        
        try {
            // Clean up completed messages older than 7 days
            $deletedCompleted = DB::table('sms_queues')
                ->where('status', 'completed')
                ->where('delivered_at', '<', now()->subDays(7))
                ->delete();

            // Clean up failed messages older than 30 days
            $deletedFailed = DB::table('sms_queues')
                ->where('status', 'failed')
                ->where('created_at', '<', now()->subDays(30))
                ->delete();

            // Clean up stuck 'processing' messages (older than 1 hour)
            $resetProcessing = DB::table('sms_queues')
                ->where('status', 'processing')
                ->where('updated_at', '<', now()->subHour())
                ->update([
                    'status' => 'pending',
                    'updated_at' => now()
                ]);

            Log::info("QueueOptimizer: Cleanup completed", [
                'deleted_completed' => $deletedCompleted,
                'deleted_failed' => $deletedFailed,
                'reset_processing' => $resetProcessing
            ]);

            return [
                'deleted_completed' => $deletedCompleted,
                'deleted_failed' => $deletedFailed,
                'reset_processing' => $resetProcessing
            ];

        } catch (\Exception $e) {
            Log::error('QueueOptimizer: Cleanup failed: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get queue statistics for monitoring
     */
    public function getQueueStats()
    {
        return [
            'pending' => DB::table('sms_queues')->where('status', 'pending')->count(),
            'processing' => DB::table('sms_queues')->where('status', 'processing')->count(),
            'completed' => DB::table('sms_queues')->where('status', 'completed')->whereDate('delivered_at', today())->count(),
            'failed' => DB::table('sms_queues')->where('status', 'failed')->whereDate('created_at', today())->count(),
            'queue_depth' => $this->getQueueDepth(),
            'hourly_stats' => Cache::get('queue_optimizer_stats:' . date('Y-m-d-H'), [])
        ];
    }
}
