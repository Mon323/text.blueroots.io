# Code Quality Audit Report

**Date**: January 7, 2026
**Scope**: Full codebase analysis for performance, quality, and security

---

## Executive Summary

| Category | Issues Found | Critical | High | Medium |
|----------|--------------|----------|------|--------|
| Performance | 12 | 3 | 5 | 4 |
| Code Quality | 18 | 2 | 8 | 8 |
| Security | 5 | 1 | 2 | 2 |
| **Total** | **35** | **6** | **15** | **14** |

**Top Priority Issues**:
1. N+1 queries in ChatController (600+ extra queries possible)
2. CampaignController::store() is 643 lines
3. Contact search queries ALL contacts (security hole)

---

## 1. Performance Issues

### 1.1 N+1 Query Problems (CRITICAL)

#### ChatController.php - Lines 647-697

```php
// PROBLEM: Loop generates 100+ queries for 100 phone numbers
foreach ($from_numbers as $number) {
    $totUnread = $customer->message_logs()
        ->where('to', $number)
        ->where('is_read', 'no')
        ->count();
}
```

**Fix**:
```php
// Single query with groupBy
$unreadCounts = $customer->message_logs()
    ->whereIn('to', $from_numbers)
    ->where('is_read', 'no')
    ->selectRaw('`to`, COUNT(*) as count')
    ->groupBy('to')
    ->pluck('count', 'to');
```

#### ChatController.php - Lines 767-820

```php
// PROBLEM: O(n * m) queries - nested loops with DB calls
foreach ($phoneNumbers as $baseNumber) {
    foreach ($variations as $numberVariation) {
        $contact = auth('customer')->user()->contacts()
            ->where('number', $numberVariation)->first();
    }
}
```

**Fix**:
```php
// Pre-fetch all contacts in one query
$allVariations = collect($phoneNumbers)->flatMap(fn($n) => $this->getVariations($n));
$contacts = $customer->contacts()
    ->whereIn('number', $allVariations)
    ->get()
    ->keyBy('number');
```

#### CampaignController.php - Lines 1676-1695

```php
// PROBLEM: 4 queries per campaign in loop
foreach ($campaigns as $campaign) {
    SmsQueue::where('campaign_id', $campaign->id)->delete();
    Message::where('campaign_id', $campaign->id)->delete();
    CampaignStaff::where('campaign_id', $campaign->id)->delete();
    $campaign->delete();
}
```

**Fix**:
```php
// Bulk delete - 4 queries total
$ids = $campaigns->pluck('id');
SmsQueue::whereIn('campaign_id', $ids)->delete();
Message::whereIn('campaign_id', $ids)->delete();
CampaignStaff::whereIn('campaign_id', $ids)->delete();
Campaign::whereIn('id', $ids)->delete();
```

---

### 1.2 Inefficient Data Fetching

#### ChatController.php - Lines 886-897

```php
// PROBLEM: Fetches ALL records then filters in PHP
$totalNew = MessageLog::where('customer_id', $id)
    ->where('type', 'inbox')
    ->where('is_read', 'no')
    ->get();  // Loads everything into memory

foreach ($totalNew as $count) {
    // Manual filtering
}
```

**Fix**: Use database aggregation:
```php
$totalNew = MessageLog::where('customer_id', $id)
    ->where('type', 'inbox')
    ->where('is_read', 'no')
    ->where('created_at', '>=', now()->subHours(24))
    ->count();
```

---

### 1.3 Missing Database Indexes

**Recommended indexes for high-traffic tables**:

```sql
-- sms_queues (most queried table)
ALTER TABLE sms_queues ADD INDEX idx_status_gateway (status, gateway_id);
ALTER TABLE sms_queues ADD INDEX idx_customer_created (customer_id, created_at);

-- message_logs
ALTER TABLE message_logs ADD INDEX idx_customer_read (customer_id, is_read, type);
ALTER TABLE message_logs ADD INDEX idx_to_created (to, created_at);

-- contacts
ALTER TABLE contacts ADD INDEX idx_customer_number (customer_id, number);
```

---

## 2. Code Quality Issues

### 2.1 Oversized Files (CRITICAL)

