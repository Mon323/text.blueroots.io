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
                            {--tries=3 : Number of attempts before failing}
                            {--lock-ttl=180 : Seconds to lock a customer queue}';

    protected $description = 'Process queues with fair round-robin scheduling across customers';

    private bool $shouldQuit = false;

    public function handle(): int
    {
        $jobsPerCustomer = (int) $this->option('jobs-per-customer');
        $sleep = (int) $this->option('sleep');
        $maxMemory = (int) $this->option('max-memory');
        $timeout = (int) $this->option('timeout');
        $tries = (int) $this->option('tries');
        $lockTtl = (int) $this->option('lock-ttl');

        $this->info('Starting Fair Queue Worker');
        $this->info("  Jobs per customer per cycle: {$jobsPerCustomer}");
        $this->info("  Max memory: {$maxMemory}MB");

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

            // Only consider queues that currently have runnable jobs. This also lets us detect
            // when there's effectively "only one active customer" so we can allow full parallelism
            // across all fair workers for that single queue.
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

            $allowParallelSingleQueue = count($runnableQueues) <= 1;

            shuffle($runnableQueues);
            $this->line("[Cycle {$cycleCount}] Processing " . count($runnableQueues) . " runnable customer queues");

            foreach ($runnableQueues as $queue) {
                if ($this->shouldQuit) {
                    break;
                }

                // When only one queue is runnable, allow all fair-worker containers to help drain it.
                // This preserves fairness when multiple customers are active, but prevents a single
                // big campaign from being artificially throttled by the per-queue lock.
                $lockKey = null;
                $lockValue = null;
                if (!$allowParallelSingleQueue) {
                    $lockKey = "fair_queue_lock:{$queue}";
                    $lockValue = gethostname() . ':' . getmypid();
                    $locked = Redis::set($lockKey, $lockValue, 'NX', 'EX', $lockTtl);
                    if (!$locked) {
                        continue;
                    }
                }

                $processed = $this->processQueueJobs($queue, $jobsPerCustomer, $timeout, $tries);
                $processedThisCycle += $processed;

                if ($processed > 0) {
                    $this->info("  [{$queue}] Processed {$processed} jobs");
                }

                Redis::hset(CustomerQueueRouter::LAST_ACTIVITY_KEY, $queue, now()->timestamp);
                if ($lockKey && $lockValue) {
                    $this->releaseLock($lockKey, $lockValue);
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

    private function releaseLock(string $lockKey, string $lockValue): void
    {
        $current = Redis::get($lockKey);
        if ($current === $lockValue) {
            Redis::del($lockKey);
        }
    }

    private function memoryExceeded(int $maxMemoryMb): bool
    {
        $usageMb = memory_get_usage(true) / 1024 / 1024;
        return $usageMb >= $maxMemoryMb;
    }
}
