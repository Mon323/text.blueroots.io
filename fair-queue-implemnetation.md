# Fair Queue Implementation (Per-Customer Queues) — 2026-01-19

This document captures exactly what we changed today to move Nexus SMS from a **global FIFO Redis queue** to a **per-customer fair queue** model, while preserving existing:

- Duplicate-prevention logic
- Infobip bulk behavior (bulk when message content is identical; individual API calls when personalized/tags are used)
- Existing campaign/DB fixes already in place

Date: **January 19, 2026**

---

## Why this change

**Before:** all jobs (SMS and MMS) were primarily landing into a small set of global queues like `queues:sms` (and sometimes `queues:mms`). With multiple queue workers, **one large campaign could dominate** and other customers’ campaigns would effectively wait their turn (FIFO feel).

**Goal:** allow multiple customers to run campaigns concurrently, with fairness across customers.

**Now:** jobs route to **per-customer queues**:

- `sms:{customerId}` for SMS jobs
- `mms:{customerId}` for MMS jobs

Workers rotate over active customer queues in a round-robin style so customers can send at the same time.

---

## High-level design

### 1) Per-customer queue routing + registry

Implemented a small routing layer and a Redis registry:

- Queue naming:
  - `sms:{customerId}`
  - `mms:{customerId}`
- Registry of “active” queues:
  - Redis set: `active_customer_queues`
- Last activity timestamp:
  - Redis hash: `queue_last_activity`

Notes:
- Laravel Redis keys are prefixed by `APP_NAME` so in production these appear as:
  - `blueroots_database_active_customer_queues`
  - `blueroots_database_queue_last_activity`
  - `blueroots_database_queues:sms:16`, etc.

File added:
- `nexus-sms/app/Services/CustomerQueueRouter.php`

Key behaviors:
- `CustomerQueueRouter::inferQueueType($messageFiles)` determines `sms` vs `mms` by checking whether `message_files` is empty.
- `CustomerQueueRouter::registerQueue($customerId, $type)` adds the queue to the Redis registry and updates last activity.
- `CustomerQueueRouter::getQueueStats()` exposes per-queue depth (`ready`, `delayed`, `reserved`) for the dashboard.

### 2) Fair queue worker

Added a new Artisan command that:
- Reads active queues from Redis (`active_customer_queues`)
- Iterates queues in a loop and runs a small slice of work per queue
- Uses `queue:work --stop-when-empty --max-jobs=N` per queue to prevent one customer from consuming all workers
- Takes a Redis lock per queue to avoid multiple fair workers dogpiling the same queue

File added:
- `nexus-sms/app/Console/Commands/FairQueueWorker.php`

### 3) Docker service for fair queue

Added a new service that runs the fair worker command:

- Startup script:
  - `nexus-sms/docker/queue-fair-startup.sh`
- Docker compose service:
  - `nexus-sms/docker-compose.yml` adds `queue-fair`

Scaling:
- We scaled fair workers to **5 instances** (matching the previous “5 workers total” expectation), so fairness remains while overall throughput stays comparable.

### 4) Dashboard updates (queue-status)

Added a new API endpoint and UI section so you can see:
- active per-customer queues
- queue depth per customer (ready/delayed/reserved/total)
- last activity timestamp
- queue mode (legacy vs fair)

Files updated:
- `nexus-sms/routes/web.php` (adds `/queue-status/api/per-customer-queues`)
- `nexus-sms/app/Http/Controllers/QueueMonitorController.php` (adds `getPerCustomerQueues()`)
- `nexus-sms/resources/views/queue/dashboard.blade.php` (adds “Per-Customer Queues” section + polling)

---

## Dispatch/routing changes (where jobs get queued)

We updated multiple dispatch points so that when jobs are dispatched, they go onto the correct per-customer queue and register the queue.

Examples updated today include:
- Campaign chunk creation dispatch
  - `nexus-sms/app/Jobs/CampaignCreateChunk.php`
    - If message contains tags: dispatch individual `SendSms` jobs to `sms:{customer}` or `mms:{customer}` based on `message_files`.
    - If no tags: dispatch `BatchSendSms` to the correct per-customer queue.
- Queue optimization batching
  - `nexus-sms/app/Services/QueueOptimizer.php`
- Import + recovery flows
  - `nexus-sms/app/Imports/CampaignContactsImport.php`
  - `nexus-sms/app/Console/Commands/RecoverStuckImports.php`
- Compose + chat flows
  - `nexus-sms/app/Http/Controllers/Customer/ComposeController.php`
  - `nexus-sms/app/Http/Controllers/Customer/ChatController.php`
- Auto-reply flow
  - `nexus-sms/app/Services/AutoReplyService.php`

---

## Critical bug found today + fix

### Symptom

