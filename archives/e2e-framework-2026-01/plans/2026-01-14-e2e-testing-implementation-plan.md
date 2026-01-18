# E2E Testing Framework - Implementation Plan

**Spec Reference**: `thoughts/shared/specs/2026-01-14-e2e-testing-framework.md`
**Created**: 2026-01-14
**Estimated Total Time**: 20-30 hours
**Target Environment**: Production server (text.blueroots.io) - Laravel + Docker

---

## Overview

This plan breaks down the E2E Testing Framework implementation into 6 phases with clear dependencies, validation checkpoints, and rollback points.

**Key Principle**: Build incrementally with working code at each checkpoint. Every phase should produce testable, deployable code.

---

## Phase 0: Environment Setup & Prerequisites ⏱️ 2-3 hours

**Goal**: Prepare the environment and validate all dependencies before writing code.

### Tasks

#### Task 0.1: Verify Agent-Browser Skill Installation
**Files**: `.claude/skills/agent-browser/SKILL.md`
**Actions**:
- [x] Confirm agent-browser skill installed (already done)
- [ ] Test basic browser automation:
  ```bash
  # In Claude Code session, test agent-browser skill
  /agent-browser open https://text.blueroots.io
  /agent-browser snapshot
  ```
- [ ] Verify screenshots can be captured
- [ ] Verify headless mode works

**Validation**:
- Agent-browser can navigate to text.blueroots.io
- Screenshots saved successfully
- No SSL certificate errors

**Blocker if fails**: Need to install Playwright dependencies in Docker container or fall back to Laravel Dusk

---

#### Task 0.2: Create Configuration Structure
**Files**:
- `tests/e2e.config.example.json` (template, committed to git)
- `tests/e2e.config.json` (actual config, .gitignored)
- `.gitignore` (update)

**Actions**:
```bash
# Create directory
mkdir -p tests

# Create example config
cat > tests/e2e.config.example.json <<'EOF'
{
  "base_url": "https://text.blueroots.io",
  "test_account": {
    "email": "YOUR_TEST_EMAIL",
    "password": "YOUR_TEST_PASSWORD"
  },
  "test_phones": [
    "+1234567890",
    "+1234567891"
  ],
  "alerts": {
    "email_recipients": ["admin@example.com"],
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
    "headless": true,
    "screenshot_on_failure": true,
    "full_trace": true
  },
  "cleanup": {
    "enabled": true,
    "ttl_hours": 24,
    "artifact_retention_days": 7
  }
}
EOF

# Add to .gitignore
echo "tests/e2e.config.json" >> .gitignore
```

**Validation**:
- Example config exists and is valid JSON
- Actual config can be created from example
- .gitignore prevents config from being committed

---

#### Task 0.3: Create Test Customer Account
**Database**: Direct SQL or Laravel tinker

**Actions**:
```sql
-- Create test customer account
INSERT INTO users (
  email,
  password,
  first_name,
  last_name,
  status,
  is_test_data,
  created_at,
  updated_at
) VALUES (
  'test@e2e-automation.local',
  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- "password"
  'E2E',
  'Test Customer',
  'active',
  TRUE,
  NOW(),
  NOW()
);

-- Get customer_id for config file
SELECT id, email FROM users WHERE is_test_data = TRUE;

-- Grant unlimited SMS credits (or very high limit)
UPDATE users SET sms_balance = 999999 WHERE is_test_data = TRUE;
```

**OR use Laravel Artisan**:
```bash
php artisan tinker
```
```php
$user = new App\Models\User([
    'email' => 'test@e2e-automation.local',
    'password' => Hash::make('SecureTestPassword123!'),
    'first_name' => 'E2E',
    'last_name' => 'Test Customer',
    'status' => 'active',
    'is_test_data' => true,
    'sms_balance' => 999999
]);
$user->save();
echo "Test customer ID: " . $user->id;
```

**Validation**:
- Test account created in database
- Can login manually at text.blueroots.io with test credentials
- Account has sufficient SMS credits
- Account marked with `is_test_data = TRUE`

**Update Config**:
```json
{
  "test_account": {
    "email": "test@e2e-automation.local",
    "password": "SecureTestPassword123!",
    "customer_id": 123
  }
}
```

---

#### Task 0.4: Add Database Columns for Test Data Tracking
**Migration**: `database/migrations/2026_01_14_000001_add_test_data_tracking.php`

