# Fair Queue Worker Implementation Plan

## Overview

This plan implements per-customer queue isolation with fair round-robin processing, ensuring no single customer can monopolize system resources regardless of campaign size.

### Key Corrections (from review)

- **Remove registry TTL:** A 1-hour TTL on `active_customer_queues` can expire while backlogs still exist, stalling processing.
- **Correct "empty queue" logic:** Laravel Redis queues have `ready + delayed + reserved` structures; `LLEN queues:<q>` alone is insufficient.
- **Reduce worker overhead:** Avoid spawning `queue:work` once per job; process up to N jobs per queue per cycle in a single `queue:work` invocation.
- **Prevent multi-worker dogpiling:** Add a per-customer-queue Redis lock so multiple fair workers don't simultaneously process the same customer queue.
- **Make batching fairness-compatible:** Ensure `BatchSendSms` batches are **per customer**; update `QueueOptimizer` grouping accordingly.
- **Migration must drain legacy queues:** Keep a small legacy worker (or explicit drain step) until `sms/mms` queues are empty.

### Existing Systems Integration

This implementation **preserves and enhances** existing production systems:

#### ✅ Duplicate Safety (FULLY PRESERVED)
All duplicate prevention mechanisms work identically with per-customer queues:
- **Campaign `submission_token`**: Prevents duplicate campaign creation (controller-level, before queuing)
- **Message-level duplicate detection**: Queue monitoring dashboard detects duplicate messages across all customer queues
- **XLSXCampaignCreateJob**: Background job properly passes `submission_token` (fixed Jan 2026)
- See "Duplicate Safety Preservation" section below for details

#### ✅ Queue Monitoring Dashboard (ENHANCED)
Existing dashboard at `https://text.blueroots.io/queue-status` remains fully functional:
- **Current Features**: Real-time stats, duplicate alerts, customer filtering, worker health
- **Enhancement**: Add per-customer queue breakdown view (Phase 7)
- **Backward Compatible**: Works with both legacy and fair queue modes
- See "Phase 7: Enhanced Monitoring Dashboard" for implementation details

---

## Architecture

```
┌─────────────────────────────────────────────────────────────────────┐
│                        QUEUE ARCHITECTURE                           │
├─────────────────────────────────────────────────────────────────────┤
│                                                                     │
│  Customer A ──┬──► sms:42  ───┐                                     │
│               │               │                                     │
│  Customer B ──┼──► sms:156 ───┼──► Fair Queue ──► Worker Pool      │
│               │               │    Router         (Round-Robin)     │
│  Customer C ──┴──► sms:289 ───┘                                     │
│                                                                     │
│  Queue Registry (Redis Set)                                         │
│  ┌─────────────────────────────┐                                    │
│  │ active_customer_queues:     │                                    │
│  │   - sms:42                  │                                    │
│  │   - sms:156                 │                                    │
│  │   - sms:289                 │                                    │
│  └─────────────────────────────┘                                    │
│                                                                     │
└─────────────────────────────────────────────────────────────────────┘
```

---

## Duplicate Safety Preservation

**CRITICAL:** The per-customer queue architecture PRESERVES all existing duplicate prevention mechanisms. No changes required to duplicate safety systems.

### Current Duplicate Prevention Systems (UNAFFECTED)

#### 1. Campaign-Level Duplicate Prevention
- **Mechanism**: `submission_token` field in `campaigns` table
- **Location**: `app/Http/Controllers/Customer/CampaignController.php` (lines 494-499)
- **How it works**:
  ```php
  if ($request->submission_token && !isset($request->regenerate)) {
      $existingCampaign = Campaign::where('submission_token', $request->submission_token)->first();
      if ($existingCampaign) {
          return response()->json([
              'error' => 'This campaign has already been submitted. Duplicate prevented.',
              'submission_token' => $request->submission_token,
          ], 409);
      }
  }
  ```
- **Status**: ✅ Works identically with per-customer queues (token is unique per campaign, not per queue)

#### 2. XLSXCampaignCreateJob Duplicate Fix
- **Mechanism**: Background job properly passes `submission_token` to controller
- **Location**: `app/Jobs/XLSXCampaignCreateJob.php` (lines 71-97)
- **Fix Applied**: January 2026 (prevents async jobs from bypassing duplicate checks)
- **Status**: ✅ Works identically with per-customer queues

#### 3. Queue Monitoring Duplicate Detection
- **Mechanism**: Real-time duplicate message detection in monitoring dashboard
- **Location**: `app/Http/Controllers/QueueMonitorController.php` (`getDuplicateAlerts()` method)
- **Detects**: Same message body sent to same phone number multiple times within 24 hours
- **Alerts**:
  - **Critical**: 4+ duplicates
  - **Warning**: 2-3 duplicates
- **Status**: ✅ Works with per-customer queues (query is customer-agnostic, searches all `sms_queues`)

### Why Per-Customer Queues Don't Affect Duplicate Safety

1. **Duplicate prevention happens BEFORE queuing**: Controller checks occur before `CustomerQueueRouter::getQueue()` is called
2. **Token is campaign-scoped, not queue-scoped**: Each campaign has a unique `submission_token` regardless of which customer queue it uses
3. **Message-level duplicate detection is database-based**: Monitoring queries the `sms_queues` table directly, not Redis queues
4. **Queue name doesn't affect message uniqueness**: A message with body "Hello" to phone "+1234567890" is still a duplicate whether it's in `sms:42` or `sms:156`

### Testing Duplicate Prevention After Migration

Add to testing checklist:
- [ ] Verify campaign `submission_token` still prevents duplicate campaigns
- [ ] Verify same phone number + message body detected as duplicate across different customer queues
- [ ] Verify queue monitoring dashboard still shows duplicate alerts
- [ ] Test XLSXCampaignCreateJob doesn't bypass duplicate checks

---

## Implementation Phases

### Phase 1: Queue Router Service

**File:** `app/Services/CustomerQueueRouter.php`

