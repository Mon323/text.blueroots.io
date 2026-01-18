# E2E Test Execution Guide - Nexus SMS
**Date:** January 15, 2026
**Test File:** `/home/agent/import1.xlsx` (9.8K)
**Test URL:** https://text.blueroots.io

---

## Current Status

✅ **Application Status:** Running (HTTP 200)
✅ **Test File Available:** `/home/agent/import1.xlsx` (Microsoft Excel 2007+)
⚠️ **Test Account:** Needs to be created
⚠️ **E2E Config:** Needs to be configured

---

## Pre-Flight Checklist

### 1. Create Test Customer Account

**Option A: Via Admin Panel (Recommended)**

1. Login as admin:
   - URL: https://text.blueroots.io/admin/login
   - Email: `jefferson@heimdallstrategy.com`
   - Password: `Year30careful!`

2. Navigate to Customers → Create New Customer

3. Create test account with:
   ```
   Email: test-e2e@blueroots.io
   Password: Test123!E2E
   First Name: E2E
   Last Name: TestUser
   Status: Active
   Plan: Basic (or any available plan)
   ```

4. Add wallet credits:
   - Navigate to customer wallet
   - Add $10.00 credit (enough for ~1,300 SMS messages)

5. Note the Customer ID (will be in URL: `/admin/customers/{id}`)

**Option B: Via Artisan Command**

```bash
php artisan tinker
```

```php
// Create test customer
$customer = \App\Models\Customer::create([
    'email' => 'test-e2e@blueroots.io',
    'password' => bcrypt('Test123!E2E'),
    'first_name' => 'E2E',
    'last_name' => 'TestUser',
    'status' => 'active',
    'is_test_data' => true,
    'test_expires_at' => now()->addDays(7),
]);

// Create wallet with credits
\App\Models\Wallet::create([
    'customer_id' => $customer->id,
    'balance' => 10.00,
    'is_test_data' => true,
]);

echo "Customer ID: " . $customer->id . "\n";
echo "Email: test-e2e@blueroots.io\n";
echo "Password: Test123!E2E\n";
```

---

### 2. Configure E2E Test Settings

**Create test config:**

```bash
cp tests/e2e.config.example.json tests/e2e.config.json
```

**Edit `tests/e2e.config.json`:**

```json
{
  "base_url": "https://text.blueroots.io",
  "test_account": {
    "email": "test-e2e@blueroots.io",
    "password": "Test123!E2E",
    "customer_id": 123
  },
  "test_phones": [
    "+15551234567",
    "+15551234568"
  ],
  "alerts": {
    "email_recipients": ["jefferson@heimdallstrategy.com"],
    "email_from": "tests@text.blueroots.io"
  },
  "timeouts": {
    "queue_processing_max": 300,
    "queue_polling_interval": 10,
    "dlr_wait_max": 120,
    "page_load": 30
  },
  "execution": {
    "parallel": false,
    "headless": false,
    "screenshot_on_failure": true,
    "full_trace": true
  },
  "cleanup": {
    "enabled": true,
    "ttl_hours": 24,
    "artifact_retention_days": 7
  }
}
```

**Note:** Set `headless: false` to watch the test in real-time (browser will open).

---

## E2E Test Execution Methods

### Method 1: Manual Browser Test (Recommended for First Test)

**Step-by-Step User Journey:**

1. **Login**
   - Navigate to: https://text.blueroots.io/customer/login
   - Email: `test-e2e@blueroots.io`
   - Password: `Test123!E2E`
   - Click "Login"
   - ✅ **Expected:** Dashboard loads successfully

2. **Create Campaign with XLSX Upload**
   - Navigate to: https://text.blueroots.io/customer/campaign/create
   - Fill form:
     - Campaign Name: `E2E Test Campaign - {timestamp}`
     - Message: `Test message from E2E test. Time: {timestamp}`
   - Upload file: `/home/agent/import1.xlsx`
   - Select "Send Immediately"
   - Click "Create Campaign"
   - ✅ **Expected:** Success message, redirect to campaigns list

3. **Verify Campaign Created**
   - Navigate to: https://text.blueroots.io/customer/campaigns
   - Find your campaign in the list
   - Click "View" or "Statistics"
   - ✅ **Expected:** Campaign details visible
   - ✅ **Expected:** Contact count matches XLSX rows
   - ✅ **Expected:** Status is "Processing" or "Queued"