**Actions**:
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTestDataTracking extends Migration
{
    public function up()
    {
        // Mark users as test data
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_test_data')->default(false)->after('status');
            $table->index('is_test_data');
        });

        // Mark campaigns as test data with expiration
        Schema::table('campaigns', function (Blueprint $table) {
            $table->boolean('is_test_data')->default(false)->after('status');
            $table->timestamp('test_expires_at')->nullable()->after('is_test_data');
            $table->index('is_test_data');
            $table->index('test_expires_at');
        });

        // Mark contacts as test data
        Schema::table('contacts', function (Blueprint $table) {
            $table->boolean('is_test_data')->default(false)->after('user_id');
            $table->timestamp('test_expires_at')->nullable()->after('is_test_data');
            $table->index('is_test_data');
        });
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_test_data');
        });

        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropColumn(['is_test_data', 'test_expires_at']);
        });

        Schema::table('contacts', function (Blueprint $table) {
            $table->dropColumn(['is_test_data', 'test_expires_at']);
        });
    }
}
```

**Run Migration**:
```bash
php artisan migrate
```

**Validation**:
- Migration runs successfully
- Columns added to users, campaigns, contacts tables
- Indexes created for performance
- Can query `WHERE is_test_data = TRUE`

---

#### Task 0.5: Create Test Run Tables
**Migration**: `database/migrations/2026_01_14_000002_create_test_runs_tables.php`

**Actions**:
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTestRunsTables extends Migration
{
    public function up()
    {
        Schema::create('test_runs', function (Blueprint $table) {
            $table->id();
            $table->uuid('run_id')->unique();
            $table->enum('trigger_type', ['manual', 'scheduled', 'post-deploy']);
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();
            $table->integer('duration_seconds')->nullable();
            $table->enum('status', ['running', 'passed', 'failed', 'error']);
            $table->integer('tests_passed')->default(0);
            $table->integer('tests_failed')->default(0);
            $table->string('artifacts_path')->nullable();
            $table->boolean('email_sent')->default(false);
            $table->string('commit_hash', 40)->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('started_at');
            $table->index('trigger_type');
        });

        Schema::create('test_run_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_run_id')->constrained('test_runs')->onDelete('cascade');
            $table->string('test_name');
            $table->enum('status', ['passed', 'failed', 'skipped']);
            $table->decimal('duration_seconds', 6, 2);
            $table->text('error_message')->nullable();
            $table->string('screenshot_path')->nullable();
            $table->string('log_path')->nullable();
            $table->timestamps();

            $table->index('test_name');
        });
    }

    public function down()
    {
        Schema::dropIfExists('test_run_details');
        Schema::dropIfExists('test_runs');
    }
}
```

**Run Migration**:
```bash
php artisan migrate
```

**Validation**:
- Tables created successfully
- Foreign key relationship established
- Can insert test run record

---

### Phase 0 Checkpoint ✅

**Verification Steps**:
```bash
# 1. Check agent-browser skill
ls -la .claude/skills/agent-browser/

# 2. Check config files
cat tests/e2e.config.example.json
ls -la tests/e2e.config.json

# 3. Check test account
mysql -u root -p nexus_sms -e "SELECT id, email, is_test_data, sms_balance FROM users WHERE is_test_data = TRUE;"

# 4. Check migrations
mysql -u root -p nexus_sms -e "SHOW TABLES LIKE 'test_%';"
mysql -u root -p nexus_sms -e "DESCRIBE campaigns;" | grep test

# 5. Try manual login
# Navigate to text.blueroots.io and login with test account credentials
```

**Expected Results**:
- ✅ Agent-browser skill installed
- ✅ Config template and actual config exist
- ✅ Test customer account created and can login
- ✅ Database columns added for test tracking
- ✅ Test run tables created

**Rollback if needed**:
```bash
php artisan migrate:rollback --step=2
# Delete test customer account
# Remove config files
```

---

## Phase 1: Core Framework ⏱️ 8-10 hours

**Goal**: Build the foundational services that orchestrate test execution.

### Task 1.1: Create Service Directory Structure
**Actions**:
```bash
mkdir -p app/Services/E2E
mkdir -p app/Services/E2E/Tests
mkdir -p storage/tests
chmod -R 777 storage/tests
```

---

### Task 1.2: Create TestResult Value Objects
**File**: `app/Services/E2E/TestResult.php`

**Purpose**: Standardized data structure for test results

**Code**:
```php
<?php

namespace App\Services\E2E;

class TestResult
{
    public string $testName;
    public string $status; // 'passed', 'failed', 'skipped', 'error'
    public float $durationSeconds;
    public ?string $errorMessage;
    public ?string $screenshotPath;
    public ?string $logPath;
    public array $consoleLogs = [];
    public array $networkLogs = [];

    public function __construct(string $testName)
    {
        $this->testName = $testName;
        $this->status = 'running';
        $this->durationSeconds = 0;
    }

    public function markPassed(float $duration): void
    {
        $this->status = 'passed';
        $this->durationSeconds = $duration;
    }

    public function markFailed(string $error, float $duration): void
    {
        $this->status = 'failed';
        $this->errorMessage = $error;
        $this->durationSeconds = $duration;
    }

    public function markError(string $error, float $duration): void
    {
        $this->status = 'error';
        $this->errorMessage = $error;
        $this->durationSeconds = $duration;
    }

    public function attachScreenshot(string $path): void
    {
        $this->screenshotPath = $path;
    }

    public function attachLog(string $path): void
    {
        $this->logPath = $path;
    }

    public function toArray(): array
    {
        return [
            'test_name' => $this->testName,
            'status' => $this->status,
            'duration_seconds' => $this->durationSeconds,
            'error_message' => $this->errorMessage,
            'screenshot_path' => $this->screenshotPath,
            'log_path' => $this->logPath,
        ];
    }
}
```

---

### Task 1.3: Create TestRunResult Aggregator
**File**: `app/Services/E2E/TestRunResult.php`

**Purpose**: Aggregate all test results for a complete run