```php
<?php

namespace App\Services;

use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Cache;
use App\Models\CustomerPlan;

class CustomerQueueRouter
{
    /**
     * Queue prefix constants
     */
    const QUEUE_PREFIX_SMS = 'sms';
    const QUEUE_PREFIX_MMS = 'mms';
    const QUEUE_PREFIX_PRIORITY = 'priority';

    /**
     * Redis key for active queue registry
     */
    const REGISTRY_KEY = 'active_customer_queues';

    /**
     * Get the queue name for a customer
     */
    public static function getQueue(int $customerId, string $type = 'sms'): string
    {
        $prefix = match($type) {
            'mms' => self::QUEUE_PREFIX_MMS,
            'priority' => self::QUEUE_PREFIX_PRIORITY,
            default => self::QUEUE_PREFIX_SMS,
        };

        return "{$prefix}:{$customerId}";
    }

    /**
     * Register a queue as active (called when dispatching jobs)
     */
    public static function registerQueue(int $customerId, string $type = 'sms'): void
    {
        $queueName = self::getQueue($customerId, $type);

        Redis::sadd(self::REGISTRY_KEY, $queueName);

        // Also track last activity for this customer queue
        Redis::hset('queue_last_activity', $queueName, now()->timestamp);
    }

    /**
     * Laravel Redis queue keys for a given queue
     *
     * NOTE: Laravel stores jobs across multiple keys:
     * - ready:    queues:<queue>
     * - delayed:  queues:<queue>:delayed
     * - reserved: queues:<queue>:reserved
     */
    public static function getQueueKeys(string $queue): array
    {
        return [
            'ready' => "queues:{$queue}",
            'delayed' => "queues:{$queue}:delayed",
            'reserved' => "queues:{$queue}:reserved",
        ];
    }

    /**
     * Queue depth including ready + delayed + reserved (and delayed due-now)
     */
    public static function getQueueDepth(string $queue): array
    {
        $keys = self::getQueueKeys($queue);
        $now = now()->timestamp;

        $ready = (int) (Redis::llen($keys['ready']) ?? 0);
        $delayed = (int) (Redis::zcard($keys['delayed']) ?? 0);
        $reserved = (int) (Redis::zcard($keys['reserved']) ?? 0);

        // Jobs eligible to run now (score <= now)
        $delayedDue = (int) (Redis::zcount($keys['delayed'], '-inf', $now) ?? 0);

        return [
            'ready' => $ready,
            'delayed' => $delayed,
            'reserved' => $reserved,
            'delayed_due' => $delayedDue,
            'total' => $ready + $delayed + $reserved,
        ];
    }

    /**
     * Whether this queue has runnable work right now
     */
    public static function hasRunnableJobs(string $queue): bool
    {
        $depth = self::getQueueDepth($queue);
        return $depth['ready'] > 0 || $depth['delayed_due'] > 0;
    }

    /**
     * Get all active customer queues
     */
    public static function getActiveQueues(): array
    {
        return Redis::smembers(self::REGISTRY_KEY) ?? [];
    }

    /**
     * Get active queues by type
     */
    public static function getActiveQueuesByType(string $type = 'sms'): array
    {
        $allQueues = self::getActiveQueues();
        $prefix = match($type) {
            'mms' => self::QUEUE_PREFIX_MMS,
            'priority' => self::QUEUE_PREFIX_PRIORITY,
            default => self::QUEUE_PREFIX_SMS,
        };

        return array_filter($allQueues, fn($q) => str_starts_with($q, "{$prefix}:"));
    }

    /**
     * Remove inactive queues (no jobs for X minutes)
     */
    public static function cleanupInactiveQueues(int $minutesInactive = 30): int
    {
        $removed = 0;
        $threshold = now()->subMinutes($minutesInactive)->timestamp;

        foreach (self::getActiveQueues() as $queue) {
            $lastActivity = Redis::hget('queue_last_activity', $queue);

            if (!$lastActivity || $lastActivity < $threshold) {
                // Check if queue is actually empty (ready + delayed + reserved)
                $depth = self::getQueueDepth($queue);

                if (($depth['total'] ?? 0) === 0) {
                    Redis::srem(self::REGISTRY_KEY, $queue);
                    Redis::hdel('queue_last_activity', $queue);
                    $removed++;
                }
            }
        }

        return $removed;
    }

    /**
     * Get queue statistics for monitoring
     */
    public static function getQueueStats(): array
    {
        $stats = [];

        foreach (self::getActiveQueues() as $queue) {
            $depth = self::getQueueDepth($queue);
            $lastActivity = Redis::hget('queue_last_activity', $queue);

            // Extract customer ID from queue name
            $parts = explode(':', $queue);
            $customerId = $parts[1] ?? null;

            $stats[$queue] = [
                'customer_id' => $customerId,
                'queue_name' => $queue,
                'pending_jobs' => $depth['total'] ?? 0,
                'ready_jobs' => $depth['ready'] ?? 0,
                'delayed_jobs' => $depth['delayed'] ?? 0,
                'reserved_jobs' => $depth['reserved'] ?? 0,
                'last_activity' => $lastActivity ? date('Y-m-d H:i:s', $lastActivity) : null,
            ];
        }

        return $stats;
    }

    /**
     * OPTIONAL (migration aid): Discover per-customer queues that exist in Redis but are not registered.
     * Use Redis SCAN (not KEYS) to avoid blocking production Redis.
     *
     * Pattern examples:
     * - queues:sms:*
     * - queues:mms:*
     *
     * For each discovered key, strip the "queues:" prefix to get the queue name, then register into REGISTRY_KEY.
     */
}
```

**Notes**
- Do **not** expire `active_customer_queues`. Use cleanup based on actual queue contents + inactivity threshold.
- Only remove a queue when `ready + delayed + reserved` are all empty to avoid stranding delayed jobs.
- Consider updating `queue_last_activity` from the fair worker as well (not just on dispatch) for better monitoring.

---

### Phase 2: Update Job Classes

**File:** `app/Jobs/SendSms.php` - Modify constructor

```php
// Add at top of file
use App\Services\CustomerQueueRouter;

// In __construct(), add after existing assignments:
public function __construct($message, $sms_type)
{
    $this->customer_id = $message->customer_id;
    $this->from = $message->from;
    $this->to = $message->to;
    $this->body = $message->body;
    $this->message_id = $message->message_id;
    $this->dynamic_gateway_id = $message->dynamic_gateway_id;
    $this->sms_type = $sms_type;
    $this->from_type = $message->from_type;
    $this->message_files = $message->message_files ? json_decode($message->message_files) : [];
    $this->message = $message;

    // NEW: Dynamic per-customer queue assignment
    // IMPORTANT: in this codebase, "from_type" is sender type (phone_number/sender_id/etc), not MMS/SMS.
    // Use message_files presence to route MMS vs SMS.
    $queueType = !empty($this->message_files) ? 'mms' : 'sms';
    $this->onQueue(CustomerQueueRouter::getQueue($this->customer_id, $queueType));

    // Register this queue as active
    CustomerQueueRouter::registerQueue($this->customer_id, $queueType);
}
```

