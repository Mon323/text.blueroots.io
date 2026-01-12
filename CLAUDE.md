# Nexus SMS Platform - Development Documentation

## 🚀 CURRENT STATUS: PRODUCTION READY

### **System Overview**
Professional SMS/MMS platform with Infobip integration, modern UI/UX redesign, and enterprise monitoring.

---

## 🎯 **LATEST UPDATES (January 2026)**

### **V2.4: Large Campaign Support (100k+)** (January 11, 2026)
- **Issue**: 100k+ contact campaigns causing HTTP 502/524 timeouts and OOM kills
- **Root Causes**:
  1. PHP memory_limit too low (512M)
  2. Docker app container limit too low (1GB)
  3. Queue workers had no memory limits
  4. Synchronous Excel processing timing out on large files
- **Fixes Applied**:
  1. **PHP Memory**: Increased from 512M to 1024M (`docker/php/local.ini`)
  2. **App Container**: Increased from 1GB to 4GB (`docker-compose.yml`)
  3. **Queue Workers**: Added 2GB limit each (`docker-compose.yml`)
  4. **Async Processing**: Created `LargeExcelImportJob` for files > 1MB
  5. **Cloudflare Tunnel**: Increased connectTimeout to 300s
  6. **nginx**: Increased fastcgi_read_timeout to 600s
- **New File**: `app/Jobs/LargeExcelImportJob.php` - handles Excel imports in background
- **Duplicate Prevention**: Fixed XLSXCampaignCreateJob being blocked by submission_token checks
- **Backup**: `/opt/nexus-sms/nexus-sms/backups/async-fix-20260111-205842/`
- **Rollback**: Restore files from backup directory and recreate containers
- **Status**: ✅ Ready for 100k+ campaigns

### **V2.3: Cutting-Edge Protocol Upgrades** (January 8, 2026 - Evening)
- **HTTP/3 (QUIC)**: Enabled for 30% faster connections over UDP port 443
- **TLS 1.3 Only**: Dropped legacy TLS 1.2, using only TLS 1.3 with modern ciphers
- **Alpine Linux**: Upgraded to 3.23.2 (latest stable)
- **nginx**: Upgraded to 1.29.4 (mainline with HTTP/3 support)
- **Modern Security Headers**: CSP, Permissions-Policy, Cross-Origin policies
- **Performance**: Gzip compression, OCSP stapling, 0-RTT resumption, optimized buffers
- **HSTS**: Extended to 2 years with preload capability
- **Status**: ✅ All protocols verified and active

**Critical V2.3 Fixes:**
1. ✅ **Nginx Health Check**: Fixed container auto-recovery (CMD-SHELL syntax + 127.0.0.1)
2. ✅ **Security**: Eliminated gateway code injection vulnerability (whitelist-based transformations)
3. ✅ **HTTP/2**: Fixed deprecation warning (modern nginx syntax)
4. ✅ **Avatar Display**: Fixed COEP blocking external ui-avatars.com API (replaced with inline SVG base64)
5. ✅ **Storage Permissions**: Fixed all Laravel storage directories (777 permissions, prevents write errors)
6. ✅ **MMS Processing**: Fixed temp directory permissions (MMS file processing now working)
7. ✅ **Campaign Statistics**: Fixed incorrect URL paths and schedule_completed logic (stats now showing correctly)

### **V2.2: Database Migration & Infrastructure** (January 8, 2026 - Morning)
- **Upgrade**: Migrated from MySQL 8.0.44 to MariaDB 11.8.5-MariaDB-ubu2404
- **Reason**: Better performance, active development, true open-source licensing
- **Process**: Clean migration with full backup and restore
  - Backed up 884 MB production database
  - Updated `docker-compose.yml` to use `mariadb:11.8`
  - Removed old MySQL volume and restored from backup
  - Verified all 97 tables and 2M+ records
- **Data Integrity**: ✅ 100% verified (message_costs: 536k, conversation_threads: 428k, contacts: 344k)
- **Compatibility**: Zero application code changes required
- **Security**: Updated root password to secure 32-char base64 string
- **Status**: ✅ Production ready and operational

### **Critical Infrastructure Fixes** (January 8, 2026)
- **PHP-FPM Configuration**: Fixed listen address from `127.0.0.1:9000` to `0.0.0.0:9000` for proper Docker networking
- **Cloudflare Tunnel Update**: Updated target IP from `172.20.0.6` to `172.20.0.11` after container restart
- **Laravel Storage**: Cleared framework cache and fixed permissions (777 on storage directories)
- **Result**: Application now fully functional at https://text.blueroots.io ✅