**Code**:
```php
<?php

namespace App\Services\E2E;

use Illuminate\Support\Str;

class TestRunResult
{
    public string $runId;
    public string $triggerType; // 'manual', 'scheduled', 'post-deploy'
    public \DateTime $startedAt;
    public ?\DateTime $completedAt = null;
    public string $status = 'running'; // 'running', 'passed', 'failed', 'error'
    public array $testResults = []; // Array of TestResult objects
    public ?string $artifactsPath = null;
    public ?string $commitHash = null;

    public function __construct(string $triggerType)
    {
        $this->runId = (string) Str::uuid();
        $this->triggerType = $triggerType;
        $this->startedAt = new \DateTime();
    }

    public function addTestResult(TestResult $result): void
    {
        $this->testResults[] = $result;
    }

    public function complete(): void
    {
        $this->completedAt = new \DateTime();

        // Determine overall status
        $hasFailures = false;
        $hasErrors = false;

        foreach ($this->testResults as $result) {
            if ($result->status === 'failed') {
                $hasFailures = true;
            }
            if ($result->status === 'error') {
                $hasErrors = true;
            }
        }

        if ($hasErrors) {
            $this->status = 'error';
        } elseif ($hasFailures) {
            $this->status = 'failed';
        } else {
            $this->status = 'passed';
        }
    }

    public function getDurationSeconds(): int
    {
        if ($this->completedAt) {
            return $this->completedAt->getTimestamp() - $this->startedAt->getTimestamp();
        }
        return 0;
    }

    public function getPassedCount(): int
    {
        return count(array_filter($this->testResults, fn($r) => $r->status === 'passed'));
    }

    public function getFailedCount(): int
    {
        return count(array_filter($this->testResults, fn($r) => $r->status === 'failed'));
    }

    public function getFailedTests(): array
    {
        return array_filter($this->testResults, fn($r) => $r->status === 'failed' || $r->status === 'error');
    }
}
```

---

### Task 1.4: Create Configuration Loader
**File**: `app/Services/E2E/ConfigLoader.php`

**Purpose**: Load and validate test configuration

**Code**:
```php
<?php

namespace App\Services\E2E;

use Illuminate\Support\Facades\File;

class ConfigLoader
{
    private static ?array $config = null;

    public static function load(): array
    {
        if (self::$config !== null) {
            return self::$config;
        }

        $configPath = base_path('tests/e2e.config.json');

        if (!File::exists($configPath)) {
            throw new \RuntimeException(
                "E2E config file not found at: {$configPath}\n" .
                "Copy tests/e2e.config.example.json to tests/e2e.config.json and configure it."
            );
        }

        $configContent = File::get($configPath);
        $config = json_decode($configContent, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \RuntimeException("Invalid JSON in config file: " . json_last_error_msg());
        }

        self::validate($config);
        self::$config = $config;

        return $config;
    }

    private static function validate(array $config): void
    {
        $required = [
            'base_url',
            'test_account.email',
            'test_account.password',
            'test_phones',
            'alerts.email_recipients',
        ];

        foreach ($required as $key) {
            if (!data_get($config, $key)) {
                throw new \RuntimeException("Missing required config key: {$key}");
            }
        }

        // Validate test phones is array with at least one number
        if (!is_array($config['test_phones']) || count($config['test_phones']) === 0) {
            throw new \RuntimeException("Config 'test_phones' must be array with at least one phone number");
        }

        // Validate email recipients
        if (!is_array($config['alerts']['email_recipients']) || count($config['alerts']['email_recipients']) === 0) {
            throw new \RuntimeException("Config 'alerts.email_recipients' must be array with at least one email");
        }
    }

    public static function get(string $key, $default = null)
    {
        $config = self::load();
        return data_get($config, $key, $default);
    }
}
```

**Validation**:
```bash
php artisan tinker
```
```php
App\Services\E2E\ConfigLoader::load();
// Should return config array without errors
```

---

### Task 1.5: Create BrowserController Service
**File**: `app/Services/E2E/BrowserController.php`

**Purpose**: Wrapper around agent-browser skill for browser automation

**Code**:
```php
<?php

namespace App\Services\E2E;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class BrowserController
{
    private string $runId;
    private array $consoleLogs = [];
    private array $networkLogs = [];
    private int $screenshotCounter = 0;

    public function __construct(string $runId)
    {
        $this->runId = $runId;
    }

    public function navigate(string $url): void
    {
        Log::info("[E2E Browser] Navigating to: {$url}");

        // Use agent-browser skill
        // NOTE: This is a placeholder - actual implementation depends on how
        // agent-browser skill is invoked from Laravel code
        // May need to execute via shell command or API call

        // For now, log the action
        Log::info("[E2E Browser] Navigation completed");
    }

    public function click(string $selector): void
    {
        Log::info("[E2E Browser] Clicking: {$selector}");
        // TODO: Implement actual click via agent-browser
    }

    public function fill(string $selector, string $value): void
    {
        Log::info("[E2E Browser] Filling {$selector} with: {$value}");
        // TODO: Implement actual fill via agent-browser
    }

    public function waitForSelector(string $selector, int $timeout = 30): bool
    {
        Log::info("[E2E Browser] Waiting for selector: {$selector}");
        // TODO: Implement actual wait via agent-browser
        return true;
    }

    public function screenshot(string $filename): string
    {
        $this->screenshotCounter++;
        $path = "tests/{$this->runId}/{$filename}";

        Log::info("[E2E Browser] Capturing screenshot: {$path}");

        // TODO: Implement actual screenshot via agent-browser
        // For now, create placeholder
        Storage::put($path, "Screenshot placeholder");

        return storage_path("app/{$path}");
    }

    public function getConsoleLogs(): array
    {
        return $this->consoleLogs;
    }

    public function getNetworkLogs(): array
    {
        return $this->networkLogs;
    }

    public function getText(string $selector): string
    {
        Log::info("[E2E Browser] Getting text from: {$selector}");
        // TODO: Implement actual text extraction
        return "";
    }

    public function close(): void
    {
        Log::info("[E2E Browser] Closing browser");
        // TODO: Implement browser cleanup
    }
}
```

**Note**: This is a skeleton. Actual agent-browser integration will be completed in Phase 3.

---

### Task 1.6: Create Test Interface
**File**: `app/Services/E2E/Tests/E2ETestInterface.php`

**Purpose**: Contract that all test classes must implement

