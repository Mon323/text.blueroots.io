# Nexus SMS Platform - Development Documentation

## 🚀 CURRENT STATUS: PRODUCTION READY

### **System Overview**
Professional SMS/MMS platform with Infobip integration, modern UI/UX redesign, and enterprise monitoring.

---

## 🎯 **LATEST FIXES (Dec 2025)**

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
- **Security**: TLS 1.2/1.3 with modern cipher suites, HSTS, security headers enabled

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
- **Queue**: Redis with supervisor worker
- **Database**: MySQL 8.0 with performance optimizations
- **CDN**: Linode Object Storage for MMS files
- **SSL**: Let's Encrypt with auto-renewal
- **Network**: Cloudflare tunnel + Docker bridge networking

## 🌐 **PRODUCTION NETWORKING CONFIGURATION**

### **Docker Port Mapping**
```yaml
ports:
  - "127.0.0.1:80:80"           # Local HTTP access
  - "45.33.5.113:80:80"         # External HTTP access
  - "127.0.0.1:443:443"         # Local HTTPS access
  - "45.33.5.113:443:443"       # External HTTPS access
```

### **Cloudflare Tunnel Configuration**
- **Tunnel ID**: `d4042839-f9c9-4d12-89f3-dfced53e35d8`
- **Domain**: `text.blueroots.io`
- **Backend Service**: `https://172.20.0.5:443` (direct container IP)
- **Host Header**: `text.blueroots.io`
- **TLS Verification**: Disabled (`noTLSVerify: true`)
- **Service File**: `/etc/cloudflared/config.yml`
- **Systemd Service**: `cloudflared-text-blueroots.service`

### **Docker Network Topology**
- **Network Name**: `nexus-sms_nexus-sms-prod-network`
- **Subnet**: `172.20.0.0/16`
- **Container IPs**:
  - Nginx: `172.20.0.5:443` (primary tunnel target)
  - Laravel App: `172.20.0.2:9000`
  - MySQL: `172.20.0.3:3306`
  - Redis: `172.20.0.4:6379`

### **Port Access Summary**
- **Public HTTPS**: `text.blueroots.io:443` → Cloudflare → `172.20.0.5:443`
- **Direct HTTP**: `45.33.5.113:80` → nginx (redirects to HTTPS)
- **Direct HTTPS**: `45.33.5.113:443` → nginx (SSL termination)
- **Local Development**: `127.0.0.1:80/443` → nginx (localhost access)
- **VPN Isolation**: `10.121.15.240:443` → Teleport (separate service)

## 🔑 **ADMIN ACCESS**
- **Email**: `jefferson@heimdallstrategy.com`
- **Password**: `Year30careful!`
- **URL**: `https://text.blueroots.io/admin/login`

---

*Last Updated: August 2025 - System Architecture Review*