| File | Lines | Max Recommended | Action |
|------|-------|-----------------|--------|
| `CampaignController.php` | 1,997 | 500 | Split into 4 controllers |
| `ChatController.php` | 1,823 | 500 | Extract to services |
| `SendSms.php` | 805 | 300 | Extract gateway logic |
| `BatchSendSms.php` | 885 | 300 | Extract common patterns |
| `Infobip.php` | 995 | 400 | Split SMS/MMS |

#### Recommended Split for CampaignController:

```
CampaignController.php (500 lines)
├── CampaignImportController.php    - checkDuplicates(), import logic
├── CampaignExportController.php    - exportCampaign(), statistics
├── CampaignReportController.php    - report(), analytics
└── Services/
    └── CampaignService.php         - Business logic extraction
```

---

### 2.2 Long Methods

| Method | File | Lines | Max Recommended |
|--------|------|-------|-----------------|
| `store()` | CampaignController.php | 643 | 50 |
| `get_numbers()` | ChatController.php | 488 | 50 |
| `checkDuplicates()` | CampaignController.php | 339 | 50 |
| `exportCampaign()` | CampaignController.php | 261 | 50 |
| `handle()` | SendSms.php | 730 | 100 |

---

### 2.3 Duplicate Code Blocks

#### ChatController.php - index() vs beta()

Lines 30-86 and 89-146 are nearly identical:
```php
// Both methods have this same block
$customer = auth('customer')->user()->type=='staff'
    ? auth('customer')->user()->oener   // Note: typo "oener"
    : auth('customer')->user();
$data['groups'] = $customer->groups()->withCount('contacts')->get();
// ... 50+ identical lines
```

**Fix**: Extract to private method:
```php
private function prepareConversationData(): array
{
    $customer = $this->getCustomer();
    return [
        'groups' => $customer->groups()->withCount('contacts')->get(),
        // ... common data
    ];
}
```

#### SendSms.php - Duplicate Infobip Handling

Lines 188-333 and 460-604 contain nearly identical InfobipCustom handling.

**Fix**: Extract to `sendViaInfobipCustom()` method.

---

### 2.4 Missing Type Hints

```php
// Current (no types)
public function index()
public function store(Request $request)
public function getAll()

// Should be
public function index(): View
public function store(CampaignRequest $request): RedirectResponse
public function getAll(): JsonResponse
```

**Files needing type hints**:
- `app/Http/Controllers/Customer/*.php` (all 44 controllers)
- `app/Jobs/*.php` (all 15 jobs)
- `app/Services/*.php` (all 18 services)

---

### 2.5 Typos and Naming Issues

| Location | Issue | Fix |
|----------|-------|-----|
| ChatController.php:32 | `->oener` | `->owner` |
| ChatController.php:91 | `->oener` | `->owner` |
| Various | `campaings()` | `campaigns()` |
| ChatController.php | `get_numbers()` | `getNumbers()` |
| ChatController.php | `get_data()` | `getData()` |

---

## 3. Security Issues

### 3.1 Contact Search Vulnerability (CRITICAL)

**File**: ChatController.php, Line 470

```php
// PROBLEM: Searches ALL contacts, not just customer's
$contacts = Contact::where('number', 'like', '%' . $search . '%')
    ->orWhere('first_name', 'like', '%' . $search . '%')
    ->pluck('number');
```

**Fix**:
```php
$contacts = $customer->contacts()
    ->where(function($q) use ($search) {
        $q->where('number', 'like', '%' . $search . '%')
          ->orWhere('first_name', 'like', '%' . $search . '%');
    })
    ->pluck('number');
```

---

### 3.2 Missing Request Validation

| Endpoint | Parameter | Issue |
|----------|-----------|-------|
| `get_numbers()` | `$request->page` | No validation |
| `get_data()` | `$request->number` | No sanitization |
| `messageCount()` | `$request->message_type` | Unchecked |

**Fix**: Create Form Request classes:
```php
class GetNumbersRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'page' => 'integer|min:1',
            'search' => 'nullable|string|max:100',
        ];
    }
}
```

---

## 4. Hardcoded Values

### 4.1 Magic Numbers