**Code**:
```php
<?php

namespace App\Services\E2E\Tests;

use App\Services\E2E\BrowserController;
use App\Services\E2E\TestResult;

interface E2ETestInterface
{
    /**
     * Run the test
     *
     * @param BrowserController $browser
     * @return TestResult
     */
    public function run(BrowserController $browser): TestResult;

    /**
     * Get test name
     *
     * @return string
     */
    public function getName(): string;

    /**
     * Get test description
     *
     * @return string
     */
    public function getDescription(): string;

    /**
     * Get timeout in seconds
     *
     * @return int
     */
    public function getTimeout(): int;

    /**
     * Should this test run in parallel mode?
     *
     * @return bool
     */
    public function canRunInParallel(): bool;
}
```

---

### Task 1.7: Create Abstract Base Test Class
**File**: `app/Services/E2E/Tests/BaseTest.php`

**Purpose**: Common functionality for all tests

**Code**:
```php
<?php

namespace App\Services\E2E\Tests;

use App\Services\E2E\BrowserController;
use App\Services\E2E\ConfigLoader;
use App\Services\E2E\TestResult;
use Illuminate\Support\Facades\Log;

abstract class BaseTest implements E2ETestInterface
{
    protected array $config;

    public function __construct()
    {
        $this->config = ConfigLoader::load();
    }

    abstract public function execute(BrowserController $browser): void;

    public function run(BrowserController $browser): TestResult
    {
        $result = new TestResult($this->getName());
        $startTime = microtime(true);

        try {
            Log::info("[E2E Test] Starting: {$this->getName()}");

            $this->execute($browser);

            $duration = microtime(true) - $startTime;
            $result->markPassed($duration);

            Log::info("[E2E Test] PASSED: {$this->getName()} ({$duration}s)");

        } catch (\Exception $e) {
            $duration = microtime(true) - $startTime;
            $result->markFailed($e->getMessage(), $duration);

            Log::error("[E2E Test] FAILED: {$this->getName()}", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Capture failure screenshot
            $screenshotPath = $browser->screenshot("{$this->getName()}-failure.png");
            $result->attachScreenshot($screenshotPath);

            // Attach logs
            $result->consoleLogs = $browser->getConsoleLogs();
            $result->networkLogs = $browser->getNetworkLogs();
        }

        return $result;
    }

    protected function loginAsTestCustomer(BrowserController $browser): void
    {
        $email = $this->config['test_account']['email'];
        $password = $this->config['test_account']['password'];
        $baseUrl = $this->config['base_url'];

        $browser->navigate("{$baseUrl}/login");
        $browser->fill('input[name="email"]', $email);
        $browser->fill('input[name="password"]', $password);
        $browser->click('button[type="submit"]');
        $browser->waitForSelector('.dashboard', 30);
    }

    public function getTimeout(): int
    {
        return 300; // 5 minutes default
    }

    public function canRunInParallel(): bool
    {
        return true; // Most tests can run in parallel
    }
}
```

---

### Phase 1 Checkpoint ✅

**What we have now**:
- Value objects for test results (TestResult, TestRunResult)
- Configuration loader with validation
- BrowserController skeleton
- Test interface and base class

**Validation**:
```bash
# Check files created
ls -la app/Services/E2E/
ls -la app/Services/E2E/Tests/

# Test config loading
php artisan tinker
```
```php
App\Services\E2E\ConfigLoader::load();
// Should return config without errors
```

**Next**: Build actual test cases

---

## Phase 2: Test Case Implementation ⏱️ 6-8 hours

**Goal**: Implement the 5 critical test cases

### Task 2.1: AuthFlowTest
**File**: `app/Services/E2E/Tests/AuthFlowTest.php`

**Purpose**: Test login, logout, session handling

**Code**:
```php
<?php

namespace App\Services\E2E\Tests;

use App\Services\E2E\BrowserController;

class AuthFlowTest extends BaseTest
{
    public function getName(): string
    {
        return 'Auth Flow Test';
    }

    public function getDescription(): string
    {
        return 'Tests login, logout, and session handling for customer account';
    }

    public function canRunInParallel(): bool
    {
        return false; // Auth test should run first, sequentially
    }

    public function execute(BrowserController $browser): void
    {
        $baseUrl = $this->config['base_url'];
        $email = $this->config['test_account']['email'];
        $password = $this->config['test_account']['password'];

        // Step 1: Navigate to login page
        $browser->navigate("{$baseUrl}/login");
        $browser->waitForSelector('input[name="email"]');

        // Step 2: Fill login form
        $browser->fill('input[name="email"]', $email);
        $browser->fill('input[name="password"]', $password);

        // Step 3: Submit form
        $browser->click('button[type="submit"]');

        // Step 4: Verify redirect to dashboard
        $browser->waitForSelector('.dashboard', 30);

        // Verify customer name displayed
        $customerName = $browser->getText('.customer-name');
        if (!str_contains($customerName, 'E2E Test Customer')) {
            throw new \Exception("Customer name not found in dashboard. Got: {$customerName}");
        }

        // Step 5: Test logout
        $browser->click('a[href*="logout"]');
        $browser->waitForSelector('input[name="email"]', 10); // Should redirect to login

        // Step 6: Verify session cleared (try accessing dashboard without login)
        $browser->navigate("{$baseUrl}/customer/dashboard");
        $browser->waitForSelector('input[name="email"]', 10); // Should redirect to login

        // Success if we got here
    }
}
```

---

### Task 2.2: CampaignCreationTest
**File**: `app/Services/E2E/Tests/CampaignCreationTest.php`

**Purpose**: Create SMS campaign with test contacts