**File:** `app/Jobs/BatchSendSms.php` - Modify constructor

```php
// Add at top of file
use App\Services\CustomerQueueRouter;

// Add customer_id parameter and update constructor.
// RECOMMENDED: Ensure each BatchSendSms job contains messageIds for exactly ONE customer (fairness + correct routing).
protected $customerId;

public function __construct(array $messageIds, $gatewayId, $messageType = 'sms', $batchSize = 5000, $customerId = null)
{
    $this->messageIds = $messageIds;
    $this->gatewayId = $gatewayId;
    $this->smsType = $messageType;
    $this->batchSize = $batchSize;
    $this->customerId = $customerId;

    // NEW: Dynamic per-customer queue assignment
    if ($customerId) {
        $queueType = $messageType === 'mms' ? 'mms' : 'sms';
        $this->onQueue(CustomerQueueRouter::getQueue($customerId, $queueType));
        CustomerQueueRouter::registerQueue($customerId, $queueType);
    } else {
        // Fallback for legacy dispatches without customer_id
        $this->onQueue($messageType === 'mms' ? 'mms' : 'sms');
    }
}
```

**Notes**
- Remove any call-site overrides like `->onQueue('sms')` that would defeat per-customer routing.
- Update `QueueOptimizer` so it dispatches `BatchSendSms` **per customer** (not cross-customer batches).

---

### Phase 3: Fair Queue Worker Command

**File:** `app/Console/Commands/FairQueueWorker.php`

```php
<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;
use App\Services\CustomerQueueRouter;

class FairQueueWorker extends Command
{
    protected $signature = 'queue:fair-work
                            {--jobs-per-customer=10 : Max jobs to process per customer per cycle}
                            {--sleep=1 : Seconds to sleep when no work}
                            {--max-memory=1024 : Max memory in MB before restart}
                            {--timeout=60 : Job timeout in seconds}
                            {--tries=3 : Number of attempts before failing}
                            {--lock-ttl=180 : Seconds to lock a customer queue}
                            {--discover-on-start=false : Seed registry by scanning Redis keys once at startup}';

    protected $description = 'Process queues with fair round-robin scheduling across customers';

    protected $shouldQuit = false;

    public function handle()
    {
        $jobsPerCustomer = (int) $this->option('jobs-per-customer');
        $sleep = (int) $this->option('sleep');
        $maxMemory = (int) $this->option('max-memory');
        $timeout = (int) $this->option('timeout');
        $tries = (int) $this->option('tries');
        $lockTtl = (int) $this->option('lock-ttl');

        $this->info("Starting Fair Queue Worker");
        $this->info("  Jobs per customer per cycle: {$jobsPerCustomer}");
        $this->info("  Max memory: {$maxMemory}MB");

        // Handle graceful shutdown
        if (function_exists('pcntl_async_signals')) {
            pcntl_async_signals(true);
            pcntl_signal(SIGTERM, fn() => $this->shouldQuit = true);
            pcntl_signal(SIGINT, fn() => $this->shouldQuit = true);
        }

        // OPTIONAL: one-time discovery for queues that exist but are not registered (migration aid)
        // if ($this->option('discover-on-start') === 'true') { CustomerQueueRouter::discoverUnregisteredQueues(); }

        $cycleCount = 0;

        while (!$this->shouldQuit) {
            $cycleCount++;
            $processedThisCycle = 0;

            // Get all active customer queues
            $queues = CustomerQueueRouter::getActiveQueues();

            if (empty($queues)) {
                $this->line("[Cycle {$cycleCount}] No active queues, sleeping...");
                sleep($sleep);
                continue;
            }

            // Shuffle for fairness (prevents queue order bias)
            shuffle($queues);

            $this->line("[Cycle {$cycleCount}] Processing " . count($queues) . " customer queues");

            foreach ($queues as $queue) {
                if ($this->shouldQuit) break;

                // Prevent multiple fair workers from processing the same customer queue simultaneously
                // This is critical for true fairness when running multiple replicas.
                $lockKey = "fair_queue_lock:{$queue}";
                $lockValue = gethostname() . ':' . getmypid();
                $locked = Redis::set($lockKey, $lockValue, 'NX', 'EX', $lockTtl);
                if (!$locked) {
                    continue;
                }

                // Process up to N jobs from this customer's queue
                $processed = $this->processQueueJobs($queue, $jobsPerCustomer, $timeout, $tries);
                $processedThisCycle += $processed;

                if ($processed > 0) {
                    $this->info("  [{$queue}] Processed {$processed} jobs");
                }

                // Update last activity for monitoring
                Redis::hset('queue_last_activity', $queue, now()->timestamp);

                // Release lock (TTL is still a safety net)
                if (Redis::get($lockKey) === $lockValue) {
                    Redis::del($lockKey);
                }

                // Memory check
                if ($this->memoryExceeded($maxMemory)) {
                    $this->warn("Memory limit exceeded, restarting...");
                    return 0;
                }
            }

            // If no jobs were processed this cycle, sleep briefly
            if ($processedThisCycle === 0) {
                sleep($sleep);
            }

            // Periodic cleanup of inactive queues
            if ($cycleCount % 100 === 0) {
                $removed = CustomerQueueRouter::cleanupInactiveQueues(30);
                if ($removed > 0) {
                    $this->info("Cleaned up {$removed} inactive queues");
                }
            }

            // Log stats periodically
            if ($cycleCount % 50 === 0) {
                $this->logStats();
            }
        }

        $this->info("Fair Queue Worker shutting down gracefully");
        return 0;
    }

    protected function processQueueJobs(string $queue, int $maxJobs, int $timeout, int $tries): int
    {
        // OPTIONAL optimization: skip calling queue:work unless there is runnable work
        // (ready jobs or delayed jobs due now). This avoids tight loops over idle queues.
        if (!CustomerQueueRouter::hasRunnableJobs($queue)) {
            return 0;
        }

        $before = CustomerQueueRouter::getQueueDepth($queue);

        // Process up to N jobs from this queue in a single worker invocation (much less overhead).
        $exitCode = $this->call('queue:work', [
            'connection' => 'redis',
            '--queue' => $queue,
            '--max-jobs' => $maxJobs,
            '--timeout' => $timeout,
            '--tries' => $tries,
            '--stop-when-empty' => true,
            '--no-interaction' => true,
        ]);

        // Approximate processed count using runnable-depth deltas.
        // This is best-effort (new jobs may arrive while processing), but works for basic “did work happen?” decisions.
        $after = CustomerQueueRouter::getQueueDepth($queue);

        $beforeRunnable = (int) (($before['ready'] ?? 0) + ($before['delayed_due'] ?? 0));
        $afterRunnable = (int) (($after['ready'] ?? 0) + ($after['delayed_due'] ?? 0));
        $processedEstimate = max(0, min($maxJobs, $beforeRunnable - $afterRunnable));

        return $exitCode === 0 ? $processedEstimate : 0;
    }

    protected function memoryExceeded(int $maxMemory): bool
    {
        return (memory_get_usage(true) / 1024 / 1024) >= $maxMemory;
    }

    protected function logStats(): void
    {
        $stats = CustomerQueueRouter::getQueueStats();
        $totalPending = array_sum(array_column($stats, 'pending_jobs'));

        Log::info('Fair Queue Worker Stats', [
            'active_queues' => count($stats),
            'total_pending_jobs' => $totalPending,
            'memory_usage_mb' => round(memory_get_usage(true) / 1024 / 1024, 2),
        ]);
    }
}
```

