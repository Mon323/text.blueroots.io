# Nexus SMS V2.2 Deployment Guide

**Version:** 2.2 "Smart Import"
**Created:** January 7, 2026
**Last Updated:** January 7, 2026

---

## Pre-Deployment Checklist

### 1. Backup Verification
- [ ] Database backup completed
- [ ] Code backup completed
- [ ] Backup location: `/opt/nexus-sms/backups/`

### 2. Permission Checks (CRITICAL)

Run BEFORE deployment to verify directory permissions:

```bash
# Check storage directories
docker exec nexus-sms-app-prod ls -la /var/www/storage/
docker exec nexus-sms-app-prod ls -la /var/www/storage/app/
docker exec nexus-sms-app-prod ls -la /var/www/storage/logs/
docker exec nexus-sms-app-prod ls -la /var/www/bootstrap/cache/

# Check public uploads (KNOWN ISSUE - must be writable)
docker exec nexus-sms-app-prod ls -la /var/www/public/uploads/
```

**Required Permissions:**
| Directory | Owner | Permissions |
|-----------|-------|-------------|
| `/var/www/storage/` | www-data:www-data | 775 |
| `/var/www/storage/app/` | www-data:www-data | 775 |
| `/var/www/storage/logs/` | www-data:www-data | 775 |
| `/var/www/bootstrap/cache/` | www-data:www-data | 775 |
| `/var/www/public/uploads/` | www-data:www-data | 775 |

### 3. Fix Permissions Script

```bash
#!/bin/bash
# fix-permissions.sh - Run inside container or via docker exec

# Storage directories
chown -R www-data:www-data /var/www/storage
chmod -R 775 /var/www/storage

# Bootstrap cache
chown -R www-data:www-data /var/www/bootstrap/cache
chmod -R 775 /var/www/bootstrap/cache

# Public uploads (for file imports)
mkdir -p /var/www/public/uploads
chown -R www-data:www-data /var/www/public/uploads
chmod -R 775 /var/www/public/uploads

# Temp directory for smart import
mkdir -p /var/www/storage/app/temp
chown -R www-data:www-data /var/www/storage/app/temp
chmod -R 775 /var/www/storage/app/temp

echo "Permissions fixed successfully"
```

---

## Deployment Steps

### Step 1: Enable Maintenance Mode

```bash
docker exec nexus-sms-app-prod php artisan down \
    --message="Upgrading to V2.2. Back in 15 minutes." \
    --retry=300
```

### Step 2: Stop Queue Workers

```bash
docker exec nexus-sms-app-prod php artisan queue:restart
sleep 30  # Wait for in-progress jobs
```

### Step 3: Deploy Code

```bash
cd /opt/nexus-sms/nexus-sms

# Pull latest code
rsync -avz --delete \
    --exclude='.env' \
    --exclude='storage/logs/*' \
    --exclude='storage/framework/cache/*' \
    --exclude='storage/framework/sessions/*' \
    --exclude='storage/framework/views/*' \
    --exclude='vendor/' \
    --exclude='node_modules/' \
    /home/agent/bluesms/nexus-sms/ /opt/nexus-sms/nexus-sms/
```

### Step 4: Run Migrations

```bash
docker exec nexus-sms-app-prod php artisan migrate --force
```

**Expected Migrations:**
- `2026_01_08_000001_add_v22_performance_indexes.php`
- `2026_01_08_000004_create_phone_flags_table.php`

### Step 5: Fix Permissions (CRITICAL)

```bash
# Run permission fixes
docker exec nexus-sms-app-prod bash -c '
    chown -R www-data:www-data /var/www/storage
    chmod -R 775 /var/www/storage
    chown -R www-data:www-data /var/www/bootstrap/cache
    chmod -R 775 /var/www/bootstrap/cache
    mkdir -p /var/www/public/uploads
    chown -R www-data:www-data /var/www/public/uploads
    chmod -R 775 /var/www/public/uploads
    mkdir -p /var/www/storage/app/temp
    chown -R www-data:www-data /var/www/storage/app/temp
    chmod -R 775 /var/www/storage/app/temp
'
```

### Step 6: Clear Caches

```bash
docker exec nexus-sms-app-prod php artisan config:clear
docker exec nexus-sms-app-prod php artisan cache:clear
docker exec nexus-sms-app-prod php artisan route:clear
docker exec nexus-sms-app-prod php artisan view:clear
docker exec nexus-sms-app-prod php artisan config:cache
docker exec nexus-sms-app-prod php artisan route:cache
```

### Step 7: Start Services

```bash
docker-compose up -d
```

### Step 8: Verify Services