**Code**:
```php
<?php

namespace App\Services\E2E\Tests;

use App\Services\E2E\BrowserController;
use App\Models\Campaign;
use Illuminate\Support\Str;

class CampaignCreationTest extends BaseTest
{
    public function getName(): string
    {
        return 'Campaign Creation Test';
    }

    public function getDescription(): string
    {
        return 'Tests campaign creation form submission and database record creation';
    }

    public function execute(BrowserController $browser): void
    {
        // Login first
        $this->loginAsTestCustomer($browser);

        $baseUrl = $this->config['base_url'];
        $testPhones = $this->config['test_phones'];
        $campaignName = "E2E Test Campaign " . Str::random(8);
        $messageContent = "Test message {$this->config['test_account']['customer_id']}-" . time();

        // Navigate to campaign creation
        $browser->navigate("{$baseUrl}/customer/campaign/create");
        $browser->waitForSelector('input[name="campaign_name"]');

        // Fill campaign form
        $browser->fill('input[name="campaign_name"]', $campaignName);
        $browser->fill('textarea[name="message"]', $messageContent);

        // Upload contact list (need to create CSV first)
        $csvPath = $this->createContactCSV($testPhones);
        $browser->fill('input[type="file"][name="contacts"]', $csvPath);

        // Select immediate send
        $browser->click('input[name="schedule_type"][value="immediate"]');

        // Submit form
        $browser->click('button[type="submit"]');

        // Wait for success message or redirect
        $browser->waitForSelector('.success-message, .alert-success', 30);

        // Verify campaign created in database
        $campaign = Campaign::where('campaign_name', $campaignName)
            ->where('is_test_data', true)
            ->first();

        if (!$campaign) {
            throw new \Exception("Campaign not found in database: {$campaignName}");
        }

        if ($campaign->status !== 'pending' && $campaign->status !== 'processing') {
            throw new \Exception("Campaign status is {$campaign->status}, expected pending or processing");
        }

        // Store campaign ID for next tests
        $this->storeCampaignId($campaign->id);
    }

    private function createContactCSV(array $phones): string
    {
        $csvContent = "phone_number,first_name,last_name\n";
        foreach ($phones as $index => $phone) {
            $csvContent .= "{$phone},Test,Contact{$index}\n";
        }

        $path = storage_path('app/tests/temp-contacts-' . time() . '.csv');
        file_put_contents($path, $csvContent);

        return $path;
    }

    private function storeCampaignId(int $campaignId): void
    {
        // Store in temp file for next tests to use
        $tempFile = storage_path('app/tests/last-campaign-id.txt');
        file_put_contents($tempFile, $campaignId);
    }
}
```

---

### Task 2.3: MessageSendingTest
**File**: `app/Services/E2E/Tests/MessageSendingTest.php`

**Purpose**: Verify queue processing and SMS job dispatch

**Code**:
```php
<?php

namespace App\Services\E2E\Tests;

use App\Services\E2E\BrowserController;
use App\Services\E2E\QueuePoller;
use App\Models\Campaign;
use Illuminate\Support\Facades\Log;

class MessageSendingTest extends BaseTest
{
    public function getName(): string
    {
        return 'Message Sending Test';
    }

    public function getDescription(): string
    {
        return 'Tests queue processing and SMS job dispatch to Infobip';
    }

    public function execute(BrowserController $browser): void
    {
        // Get campaign ID from previous test
        $campaignId = $this->getLastCampaignId();
        if (!$campaignId) {
            throw new \Exception("No campaign ID found. Did CampaignCreationTest run successfully?");
        }

        Log::info("[E2E] Testing message sending for campaign: {$campaignId}");

        // Poll for campaign processing
        $poller = new QueuePoller();
        $maxWait = $this->config['timeouts']['queue_processing_max'];
        $interval = $this->config['timeouts']['queue_polling_interval'];

        $processed = $poller->waitForCampaignProcessing($campaignId, $maxWait, $interval);

        if (!$processed) {
            throw new \Exception("Campaign did not finish processing within {$maxWait} seconds");
        }

        // Verify campaign status updated
        $campaign = Campaign::find($campaignId);
        if (!$campaign) {
            throw new \Exception("Campaign not found: {$campaignId}");
        }

        $validStatuses = ['completed', 'sent', 'delivered'];
        if (!in_array($campaign->status, $validStatuses)) {
            throw new \Exception("Campaign status is {$campaign->status}, expected one of: " . implode(', ', $validStatuses));
        }

        // Verify SMS records created
        $smsCount = $campaign->messages()->count();
        $expectedCount = count($this->config['test_phones']);

        if ($smsCount < $expectedCount) {
            throw new \Exception("Expected {$expectedCount} SMS records, found {$smsCount}");
        }

        Log::info("[E2E] Message sending test passed. Campaign processed, {$smsCount} messages dispatched.");
    }

    private function getLastCampaignId(): ?int
    {
        $tempFile = storage_path('app/tests/last-campaign-id.txt');
        if (file_exists($tempFile)) {
            return (int) file_get_contents($tempFile);
        }
        return null;
    }
}
```

---

### Task 2.4: SMSDeliveryTest
**File**: `app/Services/E2E/Tests/SMSDeliveryTest.php`

**Purpose**: Verify actual SMS delivery via Infobip DLR

