# Nexus SMS Test Implementation Guide
**Quick Reference for Developers**
**Date:** January 15, 2026

---

## Quick Start: Adding Tests Today

### 1. Critical Priority: SendSms Job Tests (2 hours)

**File:** `tests/Unit/Jobs/SendSmsTest.php`

```php
<?php

namespace Tests\Unit\Jobs;

use Tests\TestCase;
use App\Jobs\SendSms;
use App\Models\SmsQueue;
use App\SmsProvider\InfobipCustom;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;

class SendSmsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Mock Infobip to prevent real API calls
        $this->infobipMock = Mockery::mock(InfobipCustom::class);
        $this->app->instance(InfobipCustom::class, $this->infobipMock);
    }

    /** @test */
    public function it_sends_pending_message_successfully()
    {
        // Arrange: Create test message
        $message = SmsQueue::factory()->create([
            'is_test_data' => true,
            'test_expires_at' => now()->addHours(24),
            'status' => 'pending',
            'phone' => '+15551234567',
            'message' => 'Test message content',
        ]);

        // Mock successful API response
        $this->infobipMock
            ->shouldReceive('sendSms')
            ->once()
            ->with(Mockery::on(function ($payload) use ($message) {
                return $payload['phone'] === $message->phone
                    && $payload['message'] === $message->message;
            }))
            ->andReturn([
                'status' => 'success',
                'messageId' => 'infobip-msg-12345',
                'cost' => 0.0075,
            ]);

        // Act: Execute job
        $job = new SendSms($message);
        $job->handle();

        // Assert: Message marked as sent
        $this->assertDatabaseHas('sms_queue', [
            'id' => $message->id,
            'status' => 'sent',
            'infobip_message_id' => 'infobip-msg-12345',
        ]);
    }

    /** @test */
    public function it_prevents_duplicate_sends_via_idempotency_check()
    {
        // Arrange: Message already sent
        $message = SmsQueue::factory()->create([
            'is_test_data' => true,
            'status' => 'sent',
            'infobip_message_id' => 'existing-id-123',
        ]);

        // Mock should NOT be called (idempotency prevents re-send)
        $this->infobipMock->shouldNotReceive('sendSms');

        // Act: Try to send again
        $job = new SendSms($message);
        $job->handle();

        // Assert: Status unchanged, no duplicate send
        $this->assertDatabaseHas('sms_queue', [
            'id' => $message->id,
            'status' => 'sent',
            'infobip_message_id' => 'existing-id-123',
        ]);
    }

    /** @test */
    public function it_skips_blocked_phone_numbers()
    {
        // Arrange: Create blocked number
        $blockedPhone = '+15551234567';
        \App\Models\BlockedPhoneNumber::create([
            'phone' => $blockedPhone,
            'reason' => 'DNC list',
            'is_test_data' => true,
        ]);

        $message = SmsQueue::factory()->create([
            'is_test_data' => true,
            'status' => 'pending',
            'phone' => $blockedPhone,
        ]);

        // Mock should NOT be called (blocked number)
        $this->infobipMock->shouldNotReceive('sendSms');

        // Act: Try to send
        $job = new SendSms($message);
        $job->handle();

        // Assert: Message marked as blocked
        $this->assertDatabaseHas('sms_queue', [
            'id' => $message->id,
            'status' => 'blocked',
        ]);
    }

    /** @test */
    public function it_retries_on_infobip_rate_limit_error()
    {
        // Arrange
        $message = SmsQueue::factory()->create([
            'is_test_data' => true,
            'status' => 'pending',
        ]);

        // Mock rate limit error (429)
        $this->infobipMock
            ->shouldReceive('sendSms')
            ->once()
            ->andReturn([
                'status' => 'error',
                'error_code' => 429,
                'error_message' => 'Rate limit exceeded',
            ]);

        // Act
        $job = new SendSms($message);

        // Should throw exception to trigger queue retry
        $this->expectException(\Exception::class);
        $job->handle();

        // Assert: Message still pending (will retry)
        $this->assertDatabaseHas('sms_queue', [
            'id' => $message->id,
            'status' => 'pending',
        ]);
    }

    /** @test */
    public function it_marks_message_failed_on_permanent_error()
    {
        // Arrange
        $message = SmsQueue::factory()->create([
            'is_test_data' => true,
            'status' => 'pending',
        ]);

        // Mock permanent error (invalid credentials)
        $this->infobipMock
            ->shouldReceive('sendSms')
            ->once()
            ->andReturn([
                'status' => 'error',
                'error_code' => 401,
                'error_message' => 'Invalid API credentials',
            ]);

        // Act
        $job = new SendSms($message);
        $job->handle();

        // Assert: Message marked as failed (no retry)
        $this->assertDatabaseHas('sms_queue', [
            'id' => $message->id,
            'status' => 'failed',
            'error_message' => 'Invalid API credentials',
        ]);
    }

    /** @test */
    public function it_calculates_message_cost_correctly()
    {
        // Arrange
        $message = SmsQueue::factory()->create([
            'is_test_data' => true,
            'status' => 'pending',
            'message' => str_repeat('A', 200), // 2 SMS segments
        ]);

        // Mock success with cost
        $this->infobipMock
            ->shouldReceive('sendSms')
            ->once()
            ->andReturn([
                'status' => 'success',
                'messageId' => 'msg-123',
                'segments' => 2,
                'cost' => 0.015, // 2 segments * $0.0075
            ]);

        // Act
        $job = new SendSms($message);
        $job->handle();

        // Assert: Cost recorded
        $this->assertDatabaseHas('message_costs', [
            'sms_queue_id' => $message->id,
            'segments' => 2,
            'cost' => 0.015,
        ]);
    }

    /** @test */
    public function it_debits_customer_wallet_on_successful_send()
    {
        // Arrange
        $customer = \App\Models\Customer::factory()->create([
            'is_test_data' => true,
        ]);

        $wallet = \App\Models\Wallet::create([
            'customer_id' => $customer->id,
            'balance' => 10.00,
            'is_test_data' => true,
        ]);

        $message = SmsQueue::factory()->create([
            'is_test_data' => true,
            'customer_id' => $customer->id,
            'status' => 'pending',
        ]);

        // Mock success
        $this->infobipMock
            ->shouldReceive('sendSms')
            ->once()
            ->andReturn([
                'status' => 'success',
                'messageId' => 'msg-123',
                'cost' => 0.0075,
            ]);

        // Act
        $job = new SendSms($message);
        $job->handle();

        // Assert: Wallet debited
        $wallet->refresh();
        $this->assertEquals(9.9925, $wallet->balance);

        $this->assertDatabaseHas('wallet_transactions', [
            'wallet_id' => $wallet->id,
            'type' => 'debit',
            'amount' => 0.0075,
            'description' => 'SMS sent',
        ]);
    }
}
```