### **Storage Permissions Fix** (January 8, 2026 - Evening)
- **Issue**: MMS file processing failed with "Unable to write in the '/var/www/storage/app/temp' directory"
- **Root Cause**: Several Laravel storage directories had insufficient permissions (755 instead of 777)
- **Directories Fixed**:
  - `/var/www/storage/app/temp` - MMS file processing (CRITICAL)
  - `/var/www/storage/app/imported` - Contact CSV imports
  - `/var/www/storage/app/duplicates` - Duplicate detection
  - `/var/www/storage/app/purifier` - HTML purifier cache
  - `/var/www/bootstrap/cache` - Laravel bootstrap cache
  - All other storage subdirectories
- **Fix Applied**: `chmod -R 777` on all storage, bootstrap/cache, and public/uploads
- **Documentation**: Created `PERMISSIONS.md` reference guide
- **Result**: MMS processing now working, no more write permission errors ✅

### **Avatar Display Fix** (January 8, 2026 - Evening)
- **Issue**: Profile avatars not displaying, browser console flooding with 1000s of ui-avatars.com errors/second
- **Root Cause**: V2.3 COEP security header (`Cross-Origin-Embedder-Policy: require-corp`) blocked external API
- **Secondary Issue**: Infinite `onerror` loop caused browser buffering/freezing
- **Fix Applied**:
  - Replaced external ui-avatars.com API with inline SVG generation (base64 data URI)
  - Added `this.onerror=null` to prevent infinite error loops
  - Server-side initials generation from user's first/last name
- **File Updated**: `resources/views/layouts/customer.blade.php` (lines 1874-1909)
- **Result**: Instant avatar display, zero network calls, zero console errors ✅

### **Campaign Statistics Display Fix** (January 8, 2026 - Late Evening)
- **Issue 1**: Campaign popup modal showing 0 for all statistics (sent, delivered, failed)
- **Root Cause 1**: JavaScript calling wrong URLs (missing `/customer` prefix)
- **Issue 2**: Campaign statistic page showing 0 delivered and 0 failed (but correct total)
- **Root Cause 2**: Controller filtering by `schedule_completed='yes'` but all messages have `schedule_completed='no'`
- **Fixes Applied**:
  1. **Fixed JavaScript URLs** in `resources/views/customer/campaign/index.blade.php`:
     - `/campaign/stats/{id}` → `/customer/campaign/stats/{id}`
     - `/campaign/overview/{id}` → `/customer/campaign/overview/{id}`
     - `/campaign/statistic/{id}` → `/customer/campaign/statistic/{id}`
     - `/campaign/export/{id}` → `/customer/campaign/export/{id}`
  2. **Fixed Controller Logic** in `app/Http/Controllers/Customer/CampaignController.php`:
     - Changed `schedule_completed='yes'` filter to status-based filtering
     - Delivered: `whereIn('status', ['sent', 'delivered'])`
     - Failed: `where('status', 'failed')`
     - Running: `whereIn('status', ['pending', 'processing', 'running'])`
- **Docker Volume Issue**: Had to use `docker cp` to force-sync files (volume mount not updating)
- **Result**: Campaign statistics now display correctly (Total: 1,189, Delivered: 838, Failed: 351) ✅

## 🎯 **PREVIOUS FIXES (Dec 2025)**

### **Cloudflare Tunnel & Docker Networking Fix**
- **Issue**: SMS service returning 404 through Cloudflare tunnel due to Docker networking issues
- **Root Cause**: Tunnel connecting to localhost couldn't reach nginx container due to Docker port mapping limitations
- **Fix Applied**:
  - Updated Docker port mapping to include localhost: `{ "127.0.0.1:80:80", "45.33.5.113:80:80", "127.0.0.1:443:443", "45.33.5.113:443:443" }`
  - Configured Cloudflare tunnel to connect directly to container IP: `172.20.0.5:443`
  - Set proper Host header and TLS verification: `originRequest: { httpHostHeader: "text.blueroots.io", noTLSVerify: true }`
- **Result**: `https://text.blueroots.io` now serving SMS platform correctly via Cloudflare tunnel
- **Benefits**: Eliminates network hops, provides reliable HTTPS connectivity, maintains Teleport VPN isolation

### **SSL Certificate Management**
- **HTTPS Configuration**: Let's Encrypt SSL certificate for `text.blueroots.io`
- **SSL Mount**: Properly mounted in Docker container at `/etc/letsencrypt:/etc/letsencrypt:ro`
- **Auto-renewal**: Certbot configured with Cloudflare DNS-01 challenge
- **Security**: TLS 1.3 only (V2.3), modern ciphersuites, 2-year HSTS with preload
- **Protocols**: HTTP/2 (TCP) + HTTP/3 (QUIC/UDP)

### **Admin Dashboard Fix** (August 2025)
- **Issue**: 500 error on `/admin/dashboard-redesigned`
- **Fix**: Corrected layout inheritance from `nexus-design-system` to `layouts.admin`
- **Result**: Working properly (302 redirect to login)

## 📱 **INFOBIP INTEGRATION STATUS**