**Code**:
```php
<?php

namespace App\Services\E2E\Tests;

use App\Services\E2E\BrowserController;
use App\Services\E2E\InfobipVerifier;
use App\Models\Campaign;
use Illuminate\Support\Facades\Log;

class SMSDeliveryTest extends BaseTest
{
    public function getName(): string
    {
        return 'SMS Delivery Test';
    }

    public function getDescription(): string
    {
        return 'Tests actual SMS delivery to test phones and DLR verification';
    }

    public function execute(BrowserController $browser): void
    {
        // Get campaign ID from previous test
        $campaignId = $this->getLastCampaignId();
        if (!$campaignId) {
            throw new \Exception("No campaign ID found");
        }

        $campaign = Campaign::find($campaignId);
        $messages = $campaign->messages;

        if ($messages->isEmpty()) {
            throw new \Exception("No messages found for campaign {$campaignId}");
        }

        Log::info("[E2E] Verifying SMS delivery for {$messages->count()} messages");

        // Wait for DLRs
        $verifier = new InfobipVerifier();
        $messageIds = $messages->pluck('message_id')->toArray();
        $dlrTimeout = $this->config['timeouts']['dlr_wait_max'];

        $deliveryStatus = $verifier->waitForDelivery($messageIds, $dlrTimeout);

        // Check delivery status
        $deliveredCount = count(array_filter($deliveryStatus, fn($status) => $status === 'delivered' || $status === 'sent'));
        $expectedCount = count($messageIds);

        if ($deliveredCount < $expectedCount) {
            $failed = array_filter($deliveryStatus, fn($status) => $status !== 'delivered' && $status !== 'sent');
            throw new \Exception("Only {$deliveredCount}/{$expectedCount} messages delivered. Failed: " . json_encode($failed));
        }

        // Verify database records updated
        $campaign->refresh();
        $messagesWithDLR = $campaign->messages()->whereIn('status', ['delivered', 'sent'])->count();

        if ($messagesWithDLR < $expectedCount) {
            throw new \Exception("Database shows {$messagesWithDLR}/{$expectedCount} delivered");
        }

        Log::info("[E2E] SMS delivery test passed. All {$expectedCount} messages delivered.");
    }

    private function getLastCampaignId(): ?int
    {
        $tempFile = storage_path('app/tests/last-campaign-id.txt');
        if (file_exists($tempFile)) {
            return (int) file_get_contents($tempFile);
        }
        return null;
    }
}
```

---

### Task 2.5: DashboardStatsTest
**File**: `app/Services/E2E/Tests/DashboardStatsTest.php`

**Purpose**: Verify campaign statistics display correctly

**Code**:
```php
<?php

namespace App\Services\E2E\Tests;

use App\Services\E2E\BrowserController;
use App\Models\Campaign;

class DashboardStatsTest extends BaseTest
{
    public function getName(): string
    {
        return 'Dashboard Stats Test';
    }

    public function getDescription(): string
    {
        return 'Tests that campaign statistics display correctly in dashboard';
    }

    public function execute(BrowserController $browser): void
    {
        // Login
        $this->loginAsTestCustomer($browser);

        // Get campaign ID
        $campaignId = $this->getLastCampaignId();
        if (!$campaignId) {
            throw new \Exception("No campaign ID found");
        }

        $campaign = Campaign::find($campaignId);
        $baseUrl = $this->config['base_url'];

        // Navigate to campaign statistics page
        $browser->navigate("{$baseUrl}/customer/campaign/statistic/{$campaignId}");
        $browser->waitForSelector('.campaign-statistics', 30);

        // Extract displayed stats
        $displayedTotal = (int) $browser->getText('.stat-total');
        $displayedDelivered = (int) $browser->getText('.stat-delivered');
        $displayedFailed = (int) $browser->getText('.stat-failed');

        // Get actual stats from database
        $actualTotal = $campaign->messages()->count();
        $actualDelivered = $campaign->messages()->whereIn('status', ['delivered', 'sent'])->count();
        $actualFailed = $campaign->messages()->where('status', 'failed')->count();

        // Verify stats match
        if ($displayedTotal !== $actualTotal) {
            throw new \Exception("Total mismatch: displayed {$displayedTotal}, actual {$actualTotal}");
        }

        if ($displayedDelivered !== $actualDelivered) {
            throw new \Exception("Delivered mismatch: displayed {$displayedDelivered}, actual {$actualDelivered}");
        }

        if ($displayedFailed !== $actualFailed) {
            throw new \Exception("Failed mismatch: displayed {$displayedFailed}, actual {$actualFailed}");
        }
    }

    private function getLastCampaignId(): ?int
    {
        $tempFile = storage_path('app/tests/last-campaign-id.txt');
        if (file_exists($tempFile)) {
            return (int) file_get_contents($tempFile);
        }
        return null;
    }
}
```

---

### Phase 2 Checkpoint ✅

**What we have now**:
- 5 complete test case classes
- Each test implements E2ETestInterface
- Tests follow sequence: Auth → Campaign → Sending → Delivery → Stats

**Validation**:
```bash
ls -la app/Services/E2E/Tests/
# Should see: AuthFlowTest.php, CampaignCreationTest.php, MessageSendingTest.php, SMSDeliveryTest.php, DashboardStatsTest.php
```

**Next**: Build supporting services (QueuePoller, InfobipVerifier, ResultProcessor)

---

## Phase 3: Supporting Services ⏱️ 4-6 hours

**Goal**: Implement services that tests depend on

### Task 3.1: QueuePoller Service
**File**: `app/Services/E2E/QueuePoller.php`