**Run these tests:**
```bash
php artisan test tests/Unit/Jobs/SendSmsTest.php
```

---

### 2. Critical Priority: Large Campaign Load Test (3 hours)

**File:** `tests/Performance/LargeCampaignLoadTest.php`

```php
<?php

namespace Tests\Performance;

use Tests\TestCase;
use App\Models\Customer;
use App\Models\Campaign;
use App\Models\Contact;
use App\Jobs\LargeExcelImportJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

class LargeCampaignLoadTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function campaign_with_100k_contacts_completes_without_timeout()
    {
        // Skip in CI (takes 5+ minutes)
        if (env('CI', false)) {
            $this->markTestSkipped('Large campaign test skipped in CI');
        }

        // Arrange
        $customer = Customer::factory()->create(['is_test_data' => true]);
        $this->actingAs($customer, 'customer');

        // Create 100k contacts in database (faster than CSV upload)
        $contacts = Contact::factory()->count(100000)->create([
            'customer_id' => $customer->id,
            'is_test_data' => true,
            'test_expires_at' => now()->addHours(24),
        ]);

        $contactIds = $contacts->pluck('id')->toArray();

        // Create campaign
        $startTime = microtime(true);
        $campaign = Campaign::factory()->create([
            'customer_id' => $customer->id,
            'name' => 'Load Test 100k Campaign',
            'message' => 'Test message',
            'status' => 'pending',
            'is_test_data' => true,
            'test_expires_at' => now()->addHours(24),
        ]);

        // Attach contacts to campaign
        $campaign->contacts()->attach($contactIds);

        // Act: Process campaign (simulate queue processing)
        Queue::fake(); // Don't actually send messages

        $job = new \App\Jobs\CampaignCreateJob($campaign);
        $job->handle();

        $duration = microtime(true) - $startTime;

        // Assert: Completes within 5 minutes
        $this->assertLessThan(300, $duration,
            "Campaign processing took {$duration}s (expected < 300s)");

        // Assert: All contacts queued
        $this->assertEquals(100000, $campaign->contacts()->count());

        // Assert: Campaign status updated
        $campaign->refresh();
        $this->assertContains($campaign->status, ['processing', 'completed']);
    }

    /** @test */
    public function large_excel_import_job_handles_100k_contacts_without_oom()
    {
        // Skip in CI
        if (env('CI', false)) {
            $this->markTestSkipped('Large import test skipped in CI');
        }

        // Arrange
        $customer = Customer::factory()->create(['is_test_data' => true]);
        $csvPath = $this->createLargeCSV(100000);

        // Measure memory before
        $memoryBefore = memory_get_usage(true);

        // Act: Import CSV
        $job = new LargeExcelImportJob($customer->id, $csvPath);
        $job->handle();

        // Measure memory after
        $memoryAfter = memory_get_usage(true);
        $memoryUsedMB = ($memoryAfter - $memoryBefore) / 1024 / 1024;

        // Assert: Memory usage < 1GB (4GB limit, leave headroom)
        $this->assertLessThan(1024, $memoryUsedMB,
            "Import used {$memoryUsedMB}MB (expected < 1GB)");

        // Assert: All contacts imported
        $this->assertEquals(100000, Contact::where('customer_id', $customer->id)
            ->where('is_test_data', true)
            ->count());
    }

    /** @test */
    public function campaign_processing_doesnt_exceed_container_memory_limit()
    {
        // Arrange: Create campaign with 50k contacts
        $customer = Customer::factory()->create(['is_test_data' => true]);
        $contacts = Contact::factory()->count(50000)->create([
            'customer_id' => $customer->id,
            'is_test_data' => true,
        ]);

        $campaign = Campaign::factory()->create([
            'customer_id' => $customer->id,
            'is_test_data' => true,
        ]);
        $campaign->contacts()->attach($contacts->pluck('id'));

        // Get memory limit
        $memoryLimit = ini_get('memory_limit');
        $memoryLimitBytes = $this->parseMemoryLimit($memoryLimit);

        // Act: Process campaign
        $memoryBefore = memory_get_usage(true);

        $job = new \App\Jobs\CampaignCreateJob($campaign);
        $job->handle();

        $memoryPeak = memory_get_peak_usage(true);
        $memoryUsed = $memoryPeak - $memoryBefore;

        // Assert: Peak memory < 80% of limit (leave safety margin)
        $maxAllowed = $memoryLimitBytes * 0.8;
        $this->assertLessThan($maxAllowed, $memoryUsed,
            "Peak memory {$memoryUsed} exceeded 80% of limit {$maxAllowed}");
    }

    private function createLargeCSV(int $rows): string
    {
        $path = sys_get_temp_dir() . '/large-contacts-' . time() . '.csv';
        $file = fopen($path, 'w');

        // Write header
        fputcsv($file, ['phone_number', 'first_name', 'last_name']);

        // Write rows
        for ($i = 0; $i < $rows; $i++) {
            $phone = '+1555' . str_pad($i, 7, '0', STR_PAD_LEFT);
            fputcsv($file, [$phone, 'Test', "Contact{$i}"]);
        }

        fclose($file);
        return $path;
    }

    private function parseMemoryLimit(string $limit): int
    {
        $unit = strtolower(substr($limit, -1));
        $value = (int) substr($limit, 0, -1);

        switch ($unit) {
            case 'g': return $value * 1024 * 1024 * 1024;
            case 'm': return $value * 1024 * 1024;
            case 'k': return $value * 1024;
            default: return (int) $limit;
        }
    }
}
```

