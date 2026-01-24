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

*Last updated: 2026-01-24*