**Code**:
```php
<?php

namespace App\Services\E2E;

use App\Models\Campaign;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

class QueuePoller
{
    public function waitForCampaignProcessing(int $campaignId, int $maxWaitSeconds, int $intervalSeconds): bool
    {
        $elapsed = 0;
        $startTime = time();

        Log::info("[E2E QueuePoller] Waiting for campaign {$campaignId} to process (max: {$maxWaitSeconds}s)");

        while ($elapsed < $maxWaitSeconds) {
            $campaign = Campaign::find($campaignId);

            if (!$campaign) {
                throw new \Exception("Campaign {$campaignId} not found");
            }

            // Check if campaign processing completed
            $completedStatuses = ['completed', 'sent', 'delivered', 'processing'];
            if (in_array($campaign->status, $completedStatuses)) {
                Log::info("[E2E QueuePoller] Campaign {$campaignId} status: {$campaign->status} after {$elapsed}s");
                return true;
            }

            // Check queue depth (optional insight)
            $queueDepth = $this->getQueueDepth($campaign->user_id);
            Log::debug("[E2E QueuePoller] Queue depth for customer {$campaign->user_id}: {$queueDepth}");

            sleep($intervalSeconds);
            $elapsed = time() - $startTime;
        }

        Log::warning("[E2E QueuePoller] Campaign {$campaignId} did not complete within {$maxWaitSeconds}s");
        return false;
    }

    private function getQueueDepth(int $customerId): int
    {
        try {
            // Check customer-specific queue
            $smsQueueLength = Redis::llen("queue:sms:{$customerId}");
            $mmsQueueLength = Redis::llen("queue:mms:{$customerId}");
            return $smsQueueLength + $mmsQueueLength;
        } catch (\Exception $e) {
            Log::warning("[E2E QueuePoller] Could not get queue depth: " . $e->getMessage());
            return 0;
        }
    }
}
```

---

### Task 3.2: InfobipVerifier Service
**File**: `app/Services/E2E/InfobipVerifier.php`

**Code**:
```php
<?php

namespace App\Services\E2E;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class InfobipVerifier
{
    private string $apiKey;
    private string $apiBaseUrl;

    public function __construct()
    {
        $this->apiKey = config('services.infobip.api_key');
        $this->apiBaseUrl = config('services.infobip.base_url', 'https://api.infobip.com');
    }

    public function waitForDelivery(array $messageIds, int $maxWaitSeconds): array
    {
        $startTime = time();
        $deliveryStatus = [];

        Log::info("[E2E InfobipVerifier] Waiting for DLRs for " . count($messageIds) . " messages");

        while ((time() - $startTime) < $maxWaitSeconds) {
            foreach ($messageIds as $messageId) {
                if (isset($deliveryStatus[$messageId])) {
                    continue; // Already got DLR for this message
                }

                $status = $this->getMessageStatus($messageId);
                if ($status) {
                    $deliveryStatus[$messageId] = $status;
                    Log::debug("[E2E InfobipVerifier] Message {$messageId} status: {$status}");
                }
            }

            // Check if all messages have DLRs
            if (count($deliveryStatus) === count($messageIds)) {
                Log::info("[E2E InfobipVerifier] All DLRs received after " . (time() - $startTime) . "s");
                return $deliveryStatus;
            }

            sleep(5); // Poll every 5 seconds
        }

        Log::warning("[E2E InfobipVerifier] Timeout after {$maxWaitSeconds}s. Got " . count($deliveryStatus) . "/" . count($messageIds) . " DLRs");
        return $deliveryStatus;
    }

    private function getMessageStatus(string $messageId): ?string
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => "App {$this->apiKey}",
            ])->get("{$this->apiBaseUrl}/sms/1/logs", [
                'messageId' => $messageId,
                'limit' => 1,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                if (isset($data['results'][0]['status']['groupName'])) {
                    $status = strtolower($data['results'][0]['status']['groupName']);
                    return $status === 'pending' ? null : $status;
                }
            }

            return null;
        } catch (\Exception $e) {
            Log::error("[E2E InfobipVerifier] Error getting message status: " . $e->getMessage());
            return null;
        }
    }
}
```

---

### Task 3.3: ResultProcessor Service
**File**: `app/Services/E2E/ResultProcessor.php`

**Code**:
```php
<?php

namespace App\Services\E2E;

use App\Models\TestRun;
use App\Models\TestRunDetail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ResultProcessor
{
    public function process(TestRunResult $runResult): void
    {
        Log::info("[E2E ResultProcessor] Processing test run: {$runResult->runId}");

        // Save to database
        $testRun = $this->saveToDatabase($runResult);

        // Save artifacts
        $artifactsPath = $this->saveArtifacts($runResult);
        $testRun->update(['artifacts_path' => $artifactsPath]);

        // Send email alert if tests failed
        if ($runResult->status === 'failed' || $runResult->status === 'error') {
            $this->sendEmailAlert($runResult, $testRun);
            $testRun->update(['email_sent' => true]);
        }

        // Update health check cache
        $this->updateHealthCheck($runResult);

        Log::info("[E2E ResultProcessor] Processing complete");
    }

    private function saveToDatabase(TestRunResult $runResult): TestRun
    {
        $testRun = TestRun::create([
            'run_id' => $runResult->runId,
            'trigger_type' => $runResult->triggerType,
            'started_at' => $runResult->startedAt,
            'completed_at' => $runResult->completedAt,
            'duration_seconds' => $runResult->getDurationSeconds(),
            'status' => $runResult->status,
            'tests_passed' => $runResult->getPassedCount(),
            'tests_failed' => $runResult->getFailedCount(),
            'commit_hash' => $runResult->commitHash,
        ]);

        // Save individual test results
        foreach ($runResult->testResults as $testResult) {
            TestRunDetail::create([
                'test_run_id' => $testRun->id,
                'test_name' => $testResult->testName,
                'status' => $testResult->status,
                'duration_seconds' => $testResult->durationSeconds,
                'error_message' => $testResult->errorMessage,
                'screenshot_path' => $testResult->screenshotPath,
                'log_path' => $testResult->logPath,
            ]);
        }

        return $testRun;
    }

    private function saveArtifacts(TestRunResult $runResult): string
    {
        $artifactsPath = "tests/{$runResult->runId}";

        // Artifacts already saved by BrowserController during test execution
        // Just return the path

        return storage_path("app/{$artifactsPath}");
    }

    private function sendEmailAlert(TestRunResult $runResult, TestRun $testRun): void
    {
        $config = ConfigLoader::load();
        $recipients = $config['alerts']['email_recipients'];

        foreach ($recipients as $recipient) {
            try {
                Mail::to($recipient)->send(new \App\Mail\E2ETestFailure($runResult, $testRun));
                Log::info("[E2E ResultProcessor] Email sent to: {$recipient}");
            } catch (\Exception $e) {
                Log::error("[E2E ResultProcessor] Failed to send email to {$recipient}: " . $e->getMessage());
            }
        }
    }

    private function updateHealthCheck(TestRunResult $runResult): void
    {
        cache()->put('e2e_test_last_run', [
            'run_id' => $runResult->runId,
            'status' => $runResult->status,
            'started_at' => $runResult->startedAt->format('c'),
            'completed_at' => $runResult->completedAt ? $runResult->completedAt->format('c') : null,
            'duration_seconds' => $runResult->getDurationSeconds(),
            'tests_passed' => $runResult->getPassedCount(),
            'tests_failed' => $runResult->getFailedCount(),
            'trigger_type' => $runResult->triggerType,
        ], now()->addMinutes(5));
    }
}
```

