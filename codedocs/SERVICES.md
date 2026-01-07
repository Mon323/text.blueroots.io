# Services Layer

## Overview

The application has **18 service classes** that encapsulate business logic.

## Service Directory

```
app/Services/
├── Admin/                    # Admin-specific services
├── Enhanced/                 # Enhanced/upgraded services
├── AlertManager.php
├── AutoReplyService.php
├── CacheOptimizer.php
├── CampaignResponseService.php
├── ConversationService.php
├── CostTracker.php
├── DatabaseOptimizer.php
├── InboundMessageProcessor.php
├── InfobipNumberService.php
├── KeywordProcessor.php
├── LinodeObjectStorage.php
├── MmsFileConverter.php
├── MmsFileProcessor.php
├── NumberSyncService.php
├── QueueOptimizer.php
└── SystemMonitoringService.php
```

## Core Services

### InboundMessageProcessor

**File**: `app/Services/InboundMessageProcessor.php`

Handles all incoming SMS/MMS messages from webhooks.

```php
// Key methods
processInboundSms(array $payload): InboundMessage
processInboundMms(array $payload): InboundMessage
findOrCreateContact(string $phone, int $customerId): Contact
triggerAutoReply(InboundMessage $message): void
```

**Features**:
- Webhook payload parsing
- Contact auto-creation
- Conversation thread management
- Auto-reply triggering
- Keyword detection

---

### ConversationService

**File**: `app/Services/ConversationService.php`

Manages two-way conversation threading.

```php
// Key methods
getConversation(int $customerId, string $phone): Collection
sendReply(int $customerId, string $phone, string $message): MessageLog
markAsRead(int $threadId): void
getUnreadCount(int $customerId): int
searchConversations(int $customerId, string $query): Collection
```

**Features**:
- Unified inbox (inbound + outbound)
- Real-time unread counts
- Full-text search
- Conversation statistics

---

### MmsFileProcessor

**File**: `app/Services/MmsFileProcessor.php`

Processes and optimizes MMS file uploads.

```php
// Key methods
processUpload(UploadedFile $file): array
optimizeImage(string $path): string
convertToJpeg(string $path): string
uploadToCdn(string $localPath): string
```

**Features**:
- Format conversion (WEBP/BMP → JPEG)
- Image resizing (max 1920px)
- Compression optimization
- CDN upload orchestration

---

### LinodeObjectStorage

**File**: `app/Services/LinodeObjectStorage.php`

S3-compatible CDN upload service.

```php
// Key methods
upload(string $localPath, string $remotePath): string
delete(string $remotePath): bool
getPublicUrl(string $remotePath): string
```

**Configuration**:
```php
'bucket' => 'nexusmms',
'region' => 'us-southeast-1',
'endpoint' => 'us-southeast-1.linodeobjects.com'
```

---

### InfobipNumberService

**File**: `app/Services/InfobipNumberService.php`

Manages Infobip phone number provisioning.

```php
// Key methods
listAvailableNumbers(string $country): array
purchaseNumber(string $number): InfobipNumber
configureNumber(string $number, array $config): bool
releaseNumber(string $number): bool
```

---

### CostTracker

**File**: `app/Services/CostTracker.php`

Tracks message costs from delivery reports.

```php
// Key methods
recordCost(string $messageId, float $cost): void
getCustomerCosts(int $customerId, Carbon $from, Carbon $to): array
getCampaignCosts(int $campaignId): float
detectAnomalies(int $customerId): array
```

---

### KeywordProcessor

**File**: `app/Services/KeywordProcessor.php`

Processes keyword-based auto-responses.

```php
// Key methods
matchKeyword(string $message, int $customerId): ?Keyword
processKeywordAction(Keyword $keyword, Contact $contact): void
```

---

### AutoReplyService

**File**: `app/Services/AutoReplyService.php`

Handles automatic message responses.

```php
// Key methods
shouldAutoReply(InboundMessage $message): bool
getAutoReplyContent(InboundMessage $message): string
sendAutoReply(InboundMessage $message): void
```

---

### PhoneValidationService

**File**: `app/Services/PhoneValidationService.php`

Validates and normalizes US phone numbers.

```php
// Key methods
normalizePhoneNumber(string $phone): string
isValidTenDigitFormat(string $phone): bool
validateWithNeutrinoApi(string $phone): array
validateBatch(array $phones, bool $useScrubbing = false): array
```

**Features**:
- nxxnxxxxxx format validation (US numbers)
- Auto-normalization (removes country code)
- Neutrino API integration for carrier lookup
- Batch validation for imports
- 24-hour cache for API results

---

## Optimization Services

### CacheOptimizer

**File**: `app/Services/CacheOptimizer.php`

Redis caching for performance.

```php
// Key methods
cacheGatewayConfig(int $gatewayId): void
getCachedContacts(int $groupId): Collection
invalidateCustomerCache(int $customerId): void
```

**Cache Keys**:
- `gateway:{id}` - Gateway configuration (24hr TTL)
- `contacts:group:{id}` - Contact lists (1hr TTL)
- `settings:global` - System settings (24hr TTL)

---

### DatabaseOptimizer

**File**: `app/Services/DatabaseOptimizer.php`

Database query and maintenance optimization.

```php
// Key methods
analyzeSlowQueries(): array
optimizeTables(): void
archiveOldMessages(int $daysOld = 90): int
createMissingIndexes(): void
```

---

### QueueOptimizer

**File**: `app/Services/QueueOptimizer.php`

Queue processing optimization.

```php
// Key methods
getQueueDepth(): array
groupPendingMessages(): Collection
cleanupOldJobs(int $daysOld = 7): int
getProcessingStats(): array
```

---

### SystemMonitoringService

**File**: `app/Services/SystemMonitoringService.php`

System health monitoring.

```php
// Key methods
checkHealth(): array
getMetrics(): array
recordMetric(string $name, float $value): void
getAlerts(): Collection
```

---

## Campaign Services

### CampaignResponseService

**File**: `app/Services/CampaignResponseService.php`

Handles campaign response tracking.

```php
// Key methods
trackResponse(Campaign $campaign, InboundMessage $message): void
getResponseRate(int $campaignId): float
getResponseStats(int $campaignId): array
```

---

### NumberSyncService

**File**: `app/Services/NumberSyncService.php`

Syncs Sender IDs with phone numbers automatically.

```php
// Key methods
syncSenderIdToNumber(SenderId $senderId): void
removeSyncedNumber(SenderId $senderId): void
```

**Auto-triggers on**:
- Sender ID approval
- Sender ID renewal
- Sender ID rejection/removal

---

## Alert Services

### AlertManager

**File**: `app/Services/AlertManager.php`

System alerting and notifications.

```php
// Key methods
createAlert(string $type, string $message, array $data): AlertHistory
checkThresholds(): void
notifyAdmins(AlertHistory $alert): void
```

---

## Service Usage Patterns

### Dependency Injection
```php
class CampaignController extends Controller
{
    public function __construct(
        private ConversationService $conversationService,
        private MmsFileProcessor $mmsProcessor
    ) {}
}
```

### Facade Access
```php
// Some services registered as facades
app(CacheOptimizer::class)->invalidateCustomerCache($customerId);
```

### Direct Instantiation
```php
$processor = new MmsFileProcessor();
$result = $processor->processUpload($file);
```

---

*Last Updated: January 7, 2026*