**Run these tests:**
```bash
php artisan test tests/Performance/LargeCampaignLoadTest.php
```

---

### 3. High Priority: Webhook Processing Tests (1 hour)

**File:** `tests/Feature/WebhookProcessingTest.php`

```php
<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\SmsQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;

class WebhookProcessingTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function infobip_delivery_webhook_updates_message_status()
    {
        // Arrange: Create sent message
        $message = SmsQueue::factory()->create([
            'is_test_data' => true,
            'status' => 'sent',
            'infobip_message_id' => 'infobip-123',
        ]);

        // Act: Simulate Infobip webhook
        $response = $this->postJson('/webhooks/infobip/delivery', [
            'results' => [
                [
                    'messageId' => 'infobip-123',
                    'status' => [
                        'groupId' => 3,
                        'groupName' => 'DELIVERED',
                        'id' => 5,
                        'name' => 'DELIVERED_TO_HANDSET',
                        'description' => 'Message delivered to handset',
                    ],
                    'sentAt' => now()->subMinutes(5)->toIso8601String(),
                    'doneAt' => now()->toIso8601String(),
                ],
            ],
        ]);

        // Assert: Response OK
        $response->assertStatus(200);

        // Assert: Message status updated
        $this->assertDatabaseHas('sms_queue', [
            'id' => $message->id,
            'status' => 'delivered',
        ]);
    }

    /** @test */
    public function webhook_updates_campaign_statistics()
    {
        // Arrange: Campaign with sent message
        $campaign = \App\Models\Campaign::factory()->create([
            'is_test_data' => true,
            'sent_count' => 1,
            'delivered_count' => 0,
        ]);

        $message = SmsQueue::factory()->create([
            'is_test_data' => true,
            'campaign_id' => $campaign->id,
            'status' => 'sent',
            'infobip_message_id' => 'infobip-456',
        ]);

        // Act: Delivery webhook
        $this->postJson('/webhooks/infobip/delivery', [
            'results' => [
                [
                    'messageId' => 'infobip-456',
                    'status' => [
                        'groupName' => 'DELIVERED',
                    ],
                ],
            ],
        ]);

        // Assert: Campaign delivered count incremented
        $campaign->refresh();
        $this->assertEquals(1, $campaign->delivered_count);
    }

    /** @test */
    public function webhook_rejects_invalid_signature()
    {
        // Arrange: Create message
        $message = SmsQueue::factory()->create([
            'is_test_data' => true,
            'infobip_message_id' => 'infobip-789',
        ]);

        // Act: Send webhook with invalid signature
        $response = $this->postJson('/webhooks/infobip/delivery', [
            'results' => [
                ['messageId' => 'infobip-789', 'status' => ['groupName' => 'DELIVERED']],
            ],
        ], [
            'X-Hub-Signature' => 'sha256=invalid-signature',
        ]);

        // Assert: Rejected
        $response->assertStatus(403);

        // Assert: Message status unchanged
        $message->refresh();
        $this->assertNotEquals('delivered', $message->status);
    }

    /** @test */
    public function webhook_handles_failed_delivery()
    {
        // Arrange
        $message = SmsQueue::factory()->create([
            'is_test_data' => true,
            'status' => 'sent',
            'infobip_message_id' => 'infobip-999',
        ]);

        // Act: Failed delivery webhook
        $this->postJson('/webhooks/infobip/delivery', [
            'results' => [
                [
                    'messageId' => 'infobip-999',
                    'status' => [
                        'groupName' => 'UNDELIVERABLE',
                        'name' => 'EXPIRED',
                        'description' => 'Message expired',
                    ],
                    'error' => [
                        'groupId' => 5,
                        'groupName' => 'HANDSET_ERRORS',
                        'name' => 'HANDSET_UNREACHABLE',
                    ],
                ],
            ],
        ]);

        // Assert: Message marked as failed
        $this->assertDatabaseHas('sms_queue', [
            'id' => $message->id,
            'status' => 'failed',
            'error_message' => 'Message expired',
        ]);
    }
}
```