4. **Monitor Queue Processing**
   - Wait 30-60 seconds
   - Refresh campaign statistics page
   - ✅ **Expected:** Status changes to "Completed"
   - ✅ **Expected:** "Sent" count increases
   - ✅ **Expected:** "Delivered" or "Failed" counts update

5. **Verify Messages Sent**
   - Navigate to: https://text.blueroots.io/customer/messages
   - Filter by campaign name
   - ✅ **Expected:** Messages listed with status
   - ✅ **Expected:** Infobip message IDs present
   - ✅ **Expected:** Costs calculated

6. **Check Wallet Deduction**
   - Navigate to: https://text.blueroots.io/customer/wallet
   - Check transaction history
   - ✅ **Expected:** Debit entries for each message sent
   - ✅ **Expected:** Balance reduced correctly

---

### Method 2: Automated E2E Test (Using Playwright)

**Prerequisites:**
```bash
# Check if Playwright service is running
curl -s http://localhost:3000/health || echo "Playwright service not running"

# If not running, start it
cd playwright-service
npm install
npm start &
cd ..
```

**Run E2E Test Suite:**

```bash
# Run all E2E tests
php artisan test:e2e

# Run specific test
php artisan test:e2e --test=CampaignCreation

# Run with visible browser (not headless)
php artisan test:e2e --headed

# Run with debug output
php artisan test:e2e --debug
```

**View Test Results:**
```bash
# Check test runs table
php artisan tinker
>>> \App\Models\TestRun::latest()->first();

# View detailed results
>>> \App\Models\TestRun::latest()->first()->details;

# View screenshots (if test failed)
ls -lh storage/e2e/screenshots/
```

---

### Method 3: Semi-Automated Test (PHP Script)

Create a test script for quick validation:

**File:** `test-e2e-manual.php`

```php
<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Customer;
use App\Models\Campaign;
use App\Models\Contact;
use App\Jobs\CampaignCreateJob;

// 1. Get test customer
$customer = Customer::where('email', 'test-e2e@blueroots.io')->first();
if (!$customer) {
    die("Test customer not found. Create it first.\n");
}

echo "✓ Found test customer: {$customer->id}\n";

// 2. Check wallet balance
$wallet = $customer->wallet;
echo "✓ Wallet balance: $" . $wallet->balance . "\n";

if ($wallet->balance < 1.00) {
    die("✗ Insufficient balance. Add credits first.\n");
}

// 3. Import contacts from XLSX
echo "→ Importing contacts from /home/agent/import1.xlsx...\n";

$xlsxPath = '/home/agent/import1.xlsx';
if (!file_exists($xlsxPath)) {
    die("✗ Test file not found: {$xlsxPath}\n");
}

// Parse XLSX and create contacts
$reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader('Xlsx');
$spreadsheet = $reader->load($xlsxPath);
$sheet = $spreadsheet->getActiveSheet();
$rows = $sheet->toArray();

$header = array_shift($rows); // Remove header row
$contactIds = [];

foreach ($rows as $row) {
    $phone = $row[0] ?? null;
    $firstName = $row[1] ?? 'Test';
    $lastName = $row[2] ?? 'Contact';

    if (empty($phone)) continue;

    $contact = Contact::firstOrCreate(
        [
            'customer_id' => $customer->id,
            'phone' => $phone,
        ],
        [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'is_test_data' => true,
            'test_expires_at' => now()->addHours(24),
        ]
    );

    $contactIds[] = $contact->id;
}

echo "✓ Imported " . count($contactIds) . " contacts\n";

// 4. Create campaign
echo "→ Creating test campaign...\n";

$campaign = Campaign::create([
    'customer_id' => $customer->id,
    'name' => 'E2E Test Campaign - ' . now()->format('Y-m-d H:i:s'),
    'message' => 'Test message from E2E automation. Time: ' . now()->toDateTimeString(),
    'status' => 'pending',
    'schedule_type' => 'immediate',
    'is_test_data' => true,
    'test_expires_at' => now()->addHours(24),
]);

// Attach contacts
$campaign->contacts()->attach($contactIds);

echo "✓ Created campaign: {$campaign->id}\n";
echo "✓ Campaign name: {$campaign->name}\n";
echo "✓ Contact count: " . count($contactIds) . "\n";

// 5. Queue campaign for processing
echo "→ Queuing campaign for processing...\n";

CampaignCreateJob::dispatch($campaign)->onQueue('campaigns');

echo "✓ Campaign queued\n";

// 6. Monitor processing
echo "→ Monitoring queue processing (max 60s)...\n";

$startTime = time();
$maxWait = 60;

while (true) {
    $campaign->refresh();

    $elapsed = time() - $startTime;
    echo "  [{$elapsed}s] Status: {$campaign->status}\n";

    if (in_array($campaign->status, ['completed', 'failed'])) {
        break;
    }

    if ($elapsed > $maxWait) {
        echo "⚠ Timeout reached. Campaign still processing.\n";
        break;
    }

    sleep(5);
}

// 7. Show results
echo "\n=== TEST RESULTS ===\n";
echo "Campaign ID: {$campaign->id}\n";
echo "Status: {$campaign->status}\n";
echo "Total Contacts: {$campaign->total_contacts}\n";
echo "Sent: {$campaign->sent_count}\n";
echo "Delivered: {$campaign->delivered_count}\n";
echo "Failed: {$campaign->failed_count}\n";

// Check wallet balance after
$wallet->refresh();
echo "Wallet Balance After: $" . $wallet->balance . "\n";

// 8. View campaign URL
echo "\nView campaign at: https://text.blueroots.io/customer/campaigns/{$campaign->id}\n";

// 9. Cleanup prompt
echo "\nCleanup test data? (Run: php artisan test:e2e:cleanup)\n";

echo "\n✓ E2E Test Complete!\n";
```