Kyle’s large campaign (customer_id **16**) with MMS content (image + `{first_name}` tag) was being processed, but earlier we saw evidence that jobs could still land in the **legacy global `queues:sms`**.

This happens if a dispatch path:
- does not set `->onQueue(...)`, OR
- a job constructor forces a global queue name (e.g., `->onQueue('sms')`) based on a parameter that is not reliably `"mms"` in this codebase.

### Fix (defense-in-depth)

We made queue routing **self-contained** in the jobs so even if a dispatcher forgets to set the queue, the job will still route correctly:

1) `SendSms` now sets its own queue in the constructor:
- File: `nexus-sms/app/Jobs/SendSms.php`
- Behavior:
  - infers `sms` vs `mms` based on `message_files`
  - registers the queue
  - sets `onQueue("sms:{customerId}" or "mms:{customerId}")`

2) `BatchSendSms` now sets its own per-customer queue in the constructor:
- File: `nexus-sms/app/Jobs/BatchSendSms.php`
- Behavior:
  - looks up the first `sms_queues` row in the DB to infer:
    - customer_id
    - message_files (for `sms` vs `mms`)
  - registers the queue
  - sets `onQueue("sms:{customerId}" or "mms:{customerId}")`

This ensures per-customer routing works regardless of which code path dispatched the job.

---

## Verification performed today

### From application logs (Infobip MMS confirmation)

We verified customer 16 was sending MMS through Infobip:
- Log file: `nexus-sms/storage/logs/laravel.log`
- Observations:
  - `has_message_files:true`
  - Infobip endpoint: `/mms/2/messages`
  - `bulkId` + `messageId` returned
  - Personalized tag values were substituted (e.g. “demo test Emily”)

### From Redis (fair queue confirmation)

We confirmed that customer 16’s jobs are now landing in `mms:16` and not in legacy queues.

At time of verification:
- `LLEN blueroots_database_queues:sms` = **0**
- `LLEN blueroots_database_queues:mms` = **0**
- `LLEN blueroots_database_queues:mms:16` = **8831** (active backlog)
- `SMEMBERS blueroots_database_active_customer_queues` included:
  - `mms:16`

Additionally, inspecting the first job payload in `queues:mms:16` showed it was a `SendSms` job (this job class handles both SMS and MMS, and uses `message_files` to send MMS when present).

---

## How to test safely (no real sends)

Use existing dry-run commands:

```bash
docker exec nexus-sms-app-prod php artisan test:campaign-simulation <customer_id> --contacts=1000 --title="FairQueue Test" --dry-run
```

And for duplication-prevention testing:

```bash
docker exec nexus-sms-app-prod php artisan test:duplicate-prevention <customer_id> --simulate-kevin
```

---

## How to check queue routing manually (Redis)

Check legacy queues:

```bash
docker exec nexus-sms-redis-prod redis-cli LLEN blueroots_database_queues:sms
docker exec nexus-sms-redis-prod redis-cli LLEN blueroots_database_queues:mms
```

Check per-customer queues:

```bash
docker exec nexus-sms-redis-prod redis-cli LLEN blueroots_database_queues:sms:<customer_id>
docker exec nexus-sms-redis-prod redis-cli LLEN blueroots_database_queues:mms:<customer_id>
```

See which queues are active:

```bash
docker exec nexus-sms-redis-prod redis-cli SMEMBERS blueroots_database_active_customer_queues | sort
```

---

## Worker scaling and speed expectations

We scaled fair workers to **5** (similar to the previous overall worker count).

Key behavior change:
- **Before (FIFO feel):** 5 workers could end up effectively focusing on the one big global queue.
- **Now (fair):** those 5 workers rotate across customers’ queues.

This means:
- When only 1 customer is active, they can still consume most of the capacity.
- When many customers are active, each customer gets a fair share of time slices.

---

## Speed improvement plan (tagged MMS)

This section documents the plan discussed after observing real throughput while two customers were running concurrently.

### What “batching” currently means in this app

There are two different “batching” concepts:

1) **Same message (no tags) → many destinations**
   - One message body/content shared across many destinations.
   - This is what your current “bulk” path does via `BatchSendSms` when there are no tags.
   - Fastest possible because the content is identical.

2) **Different messages (tags/personalization) → many message objects**
   - Many message objects in one API request (each message object has its own destination + its own personalized text).
   - This is the missing optimization for tagged campaigns.
   - It preserves personalization and dramatically reduces HTTP overhead.

Important: Infobip can return a `bulkId` even for a single message; `bulkId` is just an identifier for an API request, not proof that you sent “the same message to many destinations”.

### What we observed (why it feels slow)

For tagged MMS campaigns (`{first_name}` + image), the current code path effectively does:
- **1 Infobip API request per recipient**

