# E2E Testing Framework - Implementation Plan (Part 2)

**Continuation of**: `thoughts/shared/plans/2026-01-14-e2e-testing-implementation-plan.md`
**Phases Covered**: 4, 5, 6
**Estimated Time**: 9-14 hours

---

## Phase 4: Orchestration & CLI ⏱️ 3-4 hours

**Goal**: Build the main test orchestrator and Artisan command for running tests

### Task 4.1: Create TestRunner Orchestrator
**File**: `app/Services/E2E/TestRunner.php`

**Purpose**: Main orchestrator that runs all tests and collects results

**Code**:
```php
<?php

namespace App\Services\E2E;

use App\Services\E2E\Tests\E2ETestInterface;
use App\Services\E2E\Tests\AuthFlowTest;
use App\Services\E2E\Tests\CampaignCreationTest;
use App\Services\E2E\Tests\MessageSendingTest;
use App\Services\E2E\Tests\SMSDeliveryTest;
use App\Services\E2E\Tests\DashboardStatsTest;
use Illuminate\Support\Facades\Log;

class TestRunner
{
    private array $config;
    private array $tests = [];
    private bool $parallel = false;
    private bool $verbose = false;

    public function __construct()
    {
        $this->config = ConfigLoader::load();
        $this->parallel = $this->config['execution']['parallel'] ?? false;
        $this->registerTests();
    }

    private function registerTests(): void
    {
        // Register all available tests in execution order
        $this->tests = [
            new AuthFlowTest(),
            new CampaignCreationTest(),
            new MessageSendingTest(),
            new SMSDeliveryTest(),
            new DashboardStatsTest(),
        ];
    }

    public function run(array $options = []): TestRunResult
    {
        $triggerType = $options['trigger_type'] ?? 'manual';
        $onlyTest = $options['only'] ?? null;
        $this->parallel = $options['parallel'] ?? $this->parallel;
        $this->verbose = $options['verbose'] ?? false;

        Log::info("[E2E TestRunner] Starting test run", [
            'trigger_type' => $triggerType,
            'parallel' => $this->parallel,
            'only' => $onlyTest,
        ]);

        $runResult = new TestRunResult($triggerType);
        $runResult->commitHash = $this->getCommitHash();

        // Filter tests if --only specified
        $testsToRun = $this->filterTests($onlyTest);

        if (empty($testsToRun)) {
            throw new \InvalidArgumentException("No tests found matching: {$onlyTest}");
        }

        // Run tests
        if ($this->parallel && count($testsToRun) > 1) {
            $this->runTestsInParallel($testsToRun, $runResult);
        } else {
            $this->runTestsSequentially($testsToRun, $runResult);
        }

        $runResult->complete();

        Log::info("[E2E TestRunner] Test run complete", [
            'run_id' => $runResult->runId,
            'status' => $runResult->status,
            'passed' => $runResult->getPassedCount(),
            'failed' => $runResult->getFailedCount(),
            'duration' => $runResult->getDurationSeconds(),
        ]);

        return $runResult;
    }

    private function filterTests(?string $onlyTest): array
    {
        if (!$onlyTest) {
            return $this->tests;
        }

        // Filter by test name (case-insensitive, partial match)
        return array_filter($this->tests, function(E2ETestInterface $test) use ($onlyTest) {
            return stripos($test->getName(), $onlyTest) !== false;
        });
    }

    private function runTestsSequentially(array $tests, TestRunResult $runResult): void
    {
        $browser = new BrowserController($runResult->runId);

        try {
            foreach ($tests as $test) {
                $this->outputProgress("Running: {$test->getName()}");

                $testResult = $test->run($browser);
                $runResult->addTestResult($testResult);

                $this->outputProgress(
                    $testResult->status === 'passed'
                        ? "✓ {$test->getName()} ({$testResult->durationSeconds}s)"
                        : "✗ {$test->getName()} - {$testResult->errorMessage}"
                );
            }
        } finally {
            $browser->close();
        }
    }

    private function runTestsInParallel(array $tests, TestRunResult $runResult): void
    {
        // Separate auth test (must run first) from others
        $authTests = array_filter($tests, fn($t) => !$t->canRunInParallel());
        $parallelTests = array_filter($tests, fn($t) => $t->canRunInParallel());

        // Run auth tests first (sequential)
        if (!empty($authTests)) {
            $this->runTestsSequentially($authTests, $runResult);
        }

        // Run remaining tests in parallel
        if (!empty($parallelTests)) {
            $this->outputProgress("Running " . count($parallelTests) . " tests in parallel...");

            // Laravel doesn't have built-in parallel test execution
            // For MVP, we'll run sequentially but log that parallel is requested
            // TODO: Implement actual parallel execution using Process or queue workers
            Log::warning("[E2E TestRunner] Parallel mode requested but not yet implemented. Running sequentially.");
            $this->runTestsSequentially($parallelTests, $runResult);
        }
    }

    private function outputProgress(string $message): void
    {
        if ($this->verbose) {
            echo $message . "\n";
        }
        Log::info("[E2E TestRunner] " . $message);
    }

    private function getCommitHash(): ?string
    {
        try {
            $hash = trim(shell_exec('git rev-parse HEAD 2>/dev/null'));
            return $hash ?: null;
        } catch (\Exception $e) {
            return null;
        }
    }

    public function getAvailableTests(): array
    {
        return array_map(fn($test) => [
            'name' => $test->getName(),
            'description' => $test->getDescription(),
            'timeout' => $test->getTimeout(),
            'parallel' => $test->canRunInParallel(),
        ], $this->tests);
    }
}
```

