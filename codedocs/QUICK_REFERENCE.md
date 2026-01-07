# Quick Reference Guide

## Docker Commands

### Production

```bash
# Start all services
docker-compose up -d

# Stop all services
docker-compose down

# View logs
docker-compose logs -f app
docker-compose logs -f queue
docker-compose logs -f nginx

# Restart specific service
docker-compose restart app
docker-compose restart queue

# Shell access
docker exec -it nexus-sms-app-prod bash
docker exec -it nexus-sms-mysql-prod mysql -u root -p
```

### Development

```bash
# Start dev environment
docker-compose -f docker-compose.dev.yml up -d

# Stop dev environment
docker-compose -f docker-compose.dev.yml down

# Dev shell access
docker exec -it nexus-sms-app-dev bash
```

---

## Artisan Commands

### Queue Management

```bash
# Check queue status
php artisan queue:work --once

# View failed jobs
php artisan queue:failed

# Retry failed job
php artisan queue:retry {id}

# Retry all failed
php artisan queue:retry all

# Clear failed jobs
php artisan queue:flush

# Restart workers (after code changes)
php artisan queue:restart
```

### Cache Management

```bash
# Clear all caches
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Rebuild caches
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Clear everything
php artisan optimize:clear
```

### Database

```bash
# Run migrations
php artisan migrate

# Rollback last migration
php artisan migrate:rollback

# Fresh database (WARNING: destroys data)
php artisan migrate:fresh --seed

# Database status
php artisan migrate:status
```

### Custom Commands

```bash
# System optimization
php artisan nexus:optimize all
php artisan nexus:optimize cache
php artisan nexus:optimize database
php artisan nexus:optimize queue

# Phone validation test
php artisan test:phone-validation
php artisan test:phone-validation --batch
php artisan test:phone-validation --scrubbing

# Gateway authorization test
php artisan test:gateway-auth {customer_id} {gateway_id}
```

---

## Database Queries

### Queue Status

```sql
-- Pending messages count
SELECT COUNT(*) FROM sms_queues WHERE status = 'pending';

-- Messages by status
SELECT status, COUNT(*) as count
FROM sms_queues
GROUP BY status;

-- Stuck jobs (running > 5 min)
SELECT * FROM sms_queues
WHERE status = 'running'
AND updated_at < NOW() - INTERVAL 5 MINUTE;

-- Recent failures
SELECT id, `to`, error, created_at
FROM sms_queues
WHERE status = 'failed'
ORDER BY created_at DESC
LIMIT 20;
```

### Campaign Analytics

```sql
-- Campaign message counts
SELECT
    c.name,
    COUNT(CASE WHEN ml.status = 'delivered' THEN 1 END) as delivered,
    COUNT(CASE WHEN ml.status = 'failed' THEN 1 END) as failed,
    COUNT(*) as total
FROM campaigns c
LEFT JOIN message_logs ml ON c.id = ml.campaign_id
WHERE c.id = {campaign_id}
GROUP BY c.id;

-- Daily send volume
SELECT
    DATE(created_at) as date,
    COUNT(*) as messages
FROM message_logs
WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
GROUP BY DATE(created_at)
ORDER BY date;
```

### Customer Data

```sql
-- Customer message stats
SELECT
    cu.name,
    COUNT(ml.id) as total_messages,
    SUM(CASE WHEN ml.status = 'delivered' THEN 1 ELSE 0 END) as delivered
FROM customers cu
LEFT JOIN message_logs ml ON cu.id = ml.customer_id
GROUP BY cu.id
ORDER BY total_messages DESC;
```

---

## Log Files

### Locations

```bash
# Laravel logs
/var/www/html/storage/logs/laravel.log

# Queue worker logs
/var/www/html/storage/logs/worker.log

# Nginx logs
/var/log/nginx/access.log
/var/log/nginx/error.log
```

### Viewing Logs

```bash
# Real-time Laravel log
tail -f storage/logs/laravel.log

# Last 100 errors
grep -i error storage/logs/laravel.log | tail -100

# Queue worker errors
grep -i error storage/logs/worker.log | tail -50
```

---

## API Endpoints

### Webhooks (No Auth)

