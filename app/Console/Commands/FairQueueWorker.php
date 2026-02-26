<?php

namespace App\Console\Commands;

use App\Services\CustomerQueueRouter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Redis;

class FairQueueWorker extends Command
{
    protected $signature = 'queue:fair-work
                            {--jobs-per-customer=10 : Max jobs to process per customer per cycle}
                            {--sleep=1 : Seconds to sleep when no work}
                            {--max-memory=1024 : Max memory in MB before restart}
                            {--timeout=60 : Job timeout in seconds}
                            {--tries=3 : Number of attempts before failing}';

    protected $description = 'Process queues with fair round-robin scheduling across customers';

    private bool $shouldQuit = false;

    public function handle(): int
    {
        $jobsPerCustomer = (int) $this->option('jobs-per-customer');
        $sleep = (int) $this->option('sleep');
        $maxMemory = (int) $this->option('max-memory');
        $timeout = (int) $this->option('timeout');
        $tries = (int) $this->option('tries');

        $this->info('Starting Fair Queue Worker');
        $this->info("  Jobs per customer per cycle: {$jobsPerCustomer}");
        $this->info("  Max memory: {$maxMemory}MB");
        $this->info("  Dynamic worker allocation: 30 workers divided by active queues");

        if (function_exists('pcntl_async_signals')) {
            pcntl_async_signals(true);
            pcntl_signal(SIGTERM, fn () => $this->shouldQuit = true);
            pcntl_signal(SIGINT, fn () => $this->shouldQuit = true);
        }

        $cycleCount = 0;

        while (!$this->shouldQuit) {
            $cycleCount++;
            $processedThisCycle = 0;

            $queues = CustomerQueueRouter::getActiveQueues();

            if (empty($queues)) {
                $this->line("[Cycle {$cycleCount}] No active queues, sleeping...");
                sleep($sleep);
                continue;
            }

            // Only consider queues that currently have runnable jobs
            $runnableQueues = [];
            foreach ($queues as $queue) {
                if (CustomerQueueRouter::hasRunnableJobs($queue)) {
                    $runnableQueues[] = $queue;
                }
            }

            if (empty($runnableQueues)) {
                sleep($sleep);
                continue;
            }

            shuffle($runnableQueues);
            $numQueues = count($runnableQueues);
            $this->line("[Cycle {$cycleCount}] Processing {$numQueues} runnable customer queues");

            // Calculate fair worker limit per queue based on active queues
            // If 1 queue: all 30 workers can work on it
            // If 2 queues: 15 each, if 3 queues: 10 each, etc.
            $totalWorkers = 30;
            $fairLimitPerQueue = $numQueues > 0 ? (int) ceil($totalWorkers / $numQueues) : $totalWorkers;

            foreach ($runnableQueues as $queue) {
                if ($this->shouldQuit) {
                    break;
                }

                // Use a counter-based slot system instead of exclusive lock
                // This allows multiple workers per queue (up to effectiveLimit)
                $slotKey = "fair_queue_slots:{$queue}";
                $currentWorkers = (int) Redis::get($slotKey);
                
                if ($currentWorkers >= $fairLimitPerQueue) {
                    // This queue has enough workers, skip to next queue
                    continue;
                }
                
                // Increment worker count for this queue
                Redis::incr($slotKey);
                Redis::expire($slotKey, 120); // Auto-expire in 2 minutes as safety

                try {
                    $processed = $this->processQueueJobs($queue, $jobsPerCustomer, $timeout, $tries);
                    $processedThisCycle += $processed;

                    if ($processed > 0) {
                        $this->info("  [{$queue}] Processed {$processed} jobs");
                        // Only refresh last_activity when jobs were actually processed
                        // Otherwise stale queues never get cleaned up
                        Redis::hset(CustomerQueueRouter::LAST_ACTIVITY_KEY, $queue, now()->timestamp);
                    }
                } finally {
                    // Decrement worker count when done
                    Redis::decr($slotKey);
                }

                if ($this->memoryExceeded($maxMemory)) {
                    $this->warn('Memory limit exceeded, restarting...');
                    return 0;
                }
            }

            if ($processedThisCycle === 0) {
                sleep($sleep);
            }

            if ($cycleCount % 50 === 0) {
                CustomerQueueRouter::cleanupInactiveQueues(30);
            }
        }

        return 0;
    }

    private function processQueueJobs(string $queue, int $jobsPerCustomer, int $timeout, int $tries): int
    {
        $before = CustomerQueueRouter::getQueueDepth($queue);

        Artisan::call('queue:work', [
            'connection' => 'redis',
            '--queue' => $queue,
            '--max-jobs' => $jobsPerCustomer,
            '--stop-when-empty' => true,
            '--sleep' => 0,
            '--tries' => $tries,
            '--timeout' => $timeout,
        ]);

        $after = CustomerQueueRouter::getQueueDepth($queue);

        $beforeRunnable = ($before['ready'] ?? 0) + ($before['delayed_due'] ?? 0);
        $afterRunnable = ($after['ready'] ?? 0) + ($after['delayed_due'] ?? 0);

        $processed = $beforeRunnable - $afterRunnable;
        return $processed > 0 ? $processed : 0;
    }

    private function memoryExceeded(int $maxMemoryMb): bool
    {
        $usageMb = memory_get_usage(true) / 1024 / 1024;
        return $usageMb >= $maxMemoryMb;
    }
}