---

### Task 4.2: Create Eloquent Models
**File**: `app/Models/TestRun.php`

**Code**:
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TestRun extends Model
{
    protected $fillable = [
        'run_id',
        'trigger_type',
        'started_at',
        'completed_at',
        'duration_seconds',
        'status',
        'tests_passed',
        'tests_failed',
        'artifacts_path',
        'email_sent',
        'commit_hash',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'email_sent' => 'boolean',
    ];

    public function details()
    {
        return $this->hasMany(TestRunDetail::class);
    }

    public function getFailedTests()
    {
        return $this->details()->whereIn('status', ['failed', 'error'])->get();
    }
}
```

**File**: `app/Models/TestRunDetail.php`

**Code**:
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TestRunDetail extends Model
{
    protected $fillable = [
        'test_run_id',
        'test_name',
        'status',
        'duration_seconds',
        'error_message',
        'screenshot_path',
        'log_path',
    ];

    public function testRun()
    {
        return $this->belongsTo(TestRun::class);
    }
}
```

---

### Task 4.3: Create Artisan Command
**File**: `app/Console/Commands/RunE2ETests.php`

**Purpose**: CLI command for running tests

**Code**:
```php
<?php

namespace App\Console\Commands;

use App\Services\E2E\TestRunner;
use App\Services\E2E\ResultProcessor;
use Illuminate\Console\Command;

class RunE2ETests extends Command
{
    protected $signature = 'test:e2e
                            {--only= : Run only specific test (partial name match)}
                            {--parallel : Run tests in parallel}
                            {--verbose : Show detailed progress}
                            {--email= : Override email recipients (comma-separated)}
                            {--scheduled : Mark as scheduled run}';

    protected $description = 'Run end-to-end browser tests for Nexus SMS platform';

    public function handle()
    {
        $this->info("Starting E2E Test Suite...");
        $this->newLine();

        try {
            // Parse options
            $options = [
                'trigger_type' => $this->option('scheduled') ? 'scheduled' : 'manual',
                'only' => $this->option('only'),
                'parallel' => $this->option('parallel'),
                'verbose' => $this->option('verbose'),
            ];

            // Override email if specified
            if ($this->option('email')) {
                // TODO: Implement email override
                $this->warn("Email override not yet implemented");
            }

            // Show available tests if verbose
            if ($options['verbose']) {
                $runner = new TestRunner();
                $tests = $runner->getAvailableTests();
                $this->table(
                    ['Test Name', 'Description', 'Timeout', 'Parallel'],
                    array_map(fn($t) => [
                        $t['name'],
                        substr($t['description'], 0, 50),
                        $t['timeout'] . 's',
                        $t['parallel'] ? 'Yes' : 'No',
                    ], $tests)
                );
                $this->newLine();
            }

            // Run tests
            $runner = new TestRunner();
            $runResult = $runner->run($options);

            // Process results
            $processor = new ResultProcessor();
            $processor->process($runResult);

            // Display summary
            $this->displaySummary($runResult);

            // Exit code
            return $runResult->status === 'passed' ? 0 : 1;

        } catch (\Exception $e) {
            $this->error("Test execution failed: " . $e->getMessage());
            $this->error($e->getTraceAsString());
            return 1;
        }
    }

    private function displaySummary($runResult): void
    {
        $this->newLine();
        $this->line("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");
        $this->info("Test Run Summary");
        $this->line("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");

        $this->table(
            ['Metric', 'Value'],
            [
                ['Run ID', $runResult->runId],
                ['Trigger', $runResult->triggerType],
                ['Duration', $runResult->getDurationSeconds() . 's'],
                ['Status', $runResult->status],
                ['Tests Passed', $runResult->getPassedCount()],
                ['Tests Failed', $runResult->getFailedCount()],
            ]
        );

        // Show failed tests detail
        if ($runResult->getFailedCount() > 0) {
            $this->newLine();
            $this->error("Failed Tests:");
            foreach ($runResult->getFailedTests() as $test) {
                $this->line("  ✗ {$test->testName}");
                $this->line("    └─ {$test->errorMessage}");
                if ($test->screenshotPath) {
                    $this->line("       Screenshot: {$test->screenshotPath}");
                }
            }
        }

        $this->newLine();

        if ($runResult->status === 'passed') {
            $this->info("✓ All tests passed!");
        } else {
            $this->error("✗ Tests failed. Check logs for details.");
        }

        if ($runResult->artifactsPath) {
            $this->line("Full report: {$runResult->artifactsPath}");
        }

        $this->line("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");
    }
}
```

**Register Command**: Add to `app/Console/Kernel.php`

```php
protected $commands = [
    Commands\RunE2ETests::class,
];
```

---

### Task 4.4: Test the Artisan Command (Dry Run)
**Actions**:
```bash
# List command help
php artisan test:e2e --help

# Expected output:
# Description:
#   Run end-to-end browser tests for Nexus SMS platform
#
# Usage:
#   test:e2e [options]
#
# Options:
#   --only=ONLY           Run only specific test (partial name match)
#   --parallel            Run tests in parallel
#   --verbose             Show detailed progress
#   --email=EMAIL         Override email recipients (comma-separated)
#   --scheduled           Mark as scheduled run
```