**Notes**
- Without locking, multiple replicas can “dogpile” a single busy customer queue, defeating fairness.
- Consider separate pools / commands for `priority:*` queues to preserve priority semantics.

---

### Phase 4: Register Command

**File:** `app/Console/Kernel.php`

```php
protected $commands = [
    // ... existing commands
    \App\Console\Commands\FairQueueWorker::class,
];

protected function schedule(Schedule $schedule)
{
    // ... existing schedules

    // Cleanup inactive queues every 15 minutes
    $schedule->call(function () {
        \App\Services\CustomerQueueRouter::cleanupInactiveQueues(30);
    })->everyFifteenMinutes();
}
```

---

### Phase 5: Docker Configuration

**File:** `docker-compose.yml` - Replace queue service

```yaml
services:
  # ... existing services ...

  # Remove old queue service, add fair workers

  # Fair Queue Worker - Primary Pool
  queue-fair-primary:
    build:
      context: .
      dockerfile: Dockerfile
    restart: unless-stopped
    working_dir: /var/www
    volumes:
      - ./:/var/www
      - ./docker/php/local.ini:/usr/local/etc/php/conf.d/local.ini
      - ./storage/logs:/var/www/storage/logs
    networks:
      - nexus-sms-prod-network
    environment:
      - APP_ENV=production
      - APP_DEBUG=false
      - WORKER_TYPE=fair-primary
    command: ["php", "artisan", "queue:fair-work", "--jobs-per-customer=10", "--max-memory=1536", "--timeout=120"]
    depends_on:
      - redis
      - app
      - database
    deploy:
      replicas: 5
      resources:
        limits:
          memory: 2G
        reservations:
          memory: 512M
    healthcheck:
      test: ["CMD-SHELL", "php -v || exit 1"]
      interval: 60s
      timeout: 10s
      retries: 3

  # Delivery Reports Worker (separate for speed)
  queue-delivery-reports:
    build:
      context: .
      dockerfile: Dockerfile
    restart: unless-stopped
    working_dir: /var/www
    volumes:
      - ./:/var/www
      - ./docker/php/local.ini:/usr/local/etc/php/conf.d/local.ini
    networks:
      - nexus-sms-prod-network
    environment:
      - APP_ENV=production
    command: ["php", "artisan", "queue:work", "redis", "--queue=delivery-reports", "--sleep=1", "--tries=3", "--max-jobs=1000", "--max-time=3600"]
    depends_on:
      - redis
      - database
    deploy:
      replicas: 2
      resources:
        limits:
          memory: 1G

  # Default Queue Worker (for non-SMS jobs)
  queue-default:
    build:
      context: .
      dockerfile: Dockerfile
    restart: unless-stopped
    working_dir: /var/www
    volumes:
      - ./:/var/www
      - ./docker/php/local.ini:/usr/local/etc/php/conf.d/local.ini
    networks:
      - nexus-sms-prod-network
    environment:
      - APP_ENV=production
    command: ["php", "artisan", "queue:work", "redis", "--queue=default", "--sleep=3", "--tries=3"]
    depends_on:
      - redis
      - database
    deploy:
      replicas: 2
      resources:
        limits:
          memory: 1G
```

**Notes**
- `deploy.replicas` only applies in Docker Swarm. If using plain `docker compose`, use `--scale` during rollout.
- Keep a **temporary legacy drain worker** during migration (e.g., `queue:work redis --queue=sms,mms --sleep=1`) until legacy queues are empty.

---

### Phase 6: Update Dispatch Locations

Update all places that dispatch SMS jobs to pass `customer_id`:

**File:** `app/Jobs/CampaignCreateChunk.php` (~line 228)

```php
// Before:
\App\Jobs\BatchSendSms::dispatch($smsIds, $gatewayId, 'sent', 1000);

// After:
$messageType = !empty($final_sms_queue[0]['message_files']) ? 'mms' : 'sms';
\App\Jobs\BatchSendSms::dispatch($smsIds, $gatewayId, $messageType, 1000, $this->customer->id);
```

Also remove the hard-coded override that defeats routing:

```php
// Before:
\App\Jobs\SendSms::dispatch($queueEntry, 'sms')->onQueue('sms');

// After:
\App\Jobs\SendSms::dispatch($queueEntry, 'sms');
```

**File:** `app/Imports/CampaignContactsImport.php` (~line 266)

```php
// Before:
\App\Jobs\BatchSendSms::dispatch($smsIds, $gatewayId, 'sent', 1000);

// After:
$messageType = !empty($pendingSms->first()->message_files) ? 'mms' : 'sms';
\App\Jobs\BatchSendSms::dispatch($smsIds, $gatewayId, $messageType, 1000, $this->auth_user->id);
```

