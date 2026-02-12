# SAM Findings - Session Log

## 2026-01-24: MySQL High CPU Issue - RESOLVED

### Problem
MySQL container (`nexus-sms-mysql-prod`) was running at **146-185% CPU** even when idle, causing system slowdowns.

### Investigation
1. Checked running processes - no long-running queries visible
2. Analyzed table sizes:
   - `message_logs`: 1,761 MB (1.2M rows)
   - `conversation_threads`: 1,289 MB (1.4M rows)
   - `sms_queues`: 924 MB (595,698 rows)
   - `contacts`: 608 MB (1.9M rows)
3. Found InnoDB buffer pool hit ratio at only **67%** (should be 95%+)
4. Discovered fair queue workers constantly running: `SELECT * FROM sms_queues WHERE message_id = ?`

### Root Cause
**Missing index on `message_id` column in `sms_queues` table**

The 15 fair queue workers were each polling the database with queries on `message_id`, causing full table scans on ~600k records.

### Fix Applied
```sql
CREATE INDEX idx_message_id ON sms_queues (message_id);
```

### Results
| Metric | Before | After |
|--------|--------|-------|
| MySQL CPU (idle) | 146-185% | **<1%** |
| MySQL CPU (active campaign) | 200%+ | **30-65%** |
| Query performance | Full table scans | Index lookups |

### System Status After Fix
- **17 queue workers running**: 15 fair-queue + 2 standard
- **MySQL memory**: 1.52 GiB / 2 GiB (76%)
- **No stuck queries**
- **Test campaign completed successfully**

### Recommendations for Future Improvement
1. **Increase InnoDB Buffer Pool** - Currently 67% hit ratio, increase `innodb_buffer_pool_size` to 1GB+
2. **Archive old SMS queue records** - Move delivered/failed records older than 30 days to archive table
3. **Consider reducing fair queue workers** - 15 may be overkill, try 8-10
4. **Increase MySQL memory limit** - Currently capped at 2GB, increase if server has more RAM

---

### Actions Taken This Session
1. ✅ Reverted code to last GitLab commit (`b95db681 Fix contact lookup to prefer newest record`)
2. ✅ Restarted `nexus-sms-app-prod` container
3. ✅ Diagnosed MySQL high CPU issue
4. ✅ Added missing index on `sms_queues.message_id`
5. ✅ Created database backup: `nexus_sms_backup_20260124_full.sql.gz` (162 MB)

---

## 2026-02-04: Suppression List Feature + CPU Load Management

### 1. Suppression List Feature - IMPLEMENTED

Re-implemented the suppression list feature that allows users to upload a list of phone numbers to exclude from campaigns.

#### Files Modified
- `resources/views/customer/campaign/create-beta.blade.php` - Added UI and JavaScript
- `app/Http/Controllers/Customer/CampaignController.php` - Added `checkSuppressionList()` backend API
- `app/Imports/RawCampaignContactsImport.php` - Added filtering logic for suppressed contacts
- `app/Jobs/LargeExcelImportJob.php` - Pass suppressed contacts to import job
- `routes/web.php` - Added route `/campaigns/check/suppression`

#### How It Works
1. User uploads import file (validates via Check Duplicates)
2. User uploads suppression list file (CSV/Excel with phone numbers)
3. User clicks "Validate & Check"
4. **Small files (<2MB):** Client-side JavaScript comparison
5. **Large files (>2MB):** Backend API `/campaigns/check/suppression` compares against imported group
6. Modal shows matches - user can "Remove Matched Contacts" or "Proceed Anyway"
7. On campaign creation, suppressed contacts are filtered out during import

---

### 2. High CPU Load Fix - RESOLVED

#### Problem
System load was **48+** with **92% CPU usage** during campaign sending, making website slow.

#### Root Cause
- 25 fair queue workers + 2 general queue workers running without CPU limits
- Campaign using personalized tags (`{first_name}`, `{last_name}`) + link tracking
- Each message unique = cannot bulk send = 1 API call per message
- 8 CPU cores overloaded