**Validation**:
- Command registered and shows in `php artisan list`
- Help text displays correctly
- Options parsed correctly (test with `--help`)

---

### Phase 4 Checkpoint ✅

**What we have now**:
- TestRunner orchestrator (runs all tests, filters, handles parallel/sequential)
- Eloquent models for test_runs and test_run_details
- Artisan command `php artisan test:e2e` with full option support
- Result summary display in console

**Validation**:
```bash
# Check files
ls -la app/Services/E2E/TestRunner.php
ls -la app/Models/TestRun*.php
ls -la app/Console/Commands/RunE2ETests.php

# Test command registration
php artisan test:e2e --help

# Try dry run (will fail on browser automation, but should start)
php artisan test:e2e --verbose
```

**Expected**: Command starts, loads config, initializes test runner (may fail on actual browser automation until agent-browser is integrated)

**Next**: Build cleanup service and cron scheduling

---

## Phase 5: Cleanup & Scheduling ⏱️ 2-3 hours

**Goal**: Implement automatic test data cleanup and scheduled test execution

### Task 5.1: Create CleanupService
**File**: `app/Services/E2E/CleanupService.php`

**Purpose**: Clean up expired test data and old artifacts

**Code**:
```php
<?php

namespace App\Services\E2E;

use App\Models\Campaign;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class CleanupService
{
    private int $deletedCampaigns = 0;
    private int $deletedContacts = 0;
    private int $deletedArtifacts = 0;

    public function cleanupTestData(): array
    {
        Log::info("[E2E Cleanup] Starting test data cleanup");

        DB::beginTransaction();

        try {
            // Delete expired campaigns
            $this->deletedCampaigns = $this->deleteExpiredCampaigns();

            // Delete expired contacts
            $this->deletedContacts = $this->deleteExpiredContacts();

            DB::commit();

            Log::info("[E2E Cleanup] Test data cleanup complete", [
                'campaigns' => $this->deletedCampaigns,
                'contacts' => $this->deletedContacts,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("[E2E Cleanup] Cleanup failed: " . $e->getMessage());
            throw $e;
        }

        return [
            'campaigns_deleted' => $this->deletedCampaigns,
            'contacts_deleted' => $this->deletedContacts,
            'artifacts_deleted' => $this->deletedArtifacts,
        ];
    }

    private function deleteExpiredCampaigns(): int
    {
        // Find campaigns that are test data and expired
        $campaigns = Campaign::where('is_test_data', true)
            ->where('test_expires_at', '<', now())
            ->get();

        $count = 0;

        foreach ($campaigns as $campaign) {
            try {
                // Delete associated SMS records
                $campaign->messages()->delete();

                // Delete campaign statistics
                DB::table('campaign_statistics')
                    ->where('campaign_id', $campaign->id)
                    ->delete();

                // Delete the campaign
                $campaign->delete();

                $count++;
                Log::debug("[E2E Cleanup] Deleted campaign: {$campaign->id}");

            } catch (\Exception $e) {
                Log::warning("[E2E Cleanup] Failed to delete campaign {$campaign->id}: " . $e->getMessage());
            }
        }

        return $count;
    }

    private function deleteExpiredContacts(): int
    {
        return Contact::where('is_test_data', true)
            ->where('test_expires_at', '<', now())
            ->delete();
    }

    public function cleanupArtifacts(int $daysToKeep = 7): int
    {
        Log::info("[E2E Cleanup] Starting artifact cleanup (keeping last {$daysToKeep} days)");

        $testsPath = storage_path('app/tests');

        if (!File::isDirectory($testsPath)) {
            return 0;
        }

        $cutoffTime = now()->subDays($daysToKeep)->timestamp;
        $count = 0;

        $directories = File::directories($testsPath);

        foreach ($directories as $dir) {
            // Skip if directory name is not a UUID (e.g., temp files)
            $dirName = basename($dir);
            if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $dirName)) {
                continue;
            }

            // Check directory age
            $dirTime = File::lastModified($dir);

            if ($dirTime < $cutoffTime) {
                try {
                    File::deleteDirectory($dir);
                    $count++;
                    Log::debug("[E2E Cleanup] Deleted artifact directory: {$dirName}");
                } catch (\Exception $e) {
                    Log::warning("[E2E Cleanup] Failed to delete artifact directory {$dirName}: " . $e->getMessage());
                }
            }
        }

        Log::info("[E2E Cleanup] Artifact cleanup complete", ['deleted' => $count]);
        $this->deletedArtifacts = $count;

        return $count;
    }

    public function getCleanupStats(): array
    {
        return [
            'expired_campaigns' => Campaign::where('is_test_data', true)
                ->where('test_expires_at', '<', now())
                ->count(),
            'expired_contacts' => Contact::where('is_test_data', true)
                ->where('test_expires_at', '<', now())
                ->count(),
            'old_artifacts' => $this->countOldArtifacts(7),
        ];
    }

    private function countOldArtifacts(int $daysToKeep): int
    {
        $testsPath = storage_path('app/tests');

        if (!File::isDirectory($testsPath)) {
            return 0;
        }

        $cutoffTime = now()->subDays($daysToKeep)->timestamp;
        $count = 0;

        $directories = File::directories($testsPath);

        foreach ($directories as $dir) {
            $dirName = basename($dir);
            if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $dirName)) {
                if (File::lastModified($dir) < $cutoffTime) {
                    $count++;
                }
            }
        }

        return $count;
    }
}
```