**File:** `app/Services/QueueOptimizer.php` (~line 45)

```php
// Before (current grouping is cross-customer):
BatchSendSms::dispatch($messageIds, $gatewayId, $messageType, $batchSize);

// After:
// Regroup pending messages to ensure each BatchSendSms is for ONE customer:
BatchSendSms::dispatch($messageIds, $gatewayId, $messageType, $batchSize, $customerId);
```

**Additional dispatch sites to review (not exhaustive)**
- `app/SmsProvider/CustomSmsSend.php` (direct `SendSms::dispatch`)
- `app/Services/AutoReplyService.php` (auto-replies)
- `app/Console/Commands/RecoverStuckImports.php` (recovery dispatches)
- `app/Http/Controllers/Customer/ComposeController.php` (bulk sends)

---

### Phase 7: Enhanced Monitoring Dashboard

**EXISTING DASHBOARD:** The system already has a comprehensive queue monitoring dashboard at `https://text.blueroots.io/queue-status`

**Current Features:**
- ✅ Real-time queue statistics (pending, processing, sent, delivered, failed)
- ✅ Performance metrics (messages/hour, success rate)
- ✅ Queue worker health monitoring
- ✅ Duplicate message detection and alerts
- ✅ Customer filtering and per-customer stats
- ✅ Auto-refresh every 30 seconds
- ✅ Password-protected access

**Files:**
- Controller: `app/Http/Controllers/QueueMonitorController.php`
- View: `resources/views/queue/dashboard.blade.php`
- Routes: `routes/web.php` (lines 21+, `/queue-status` prefix)

**Enhancement Needed:** Add per-customer queue visibility

**File:** `app/Http/Controllers/QueueMonitorController.php` - Add new method

```php
/**
 * Get per-customer queue breakdown (for fair queue monitoring)
 */
public function getPerCustomerQueues()
{
    if (!$this->checkAccess()) {
        return response()->json(['error' => 'Unauthorized'], 401);
    }

    // Use CustomerQueueRouter if available, otherwise show legacy aggregate
    if (class_exists('\App\Services\CustomerQueueRouter')) {
        $stats = \App\Services\CustomerQueueRouter::getQueueStats();

        // Sort by pending jobs (highest first)
        uasort($stats, fn($a, $b) => $b['pending_jobs'] <=> $a['pending_jobs']);

        // Get customer details
        $customerIds = array_filter(array_column($stats, 'customer_id'));
        if (!empty($customerIds)) {
            $customers = \App\Models\Customer::whereIn('id', $customerIds)
                ->select('id', 'first_name', 'last_name', 'email')
                ->get()
                ->keyBy('id');

            foreach ($stats as $queue => &$stat) {
                $customerId = $stat['customer_id'];
                if (isset($customers[$customerId])) {
                    $customer = $customers[$customerId];
                    $name = trim(($customer->first_name ?? '') . ' ' . ($customer->last_name ?? ''));
                    $stat['customer_name'] = !empty($name) ? $name : ($customer->email ?? 'Customer #' . $customerId);
                    $stat['customer_email'] = $customer->email ?? 'N/A';
                } else {
                    $stat['customer_name'] = 'Unknown';
                    $stat['customer_email'] = 'N/A';
                }
            }
        }

        return response()->json([
            'mode' => 'fair_queue',
            'total_queues' => count($stats),
            'total_pending' => array_sum(array_column($stats, 'pending_jobs')),
            'queues' => $stats,
            'timestamp' => now()->toIso8601String(),
        ]);
    } else {
        // Fallback: show legacy aggregate queue stats
        return response()->json([
            'mode' => 'legacy',
            'message' => 'Fair queue system not yet deployed',
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
```

**Route Addition:** `routes/web.php` - Add inside existing `queue-status` group

```php
Route::group(['prefix' => 'queue-status'], function () {
    // ... existing routes ...
    Route::get('/api/per-customer-queues', [QueueMonitorController::class, 'getPerCustomerQueues'])
        ->name('queue.api.per-customer-queues');
});
```

**Dashboard Enhancement:** Add new section to `resources/views/queue/dashboard.blade.php`

```html
<!-- Add after "Top Customers Today" section, before timestamp -->

<!-- Per-Customer Queue Status (Fair Queue Mode) -->
<div class="section" id="per-customer-queues-section" style="display: none;">
    <h3>📋 Per-Customer Queue Status (Fair Queue Mode)</h3>
    <div style="max-height: 400px; overflow-y: auto;">
        <table style="width: 100%; border-collapse: collapse;">
            <thead style="background: #f8f9fa; position: sticky; top: 0;">
                <tr>
                    <th style="padding: 10px; text-align: left; border-bottom: 2px solid #dee2e6;">Customer</th>
                    <th style="padding: 10px; text-align: center; border-bottom: 2px solid #dee2e6;">Queue Name</th>
                    <th style="padding: 10px; text-align: center; border-bottom: 2px solid #dee2e6;">Pending</th>
                    <th style="padding: 10px; text-align: center; border-bottom: 2px solid #dee2e6;">Ready</th>
                    <th style="padding: 10px; text-align: center; border-bottom: 2px solid #dee2e6;">Delayed</th>
                    <th style="padding: 10px; text-align: center; border-bottom: 2px solid #dee2e6;">Reserved</th>
                    <th style="padding: 10px; text-align: center; border-bottom: 2px solid #dee2e6;">Last Activity</th>
                </tr>
            </thead>
            <tbody id="per-customer-queue-list">
                <tr><td colspan="7" style="text-align: center; padding: 20px; color: #999;">Loading...</td></tr>
            </tbody>
        </table>
    </div>
    <div style="margin-top: 10px; padding: 10px; background: #e7f3ff; border-radius: 4px; font-size: 14px;">
        <strong>ℹ️ Fair Queue Info:</strong> Each customer has an isolated queue. Workers process queues in round-robin order to ensure fairness.
    </div>
</div>
```

**JavaScript Addition:** Add to existing `<script>` block in dashboard.blade.php