**Run the script:**
```bash
php test-e2e-manual.php
```

---

## What to Look For During Testing

### ✅ Success Indicators

1. **Campaign Creation:**
   - Success message displays
   - Campaign appears in campaigns list
   - Contact count matches XLSX rows
   - No error messages

2. **Queue Processing:**
   - Campaign status changes from "pending" → "processing" → "completed"
   - Queue worker logs show job execution
   - No timeout errors
   - Processing completes within expected time (< 5 min for small campaigns)

3. **Message Sending:**
   - SMS queue records created
   - Infobip API calls succeed (check logs)
   - Message IDs recorded
   - Status updates from webhooks

4. **Billing:**
   - Wallet debited correctly (usually $0.0075/message)
   - Transaction history accurate
   - No duplicate charges

5. **Statistics:**
   - Campaign statistics update correctly
   - Sent/Delivered/Failed counts accurate
   - Dashboard charts update

---

### ❌ Failure Indicators

1. **Upload Errors:**
   - File upload fails
   - "Invalid file format" error
   - Permission denied errors
   - Memory exhausted errors (if file too large)

2. **Queue Processing Issues:**
   - Campaign stuck in "pending"
   - Queue worker not running
   - Redis connection errors
   - Timeout errors (502/524)

3. **Infobip API Errors:**
   - 401 Unauthorized (bad API key)
   - 429 Rate limit exceeded
   - 500 Server error
   - No message IDs recorded

4. **Database Issues:**
   - Contacts not imported
   - Campaign not created
   - Foreign key constraint errors
   - Deadlock errors

5. **Memory/Performance Issues:**
   - OOM (Out of Memory) errors
   - PHP memory limit exceeded
   - Container restarts
   - Slow response times (> 30s)

---

## Troubleshooting Common Issues

### Issue 1: Campaign Stuck in "Pending"

**Diagnosis:**
```bash
# Check queue worker status
ps aux | grep "queue:work"

# Check Redis connection
php artisan tinker
>>> \Illuminate\Support\Facades\Redis::ping();

# Check queue size
php artisan queue:size
```

**Fix:**
```bash
# Restart queue workers
docker restart nexus-sms-queue-worker-1
# or
supervisorctl restart all
```

---

### Issue 2: File Upload Fails

**Diagnosis:**
```bash
# Check file permissions
ls -lah /home/agent/import1.xlsx

# Check Laravel storage permissions
ls -lah storage/app/temp/

# Check PHP upload limits
php -i | grep upload_max_filesize
```

**Fix:**
```bash
# Fix storage permissions
chmod -R 777 storage/app/

# Increase PHP limits (docker/php/local.ini)
upload_max_filesize = 50M
post_max_size = 50M
```

---

### Issue 3: No Messages Sent

**Diagnosis:**
```bash
# Check Infobip API credentials
grep INFOBIP_API_KEY .env

# Check queue jobs
php artisan tinker
>>> \App\Models\SmsQueue::where('campaign_id', {ID})->get();

# Check logs
tail -f storage/logs/laravel.log
```

**Fix:**
- Verify Infobip API key is valid
- Check Infobip account balance
- Verify phone numbers are valid E.164 format