---

### Task 5.2: Create Cleanup Artisan Command
**File**: `app/Console/Commands/CleanupE2EData.php`

**Code**:
```php
<?php

namespace App\Console\Commands;

use App\Services\E2E\CleanupService;
use Illuminate\Console\Command;

class CleanupE2EData extends Command
{
    protected $signature = 'test:e2e:cleanup
                            {--dry-run : Show what would be deleted without actually deleting}
                            {--artifacts-only : Only cleanup artifacts, not test data}';

    protected $description = 'Clean up expired E2E test data and old artifacts';

    public function handle()
    {
        $dryRun = $this->option('dry-run');
        $artifactsOnly = $this->option('artifacts-only');

        $this->info("E2E Test Data Cleanup");
        $this->newLine();

        $cleanup = new CleanupService();

        if ($dryRun) {
            $this->warn("DRY RUN MODE - No data will be deleted");
            $stats = $cleanup->getCleanupStats();

            $this->table(
                ['Type', 'Count'],
                [
                    ['Expired Campaigns', $stats['expired_campaigns']],
                    ['Expired Contacts', $stats['expired_contacts']],
                    ['Old Artifacts (7+ days)', $stats['old_artifacts']],
                ]
            );

            return 0;
        }

        try {
            if (!$artifactsOnly) {
                $this->info("Cleaning up test data...");
                $result = $cleanup->cleanupTestData();

                $this->line("  ✓ Deleted {$result['campaigns_deleted']} campaigns");
                $this->line("  ✓ Deleted {$result['contacts_deleted']} contacts");
            }

            $this->info("Cleaning up artifacts...");
            $artifactsDeleted = $cleanup->cleanupArtifacts(7);
            $this->line("  ✓ Deleted {$artifactsDeleted} artifact directories");

            $this->newLine();
            $this->info("Cleanup complete!");

            return 0;

        } catch (\Exception $e) {
            $this->error("Cleanup failed: " . $e->getMessage());
            return 1;
        }
    }
}
```

**Register Command**: Add to `app/Console/Kernel.php`

```php
protected $commands = [
    Commands\RunE2ETests::class,
    Commands\CleanupE2EData::class,
];
```

---

### Task 5.3: Schedule Tests in Cron
**File**: `app/Console/Kernel.php`

**Modify**: Add to `schedule()` method

**Code**:
```php
protected function schedule(Schedule $schedule)
{
    // Existing schedules...

    // E2E Tests - Daily at 2:00 AM UTC
    $schedule->command('test:e2e --scheduled')
        ->dailyAt('02:00')
        ->emailOutputOnFailure(config('services.e2e.alert_email', 'admin@example.com'))
        ->appendOutputTo(storage_path('logs/e2e-scheduled.log'));

    // E2E Cleanup - Hourly
    $schedule->command('test:e2e:cleanup')
        ->hourly()
        ->appendOutputTo(storage_path('logs/e2e-cleanup.log'));
}
```

**Alternative**: Add system cron entries

**File**: `/etc/crontab` or user crontab

```cron
# E2E Tests - Daily at 2:00 AM UTC
0 2 * * * cd /opt/nexus-sms/nexus-sms && php artisan test:e2e --scheduled >> storage/logs/e2e-scheduled.log 2>&1

# E2E Cleanup - Hourly
0 * * * * cd /opt/nexus-sms/nexus-sms && php artisan test:e2e:cleanup >> storage/logs/e2e-cleanup.log 2>&1
```

**Installation**:
```bash
# Add to crontab
crontab -e

# Or install via setup script
cat > /tmp/e2e-cron <<EOF
0 2 * * * cd /opt/nexus-sms/nexus-sms && php artisan test:e2e --scheduled >> storage/logs/e2e-scheduled.log 2>&1
0 * * * * cd /opt/nexus-sms/nexus-sms && php artisan test:e2e:cleanup >> storage/logs/e2e-cleanup.log 2>&1
EOF

crontab -l > /tmp/current-cron
cat /tmp/current-cron /tmp/e2e-cron | crontab -
```

---

### Task 5.4: Create Setup Script
**File**: `scripts/setup-e2e-tests.sh`

**Purpose**: One-command setup for E2E testing system