```javascript
// Add inside existing script block

function updatePerCustomerQueues() {
    fetch('{{ route("queue.api.per-customer-queues") }}')
        .then(response => response.json())
        .then(data => {
            if (data.mode === 'fair_queue') {
                // Show the per-customer section
                document.getElementById('per-customer-queues-section').style.display = 'block';

                const tbody = document.getElementById('per-customer-queue-list');
                if (data.queues && Object.keys(data.queues).length > 0) {
                    tbody.innerHTML = Object.entries(data.queues).map(([queueName, stat]) => `
                        <tr style="border-bottom: 1px solid #eee;">
                            <td style="padding: 10px;">
                                <strong>${stat.customer_name}</strong><br>
                                <small style="color: #666;">${stat.customer_email}</small>
                            </td>
                            <td style="padding: 10px; text-align: center; font-family: monospace;">
                                ${stat.queue_name}
                            </td>
                            <td style="padding: 10px; text-align: center;">
                                <strong class="${stat.pending_jobs > 100 ? 'failed' : (stat.pending_jobs > 0 ? 'pending' : '')}">${stat.pending_jobs}</strong>
                            </td>
                            <td style="padding: 10px; text-align: center;">${stat.ready_jobs}</td>
                            <td style="padding: 10px; text-align: center;">${stat.delayed_jobs}</td>
                            <td style="padding: 10px; text-align: center;">${stat.reserved_jobs}</td>
                            <td style="padding: 10px; text-align: center; font-size: 12px; color: #666;">
                                ${stat.last_activity || 'N/A'}
                            </td>
                        </tr>
                    `).join('');
                } else {
                    tbody.innerHTML = '<tr><td colspan="7" style="text-align: center; padding: 20px; color: #999;">No active customer queues</td></tr>';
                }
            } else {
                // Hide the section if not in fair queue mode
                document.getElementById('per-customer-queues-section').style.display = 'none';
            }
        })
        .catch(error => {
            console.error('Error loading per-customer queues:', error);
        });
}

// Call on initial load and with each dashboard update
updatePerCustomerQueues();
setInterval(updatePerCustomerQueues, 30000); // Every 30 seconds
```

---

## Migration Steps

### Step 1: Deploy Code Changes (No Downtime)

```bash
# 1. Deploy new files
git pull origin main

# 2. Clear caches
php artisan cache:clear
php artisan config:clear

# 3. Verify new command is registered
php artisan list | grep fair
# Should show: queue:fair-work
```

### Step 2: Test with Single Worker

```bash
# Test the fair worker manually
docker exec -it nexus-sms-app-prod php artisan queue:fair-work --jobs-per-customer=5
```

### Step 3: Gradual Rollout

```bash
# Scale down old workers, scale up new ones
docker compose up -d --scale queue=0 --scale queue-fair-primary=2

# Monitor for issues
docker logs -f nexus-sms-queue-fair-primary-1

# If stable, full rollout
docker compose up -d --scale queue-fair-primary=5
```

### Step 4: Remove Legacy Queue Service

```bash
# Once stable, remove old queue service from docker-compose.yml
# and rebuild
docker compose up -d --remove-orphans
```

**Additional migration notes**
- Run a one-time registry seed if there are already per-customer queues in Redis but not registered.
- Keep a temporary legacy drain worker until legacy `sms/mms` queues are verified empty (ready + delayed + reserved).

---

## Rollback Plan

If issues occur:

```bash
# 1. Revert docker-compose.yml to use old queue service
git checkout HEAD~1 -- docker-compose.yml

# 2. Restart with old workers
docker compose up -d

# 3. Clear Redis queue registry (optional)
docker exec nexus-sms-redis-prod redis-cli DEL active_customer_queues
```

---

## Performance Expectations

| Metric | Before (Shared Queue) | After (Per-Customer) |
|--------|----------------------|----------------------|
| Queue Isolation | None | Complete |
| Fair Processing | No (FIFO) | Yes (Round-Robin) |
| Large Campaign Impact | Blocks others | Isolated |
| Monitoring | Aggregate only | Per-customer |
| Horizontal Scaling | Limited | Linear |

### Throughput Calculation

With 5 fair workers, each processing 10 jobs/customer/cycle:

```
Cycle time ≈ (active_customers × 0.5s) + overhead
Example: 20 customers × 0.5s = 10s per cycle

Throughput per customer = 10 jobs × 6 cycles/min = 60 jobs/min
Total system throughput = 60 × 20 customers = 1,200 jobs/min
```

Scaling to 10 workers doubles throughput to ~2,400 jobs/min.

**Caution:** This estimate must be recalculated using the real *avg job time* and the chosen `jobs-per-customer`. If each job takes ~1s, 20 customers × 10 jobs/customer is already ~200s of work per full cycle per worker.

---

## Files to Create/Modify

| Action | File |
|--------|------|
| CREATE | `app/Services/CustomerQueueRouter.php` |
| CREATE | `app/Console/Commands/FairQueueWorker.php` |
| CREATE | `app/Http/Controllers/Admin/QueueMonitorController.php` |
| MODIFY | `app/Jobs/SendSms.php` |
| MODIFY | `app/Jobs/BatchSendSms.php` |
| MODIFY | `app/Jobs/CampaignCreateChunk.php` |
| MODIFY | `app/Imports/CampaignContactsImport.php` |
| MODIFY | `app/Services/QueueOptimizer.php` |
| MODIFY | `app/Console/Kernel.php` |
| MODIFY | `docker-compose.yml` |
| MODIFY | `routes/web.php` |

---

## Testing Checklist

### Core Functionality
- [ ] CustomerQueueRouter correctly generates queue names
- [ ] Jobs dispatch to correct per-customer queues
- [ ] Fair worker discovers all active queues
- [ ] Round-robin processing is fair across customers
- [ ] Large campaign doesn't block other customers
- [ ] Cleanup only removes queues when ready+delayed+reserved are empty
- [ ] Delayed jobs become runnable without being stranded
- [ ] Per-queue lock prevents multi-worker dogpiling
- [ ] Memory limits trigger graceful restart
- [ ] Graceful shutdown on SIGTERM
- [ ] Queue cleanup removes inactive queues

### Duplicate Safety (CRITICAL)
- [ ] Campaign `submission_token` still prevents duplicate campaigns
- [ ] Same phone number + message body detected as duplicate across different customer queues
- [ ] Queue monitoring dashboard at `/queue-status` still shows duplicate alerts
- [ ] XLSXCampaignCreateJob doesn't bypass duplicate checks
- [ ] Duplicate detection works with messages in different customer queues (e.g., sms:42 and sms:156)

