# SAM Findings - Incident Reports

## 2026-01-17: Brandon Campaign 386 - Orphaned Messages

### Summary
Campaign ID 386 ("Brandon 16-jan FUll send 1st 40k without CA") had 4,414 messages stuck in "pending" status that were never dispatched to the Redis queue.

### Timeline
- **00:58:06** - Campaign created
- **01:04:00** - Message creation started
- **01:04:45** - First ~35,000 messages created and dispatched to queue
- **01:04:46-01:04:51** - Last 4,414 messages created but NEVER dispatched
- Campaign status remained "running" indefinitely

### Message Breakdown
| Status | Count | Notes |
|--------|-------|-------|
| Delivered | 24,699 | Successfully sent |
| Failed | 9,726 | Delivery failures (carrier rejections) |
| Sent | 575 | In transit at time of analysis |
| **Pending (orphaned)** | **4,414** | Never queued - ROOT CAUSE |

### Root Cause Analysis
The batch dispatch job only picked up messages up to ID 1047098. Messages created in the final 5 seconds (IDs 1047099-1051512) were:
1. Inserted into `sms_queues` table
2. But never dispatched to Redis queue for processing

**Likely causes:**
- Race condition between message creation and batch dispatch
- Campaign chunking logic missed final batch
- Possible timeout during large file processing

### Why Other Campaigns Worked
Campaigns 387, 388, 389 (same day) completed successfully because they were smaller and finished within a single batch window.

### Resolution
Pending messages cancelled (status changed to "cancelled") to allow campaign to complete.

### Prevention
The planned **Fair Queue Worker** system (see `queue-fair-worker-plan.md`) would help by:
- Per-customer queue isolation
- Better batch tracking
- Registry of active queues that won't miss messages

### Related Issues
- PHP-FPM was running with only 5 workers (should be 25) - fixed by mounting `www.conf`
- MySQL CPU at 279% during campaign - caused website slowness/timeouts

---

## Infrastructure Fixes Applied (2026-01-17)

### PHP-FPM Workers
- **Issue:** `docker/php/www.conf` configured 25 workers but wasn't mounted
- **Container was using:** Default 5 workers
- **Fix:** Added volume mount in docker-compose.yml:
  ```yaml
  - ./docker/php/www.conf:/usr/local/etc/php-fpm.d/www.conf
  ```
- **Result:** Now running 25 max workers

### Phone Number Assignment
- Assigned number **15127178063** to Stuart Whitlow (customer ID 21)
- Added to both `numbers` and `customer_numbers` tables
- Expires: 2027-01-16

---

*Last updated: 2026-01-17*