**Code**:
```bash
#!/bin/bash

set -e

echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "Nexus SMS - E2E Testing Setup"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo ""

# Check we're in the right directory
if [ ! -f "artisan" ]; then
    echo "Error: Must run from Laravel root directory"
    exit 1
fi

# 1. Create directories
echo "Creating directories..."
mkdir -p storage/tests
chmod -R 777 storage/tests
mkdir -p tests
echo "✓ Directories created"

# 2. Copy config template
echo "Creating config file..."
if [ ! -f "tests/e2e.config.json" ]; then
    if [ -f "tests/e2e.config.example.json" ]; then
        cp tests/e2e.config.example.json tests/e2e.config.json
        chmod 600 tests/e2e.config.json
        echo "✓ Config created from example"
        echo ""
        echo "⚠️  IMPORTANT: Edit tests/e2e.config.json with your settings:"
        echo "   - Test account credentials"
        echo "   - Test phone numbers"
        echo "   - Email recipients"
    else
        echo "✗ Config example not found. Please create manually."
    fi
else
    echo "✓ Config already exists"
fi

# 3. Run migrations
echo "Running migrations..."
php artisan migrate --force
echo "✓ Migrations complete"

# 4. Create test customer account
echo "Creating test customer account..."
php artisan tinker <<'EOF'
$user = App\Models\User::where('email', 'test@e2e-automation.local')->first();
if (!$user) {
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
    echo "Test customer created: ID {$user->id}\n";
} else {
    echo "Test customer already exists: ID {$user->id}\n";
}
EOF
echo "✓ Test customer ready"

# 5. Install cron jobs
echo "Installing cron jobs..."
# Check if cron entries already exist
if crontab -l 2>/dev/null | grep -q "test:e2e"; then
    echo "✓ Cron jobs already installed"
else
    WORK_DIR=$(pwd)
    (crontab -l 2>/dev/null; echo "0 2 * * * cd $WORK_DIR && php artisan test:e2e --scheduled >> storage/logs/e2e-scheduled.log 2>&1") | crontab -
    (crontab -l 2>/dev/null; echo "0 * * * * cd $WORK_DIR && php artisan test:e2e:cleanup >> storage/logs/e2e-cleanup.log 2>&1") | crontab -
    echo "✓ Cron jobs installed"
fi

# 6. Test configuration
echo ""
echo "Testing configuration..."
php artisan test:e2e --help > /dev/null 2>&1
if [ $? -eq 0 ]; then
    echo "✓ Artisan commands registered"
else
    echo "✗ Artisan commands not found"
    exit 1
fi

echo ""
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "Setup Complete!"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo ""
echo "Next steps:"
echo "1. Edit tests/e2e.config.json with your settings"
echo "2. Run: php artisan test:e2e --verbose"
echo ""
echo "Scheduled jobs:"
echo "- Daily tests: 2:00 AM UTC"
echo "- Hourly cleanup: Every hour"
echo ""
```

**Make executable**:
```bash
chmod +x scripts/setup-e2e-tests.sh
```

---

### Phase 5 Checkpoint ✅

**What we have now**:
- CleanupService for deleting expired test data and old artifacts
- Artisan command `php artisan test:e2e:cleanup` with dry-run support
- Cron scheduling (Laravel scheduler or system cron)
- Setup script for one-command installation

**Validation**:
```bash
# Test cleanup dry run
php artisan test:e2e:cleanup --dry-run

# Test manual cleanup
php artisan test:e2e:cleanup --artifacts-only

# Verify cron jobs
crontab -l | grep e2e

# Run setup script
bash scripts/setup-e2e-tests.sh
```

**Next**: Health check endpoint and final integration

---

## Phase 6: Health Check & Final Integration ⏱️ 4-6 hours

**Goal**: Build health check endpoint, integrate agent-browser, and complete end-to-end testing

### Task 6.1: Create Health Check API Endpoint
**File**: `app/Http/Controllers/Api/TestStatusController.php`

**Code**:
```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TestRun;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class TestStatusController extends Controller
{
    public function status(): JsonResponse
    {
        // Try cache first (5 minute TTL)
        $cachedStatus = Cache::get('e2e_test_last_run');

        if ($cachedStatus) {
            return $this->formatResponse($cachedStatus);
        }

        // Fallback to database
        $lastRun = TestRun::orderBy('started_at', 'desc')->first();

        if (!$lastRun) {
            return response()->json([
                'status' => 'unknown',
                'message' => 'No test runs found',
            ], 500);
        }

        $data = [
            'run_id' => $lastRun->run_id,
            'status' => $lastRun->status,
            'started_at' => $lastRun->started_at->toIso8601String(),
            'completed_at' => $lastRun->completed_at ? $lastRun->completed_at->toIso8601String() : null,
            'duration_seconds' => $lastRun->duration_seconds,
            'tests_passed' => $lastRun->tests_passed,
            'tests_failed' => $lastRun->tests_failed,
            'trigger_type' => $lastRun->trigger_type,
        ];

        // Cache for 5 minutes
        Cache::put('e2e_test_last_run', $data, now()->addMinutes(5));

        return $this->formatResponse($data);
    }

    private function formatResponse(array $data): JsonResponse
    {
        $statusCode = ($data['status'] === 'passed') ? 200 : 503;

        $response = [
            'status' => $data['status'] === 'passed' ? 'ok' : 'failing',
            'last_run' => $data,
        ];

        // Add next scheduled run time
        $response['next_scheduled_run'] = now()->addDay()->setTime(2, 0)->toIso8601String();

        return response()->json($response, $statusCode);
    }

    public function history(): JsonResponse
    {
        $runs = TestRun::orderBy('started_at', 'desc')
            ->limit(10)
            ->get()
            ->map(fn($run) => [
                'run_id' => $run->run_id,
                'status' => $run->status,
                'started_at' => $run->started_at->toIso8601String(),
                'duration_seconds' => $run->duration_seconds,
                'tests_passed' => $run->tests_passed,
                'tests_failed' => $run->tests_failed,
                'trigger_type' => $run->trigger_type,
            ]);

        return response()->json([
            'runs' => $runs,
            'total' => TestRun::count(),
        ]);
    }
}
```

---

### Task 6.2: Register API Routes
**File**: `routes/api.php`

