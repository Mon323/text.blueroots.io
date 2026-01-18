# Nexus SMS Platform - Code Documentation

## Quick Links
| Document | Description |
|----------|-------------|
| [ARCHITECTURE.md](./ARCHITECTURE.md) | System architecture & Docker setup |
| [MODELS.md](./MODELS.md) | Database models & schema |
| [SERVICES.md](./SERVICES.md) | Business logic services |
| [CONTROLLERS.md](./CONTROLLERS.md) | HTTP controllers & routes |
| [JOBS.md](./JOBS.md) | Queue jobs & background processing |
| [PROVIDERS.md](./PROVIDERS.md) | SMS/MMS gateway providers |
| [SECURITY.md](./SECURITY.md) | Security considerations |
| [QUICK_REFERENCE.md](./QUICK_REFERENCE.md) | Commands & quick reference |
| [QUALITY_AUDIT.md](./QUALITY_AUDIT.md) | Code quality & performance audit |

## Project Overview

**Nexus SMS** is a Laravel 10.x multi-tenant SMS/MMS marketing platform with:
- 50+ SMS gateway integrations (Infobip primary)
- Two-way messaging with conversation threading
- Campaign management & scheduling
- Contact management with groups
- MMS support with CDN file hosting
- Real-time delivery tracking via webhooks

## Tech Stack

| Component | Technology |
|-----------|------------|
| Framework | Laravel 10.x (PHP 8.2) |
| Database | MySQL 8.0 |
| Queue | Redis + 5 workers |
| Web Server | Nginx |
| Container | Docker Compose |
| CDN | Linode Object Storage |
| SSL | Let's Encrypt |
| Tunnel | Cloudflare |

## Production URLs

- **Domain**: https://text.blueroots.io
- **API Base**: https://yp1yep.api.infobip.com

## Key Metrics

| Metric | Count |
|--------|-------|
| Models | 86 |
| Services | 18 |
| Jobs | 15 |
| SMS Providers | 50 |
| Controllers | 44+ |

## Directory Structure

```
app/
├── Console/Commands/    # 21 Artisan commands
├── Http/Controllers/
│   ├── Admin/          # Admin panel controllers
│   └── Customer/       # Customer portal controllers (44 files)
├── Jobs/               # 15 queue jobs
├── Models/             # 86 Eloquent models
├── Services/           # 18 business logic services
├── SmsProvider/        # 50 SMS gateway integrations
└── Traits/             # Shared traits

config/                 # 24 configuration files
database/migrations/    # Database migrations
docker/                 # Docker configuration
routes/
├── web.php            # 826 lines of routes
└── api.php            # API routes
```

## Getting Started

```bash
# Start production
docker-compose up -d

# Start development
docker-compose -f docker-compose.dev.yml up -d

# View logs
docker-compose logs -f app

# Queue status
php artisan queue:failed
```

## Related Documentation

- **[../CLAUDE.md](../CLAUDE.md)** - Main project documentation (credentials, integrations)
- **[../nexus-sms/KNOWN_ISSUES.md](../nexus-sms/KNOWN_ISSUES.md)** - Known bugs and workarounds
- **[../../SECURITY_FIXES.md](../../SECURITY_FIXES.md)** - Security incident reports

## Emergency Contacts

For production issues, check:
1. Queue status: `docker-compose logs queue`
2. App errors: `docker-compose logs app | grep -i error`
3. Database: Ensure MySQL container is running

---

*Last Updated: January 7, 2026*
