# System Architecture

## High-Level Overview

```
┌─────────────────────────────────────────────────────────────────────────┐
│                         CLOUDFLARE TUNNEL                                │
│                      (text.blueroots.io:443)                            │
└─────────────────────────────────────────────────────────────────────────┘
                                    │
                                    ▼
┌─────────────────────────────────────────────────────────────────────────┐
│                           NGINX CONTAINER                                │
│                    (SSL Termination, Reverse Proxy)                     │
│                         Port 80 → 443 redirect                          │
└─────────────────────────────────────────────────────────────────────────┘
                                    │
                    ┌───────────────┴───────────────┐
                    ▼                               ▼
┌──────────────────────────────┐    ┌──────────────────────────────┐
│       APP CONTAINER          │    │      QUEUE CONTAINER         │
│     (Laravel PHP-FPM)        │    │   (5 Supervisor Workers)     │
│                              │    │                              │
│  ┌────────────────────────┐  │    │  ┌────────────────────────┐  │
│  │     Controllers        │  │    │  │      SendSms Job       │  │
│  │         ↓              │  │    │  │     BatchSendSms       │  │
│  │      Services          │  │    │  │   CampaignCreateJob    │  │
│  │         ↓              │  │    │  └────────────────────────┘  │
│  │    SmsProviders        │  │    │              │               │
│  └────────────────────────┘  │    │              ▼               │
└──────────────────────────────┘    │    ┌──────────────────┐      │
         │              │           │    │  SMS PROVIDERS   │      │
         │              │           │    │  (Infobip API)   │      │
         ▼              ▼           │    └──────────────────┘      │
┌─────────────┐  ┌─────────────┐    └──────────────────────────────┘
│   MYSQL     │  │    REDIS    │
│  Container  │  │  Container  │
│  (Port 3306)│  │ (Port 6379) │
└─────────────┘  └─────────────┘
```

## Docker Services

### Production (docker-compose.yml)

| Service | Container Name | Port | Purpose |
|---------|---------------|------|---------|
| app | nexus-sms-app-prod | 9000 | Laravel PHP-FPM |
| nginx | nexus-sms-nginx-prod | 80, 443 | Web server + SSL |
| mysql | nexus-sms-mysql-prod | 3306 | Database |
| redis | nexus-sms-redis-prod | 6379 | Queue backend |
| queue | nexus-sms-queue-prod | - | 5 queue workers |

### Development (docker-compose.dev.yml)

| Service | Container Name | Port | Purpose |
|---------|---------------|------|---------|
| app | nexus-sms-app-dev | 9000 | Laravel PHP-FPM |
| nginx | nexus-sms-nginx-dev | 8081 | Web server (HTTP) |
| mysql | nexus-sms-mysql-dev | 3307 | Separate dev DB |
| redis | nexus-sms-redis-dev | 6380 | Separate dev Redis |
| queue | nexus-sms-queue-dev | - | Queue workers |

## Message Flow

### Outbound SMS/MMS

```
1. User creates campaign
         │
         ▼
2. Controller validates & stores
         │
         ▼
3. CampaignCreateJob dispatched to queue
         │
         ▼
4. Job chunks contacts (500 per batch)
         │
         ▼
5. SendSms/BatchSendSms jobs created
         │
         ▼
6. Worker picks up job
         │
         ▼
7. SmsProvider (Infobip) sends via API
         │
         ▼
8. Response stored in message_logs
         │
         ▼
9. Webhook receives delivery status
```

### Inbound SMS (Two-Way)

```
1. Recipient replies to SMS
         │
         ▼
2. Infobip sends webhook to /api/webhooks/infobip/sms/inbound
         │
         ▼
3. WebhookController validates signature
         │
         ▼
4. InboundMessageProcessor handles message
         │
         ▼
5. ConversationThread updated
         │
         ▼
6. Auto-reply triggered if configured
```

## Network Configuration

### Internal Docker Network
- Network: `nexus-sms-prod-network`
- Services communicate via container names
- MySQL/Redis not exposed externally

### External Access

**Cloudflare Tunnel Configuration**:
- **Tunnel ID**: `d4042839-f9c9-4d12-89f3-dfced53e35d8`
- **Hostname**: `text.blueroots.io`
- **Account ID**: `fa4bfe60487f7b8a89d75cc64badec26`
- **Zone ID**: `5e99d86989654ae89bac8cc09fcacff`
- **Backend Service**: `https://172.20.0.6:443` (nginx container)
- **Config File**: `/etc/cloudflared/config.yml`
- **Service**: `cloudflared-text-blueroots.service`

**SSL Certificates**:
- Provider: Let's Encrypt
- Certificate Path: `/etc/letsencrypt/live/text.blueroots.io/`
- Auto-renewal via Cloudflare DNS-01 challenge
- HTTP automatically redirects to HTTPS

## File Storage

### MMS Files
```
Upload → MmsFileProcessor → LinodeObjectStorage → CDN URL
                │
                ├── Convert WEBP/BMP → JPEG
                ├── Resize large images
                └── Optimize compression
```

### CDN Configuration
- Bucket: `nexusmms`
- Region: `us-southeast-1`
- Endpoint: `us-southeast-1.linodeobjects.com`
- Public URL: `https://nexusmms.us-southeast-1.linodeobjects.com/mms/`

## Queue Architecture

### Redis Configuration
- Connection: `redis` (container name)
- Database: 0
- Queue names: `default`, `high`, `low`

### Supervisor (5 Workers)
```ini
[program:queue-worker]
process_name=%(program_name)s_%(process_num)02d
command=php artisan queue:work redis --sleep=3 --tries=3 --max-time=3600
numprocs=5
```

## Database Schema Overview

### Core Tables
- `customers` - Multi-tenant customer accounts
- `campaigns` - SMS/MMS campaign definitions
- `contacts` / `contact_groups` - Contact management
- `sms_queues` - Pending/processing messages
- `message_logs` - Delivery history

### Two-Way Messaging Tables
- `inbound_messages` - Received messages
- `conversation_threads` - Unified conversations
- `infobip_numbers` - Provisioned phone numbers

### Billing Tables
- `plans` / `customer_plans` - Subscription plans
- `transactions` - Payment history
- `message_costs` - Per-message costs

## Environment Configuration

### Key Environment Variables
```bash
APP_ENV=production
APP_DEBUG=false
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=mysql
DB_DATABASE=nexus_sms

REDIS_HOST=redis
QUEUE_CONNECTION=redis

# Infobip
INFOBIP_BASE_URL=https://yp1yep.api.infobip.com
INFOBIP_API_KEY=xxx

# Linode CDN
LINODE_ACCESS_KEY=xxx
LINODE_SECRET_KEY=xxx
LINODE_BUCKET=nexusmms
```

---

*Last Updated: January 7, 2026*