**Add**:
```php
// E2E Test Status (public endpoint)
Route::get('/test-status', [App\Http\Controllers\Api\TestStatusController::class, 'status']);
Route::get('/test-history', [App\Http\Controllers\Api\TestStatusController::class, 'history']);
```

**Test**:
```bash
curl https://text.blueroots.io/api/test-status
curl https://text.blueroots.io/api/test-history
```

---

### Task 6.3: Integrate Agent-Browser Skill
**File**: Update `app/Services/E2E/BrowserController.php`

**Purpose**: Replace placeholders with actual agent-browser integration

**Research First**:
```bash
# Test agent-browser skill manually
cd /opt/nexus-sms/nexus-sms

# In Claude Code CLI, test:
# /agent-browser open https://text.blueroots.io
# /agent-browser snapshot
# /agent-browser capture screenshot.png
```

**Integration Approach**:

Option 1: Use agent-browser skill via Claude Code API (if available)

Option 2: Use Playwright PHP library directly:
```bash
composer require phpstan/phpstan
composer require symfony/process
composer require php-webdriver/webdriver
```

Option 3: Shell out to agent-browser CLI:
```php
use Symfony\Component\Process\Process;

public function navigate(string $url): void
{
    $process = new Process([
        'claude',
        'code',
        'agent-browser',
        'open',
        $url
    ]);

    $process->run();

    if (!$process->isSuccessful()) {
        throw new \RuntimeException("Navigation failed: " . $process->getErrorOutput());
    }
}
```

**Decision**: For MVP, recommend using **Playwright PHP** directly:

```bash
# Install Playwright for PHP
composer require nesk/puphpeteer
composer require nesk/rialto

# Or use Dusk (Laravel's official browser automation)
composer require --dev laravel/dusk
php artisan dusk:install
```

**Updated BrowserController** (using Laravel Dusk):

```php
<?php

namespace App\Services\E2E;

use Laravel\Dusk\Browser;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;

class BrowserController
{
    private string $runId;
    private ?Browser $browser = null;
    private array $consoleLogs = [];
    private array $networkLogs = [];
    private int $screenshotCounter = 0;

    public function __construct(string $runId)
    {
        $this->runId = $runId;
        $this->initialize();
    }

    private function initialize(): void
    {
        $options = (new ChromeOptions)->addArguments([
            '--headless',
            '--disable-gpu',
            '--no-sandbox',
            '--disable-dev-shm-usage',
        ]);

        $capabilities = DesiredCapabilities::chrome();
        $capabilities->setCapability(ChromeOptions::CAPABILITY, $options);

        $driver = RemoteWebDriver::create(
            'http://localhost:9515',
            $capabilities
        );

        $this->browser = new Browser($driver);
    }

    public function navigate(string $url): void
    {
        Log::info("[E2E Browser] Navigating to: {$url}");
        $this->browser->visit($url);
    }

    public function click(string $selector): void
    {
        Log::info("[E2E Browser] Clicking: {$selector}");
        $this->browser->click($selector);
    }

    public function fill(string $selector, string $value): void
    {
        Log::info("[E2E Browser] Filling {$selector}");
        $this->browser->type($selector, $value);
    }

    public function waitForSelector(string $selector, int $timeout = 30): bool
    {
        Log::info("[E2E Browser] Waiting for: {$selector}");
        try {
            $this->browser->waitFor($selector, $timeout);
            return true;
        } catch (\Exception $e) {
            Log::error("[E2E Browser] Timeout waiting for: {$selector}");
            return false;
        }
    }

    public function screenshot(string $filename): string
    {
        $this->screenshotCounter++;
        $path = "tests/{$this->runId}/{$filename}";
        $fullPath = storage_path("app/{$path}");

        // Ensure directory exists
        $dir = dirname($fullPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        Log::info("[E2E Browser] Capturing screenshot: {$path}");

        $this->browser->screenshot($filename);

        // Move to test run directory
        // Note: Dusk saves to tests/Browser/screenshots by default
        // Need to move to our directory

        return $fullPath;
    }

    public function getText(string $selector): string
    {
        Log::info("[E2E Browser] Getting text from: {$selector}");
        return $this->browser->text($selector);
    }

    public function getConsoleLogs(): array
    {
        // Get browser console logs
        try {
            $logs = $this->browser->driver->manage()->getLog('browser');
            $this->consoleLogs = array_map(fn($log) => $log['message'], $logs);
        } catch (\Exception $e) {
            Log::warning("[E2E Browser] Could not get console logs: " . $e->getMessage());
        }

        return $this->consoleLogs;
    }

    public function getNetworkLogs(): array
    {
        // Network logs require ChromeDriver logging capabilities
        // For MVP, return empty array
        // TODO: Implement HAR capture using BrowserMob Proxy or similar
        return $this->networkLogs;
    }

    public function close(): void
    {
        Log::info("[E2E Browser] Closing browser");
        if ($this->browser) {
            $this->browser->quit();
        }
    }
}
```

**Note**: This requires ChromeDriver running. Add to Docker or system:

```bash
# Install ChromeDriver
wget https://chromedriver.storage.googleapis.com/LATEST_RELEASE
VERSION=$(cat LATEST_RELEASE)
wget https://chromedriver.storage.googleapis.com/$VERSION/chromedriver_linux64.zip
unzip chromedriver_linux64.zip
sudo mv chromedriver /usr/local/bin/
sudo chmod +x /usr/local/bin/chromedriver

# Run ChromeDriver
chromedriver --port=9515 &
```