#### Fix Applied
Added CPU limits to queue containers in `docker-compose.yml`:

```yaml
# Fair queue workers (25 replicas)
queue-fair:
  deploy:
    resources:
      limits:
        cpus: '0.3'
        memory: 2G

# General queue workers
queue:
  deploy:
    resources:
      limits:
        cpus: '0.5'
        memory: 2G
```

#### Applied to Running Containers
```bash
# Fair queue workers
for i in {1..25}; do docker update --cpus="0.3" nexus-sms-queue-fair-$i; done

# General queue workers
docker update --cpus="0.5" nexus-sms-queue-1
docker update --cpus="0.5" nexus-sms-queue-2
```

#### Results
| Metric | Before | After |
|--------|--------|-------|
| System Load | 48 | ~12 |
| CPU Usage | 92% (uncontrolled) | 92% (controlled per container) |
| Website | Slow/unresponsive | Fast/responsive |
| Send Speed | Very fast | Moderate (~30-150/min) |

---

### 3. Customer Number Added - Shri Thanedar

Added phone number `13139308998` for customer Shri Thanedar (ID: 28):

```sql
-- Added to numbers table (ID: 22)
INSERT INTO numbers (number, status, sms_capability, mms_capability, voice_capability, dynamic_gateway_id)
VALUES ('13139308998', 'active', 'yes', 'yes', 'yes', 1);

-- Linked to customer_numbers table (ID: 49)
INSERT INTO customer_numbers (customer_id, number_id, number, is_default, dynamic_gateway_id)
VALUES (28, 22, '13139308998', 'yes', 1);
```

---

### 4. Chat Beta - Message Duplication Bug Fix - RESOLVED

#### Problem
In Chat Beta, when sending a new message to a contact that only had 1 campaign message:
- The campaign message **vanished**
- The new message appeared **twice** (same ID shown twice)

#### Root Cause: PHP Foreach Reference Bug

The `get_data()` function in `ChatController.php` had multiple `foreach` loops using references:

```php
foreach ($chats as &$chat) {
    // modify $chat
}
// $chat still points to LAST element!
```

When you use `&$chat` (reference), PHP keeps `$chat` pointing to the last array element even after the loop ends. Any subsequent code that accidentally uses `$chat` will corrupt the last element.

In this case:
1. First foreach loop normalized timestamps (using `&$chat`)
2. After loop, `$chat` still pointed to last message
3. Second foreach loop processed message_files (also using `&$chat`)
4. The reference caused the last message to get corrupted/duplicated

#### Fix Applied
Added `unset($chat);` after each foreach loop that uses a reference:

```php
foreach ($chats as &$chat) {
    // modify $chat
}
unset($chat);  // IMPORTANT: Break the reference!
```

#### Files Modified
- `app/Http/Controllers/Customer/ChatController.php` - Added `unset($chat)` after foreach loops
- `resources/views/customer/conversation/beta.blade.php` - Changed sort from `updated_at` to `created_at`

#### Additional Fixes
1. **Fixed orWhere query bug** - Changed broken query that didn't properly scope customer_id:
   ```php
   // BEFORE (broken):
   ->where(function ($q) { $q->whereIn('to', $phoneVariations); })
   ->orWhere(function ($q) { $q->whereIn('from', $phoneVariations); })
   
   // AFTER (correct):
   ->where(function ($q) use ($phoneVariations) {
       $q->whereIn('to', $phoneVariations)
         ->orWhereIn('from', $phoneVariations);
   })
   ```

2. **Changed message sorting** - Sort by `created_at` instead of `updated_at` to maintain proper chronological order

#### Lesson Learned
Always `unset()` reference variables after foreach loops in PHP. This is a classic PHP gotcha!

---

### Summary of Changes