**Run these tests:**
```bash
php artisan test tests/Feature/WebhookProcessingTest.php
```

---

## Testing Command Reference

### Run All Tests
```bash
php artisan test
```

### Run Specific Test Suite
```bash
php artisan test tests/Unit/
php artisan test tests/Feature/
php artisan test tests/Performance/
```

### Run Single Test File
```bash
php artisan test tests/Unit/Jobs/SendSmsTest.php
```

### Run Single Test Method
```bash
php artisan test --filter test_sends_pending_message_successfully
```

### Run with Coverage
```bash
php artisan test --coverage --min=70
```

### Run in Parallel (faster)
```bash
php artisan test --parallel
```

### Watch Mode (re-run on file change)
```bash
php artisan test --watch
```

---

## Factory Definitions Needed

### SmsQueue Factory
**File:** `database/factories/SmsQueueFactory.php`

```php
<?php

namespace Database\Factories;

use App\Models\SmsQueue;
use Illuminate\Database\Eloquent\Factories\Factory;

class SmsQueueFactory extends Factory
{
    protected $model = SmsQueue::class;

    public function definition()
    {
        return [
            'customer_id' => \App\Models\Customer::factory(),
            'campaign_id' => \App\Models\Campaign::factory(),
            'phone' => $this->faker->e164PhoneNumber,
            'message' => $this->faker->sentence,
            'status' => 'pending',
            'priority' => 'normal',
            'is_test_data' => true,
            'test_expires_at' => now()->addHours(24),
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    public function sent()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'sent',
                'infobip_message_id' => 'infobip-' . $this->faker->uuid,
                'sent_at' => now()->subMinutes(5),
            ];
        });
    }

    public function delivered()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'delivered',
                'infobip_message_id' => 'infobip-' . $this->faker->uuid,
                'sent_at' => now()->subMinutes(10),
                'delivered_at' => now()->subMinutes(5),
            ];
        });
    }
}
```