**Or add to Docker Compose**:

```yaml
services:
  chromedriver:
    image: selenium/standalone-chrome:latest
    ports:
      - "4444:4444"
      - "9515:9515"
    shm_size: 2gb
    networks:
      - nexus-sms-prod-network
```

---

### Task 6.4: Create Admin Dashboard Page (Optional - P1)
**File**: `app/Http/Controllers/Admin/TestRunController.php`

**Code**:
```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TestRun;
use Illuminate\Http\Request;

class TestRunController extends Controller
{
    public function index()
    {
        $runs = TestRun::orderBy('started_at', 'desc')
            ->paginate(50);

        return view('admin.test-runs.index', compact('runs'));
    }

    public function show($id)
    {
        $run = TestRun::with('details')->findOrFail($id);
        return view('admin.test-runs.show', compact('run'));
    }

    public function trigger(Request $request)
    {
        // Trigger manual test run
        \Artisan::call('test:e2e', [
            '--verbose' => true,
        ]);

        return redirect()->route('admin.test-runs.index')
            ->with('success', 'E2E tests triggered');
    }
}
```

**Routes**: `routes/web.php`

```php
Route::prefix('admin')->middleware(['auth', 'admin'])->group(function() {
    Route::get('/test-runs', [App\Http\Controllers\Admin\TestRunController::class, 'index'])
        ->name('admin.test-runs.index');
    Route::get('/test-runs/{id}', [App\Http\Controllers\Admin\TestRunController::class, 'show'])
        ->name('admin.test-runs.show');
    Route::post('/test-runs/trigger', [App\Http\Controllers\Admin\TestRunController::class, 'trigger'])
        ->name('admin.test-runs.trigger');
});
```

**View**: `resources/views/admin/test-runs/index.blade.php` (basic implementation)

```blade
@extends('layouts.admin')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-12">
            <h1>E2E Test Runs</h1>

            <div class="mb-3">
                <form action="{{ route('admin.test-runs.trigger') }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-primary">Run Tests Now</button>
                </form>
            </div>

            <table class="table">
                <thead>
                    <tr>
                        <th>Run ID</th>
                        <th>Status</th>
                        <th>Trigger</th>
                        <th>Started</th>
                        <th>Duration</th>
                        <th>Passed/Failed</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($runs as $run)
                    <tr class="{{ $run->status === 'failed' ? 'table-danger' : '' }}">
                        <td>{{ substr($run->run_id, 0, 8) }}...</td>
                        <td>
                            @if($run->status === 'passed')
                                <span class="badge bg-success">Passed</span>
                            @elseif($run->status === 'failed')
                                <span class="badge bg-danger">Failed</span>
                            @else
                                <span class="badge bg-secondary">{{ $run->status }}</span>
                            @endif
                        </td>
                        <td>{{ $run->trigger_type }}</td>
                        <td>{{ $run->started_at->format('Y-m-d H:i') }}</td>
                        <td>{{ $run->duration_seconds }}s</td>
                        <td>{{ $run->tests_passed }} / {{ $run->tests_failed }}</td>
                        <td>
                            <a href="{{ route('admin.test-runs.show', $run->id) }}" class="btn btn-sm btn-info">View</a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>

            {{ $runs->links() }}
        </div>
    </div>
</div>
@endsection
```

---

### Task 6.5: End-to-End Testing
**Validation Checklist**:

```bash
# 1. Verify environment setup
php artisan test:e2e:setup-check  # Create this helper command

# 2. Test config loading
php artisan tinker
>>> App\Services\E2E\ConfigLoader::load()

# 3. Test database connectivity
mysql -u root -p nexus_sms -e "SELECT COUNT(*) FROM test_runs;"

# 4. Test ChromeDriver
curl http://localhost:9515/status

# 5. Run single test
php artisan test:e2e --only=auth --verbose

# 6. Run full suite
php artisan test:e2e --verbose

# 7. Test cleanup
php artisan test:e2e:cleanup --dry-run

# 8. Test health check endpoint
curl https://text.blueroots.io/api/test-status | jq

# 9. Verify cron jobs
crontab -l | grep e2e

# 10. Check logs
tail -f storage/logs/laravel.log
tail -f storage/logs/e2e-tests.log
```

**Create Setup Check Command**:
**File**: `app/Console/Commands/E2ESetupCheck.php`