| Method | Endpoint | Purpose |
|--------|----------|---------|
| GET | `/api/webhooks/health` | Health check |
| POST | `/api/webhooks/infobip/sms/delivery` | SMS delivery reports |
| POST | `/api/webhooks/infobip/mms/delivery` | MMS delivery reports |
| POST | `/api/webhooks/infobip/sms/inbound` | Inbound SMS |
| POST | `/api/webhooks/infobip/mms/inbound` | Inbound MMS |

### API (Token Auth)

| Method | Endpoint | Purpose |
|--------|----------|---------|
| POST | `/api/sms/send` | Send SMS |
| GET | `/api/sms/status/{id}` | Get message status |

---

## Environment Variables

### Required

```bash
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:xxx

DB_HOST=mysql
DB_DATABASE=nexus_sms
DB_USERNAME=root
DB_PASSWORD=xxx

REDIS_HOST=redis
QUEUE_CONNECTION=redis

INFOBIP_BASE_URL=https://yp1yep.api.infobip.com
INFOBIP_API_KEY=xxx
```

### Optional

```bash
LOG_LEVEL=warning
MAIL_MAILER=smtp
LINODE_ACCESS_KEY=xxx
LINODE_SECRET_KEY=xxx
```

---

## Common Issues & Fixes

### Queue Not Processing

```bash
# Check if workers are running
docker-compose ps queue

# Restart queue workers
docker-compose restart queue

# Check for errors
docker-compose logs queue | tail -50
```

### Messages Stuck in Pending

```bash
# Check queue depth
php artisan tinker
>>> DB::table('sms_queues')->where('status', 'pending')->count()

# Force restart workers
php artisan queue:restart
```

### Database Connection Failed

```bash
# Check MySQL is running
docker-compose ps mysql

# Test connection
docker exec -it nexus-sms-mysql-prod mysql -u root -p -e "SELECT 1"
```

### Permission Denied Errors

```bash
# Fix storage permissions
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
```

### Cache Issues

```bash
# Clear all caches
php artisan optimize:clear

# Regenerate autoload
composer dump-autoload
```

### Backup & Restore

```bash
# Database backup
mysqldump -u root -p nexus_sms | gzip > backup_$(date +%Y%m%d).sql.gz

# Database restore
gunzip < backup_YYYYMMDD.sql.gz | mysql -u root -p nexus_sms

# Full app backup (from host)
tar -czvf nexus_backup_$(date +%Y%m%d).tar.gz /opt/nexus-sms/nexus-sms

# Existing backups location
ls -la /opt/nexus-sms/backups/
```

---

## Useful Tinker Commands

```php
// Start tinker
php artisan tinker

// Check customer
Customer::find(1);

// Count pending messages
SmsQueue::where('status', 'pending')->count();

// Find recent failed messages
SmsQueue::where('status', 'failed')->latest()->take(10)->get();

// Check gateway settings
Server::find(1)->settings;

// Test phone validation
app(PhoneValidationService::class)->normalizePhoneNumber('1-817-666-2444');
```

---

## File Locations

### Configuration

| File | Purpose |
|------|---------|
| `.env` | Environment configuration |
| `docker-compose.yml` | Production Docker config |
| `docker-compose.dev.yml` | Development Docker config |
| `config/` | Laravel configuration |

### Key Code Files

| File | Purpose |
|------|---------|
| `app/Jobs/SendSms.php` | Main SMS sending job |
| `app/SmsProvider/InfobipCustom.php` | Primary SMS provider |
| `app/Services/InboundMessageProcessor.php` | Inbound message handling |
| `app/Http/Controllers/WebhookController.php` | Webhook endpoints |

### Docker Files

| File | Purpose |
|------|---------|
| `docker/nginx/conf.d/default.conf` | Nginx configuration |
| `docker/php/local.ini` | PHP configuration |
| `docker/supervisord.conf` | Queue worker config |

---

## Infobip Quick Reference

### Base URL
```
https://yp1yep.api.infobip.com
```

### SMS Endpoint
```
POST /sms/2/text/advanced
```

### MMS Endpoint
```
POST /mms/2/messages
```

### Authentication Header
```
Authorization: App {api_key}
```

### Phone Format
```
No + sign, digits only: 18176662444
```

---

*Last Updated: January 7, 2026*