---

### Issue 4: Memory Errors with Large Files

**Diagnosis:**
```bash
# Check PHP memory limit
php -i | grep memory_limit

# Check Docker container limits
docker stats
```

**Fix:**
```bash
# Increase PHP memory (docker/php/local.ini)
memory_limit = 1024M

# Restart containers
docker restart nexus-sms-app-1
```

---

## Test Data Cleanup

### Manual Cleanup

```bash
# Remove test campaign
php artisan tinker
>>> $campaign = \App\Models\Campaign::find({ID});
>>> $campaign->contacts()->detach();
>>> $campaign->messages()->delete();
>>> $campaign->delete();

# Remove test contacts
>>> \App\Models\Contact::where('is_test_data', true)->delete();

# Remove test customer
>>> \App\Models\Customer::where('email', 'test-e2e@blueroots.io')->delete();
```

### Automated Cleanup

```bash
# Clean up all test data older than 24 hours
php artisan test:e2e:cleanup

# Force cleanup (ignore TTL)
php artisan test:e2e:cleanup --force

# Dry run (see what would be deleted)
php artisan test:e2e:cleanup --dry-run
```

---

## Performance Benchmarks

### Expected Timings (Small Campaign - 100 contacts)

| Stage | Expected Time | Warning Threshold | Critical Threshold |
|-------|---------------|-------------------|-------------------|
| File Upload | < 2s | 5s | 10s |
| Contact Import | < 5s | 10s | 30s |
| Campaign Creation | < 1s | 3s | 5s |
| Queue Processing | < 30s | 60s | 120s |
| Message Sending (per msg) | < 1s | 2s | 5s |
| Webhook Processing | < 1s | 2s | 5s |

### Expected Timings (Large Campaign - 100k contacts)

| Stage | Expected Time | Warning Threshold | Critical Threshold |
|-------|---------------|-------------------|-------------------|
| File Upload | < 10s | 30s | 60s |
| Contact Import | < 120s | 300s | 600s |
| Campaign Creation | < 5s | 10s | 30s |
| Queue Processing | < 300s | 600s | 1200s |
| Total Time | < 600s | 900s | 1800s |

---

## Test Report Template

After each test, document results:

```markdown
## E2E Test Report - {Date}

**Tester:** {Your Name}
**Test File:** /home/agent/import1.xlsx
**Test Account:** test-e2e@blueroots.io
**Campaign ID:** {ID}

### Test Results

- [ ] Login successful
- [ ] File upload successful
- [ ] Contacts imported (Expected: X, Actual: Y)
- [ ] Campaign created
- [ ] Queue processing completed
- [ ] Messages sent (Expected: X, Actual: Y)
- [ ] Delivery status updated
- [ ] Wallet debited correctly
- [ ] Statistics accurate

### Performance

- Upload time: {X}s
- Import time: {X}s
- Processing time: {X}s
- Total time: {X}s

### Issues Found

1. {Issue description}
   - Severity: Critical/High/Medium/Low
   - Steps to reproduce: {Steps}
   - Expected: {Expected}
   - Actual: {Actual}

### Screenshots

- {Attach screenshots if any issues found}

### Conclusion

✅ PASS / ❌ FAIL

**Notes:** {Additional observations}
```

---

## Next Steps After E2E Test

1. **If test passes:**
   - Document baseline performance metrics
   - Schedule regular E2E tests (daily/weekly)
   - Create additional test scenarios (MMS, scheduled campaigns, etc.)
   - Set up automated alerting

2. **If test fails:**
   - Capture full error messages and logs
   - Take screenshots of errors
   - Check all troubleshooting steps above
   - File bug report with reproduction steps
   - Fix issues and re-test

3. **Continuous improvement:**
   - Add more test cases (see TEST_ACTION_PLAN.md)
   - Implement load testing (100k contacts)
   - Set up performance monitoring
   - Create CI/CD pipeline for automated testing

---

## Resources

- **Full Audit Report:** `thoughts/E2E_TEST_AUDIT_2026-01-15.md`
- **Implementation Guide:** `thoughts/TEST_IMPLEMENTATION_GUIDE.md`
- **Action Plan:** `thoughts/TEST_ACTION_PLAN.md`
- **Test Config:** `tests/e2e.config.json`
- **Laravel Docs:** https://laravel.com/docs/9.x/testing
- **Playwright Docs:** https://playwright.dev/docs/intro

---

**Last Updated:** January 15, 2026
**Status:** Ready for Testing