| File | Change |
|------|--------|
| `docker-compose.yml` | Added CPU limits: queue-fair=0.3, queue=0.5 |
| `create-beta.blade.php` | Suppression list UI + JavaScript functions |
| `CampaignController.php` | `checkSuppressionList()` API endpoint |
| `RawCampaignContactsImport.php` | Filter suppressed contacts during import |
| `LargeExcelImportJob.php` | Pass suppressed contacts parameter |
| `routes/web.php` | Added suppression check route |

---

## 2026-02-10: Upload Errors, Campaign Status UI Mismatch, and Runtime Load Spike

### 1. Duplicate Check Upload Error After Restart - RESOLVED

#### Problem
- In `create-beta` upload flow, users saw:
  - `Error checking duplicates. Please try again.`
- Endpoint `/campaigns/check/duplicates` was returning 500 in nginx access logs.

#### Root Cause
- Log and writable-path permissions drifted after restart.
- `storage/logs` had files created under `agent` ownership/mode that blocked Laravel (`www-data`) from writing reliably.
- A host logrotate rule was recreating Nexus logs with wrong ownership.

#### Fix Applied
- Corrected Laravel writable paths:
  - `storage/`
  - `bootstrap/cache/`
- Set ownership to `www-data:www-data` and writable permissions.
- Fixed logrotate rule in `/etc/logrotate.d/system-cleanup` for Nexus logs:
  - `create 0664 www-data www-data`

#### Verification
- Upload validation started working again.
- Duplicate-check flow in campaign create screen recovered.

---

### 2. Customer Number Provisioning for Sender IDs - COMPLETED

#### Added Number Mapping for New Accounts
- Troy City Council (`customer_id=33`):
  - sender id `14695061667` was approved
  - added to `numbers` and linked in `customer_numbers`
- Kenith Gonzalez (`customer_id=34`):
  - sender id `12542675613` was approved
  - added to `numbers` and linked in `customer_numbers`

#### Capability Profile Used
- `sms_capability=yes`
- `mms_capability=yes`
- `voice_capability=yes`
- `whatsapp_capability=no`
- `dynamic_gateway_id=1`

---

### 3. Kenith Campaign Incident (`campaign_id=554`) - ANALYZED

#### Initial Failure Pattern
- Earlier failed run had error:
  - `.xls is not recognised as an OLE file`
- This indicates extension/content mismatch (non-valid legacy `.xls` payload).

#### Why UI Showed Pending/Active Incorrectly
- Campaign was actually completed in DB, but stale `import_fail_message` caused backend status HTML to return failure text.
- Frontend status parser did not map `failed` text, so it defaulted to `pending`.

#### Immediate Operational Cleanup
- Removed bad failed campaign (`id=553`) before re-run.
- For `id=554`, cleared stale `import_fail_message` and kept status `completed` so UI reflected final state.

---

### 4. Status Rendering Bug Fix - IMPLEMENTED

#### Files Updated
- `app/Http/Controllers/Customer/CampaignController.php`
- `resources/views/customer/campaign/index.blade.php`

#### Backend Change
- `Import Failed` badge is now shown only when status is actually:
  - `failed`, or
  - `importing` with error
- Completed campaigns no longer get overridden by stale error text.

#### Frontend Change
- `parseStatus()` now recognizes:
  - `failed`
  - `import failed`
- Prevents fallback to `pending` for failure text.

---

### 5. Runtime Slowdown During Send - ANALYZED (No Persistent Infra Change Yet)

#### Observed During Incident Window
- Very high system load and high MySQL/App CPU.
- Heavy webhook burst on:
  - `/api/webhooks/infobip/mms/delivery`
- Concurrent queue processing + webhook updates caused DB pressure.

#### Important Clarification
- CPU limits on workers were active, but aggregate concurrency still produced DB hotspot behavior.
- This was a throughput/contention event, not a single lock/deadlock blocker.

#### Post-incident State
- Campaign finished; backlog drained.
- Load returned to normal range.