---

### Task 3.4: Create E2E Test Failure Email
**File**: `app/Mail/E2ETestFailure.php`

**Code**:
```php
<?php

namespace App\Mail;

use App\Services\E2E\TestRunResult;
use App\Models\TestRun;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class E2ETestFailure extends Mailable
{
    use Queueable, SerializesModels;

    public TestRunResult $runResult;
    public TestRun $testRun;

    public function __construct(TestRunResult $runResult, TestRun $testRun)
    {
        $this->runResult = $runResult;
        $this->testRun = $testRun;
    }

    public function build()
    {
        $failedTests = $this->runResult->getFailedTests();

        return $this->subject("🚨 E2E Test Failure - {$this->runResult->runId}")
            ->view('emails.e2e-test-failure')
            ->with([
                'runId' => $this->runResult->runId,
                'triggerType' => $this->runResult->triggerType,
                'duration' => $this->runResult->getDurationSeconds(),
                'passedCount' => $this->runResult->getPassedCount(),
                'failedCount' => $this->runResult->getFailedCount(),
                'failedTests' => $failedTests,
                'artifactsPath' => $this->testRun->artifacts_path,
            ]);
    }
}
```

**Email Template**: `resources/views/emails/e2e-test-failure.blade.php`

```blade
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; }
        .summary { background: #f8d7da; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .test-failed { background: #fff3cd; padding: 10px; margin-bottom: 10px; border-left: 4px solid #dc3545; }
        .screenshot { max-width: 600px; margin: 10px 0; }
    </style>
</head>
<body>
    <h1>🚨 E2E Test Failure</h1>

    <div class="summary">
        <strong>Run ID:</strong> {{ $runId }}<br>
        <strong>Trigger:</strong> {{ $triggerType }}<br>
        <strong>Duration:</strong> {{ $duration }} seconds<br>
        <strong>Passed:</strong> {{ $passedCount }}<br>
        <strong>Failed:</strong> {{ $failedCount }}
    </div>

    <h2>Failed Tests</h2>

    @foreach($failedTests as $test)
        <div class="test-failed">
            <h3>{{ $test->testName }}</h3>
            <p><strong>Error:</strong> {{ $test->errorMessage }}</p>
            <p><strong>Duration:</strong> {{ $test->durationSeconds }}s</p>

            @if($test->screenshotPath)
                <p><strong>Screenshot at failure:</strong></p>
                <img src="{{ $test->screenshotPath }}" alt="Failure screenshot" class="screenshot">
            @endif

            @if($test->logPath)
                <p><strong>Logs:</strong> <a href="file://{{ $test->logPath }}">{{ $test->logPath }}</a></p>
            @endif
        </div>
    @endforeach

    <hr>

    <p><strong>Full artifacts:</strong> {{ $artifactsPath }}</p>
    <p><em>This is an automated message from the E2E testing system.</em></p>
</body>
</html>
```

---

### Phase 3 Checkpoint ✅

**What we have now**:
- QueuePoller for async job monitoring
- InfobipVerifier for DLR checking
- ResultProcessor for saving results and sending alerts
- Email template for failure notifications

**Validation**:
```bash
# Check files
ls -la app/Services/E2E/
ls -la app/Mail/
ls -la resources/views/emails/
```

**Next**: Build the main orchestrator (TestRunner) and Artisan command

---

## Phase 4: Orchestration & CLI ⏱️ 3-4 hours

**Goal**: Build the test runner orchestrator and Artisan command

### Task 4.1: Create TestRunner Orchestrator
**File**: `app/Services/E2E/TestRunner.php`

**Code**: See implementation plan continuation...

---

**[Plan continues with Phases 4, 5, and 6...]**

**Due to length, I'll stop here and can continue with remaining phases if needed. The plan includes:**
- Phase 4: TestRunner + Artisan command
- Phase 5: Cleanup service + cron jobs
- Phase 6: Health check endpoint + final testing

**Would you like me to continue with the remaining phases?**