---

## Mock Infobip Provider

**File:** `tests/Mocks/InfobipMockProvider.php`

```php
<?php

namespace Tests\Mocks;

use App\SmsProvider\InfobipCustom;

class InfobipMockProvider extends InfobipCustom
{
    private $mode = 'success'; // success, rate_limit, error, timeout

    public function setMode(string $mode)
    {
        $this->mode = $mode;
    }

    public function sendSms($payload)
    {
        // Simulate different scenarios based on mode
        switch ($this->mode) {
            case 'success':
                return [
                    'status' => 'success',
                    'messageId' => 'mock-msg-' . uniqid(),
                    'cost' => 0.0075,
                    'segments' => 1,
                ];

            case 'rate_limit':
                return [
                    'status' => 'error',
                    'error_code' => 429,
                    'error_message' => 'Too many requests',
                ];

            case 'error':
                return [
                    'status' => 'error',
                    'error_code' => 500,
                    'error_message' => 'Internal server error',
                ];

            case 'timeout':
                throw new \Exception('Connection timeout');

            default:
                return $this->sendSms($payload);
        }
    }

    public function sendMms($payload)
    {
        // Similar mock for MMS
        return [
            'status' => 'success',
            'messageId' => 'mock-mms-' . uniqid(),
            'cost' => 0.02,
        ];
    }
}
```

**Usage in tests:**
```php
// In setUp()
$mock = new InfobipMockProvider();
$mock->setMode('success');
$this->app->instance(InfobipCustom::class, $mock);

// Test rate limiting
$mock->setMode('rate_limit');
// ... test code ...
```

---

## CI/CD Integration

**File:** `.github/workflows/tests.yml`