```php
<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\E2E\ConfigLoader;
use Illuminate\Support\Facades\DB;

class E2ESetupCheck extends Command
{
    protected $signature = 'test:e2e:setup-check';
    protected $description = 'Verify E2E testing environment is configured correctly';

    public function handle()
    {
        $this->info("E2E Testing Setup Check");
        $this->newLine();

        $checks = [
            'Config File' => $this->checkConfig(),
            'Test Account' => $this->checkTestAccount(),
            'Database Tables' => $this->checkDatabaseTables(),
            'Storage Directory' => $this->checkStorage(),
            'ChromeDriver' => $this->checkChromeDriver(),
            'Cron Jobs' => $this->checkCronJobs(),
        ];

        $this->table(
            ['Check', 'Status'],
            collect($checks)->map(fn($status, $check) => [
                $check,
                $status ? '✓ Pass' : '✗ Fail'
            ])->toArray()
        );

        $allPassed = collect($checks)->every(fn($status) => $status);

        $this->newLine();
        if ($allPassed) {
            $this->info("✓ All checks passed! Ready to run tests.");
            return 0;
        } else {
            $this->error("✗ Some checks failed. Please fix before running tests.");
            return 1;
        }
    }

    private function checkConfig(): bool
    {
        try {
            ConfigLoader::load();
            return true;
        } catch (\Exception $e) {
            $this->error("  Error: " . $e->getMessage());
            return false;
        }
    }

    private function checkTestAccount(): bool
    {
        try {
            $config = ConfigLoader::load();
            $email = $config['test_account']['email'];
            $user = \App\Models\User::where('email', $email)->first();
            return $user !== null;
        } catch (\Exception $e) {
            return false;
        }
    }

    private function checkDatabaseTables(): bool
    {
        try {
            return DB::table('test_runs')->exists() || true;
        } catch (\Exception $e) {
            return false;
        }
    }

    private function checkStorage(): bool
    {
        $path = storage_path('app/tests');
        return is_dir($path) && is_writable($path);
    }

    private function checkChromeDriver(): bool
    {
        try {
            $response = @file_get_contents('http://localhost:9515/status');
            return $response !== false;
        } catch (\Exception $e) {
            return false;
        }
    }

    private function checkCronJobs(): bool
    {
        try {
            $crontab = shell_exec('crontab -l 2>/dev/null');
            return str_contains($crontab, 'test:e2e');
        } catch (\Exception $e) {
            return false;
        }
    }
}
```

---

### Phase 6 Checkpoint ✅

**What we have now**:
- Health check API endpoint (`/api/test-status`, `/api/test-history`)
- Browser automation integrated (Laravel Dusk or agent-browser)
- Admin dashboard for viewing test runs (optional)
- Setup check command to verify configuration
- End-to-end validation checklist

**Final Validation**:
```bash
# Complete setup check
php artisan test:e2e:setup-check

# Run full test suite
php artisan test:e2e --verbose

# Verify results saved
mysql -u root -p nexus_sms -e "SELECT * FROM test_runs ORDER BY id DESC LIMIT 1;"

# Check health endpoint
curl https://text.blueroots.io/api/test-status

# Verify email sent (if tests failed)
# Check email inbox for failure notification
```

---

## Final Checklist - Deployment Ready ✅

### Code Complete
- [ ] All Phase 0 migrations run
- [ ] All Phase 1 services created
- [ ] All Phase 2 test cases implemented
- [ ] All Phase 3 supporting services built
- [ ] All Phase 4 orchestration complete
- [ ] All Phase 5 cleanup/scheduling configured
- [ ] All Phase 6 integration finished

### Configuration
- [ ] Config file created from example
- [ ] Test account credentials set
- [ ] Test phone numbers configured
- [ ] Email recipients configured
- [ ] ChromeDriver running (or Dusk installed)

### Database
- [ ] Migrations executed
- [ ] Test customer account created
- [ ] Test data columns added to existing tables

### Cron Jobs
- [ ] Daily test schedule (2 AM)
- [ ] Hourly cleanup schedule
- [ ] Logs rotating properly

### Testing
- [ ] Setup check passes
- [ ] Single test runs successfully
- [ ] Full suite runs successfully
- [ ] Cleanup works (dry run + actual)
- [ ] Health endpoint returns data
- [ ] Email alerts work

### Documentation
- [ ] Config example documented
- [ ] Setup script tested
- [ ] Admin dashboard accessible
- [ ] README updated

---

## Rollback Plan

If something goes wrong during implementation:

### Rollback Phase 6
```bash
# Remove API routes
# Uninstall ChromeDriver or Dusk
composer remove laravel/dusk --dev
```

### Rollback Phase 5
```bash
# Remove cron jobs
crontab -l | grep -v "test:e2e" | crontab -
```

### Rollback Phase 4
```bash
# Remove Artisan commands
rm app/Console/Commands/RunE2ETests.php
rm app/Console/Commands/CleanupE2EData.php
```

### Rollback Phases 1-3
```bash
# Remove services
rm -rf app/Services/E2E/
```

### Rollback Phase 0
```bash
# Rollback migrations
php artisan migrate:rollback --step=2

# Delete test account
mysql -u root -p nexus_sms -e "DELETE FROM users WHERE is_test_data = TRUE;"

# Remove config
rm tests/e2e.config.json
```

---

## Performance Optimization (Post-MVP)

After basic implementation works:

1. **Parallel Execution**: Implement true parallel test running using Laravel queues
2. **Browser Pool**: Reuse browser instances instead of creating new ones
3. **Selective Testing**: Only run tests affected by code changes
4. **Video Recording**: Add full session recording for failures
5. **Visual Regression**: Add screenshot comparison for UI tests
6. **Performance Metrics**: Track page load times, API response times

---

## Maintenance & Monitoring

### Weekly Tasks
- Review test failure trends
- Update test phone numbers if needed
- Check artifact storage usage

### Monthly Tasks
- Review and update test cases for new features
- Audit cleanup effectiveness
- Check email delivery rates

### Quarterly Tasks
- Update dependencies (Dusk, ChromeDriver)
- Performance audit of test suite
- Add new test scenarios for new features

---

**End of Implementation Plan Part 2**

**Total Estimated Time**: 20-30 hours across all 6 phases
**Ready for Production**: After all checkpoints pass
**Next Step**: Begin Phase 0 with `bash scripts/setup-e2e-tests.sh`