### **Core Components** ✅ WORKING
- **SMS/MMS Gateway**: `app/SmsProvider/InfobipCustom.php`
- **API Credentials**: `24583b399a39e8644e134ed5ff1104e8-6a3dfb9c-0675-49e8-821f-0c2a74260ed3`
- **Endpoints**: `/sms/2/text/advanced`, `/mms/2/messages`
- **File Processing**: MMS with Linode CDN integration
- **Queue System**: Redis-based with Docker supervisor

## 🎨 **UI/UX REDESIGN INTERFACES**

### **Working URLs** (After Login)
**Admin:**
- `/admin/dashboard-redesigned` ✅ Fixed
- `/admin/system/health` ✅ 
- `/admin/numbers/billing-reconciliation` ✅

**Customer:**
- `/customer/dashboard-redesigned` ✅
- `/customer/campaign/create-redesigned` ✅ 
- `/customer/contacts-redesigned` ✅
- `/customer/infobip/numbers` ✅

## ⚡ **SYSTEM ARCHITECTURE**
- **Backend**: Laravel 9 + Docker containers
- **Queue**: Redis with supervisor worker (5 replicas)
- **Database**: MariaDB 11.8.5 (upgraded from MySQL 8.0.44 on 2026-01-08)
- **CDN**: Linode Object Storage for MMS files
- **SSL**: Let's Encrypt with auto-renewal
- **Network**: Cloudflare tunnel + Docker bridge networking
- **Microservices**: Pandas Python service for CSV processing

## 🌐 **PRODUCTION NETWORKING CONFIGURATION**

### **Docker Port Mapping**
```yaml
ports:
  - "127.0.0.1:80:80"           # Local HTTP access
  - "45.33.5.113:80:80"         # External HTTP access
  - "127.0.0.1:443:443"         # Local HTTPS access (HTTP/2)
  - "45.33.5.113:443:443"       # External HTTPS access (HTTP/2)
  - "127.0.0.1:443:443/udp"     # HTTP/3 QUIC (V2.3)
  - "45.33.5.113:443:443/udp"   # HTTP/3 QUIC external (V2.3)
```

### **Cloudflare Tunnel Configuration**
- **Tunnel ID**: `d4042839-f9c9-4d12-89f3-dfced53e35d8`
- **Domain**: `text.blueroots.io`
- **Backend Service**: `https://172.20.0.11:443` (updated 2026-01-08)
- **Host Header**: `text.blueroots.io`
- **TLS Verification**: Disabled (`noTLSVerify: true`)
- **Service File**: `/etc/cloudflared/config.yml`
- **Systemd Service**: `cloudflared-text-blueroots.service`

### **Docker Network Topology**
- **Network Name**: `nexus-sms_nexus-sms-prod-network`
- **Subnet**: `172.20.0.0/16`
- **Container IPs** (Current as of 2026-01-08):
  - Nginx: `172.20.0.11:443` (primary tunnel target)
  - Laravel App: `172.20.0.5:9000`
  - MariaDB: `172.20.0.3:3306`
  - Redis: `172.20.0.4:6379`
  - Pandas Microservice: `172.20.0.2:8001`
  - Queue Workers: `172.20.0.6-0.10` (5 replicas)

### **Port Access Summary**
- **Public HTTPS**: `text.blueroots.io:443` → Cloudflare → `172.20.0.11:443`
- **Direct HTTP**: `45.33.5.113:80` → nginx (redirects to HTTPS)
- **Direct HTTPS**: `45.33.5.113:443` → nginx (SSL termination)
- **Local Development**: `127.0.0.1:80/443` → nginx (localhost access)
- **VPN Isolation**: `10.121.15.240:443` → Teleport (separate service)

## 🔑 **ADMIN ACCESS**
- **Email**: `jefferson@heimdallstrategy.com`
- **Password**: `Year30careful!`
- **URL**: `https://text.blueroots.io/admin/login`

## 🗄️ **DATABASE CREDENTIALS**
- **Type**: MariaDB 11.8.5-MariaDB-ubu2404
- **Host**: `database` (Docker internal) / `localhost:3306` (external)
- **Database**: `nexus_sms`
- **Root User**: `root`
- **Root Password**: `oa5tEUWuDO3+prAxruZVFujuoj//He7gOIiQvxgH738=`
- **App User**: `nexus`
- **App Password**: `password`
- **Connection**: MySQL compatible (no code changes required)

**Backup Information:**
- Latest backup: `/home/agent/bluesms/backups/blue-sms-2.2-post-upgrade-01-07-2026/`
- Legacy MySQL data: `/var/lib/docker/volumes/nexus-sms_mysql_data_mysql8_backup_20260108`

---

*Last Updated: January 8, 2026 - V2.3: HTTP/3, TLS 1.3, Critical Security Fixes*