### Monitoring & Observability
- [ ] Existing `/queue-status` dashboard continues working
- [ ] Per-customer queue stats API endpoint returns correct data
- [ ] Dashboard shows per-customer queue breakdown when fair workers are active
- [ ] Legacy aggregate stats still work during migration
- [ ] Customer filtering in monitoring dashboard works with new queue structure

### Rollback
- [ ] Rollback procedure works
- [ ] Legacy workers can process both old and new queue formats during transition

---

---

## Critical Issues to Address Before Implementation

**Code Review Date:** January 14, 2026
**Review Verdict:** REQUEST_CHANGES
**Blocking Issues:** 3 CRITICAL, 8 MAJOR

The comprehensive code review identified several critical issues that MUST be fixed before implementing the fair queue system. These issues affect queue worker stability, data integrity, and system reliability.

### ⚠️ BLOCKING ISSUES (Fix Immediately)

#### 1. dd() in Production Code - QUEUE WORKER KILLER
**Location:** `app/Jobs/CampaignCreateJob.php:172`
**Severity:** CRITICAL
**Impact:** Crashes queue workers on ANY job failure

```php
public function failed($exception)
{
    dd($exception); // ← CRITICAL: Halts worker, infinite crash loop
    Campaign::where('id',$this->message->campaign_id)...
}
```

**Why This Blocks Fair Queue:**
- Fair workers call `queue:work` which will hit `dd()` on any job failure
- Worker process terminates immediately
- Supervisor restarts → hits `dd()` again → infinite loop
- ALL customer queues stop processing

**Fix Required:**
```php
public function failed($exception)
{
    Log::error('CampaignCreateJob failed', [
        'campaign_id' => $this->campaign->id ?? 'unknown',
        'error' => $exception->getMessage(),
        'trace' => $exception->getTraceAsString()
    ]);

    Campaign::where('id', $this->message->campaign_id)->update([
        'status' => 'failed',
        'import_fail_message' => substr($exception->getMessage(), 0, 191)
    ]);
}
```

**Estimated Fix Time:** 5 minutes
**Priority:** P0 - Fix before deploying fair workers

---

#### 2. Race Condition in Duplicate Prevention
**Location:** `app/Jobs/CampaignCreateJob.php:96-109`
**Severity:** CRITICAL
**Impact:** Multiple fair workers can create duplicate campaigns

```php
// Current code (RACE CONDITION)
$existingQueueEntries = \DB::table('sms_queues')
    ->where('campaign_id', $this->campaign->id)
    ->count();

if ($existingQueueEntries > 0) {
    \Log::info('Skipping duplicate...');
    return;
}
// ← Multiple workers can pass this check simultaneously
```

**Why This Affects Fair Queue:**
- With 5 fair workers processing in parallel
- Each checking the same campaign queue
- Time window for race condition: ~50-100ms
- Result: Duplicate SMS sent, double charges

**Race Condition Scenario:**
```
T=0ms:   Worker A checks count → 0 (pass)
T=10ms:  Worker B checks count → 0 (pass)  ← RACE!
T=20ms:  Worker A starts inserting messages
T=30ms:  Worker B starts inserting messages  ← DUPLICATES
```

**Fix Required (Database Lock):**
```php
// Use advisory lock to prevent race condition
$lockKey = 'campaign_create_' . $this->campaign->id;
if (!DB::statement("SELECT GET_LOCK(?, 10)", [$lockKey])) {
    Log::warning('Could not acquire lock, skipping', ['campaign_id' => $this->campaign->id]);
    return;
}

try {
    $existingQueueEntries = DB::table('sms_queues')
        ->where('campaign_id', $this->campaign->id)
        ->count();

    if ($existingQueueEntries > 0) {
        return; // Already processed
    }

    // Process campaign...

} finally {
    DB::statement("SELECT RELEASE_LOCK(?)", [$lockKey]);
}
```

**Alternative Fix (Unique Constraint):**
```sql
-- Add unique constraint at database level
ALTER TABLE sms_queues
ADD UNIQUE KEY unique_campaign_message (campaign_id, to, body(255));
```

**Estimated Fix Time:** 15 minutes
**Priority:** P0 - Fix before fair queue deployment
**Note:** Fair queue's per-customer locking helps but doesn't eliminate this race

---

#### 3. No Transaction Rollback - Credit Loss
**Location:** `app/Jobs/ProcessCampaign.php:231-234`
**Severity:** CRITICAL
**Impact:** Customer loses credits if campaign creation fails

```php
// Credits deducted WITHOUT transaction
if ($current_plan) {
    $wallet->credit = $wallet->credit - $totalSmsCredit;
    $wallet->save();
    cache()->forget('wallet_'.$wallet->customer_id);
}

// If CampaignCreateJob::dispatch() fails here, credits are lost!
CampaignCreateJob::dispatch(...);
```

**Why This Affects Fair Queue:**
- Fair workers may fail due to memory limits, timeouts, etc.
- Customer charged but campaign never runs
- With per-customer queues, failures are more isolated but impact is same

**Fix Required:**
```php
public function handle()
{
    DB::beginTransaction();
    try {
        // ... existing validation ...

        // Deduct credits
        if ($current_plan) {
            $wallet->credit = $wallet->credit - $totalSmsCredit;
            $wallet->save();
        }

        // Create campaign and dispatch
        foreach ($generatedToNumbers as $key => $toNumbers) {
            // ... create message ...
            CampaignCreateJob::dispatch(...);
        }

        DB::commit();

    } catch (\Exception $ex) {
        DB::rollBack();
        Log::error('ProcessCampaign failed - credits NOT deducted', [
            'customer_id' => $this->customer->id,
            'error' => $ex->getMessage()
        ]);
        throw $ex;
    }
}
```

**Estimated Fix Time:** 15 minutes
**Priority:** P0 - Fix before fair queue deployment

---

### 🔴 MAJOR ISSUES (Fix During Implementation)

#### 4. Memory Leak in Chat Controller
**Location:** `app/Http/Controllers/Customer/ChatController.php:246, 858`
**Severity:** MAJOR
**Impact:** Queue workers can OOM kill under load

