# Jobs & Queue System

## Overview

The application has **15 queue jobs** for background processing.

## Queue Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                      REDIS SERVER                           │
│                    (Queue Backend)                          │
└─────────────────────────────────────────────────────────────┘
                            │
            ┌───────────────┼───────────────┐
            ▼               ▼               ▼
    ┌───────────┐   ┌───────────┐   ┌───────────┐
    │  Worker 1 │   │  Worker 2 │   │  Worker 3 │
    │           │   │           │   │           │
    │  Worker 4 │   │  Worker 5 │   │           │
    └───────────┘   └───────────┘   └───────────┘
            │               │               │
            └───────────────┼───────────────┘
                            ▼
                    ┌───────────────┐
                    │ SMS PROVIDERS │
                    │   (Infobip)   │
                    └───────────────┘
```

## Job Files

```
app/Jobs/
├── AfterGenerate.php
├── BatchSendSms.php
├── CampaignCreateChunk.php
├── CampaignCreateJob.php
├── CampaignCreateSuccessJob.php
├── ChunkImport.php
├── ChunkImportFail.php
├── DynamicCampaignCreateChunk.php
├── ImportLargeContactFile.php
├── ListBuilderQueue.php
├── ProcessCampaign.php
├── ProcessDeliveryReport.php
├── SendSms.php
├── SendWorkflowSMS.php
└── XLSXCampaignCreateJob.php
```

## Core Jobs

### SendSms

**File**: `app/Jobs/SendSms.php` (39KB)

Primary job for sending individual SMS/MMS messages.

```php
class SendSms implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 3600;
    public $maxExceptions = 3;

    public function handle(): void
    {
        // 1. Load message from sms_queues
        // 2. Validate gateway authorization
        // 3. Select SMS provider (Infobip)
        // 4. Send via provider API
        // 5. Update message status
        // 6. Log delivery result
    }
}
```

**Features**:
- Gateway authorization validation
- SMS/MMS type detection
- Provider selection
- Retry logic with exponential backoff
- Delivery status tracking
- Cost recording

---

### BatchSendSms

**File**: `app/Jobs/BatchSendSms.php` (36KB)

Optimized batch processing for high-volume campaigns.

```php
class BatchSendSms implements ShouldQueue
{
    public $batchSize = 100;  // Messages per batch

    public function handle(): void
    {
        // 1. Group messages by gateway
        // 2. Validate authorization for batch
        // 3. Send in optimized batches
        // 4. Track batch progress
    }
}
```

**Benefits**:
- 40-60% faster than individual sends
- Reduced API calls
- Better rate limit handling

---

### CampaignCreateJob

**File**: `app/Jobs/CampaignCreateJob.php`

Main campaign creation and scheduling job.

```php
class CampaignCreateJob implements ShouldQueue
{
    public function handle(): void
    {
        // 1. Load campaign and contacts
        // 2. Chunk contacts (500 per chunk)
        // 3. Dispatch CampaignCreateChunk jobs
        // 4. Update campaign status
    }
}
```

---

### CampaignCreateChunk

**File**: `app/Jobs/CampaignCreateChunk.php`

Processes contact chunks for campaigns.

```php
class CampaignCreateChunk implements ShouldQueue
{
    public function handle(): void
    {
        // 1. Process contact chunk
        // 2. Personalize messages (merge tags)
        // 3. Create sms_queue entries
        // 4. Dispatch SendSms jobs
    }
}
```

---

### ProcessDeliveryReport

**File**: `app/Jobs/ProcessDeliveryReport.php`

Processes delivery status webhooks.

```php
class ProcessDeliveryReport implements ShouldQueue
{
    public function handle(): void
    {
        // 1. Parse webhook payload
        // 2. Find message by Infobip ID
        // 3. Update delivery status
        // 4. Record cost if provided
    }
}
```

---

## Import Jobs

### ImportLargeContactFile

Handles large CSV/Excel contact imports.

```php
class ImportLargeContactFile implements ShouldQueue
{
    public $timeout = 7200;  // 2 hours

    public function handle(): void
    {
        // 1. Parse file in chunks
        // 2. Validate phone numbers
        // 3. Create/update contacts
        // 4. Track import progress
    }
}
```

### ChunkImport

Processes individual import chunks.

### ChunkImportFail

Handles failed import records.

---

## Workflow Jobs

### SendWorkflowSMS

Sends SMS as part of automated workflows.

```php
class SendWorkflowSMS implements ShouldQueue
{
    public function handle(): void
    {
        // 1. Load workflow step
        // 2. Get recipient from trigger
        // 3. Send message
        // 4. Update workflow state
    }
}
```

---

## Queue Configuration

### Redis Connection

```php
// config/queue.php
'redis' => [
    'driver' => 'redis',
    'connection' => 'default',
    'queue' => env('REDIS_QUEUE', 'default'),
    'retry_after' => 90,
    'block_for' => null,
],
```

### Queue Names

| Queue | Purpose | Priority |
|-------|---------|----------|
| `high` | Webhooks, critical updates | 1 (highest) |
| `default` | Campaign messages | 2 |
| `low` | Reports, cleanup | 3 (lowest) |

### Supervisor Configuration

```ini
[program:queue-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/html/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600
directory=/var/www/html
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
numprocs=5
redirect_stderr=true
stdout_logfile=/var/www/html/storage/logs/worker.log
stopwaitsecs=3600
```

---

## Job Dispatching

### Immediate Dispatch
```php
SendSms::dispatch($queueId);
```

### Delayed Dispatch
```php
SendSms::dispatch($queueId)->delay(now()->addMinutes(5));
```

### Specific Queue
```php
SendSms::dispatch($queueId)->onQueue('high');
```

### Chained Jobs
```php
Bus::chain([
    new CampaignCreateJob($campaign),
    new CampaignCreateSuccessJob($campaign),
])->dispatch();
```

---

## Error Handling

### Retry Logic

```php
class SendSms implements ShouldQueue
{
    public $tries = 3;
    public $backoff = [30, 60, 120];  // Exponential backoff

    public function failed(Throwable $exception): void
    {
        // Log failure
        Log::error('SMS send failed', [
            'queue_id' => $this->queueId,
            'error' => $exception->getMessage()
        ]);

        // Update status
        SmsQueue::where('id', $this->queueId)
            ->update(['status' => 'failed']);
    }
}
```

### Failed Jobs Table

```sql
-- View failed jobs
SELECT * FROM failed_jobs ORDER BY failed_at DESC;

-- Retry failed job
php artisan queue:retry {id}

-- Clear all failed
php artisan queue:flush
```

---

## Monitoring Commands

```bash
# View queue status
php artisan queue:work --once

# Monitor queue
php artisan queue:listen

# Failed jobs
php artisan queue:failed

# Retry all failed
php artisan queue:retry all

# Clear queue
php artisan queue:clear redis

# Restart workers (after code changes)
php artisan queue:restart
```

---

## Idempotency

Jobs use database status checks for idempotency:

```php
public function handle(): void
{
    $queue = SmsQueue::find($this->queueId);

    // Skip if already processed
    if ($queue->status !== 'pending') {
        return;
    }

    // Mark as processing
    $queue->update(['status' => 'running']);

    // Process message...
}
```

---

## Performance Tips

1. **Use BatchSendSms** for campaigns > 100 messages
2. **Set appropriate timeouts** based on message volume
3. **Monitor queue depth** with QueueOptimizer service
4. **Archive old jobs** regularly (90+ days)
5. **Use separate queues** for priority traffic

---

*Last Updated: January 7, 2026*