---

### 6. Runtime Queue Scaling Adjustment (Live)

#### Live Scale Changes Applied
- `queue-fair`: `30 -> 25`
- `queue`: `5 -> 3`

#### Scope Note
- These were runtime scale operations via `docker compose up --scale ...`.
- This is live-state tuning; compose file source-of-truth was not rewritten in this step.

---

---

## 2026-02-12: MySQL 502% CPU - Queue Monitor Dashboard Killing DB

### Problem
- MySQL container at **502% CPU** during and after campaign sending
- Site slow/unstable
- Campaign 562 (Kevin's account, Customer 7) was running but the campaign itself wasn't the cause

### Investigation
1. `SHOW FULL PROCESSLIST` revealed dozens of slow queries stacking up (30-305 seconds each)
2. Three types of killer queries identified:
   - `getDuplicateAlerts()` - GROUP BY body, to with GROUP_CONCAT on 1.2M rows (30-83s each)
   - `COUNT(*) FROM sms_queues` - full table scans (8-37s each)
   - `COUNT(*) FROM failed_jobs WHERE failed_at > ?` - no index at all (305s!)
3. All queries traced to **Queue Monitor Dashboard** (`QueueMonitorController.php`)
4. Dashboard auto-refreshed every **30 seconds** via `setInterval`
5. Each refresh fired ~15 heavy queries, and they piled up because previous batch hadn't finished

### Root Cause
- `sms_queues` table grew to **1.2M rows** (875k in Jan, 331k in Feb so far)
- Queue Monitor Dashboard running unoptimized aggregate queries every 30s
- Missing standalone `created_at` index on `sms_queues` (existing composite indexes had it as second column, unusable for standalone date queries)
- Missing `failed_at` index on `failed_jobs` table (only had PRIMARY key)
- `whereDate('created_at', today())` wraps column in `date()` function, preventing index use

### Fixes Applied

#### 1. Disabled duplicate alerts query
**File:** `app/Http/Controllers/QueueMonitorController.php`
- Replaced `$this->getDuplicateAlerts()` call with static empty response
- This was the single worst query (GROUP BY + GROUP_CONCAT on 1.2M rows)
- **Result: MySQL dropped from 502% to 1.78% immediately**

#### 2. Disabled auto-refresh on Queue Monitor Dashboard
**File:** `resources/views/queue/dashboard.blade.php`
- Removed `setInterval(updateDashboard, 30000)` and countdown timer
- Dashboard now loads data once on page visit; refresh browser manually for updates
- Prevents query pileup entirely

#### 3. Added missing database indexes
```sql
CREATE INDEX idx_created_at ON sms_queues(created_at);
CREATE INDEX idx_failed_at ON failed_jobs(failed_at);
```
- These speed up date-range queries on both tables
- No data modified, no impact on customer-facing features

#### 4. Scaled fair queue workers from 25 to 30
- `docker compose up -d --scale queue-fair=30`
- Also brought up queue-4 and queue-5 (were in compose file but not running)
- **Total: 30 fair + 5 regular = 35 queue workers**

### Results
| Metric | Before | After |
|--------|--------|-------|
| MySQL CPU | 502% | **0.61%** |
| Slowest query | 305s (failed_jobs count) | Sub-second |
| Dashboard query load | ~15 queries every 30s | Queries only on manual page refresh |
| Fair queue workers | 25 | 30 |

### Files Changed
| File | Change |
|------|--------|
| `app/Http/Controllers/QueueMonitorController.php` | Disabled `getDuplicateAlerts()` DB query |
| `resources/views/queue/dashboard.blade.php` | Removed 30s auto-refresh |

### Still Recommended
- Fix `whereDate()` queries in `getPerformanceMetrics()` to use range queries instead (so new `created_at` index can be used)
- Add caching to `getStats()` response
- Increase InnoDB buffer pool size

---

*Last updated: 2026-02-12*