| Location | Value | Suggestion |
|----------|-------|------------|
| ChatController.php:396 | `$no_of_data = 10` | `config('sms.pagination.chat')` |
| ChatController.php:930 | `$no_of_data = 20` | `config('sms.pagination.messages')` |
| SendSms.php:27 | `$timeout = 86400` | `config('sms.queue.timeout')` |
| SendSms.php:28 | `$tries = 3` | `config('sms.queue.tries')` |
| Infobip.php:259 | `600` (speed limit) | `config('sms.infobip.speed_limit')` |

### 4.2 Hardcoded URLs

```php
// Found in Infobip.php lines 227, 246
"url" => "https://text.blueroots.io/api/webhooks/infobip/mms/delivery"

// Should be
"url" => config('app.url') . "/api/webhooks/infobip/mms/delivery"
```

---

## 5. Dead Code

### Commented Code to Remove

| File | Lines | Description |
|------|-------|-------------|
| ChatController.php | 276-387 | Old get_numbers() implementation |
| CampaignController.php | Various | Debug logging blocks |
| Infobip.php | Various | Old API version code |

---

## 6. Recommended Linting Setup

### Install PHP CS Fixer

```bash
composer require --dev friendsofphp/php-cs-fixer
```

### Create `.php-cs-fixer.php`:

```php
<?php
return (new PhpCsFixer\Config())
    ->setRules([
        '@PSR12' => true,
        'array_syntax' => ['syntax' => 'short'],
        'no_unused_imports' => true,
        'ordered_imports' => true,
        'single_quote' => true,
        'trailing_comma_in_multiline' => true,
    ])
    ->setFinder(
        PhpCsFixer\Finder::create()
            ->in(__DIR__ . '/app')
            ->in(__DIR__ . '/config')
            ->in(__DIR__ . '/routes')
    );
```

### Install Laravel Pint (Alternative)

```bash
composer require --dev laravel/pint
./vendor/bin/pint
```

### Install PHPStan for Static Analysis

```bash
composer require --dev phpstan/phpstan
./vendor/bin/phpstan analyse app --level=5
```

---

## 7. Action Plan

### Week 1 - Critical Issues

- [ ] Fix N+1 queries in ChatController::get_numbers()
- [ ] Fix contact search security vulnerability
- [ ] Add missing database indexes

### Week 2 - High Priority

- [ ] Split CampaignController::store() into smaller methods
- [ ] Extract duplicate code in ChatController
- [ ] Add request validation classes

### Week 3-4 - Code Quality

- [ ] Add return type hints to controllers
- [ ] Fix typos (oener -> owner)
- [ ] Move hardcoded values to config
- [ ] Remove dead/commented code

### Month 2 - Refactoring

- [ ] Split large controllers into focused controllers
- [ ] Extract business logic to services
- [ ] Set up PHP CS Fixer in CI/CD
- [ ] Add PHPStan to build process

---

## 8. Quick Wins (Low Risk, High Impact)

These can be done immediately with minimal risk:

```php
// 1. Use count() instead of get()->count()
MessageLog::where(...)->count();  // Not ->get()->count()

// 2. Select only needed columns
Contact::select('id', 'number', 'first_name')->where(...)->get();

// 3. Use pluck() for single columns
Contact::where(...)->pluck('number');  // Not ->get()->pluck('number')

// 4. Use chunk() for large datasets
Contact::where(...)->chunk(1000, function($contacts) {
    // Process in batches
});

// 5. Cache expensive queries
Cache::remember('customer.'.$id.'.groups', 3600, function() {
    return $customer->groups()->withCount('contacts')->get();
});
```

---

## 9. Monitoring Recommendations

### Query Monitoring

Add to `AppServiceProvider::boot()`:
```php
if (config('app.debug')) {
    DB::listen(function ($query) {
        if ($query->time > 100) { // > 100ms
            Log::warning('Slow query', [
                'sql' => $query->sql,
                'time' => $query->time
            ]);
        }
    });
}
```

### Memory Monitoring

```php
// In long-running jobs
if (memory_get_usage(true) > 256 * 1024 * 1024) {
    Log::warning('High memory usage in job', [
        'memory' => memory_get_usage(true) / 1024 / 1024 . 'MB'
    ]);
}
```

---

*Last Updated: January 7, 2026*