```php
// Line 246 - Loads ALL conversations into memory
$total_message = $customer->message_logs()
    ->where('type', 'inbox')
    ->groupBy('from')
    ->get(); // ← Could be 100k+ rows
$total_message = count($total_message); // Only needed count!
```

**Why This Affects Fair Queue:**
- Fair workers have 1.5GB memory limit
- If chat operations happen in queue context
- Worker OOM → restart → lost jobs

**Fix Required:**
```php
// Just use count() - don't load into memory
$total_message = $customer->message_logs()
    ->select('from')
    ->where('type', 'inbox')
    ->whereNotIn('from', $numbersWithPlusArray)
    ->groupBy('from')
    ->count(); // Don't call get()
```

**Estimated Fix Time:** 10 minutes
**Priority:** P1 - Fix during Phase 1-2

---

#### 5. Auth Bypass in Queue Context
**Location:** `app/Jobs/XLSXCampaignCreateJob.php:69`
**Severity:** MAJOR
**Impact:** Security issue, audit trail gaps

```php
// Manually logs in customer in queue context (NO HTTP session)
auth('customer')->login($customer);
```

**Why This Affects Fair Queue:**
- Queue jobs run in CLI context, not HTTP
- `auth()->login()` is for web controllers, not background jobs
- Can bypass 2FA, rate limiting, account status checks

**Fix Required:**
```php
// Remove auth()->login() completely
// Pass customer_id explicitly to methods that need it
$customer = Customer::findOrFail($this->customer_id);
// Use $customer directly instead of auth()
```

**Estimated Fix Time:** 10 minutes
**Priority:** P1 - Fix during Phase 2

---

#### 6. Hardcoded Chunk Sizes
**Location:** `app/Imports/RawCampaignContactsImport.php:282-284`
**Severity:** MAJOR
**Impact:** Memory issues with large imports

```php
public function chunkSize(): int
{
    return 10000; // Hard-coded, not configurable
}
```

**Why This Affects Fair Queue:**
- 10k rows × 30 columns × 100 bytes = ~30MB per chunk
- With Laravel Excel overhead: ~100MB per chunk
- Multiple concurrent imports in fair queue = OOM

**Fix Required:**
```php
public function chunkSize(): int
{
    // Make configurable via .env
    return config('import.chunk_size', 5000);
}

// Or dynamic based on worker memory limit
public function chunkSize(): int
{
    $availableMemory = ini_get('memory_limit');
    if ($availableMemory === '-1') {
        return 10000; // Unlimited
    }

    $memoryInBytes = $this->convertToBytes($availableMemory);
    $estimatedChunkSize = floor($memoryInBytes / 1024 / 1024 / 20);

    return max(1000, min(10000, (int)$estimatedChunkSize));
}
```

**Estimated Fix Time:** 20 minutes
**Priority:** P1 - Fix during Phase 3

---

#### 7. No Rate Limiting on Campaign Creation
**Location:** `app/Http/Controllers/Customer/CampaignController.php`
**Severity:** MAJOR
**Impact:** Resource exhaustion, queue flooding

**Why This Affects Fair Queue:**
- Malicious user can create thousands of campaigns
- Each campaign dispatches to per-customer queue
- Fair worker processes them all (fairness doesn't prevent abuse)
- Result: System-wide slowdown

**Fix Required:**
```php
// In controller
use Illuminate\Support\Facades\RateLimiter;

public function store(Request $request)
{
    $key = 'campaign-create-' . auth('customer')->id();

    if (RateLimiter::tooManyAttempts($key, 5)) {
        $seconds = RateLimiter::availableIn($key);
        return response()->json([
            'error' => "Too many campaigns created. Try again in {$seconds} seconds."
        ], 429);
    }

    RateLimiter::hit($key, 60); // 5 per minute

    // ... existing logic ...
}
```

**Estimated Fix Time:** 10 minutes
**Priority:** P2 - Add during Phase 6

---

### 📋 Implementation Order with Fixes

#### Phase 0: Pre-Implementation Fixes (1-2 hours)
1. **Remove dd()** from CampaignCreateJob.php (5 min)
2. **Add database lock** to CampaignCreateJob.php duplicate check (15 min)
3. **Add transaction wrapper** to ProcessCampaign.php (15 min)
4. **Fix memory leak** in ChatController.php (10 min)
5. **Remove auth()->login()** from XLSXCampaignCreateJob.php (10 min)
6. **Test fixes** in staging environment (30 min)
7. **Deploy fixes** to production (15 min)

**Critical:** These fixes MUST be deployed and verified before starting Phase 1.

#### Phase 1-7: Fair Queue Implementation
*Proceed with existing phases after Phase 0 complete*

---

### 🧪 Enhanced Testing Checklist

Add to existing testing checklist:

#### Pre-Deployment Verification
- [ ] No `dd()` statements in production code (search: `git grep -n "dd("`)
- [ ] All duplicate prevention uses database locks
- [ ] All multi-table operations wrapped in transactions
- [ ] Memory leak fixes verified (monitoring shows stable memory)
- [ ] Auth bypass removed (no `auth()->login()` in queue jobs)

#### Fair Queue Stress Tests
- [ ] 5 workers processing same campaign simultaneously (no duplicates)
- [ ] Worker OOM kill recovery (graceful restart, no lost jobs)
- [ ] 100k+ campaign doesn't cause memory issues
- [ ] Rate limiting prevents campaign flood attacks
- [ ] Transaction rollback works on campaign creation failure

---

### 📊 Risk Assessment Update

| Risk | Severity (Before Fixes) | Severity (After Fixes) | Mitigation |
|------|------------------------|------------------------|------------|
| Queue worker crashes | CRITICAL | LOW | dd() removed, proper logging |
| Duplicate campaigns | CRITICAL | LOW | Database locks implemented |
| Credit loss on failure | CRITICAL | LOW | Transaction wrappers added |
| Memory exhaustion | HIGH | MEDIUM | Leaks fixed, monitoring added |
| Security audit gaps | HIGH | LOW | Auth bypass removed |

**Overall Risk Level:**
- Before fixes: **HIGH** (multiple critical issues)
- After fixes: **MEDIUM** (architectural changes, proper testing needed)

---

*Plan created: January 14, 2026*
*Code review completed: January 14, 2026*
*Target completion: Phase 0 (2 hours), Phase 1-5 (1-2 days), Phase 6-7 (1 day)*