```bash
# Check all containers running
docker-compose ps

# Check app health
curl -I https://text.blueroots.io/admin/login
```

### Step 9: Disable Maintenance Mode

```bash
docker exec nexus-sms-app-prod php artisan up
```

---

## Post-Deployment Validation

### Permission Validation Tests

```bash
# Test 1: Can write to storage
docker exec nexus-sms-app-prod bash -c 'echo "test" > /var/www/storage/test.txt && rm /var/www/storage/test.txt && echo "Storage: OK"'

# Test 2: Can write to uploads
docker exec nexus-sms-app-prod bash -c 'echo "test" > /var/www/public/uploads/test.txt && rm /var/www/public/uploads/test.txt && echo "Uploads: OK"'

# Test 3: Can write to temp
docker exec nexus-sms-app-prod bash -c 'echo "test" > /var/www/storage/app/temp/test.txt && rm /var/www/storage/app/temp/test.txt && echo "Temp: OK"'
```

### Feature Validation Tests

| Test | URL/Action | Expected Result |
|------|------------|-----------------|
| Admin Login | POST /admin/login | 302 redirect |
| Dashboard | GET /admin/dashboard-redesigned | 200 OK |
| Chat Load | GET /customer/chat | < 1 second, < 10 XHR requests |
| Contact Search | Search in chat | Only customer's contacts returned |
| File Import | Upload CSV in campaign/create-beta | File uploads successfully |
| Smart Import | /smart-import/status | Services healthy |

### Database Validation

```bash
# Verify indexes created
docker exec nexus-sms-mysql-prod mysql -u root -proot_password nexus_sms -e "
SHOW INDEX FROM sms_queues WHERE Key_name LIKE 'idx_%';
SHOW INDEX FROM message_logs WHERE Key_name LIKE 'idx_%';
SHOW INDEX FROM contacts WHERE Key_name LIKE 'idx_%';
"

# Verify phone_flags table
docker exec nexus-sms-mysql-prod mysql -u root -proot_password nexus_sms -e "DESCRIBE phone_flags;"
```

---

## Known Issues & Fixes

### Issue 1: Unable to write to uploads directory

**Error:** `Unable to write in the "/var/www/public/uploads" directory`

**Cause:** Directory doesn't exist or wrong permissions

**Fix:**
```bash
docker exec nexus-sms-app-prod bash -c '
    mkdir -p /var/www/public/uploads
    chown -R www-data:www-data /var/www/public/uploads
    chmod -R 775 /var/www/public/uploads
'
```

**Prevention:** Add to docker-compose.yml as a volume:
```yaml
volumes:
  - ./public/uploads:/var/www/public/uploads
```

### Issue 2: Storage permission denied after container restart

**Cause:** Container recreated without persistent permissions

**Fix:** Add to Dockerfile or entrypoint:
```dockerfile
RUN chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache
```

### Issue 3: Smart Import pandas service not responding

**Check:**
```bash
curl http://localhost:8001/health
docker logs nexus-pandas-microservice --tail 50
```

**Fix:**
```bash
docker-compose restart pandas-microservice
```

---

## Rollback Procedure

If critical issues are discovered:

```bash
# 1. Enable maintenance mode
docker exec nexus-sms-app-prod php artisan down

# 2. Restore code from backup
tar -xzf /opt/nexus-sms/backups/nexus-sms-2.2-upgrade-backup-*/code.tar.gz -C /opt/nexus-sms/

# 3. Rollback migrations
docker exec nexus-sms-app-prod php artisan migrate:rollback --step=2

# 4. Clear caches
docker exec nexus-sms-app-prod php artisan config:clear
docker exec nexus-sms-app-prod php artisan cache:clear

# 5. Disable maintenance mode
docker exec nexus-sms-app-prod php artisan up
```

---

## V2.2 Features Deployed

| Feature | Status | Notes |
|---------|--------|-------|
| N+1 Query Fixes (B1, B2) | ✅ | Chat loads 100x faster |
| Security Fix (B3) | ✅ | Contact search scoped to customer |
| Bulk Delete Optimization (B4) | ✅ | 4n queries → 4 queries |
| Memory Optimization (B5) | ✅ | count() instead of get() |
| Database Indexes (B6) | ✅ | 11 new composite indexes |
| Message Validation (C1) | ✅ | GSM-7/UCS-2 detection |
| Delivery Report Analyzer (C2) | ✅ | Landline/VOIP detection |
| MMS Image Optimizer (C3) | ✅ | Carrier-specific limits |
| Smart Import (A1-A4) | ✅ | CloudConvert + Pandas |

---

*Last Updated: January 7, 2026*