So even after raising `sendingSpeedLimit` (e.g., 1200/min), real throughput can be much lower because per-message overhead becomes the bottleneck:
- HTTP round-trip
- job execution overhead
- DB updates (`sms_queues`, `message_logs`)
- fair-worker slice overhead (many short `queue:work --stop-when-empty` runs)

When two customers run at the same time (example queues `mms:16` and `mms:19`):
- Total throughput is shared across customers (fairness works).
- Each customer gets roughly ~half the throughput while both are active.

### Best plan to go faster (recommended order)

**Plan A (biggest win): Batch personalized messages per API request**
- Keep `{first_name}` personalization.
- Instead of making 1 Infobip request per person, send N personalized messages per request (e.g., 100–500).
- For MMS, each message object can reference the same media URL but carry a different text segment.

Expected impact:
- Large speed improvement because you remove most HTTP request overhead.
- Lets you actually utilize the raised `sendingSpeedLimit` (subject to 10DLC carrier constraints).

**Plan B (small win): Tune fair-worker slice size**
- The fair worker processes each customer queue in slices.
- `--jobs-per-customer` controls how many jobs are processed for one customer before switching to the next.

Example:
- `--jobs-per-customer=10` means “do 10 messages for customer 16, then switch to customer 19, then back”.

Trade-off:
- Higher `jobs-per-customer` (e.g., 50–200) = fewer context switches, higher throughput, slightly less “micro-fair” switching.
- Lower `jobs-per-customer` = more frequent switching (very fair), more overhead (slower).

**Plan C (situational): Add more worker containers**
- More workers only helps until you hit Infobip/10DLC carrier throughput limits or app bottlenecks.

### 10DLC reality check

Even if you set `sendingSpeedLimit` high, real throughput for US 10DLC depends on:
- your campaign class / assigned carrier throughput (carrier-specific)
- route/operator throttling

So the correct approach is:
1) reduce per-message overhead (batch personalized messages),
2) set a reasonable `sendingSpeedLimit` (1200/min is a safe start),
3) monitor actual throughput and adjust based on real carrier/Infobip behavior.

---

## Operational notes

### Worker restarts

Queue workers are long-running. After code changes, restart workers:

```bash
docker exec nexus-sms-app-prod php artisan queue:restart
```

Or restart containers if needed.

### Draining legacy queues (if they exist)

If old jobs are still stuck in `queues:sms` from before the routing fix, they won’t automatically move.
Drain the legacy queue with a one-time worker:

```bash
docker exec nexus-sms-app-prod php artisan queue:work redis --queue=sms --stop-when-empty
```

---

## Files changed today (summary)

Added:
- `nexus-sms/app/Services/CustomerQueueRouter.php`
- `nexus-sms/app/Console/Commands/FairQueueWorker.php`
- `nexus-sms/docker/queue-fair-startup.sh`

Updated (key ones):
- `nexus-sms/app/Jobs/SendSms.php` (self-routing to per-customer queues)
- `nexus-sms/app/Jobs/BatchSendSms.php` (self-routing to per-customer queues)
- `nexus-sms/app/Jobs/CampaignCreateChunk.php`
- `nexus-sms/app/Services/QueueOptimizer.php`
- `nexus-sms/app/Http/Controllers/QueueMonitorController.php`
- `nexus-sms/routes/web.php`
- `nexus-sms/resources/views/queue/dashboard.blade.php`
- `nexus-sms/docker-compose.yml`

Runtime file that may show as modified (not a functional code change):
- `nexus-sms/storage/queue_container_info.json`

---

## What we did NOT change

- Did not remove/alter duplicate prevention logic.
- Did not change Infobip gateway request logic.
- Did not change the “bulk when same message / individual when tags” behavior (we only ensured fair routing).

---

## Create Campaign (Beta): “Track link clicks?” toggle

Goal: if a link is present, let the customer decide whether we should rewrite it to a tracked short-link (click analytics) or leave it as-is (faster bulk when message stays identical).

What changed:
- `nexus-sms/resources/views/customer/campaign/create-beta.blade.php`
  - Shows a checkbox only when a URL is detected in the message body.
  - Submits `track_links=1` (default) or `track_links=0`.
- `nexus-sms/app/Http/Controllers/Customer/CampaignController.php`
  - Link rewriting now runs only when `track_links` is enabled.
  - If `track_links` is missing (older forms / API callers), default remains **enabled** to preserve existing behavior.

What to expect:
- Track ON (default): URLs are rewritten to the tracked `/li/{code}?c=contact__id` form, which makes per-contact message bodies unique, so bulk grouping usually becomes “1 recipient per group”.
- Track OFF: URLs are left unchanged; if the message body is identical for all contacts (no template variables/tags), the campaign can use true bulk grouping again.
- Important: if you use tags like “first name”, messages are still unique per contact even with Track OFF, so bulk grouping will not apply.