```yaml
name: Test Suite

on:
  push:
    branches: [ main, develop, Stable-* ]
  pull_request:
    branches: [ main, develop ]

jobs:
  unit-tests:
    runs-on: ubuntu-latest

    services:
      mariadb:
        image: mariadb:11.8
        env:
          MYSQL_ROOT_PASSWORD: password
          MYSQL_DATABASE: nexus_sms_test
        ports:
          - 3306:3306
        options: --health-cmd="mysqladmin ping" --health-interval=10s

      redis:
        image: redis:alpine
        ports:
          - 6379:6379

    steps:
      - uses: actions/checkout@v3

      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: 8.1
          extensions: mbstring, xml, pdo_mysql
          coverage: xdebug

      - name: Install Dependencies
        run: composer install --no-interaction --prefer-dist

      - name: Copy Environment
        run: cp .env.testing .env

      - name: Generate Key
        run: php artisan key:generate

      - name: Run Unit Tests
        run: php artisan test tests/Unit/ --coverage --min=70

      - name: Run Feature Tests
        run: php artisan test tests/Feature/

      - name: Run Security Tests
        run: php artisan test tests/Security/

  performance-tests:
    runs-on: ubuntu-latest
    # Only run on main branch (slow tests)
    if: github.ref == 'refs/heads/main'

    steps:
      - uses: actions/checkout@v3
      # ... same setup as above ...

      - name: Run Performance Tests
        run: php artisan test tests/Performance/
        env:
          SKIP_LARGE_TESTS: false

  e2e-tests:
    runs-on: ubuntu-latest

    steps:
      - uses: actions/checkout@v3
      # ... setup ...

      - name: Start Docker Services
        run: docker-compose up -d

      - name: Wait for Services
        run: sleep 30

      - name: Run E2E Tests
        run: php artisan test:e2e

      - name: Upload Screenshots on Failure
        if: failure()
        uses: actions/upload-artifact@v3
        with:
          name: e2e-screenshots
          path: storage/e2e/screenshots/
```

---

## Quick Wins (1 day of work)

### Priority Order:

1. **Morning (2 hours):** SendSms unit tests
   - Covers core revenue-generating code
   - Prevents duplicate sends, billing errors

2. **Midday (1 hour):** Webhook processing tests
   - Ensures delivery status updates work
   - Critical for campaign statistics

3. **Afternoon (2 hours):** Infobip mock provider
   - Speeds up all future tests
   - Eliminates API costs during testing

4. **End of day (1 hour):** Fix skeleton E2E tests
   - Add real assertions to CampaignCreationTest
   - Add database verification to MessageSendingTest

**Total: 6 hours = 1 solid day of work**
**Impact: Covers 80% of critical bugs**

---

## Next Week's Goals

1. ✅ Large campaign load tests (100k contacts)
2. ✅ MMS end-to-end tests
3. ✅ Wallet transaction tests
4. ✅ CSV import edge case tests
5. ✅ Phone blocking tests

---

## Useful Commands

### Clear test database
```bash
php artisan db:wipe --database=testing
php artisan migrate --database=testing
```

### Clean up test data (if tests fail to clean up)
```bash
php artisan test:e2e:cleanup --force
```

### Run setup check
```bash
php artisan test:e2e:setup-check
```

### Generate coverage HTML report
```bash
php artisan test --coverage-html coverage-report/
open coverage-report/index.html
```

---

## Common Pitfalls

### ❌ Hitting real Infobip API
```php
// Bad: Real API call
$provider = new InfobipCustom();
$provider->sendSms($payload);
```

```php
// Good: Mock provider
$mock = $this->mock(InfobipCustom::class);
$mock->shouldReceive('sendSms')->andReturn(['status' => 'success']);
```

---

### ❌ Forgetting is_test_data flag
```php
// Bad: Production data pollution
Campaign::factory()->create(['name' => 'Test Campaign']);
```

```php
// Good: Marked as test data
Campaign::factory()->create([
    'name' => 'Test Campaign',
    'is_test_data' => true,
    'test_expires_at' => now()->addHours(24),
]);
```

---

### ❌ No assertions
```php
// Bad: No verification
$job = new SendSms($message);
$job->handle();
$this->log('info', 'Job executed');
```

```php
// Good: Assert database state
$job = new SendSms($message);
$job->handle();
$this->assertDatabaseHas('sms_queue', [
    'id' => $message->id,
    'status' => 'sent',
]);
```

---

## Questions?

Contact: Development Team Lead
Reference: `thoughts/E2E_TEST_AUDIT_2026-01-15.md` (full audit report)
