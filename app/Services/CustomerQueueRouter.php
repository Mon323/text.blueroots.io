<?php

namespace App\Services;

use Illuminate\Support\Facades\Redis;

class CustomerQueueRouter
{
    public const REGISTRY_KEY = 'active_customer_queues';
    public const LAST_ACTIVITY_KEY = 'queue_last_activity';

    public static function getQueue(int $customerId, string $type = 'sms'): string
    {
        $prefix = $type === 'mms' ? 'mms' : 'sms';
        return "{$prefix}:{$customerId}";
    }

    public static function inferQueueType($messageFiles): string
    {
        if (is_string($messageFiles)) {
            $decoded = json_decode($messageFiles, true);
            $files = is_array($decoded) ? $decoded : [];
        } elseif (is_array($messageFiles)) {
            $files = $messageFiles;
        } else {
            $files = [];
        }

        return empty($files) ? 'sms' : 'mms';
    }

    public static function registerQueue(int $customerId, string $type = 'sms'): void
    {
        $queueName = self::getQueue($customerId, $type);
        Redis::sadd(self::REGISTRY_KEY, $queueName);
        Redis::hset(self::LAST_ACTIVITY_KEY, $queueName, now()->timestamp);
    }

    public static function getActiveQueues(): array
    {
        return Redis::smembers(self::REGISTRY_KEY) ?? [];
    }

    public static function getQueueKeys(string $queue): array
    {
        return [
            'ready' => "queues:{$queue}",
            'delayed' => "queues:{$queue}:delayed",
            'reserved' => "queues:{$queue}:reserved",
        ];
    }

    public static function getQueueDepth(string $queue): array
    {
        $keys = self::getQueueKeys($queue);
        $now = now()->timestamp;

        $ready = (int) (Redis::llen($keys['ready']) ?? 0);
        $delayed = (int) (Redis::zcard($keys['delayed']) ?? 0);
        $reserved = (int) (Redis::zcard($keys['reserved']) ?? 0);
        $delayedDue = (int) (Redis::zcount($keys['delayed'], '-inf', $now) ?? 0);

        return [
            'ready' => $ready,
            'delayed' => $delayed,
            'reserved' => $reserved,
            'delayed_due' => $delayedDue,
            'total' => $ready + $delayed + $reserved,
        ];
    }

    public static function hasRunnableJobs(string $queue): bool
    {
        $depth = self::getQueueDepth($queue);
        return ($depth['ready'] ?? 0) > 0 || ($depth['delayed_due'] ?? 0) > 0;
    }

    public static function cleanupInactiveQueues(int $minutesInactive = 30): int
    {
        $removed = 0;
        $threshold = now()->subMinutes($minutesInactive)->timestamp;

        foreach (self::getActiveQueues() as $queue) {
            $depth = self::getQueueDepth($queue);

            // Remove queues that have zero jobs (regardless of activity time)
            // OR queues that have been inactive beyond the threshold
            if (($depth['total'] ?? 0) === 0) {
                $lastActivity = Redis::hget(self::LAST_ACTIVITY_KEY, $queue);
                if (!$lastActivity || $lastActivity < $threshold) {
                    Redis::srem(self::REGISTRY_KEY, $queue);
                    Redis::hdel(self::LAST_ACTIVITY_KEY, $queue);
                    $removed++;
                }
            }
        }

        return $removed;
    }

    public static function getQueueStats(): array
    {
        $stats = [];

        foreach (self::getActiveQueues() as $queue) {
            $depth = self::getQueueDepth($queue);
            $lastActivity = Redis::hget(self::LAST_ACTIVITY_KEY, $queue);
            $parts = explode(':', $queue, 2);
            $customerId = $parts[1] ?? null;

            $stats[$queue] = [
                'customer_id' => $customerId,
                'queue_name' => $queue,
                'pending_jobs' => $depth['total'] ?? 0,
                'ready_jobs' => $depth['ready'] ?? 0,
                'delayed_jobs' => $depth['delayed'] ?? 0,
                'reserved_jobs' => $depth['reserved'] ?? 0,
                'last_activity' => $lastActivity ? date('Y-m-d H:i:s', (int) $lastActivity) : null,
            ];
        }

        return $stats;
    }
}
