# Nexus SMS E2E Testing Framework Specification

## Executive Summary
An automated end-to-end testing system for the Nexus SMS platform that validates critical user journeys through real browser automation, actual SMS delivery via Infobip, and comprehensive verification. Tests run on the production server using agent-browser skill with full integration into existing monitoring infrastructure.

## Problem Statement
The Nexus SMS platform currently has **zero automated testing**. Every code change, feature addition, or bug fix requires manual verification by clicking through the site. This creates:

- **High risk of production defects** - No safety net catches regressions before deployment
- **Slow development cycles** - Manual testing bottlenecks every release
- **Inconsistent coverage** - Different testers check different things
- **After-hours incidents** - Issues discovered by users, not tests
- **Technical debt** - Fear of refactoring due to lack of test coverage

This system eliminates manual verification, provides continuous quality assurance, and enables confident rapid iteration.

## Success Criteria

### Primary Metrics
1. **Test Execution Time**: Full suite completes in 5-15 minutes
2. **Test Reliability**: < 5% false positive rate (flaky tests)
3. **Detection Speed**: Regressions caught within 24 hours (daily scheduled run + post-deploy runs)
4. **Coverage**: 4 critical user journeys fully automated

### Secondary Metrics
1. **Mean Time to Detection (MTTD)**: Average time from code push to test failure alert < 30 minutes
2. **Alert Actionability**: 100% of failure emails include screenshots + logs + reproduction steps
3. **Cleanup Success Rate**: Test data auto-deleted within 24 hours (>99% success)
4. **SMS Delivery Verification**: 100% of test campaigns verify actual Infobip delivery

### Acceptance Criteria
- [ ] Tests can be triggered via `php artisan test:e2e` (manual)
- [ ] Tests run automatically after git push (CI integration)
- [ ] Tests run on daily cron schedule
- [ ] All 4 critical journeys pass on production (text.blueroots.io)
- [ ] Test failures send email alerts with full trace (screenshots + console logs + network calls)
- [ ] Test results stored in database with history
- [ ] Health check endpoint `/api/test-status` returns last test run status
- [ ] Test data (campaigns, contacts) auto-deletes after 24 hours

## User Personas

### Primary User: Platform Administrator (Jefferson)
- **Role**: Owner/Admin of Nexus SMS platform
- **Technical Level**: High - understands Laravel, Docker, queue systems
- **Goals**:
  - Deploy changes confidently without manual testing
  - Get immediate alerts when production breaks
  - Debug failures with detailed evidence (screenshots, logs)
  - Ensure SMS delivery works end-to-end after every change
- **Pain Points**:
  - Currently no automated testing at all
  - Manual testing is time-consuming and error-prone
  - Production issues discovered by customers, not internal systems

### Secondary User: Future Developers
- **Role**: Developers working on Nexus SMS
- **Technical Level**: Medium to High
- **Goals**:
  - Run tests locally before pushing code
  - Understand what broke when tests fail
  - Add new test cases as features evolve
- **Pain Points**:
  - No existing test infrastructure to learn from
  - Need clear test output to debug issues

## User Journey

### Journey 1: Scheduled Daily Test Run

**Trigger**: Daily cron job at 2:00 AM UTC

1. **Test Initiation**
   - Cron triggers `php artisan test:e2e --scheduled`
   - System loads configuration from `tests/e2e.config.json`
   - Creates test run record in database (status: running)
   - Initializes agent-browser (headless Playwright)

2. **Test Suite Execution** (Sequential order)
   - **Test 1: Login/Auth Flow** (2-3 min)
     - Navigate to `https://text.blueroots.io/login`
     - Login with test customer credentials
     - Verify dashboard loads with customer data
     - Test logout functionality
     - Verify session handling
     - **Pass criteria**: All auth operations succeed, dashboard shows correct data

   - **Test 2: Campaign Creation** (3-5 min)
     - Login as test customer
     - Navigate to campaign creation form
     - Upload contact list (2-5 test phone numbers from config)
     - Fill campaign details (name, message content)
     - Schedule immediate send
     - Verify campaign created in database
     - **Pass criteria**: Campaign record exists, status = 'pending'

   - **Test 3: Message Sending & Queue Processing** (4-6 min)
     - Monitor Redis queue for campaign job
     - Smart poll: Check every 10 seconds, max 5 minutes
     - Verify queue job processes successfully
     - Verify SMS jobs dispatched to Infobip
     - **Pass criteria**: Queue job completes, SMS jobs created

   - **Test 4: SMS Delivery & DLR Verification** (2-3 min)
     - Wait up to 2 minutes for Infobip delivery reports
     - Query Infobip API for message status
     - Verify database records updated (status: delivered/sent)
     - Check message content matches sent text
     - **Pass criteria**: DLR received, DB status correct, content matches

   - **Test 5: Dashboard Statistics** (1-2 min)
     - Navigate to dashboard
     - Verify campaign statistics display correctly
     - Check message counts (sent, delivered, failed)
     - **Pass criteria**: Stats match database records

3. **Result Processing**
   - Update test run record in database (status: passed/failed)
   - Save artifacts to `storage/tests/{run-id}/`
     - Screenshots for each test step
     - Console logs from browser
     - Network call logs (HAR files)
     - Test summary JSON
   - Generate failure report if any tests failed

4. **Alerting**
   - **If all tests passed**:
     - Log success to `storage/logs/e2e-tests.log`
     - Update `/api/test-status` endpoint (200 OK)

   - **If any tests failed**:
     - Send email to configured recipients with:
       - Test run summary (passed: X, failed: Y)
       - Failure details for each failed test
       - Embedded screenshots at failure point
       - Links to full logs in storage
       - Direct link to test run in database
     - Log failure to `storage/logs/e2e-tests.log` (ERROR level)
     - Log to Laravel main log (ERROR level with context)
     - Update `/api/test-status` endpoint (503 Service Unavailable)

5. **Cleanup Scheduling**
   - Mark test data for deletion (24-hour TTL)
   - Cleanup job runs separately (see Journey 3)

### Journey 2: Manual Test Run

**Trigger**: Developer runs `php artisan test:e2e`

1. **Interactive Mode**
   - Command runs in foreground (not queued)
   - Real-time console output with progress indicators
   - Screenshots displayed on failure (if terminal supports)
   - Summary printed at completion

2. **Execution**
   - Same test suite as scheduled run
   - Can override config with CLI flags:
     ```bash
     php artisan test:e2e --parallel=true --verbose
     php artisan test:e2e --only=auth
     php artisan test:e2e --email=dev@example.com
     ```

3. **Output**
   - Console displays:
     ```
     ✓ Test 1: Login/Auth Flow (2.3s)
     ✓ Test 2: Campaign Creation (4.1s)
     ✓ Test 3: Message Sending & Queue Processing (5.7s)
     ✗ Test 4: SMS Delivery & DLR Verification (2.1s)
       └─ Failed: DLR not received within 2 minutes
          Screenshot: storage/tests/run-123/test-4-failure.png
          Logs: storage/tests/run-123/test-4.log
     ✓ Test 5: Dashboard Statistics (1.8s)

     Results: 4 passed, 1 failed (16.0s total)
     Full report: storage/tests/run-123/report.json
     ```

4. **Exit Code**
   - Exit 0 if all tests passed
   - Exit 1 if any tests failed
   - Enables CI integration (fail build on test failure)

### Journey 3: Automatic Data Cleanup

**Trigger**: Hourly cron job checking for expired test data

1. **Cleanup Process**
   - Query database for test campaigns older than 24 hours
   - For each expired test campaign:
     - Delete campaign record
     - Delete associated SMS records
     - Delete contact list entries
     - Delete campaign statistics
     - Remove from Redis queues (if still pending)
   - Delete test artifacts older than 7 days from `storage/tests/`

2. **Logging**
   - Log cleanup summary: "Deleted X campaigns, Y contacts, Z artifacts"
   - Errors logged if deletion fails (foreign key constraints, etc.)

### Journey 4: Post-Deployment Test Run

**Trigger**: Git post-receive hook or CI/CD pipeline after successful deployment

1. **Smoke Test Mode**
   - Run critical tests only (Login + Campaign Creation)
   - Faster execution (~5 minutes)
   - Fail fast - stop on first failure

2. **Alert on Failure**
   - Email subject: "🚨 POST-DEPLOY TEST FAILURE"
   - Email includes:
     - Commit hash that triggered deployment
     - Failed test details
     - Recommendation: "Consider rolling back to previous version"

3. **Success**
   - No email sent (reduce noise)
   - Log success only

## Functional Requirements

### Must Have (P0)

#### FR1: Browser Automation Engine
- **Requirement**: Use agent-browser skill (Playwright-based) for headless browser control
- **Acceptance Criteria**:
  - Can navigate to URLs
  - Can fill forms and click buttons
  - Can capture screenshots
  - Can access console logs and network requests
  - Supports text.blueroots.io SSL certificate
- **Implementation**: Integration via Claude Code skill system

#### FR2: Test Configuration Management
- **Requirement**: Separate configuration file at `tests/e2e.config.json`
- **Schema**:
  ```json
  {
    "base_url": "https://text.blueroots.io",
    "test_account": {
      "email": "test@example.com",
      "password": "SecureTestPassword123!"
    },
    "test_phones": [
      "+1234567890",
      "+1234567891",
      "+1234567892"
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
  ```
- **Acceptance Criteria**:
  - Config loaded on test startup
  - Invalid config causes test abort with clear error message
  - Config supports environment variable interpolation: `${TEST_PHONE_1}`

#### FR3: Laravel Artisan Command
- **Requirement**: `php artisan test:e2e` command for manual test execution
- **Signature**: `test:e2e {--only=} {--parallel} {--verbose} {--email=} {--scheduled}`
- **Acceptance Criteria**:
  - Runs without arguments (full suite)
  - `--only=auth` runs single test
  - `--parallel` enables concurrent test execution
  - `--verbose` shows detailed progress
  - `--email=` overrides config email recipients
  - `--scheduled` marks run as automated (different logging)
  - Exit code 0 on success, 1 on failure

#### FR4: Test Data Management
- **Requirement**: Dedicated test customer account with realistic permissions
- **Details**:
  - Customer account: "E2E Test Customer"
  - Email: From config file
  - SMS credits: Unlimited (or very high limit)
  - Account ID stored in config for easy identification
- **Acceptance Criteria**:
  - Account created during initial setup
  - Account persists across test runs
  - Test campaigns created under this account
  - Account excluded from production reports/analytics

#### FR5: Smart Async Polling
- **Requirement**: Intelligent waiting for queue processing and DLR receipt
- **Algorithm**:
  ```
  max_wait = config.timeout
  interval = config.polling_interval
  elapsed = 0

  while elapsed < max_wait:
    status = check_status()
    if status == 'complete':
      return success
    sleep(interval)
    elapsed += interval

  return timeout_error
  ```
- **Acceptance Criteria**:
  - Polls Redis queue for job status
  - Polls database for campaign status
  - Polls Infobip API for DLR
  - Configurable timeout and interval
  - Clear timeout error message with context

#### FR6: Comprehensive Failure Reporting
- **Requirement**: Full diagnostic trace on test failure
- **Capture on Failure**:
  - Screenshot of current browser state
  - Browser console logs (errors, warnings, info)
  - Network requests/responses (HAR format)
  - Database query log (Laravel query debugging)
  - Redis queue state snapshot
  - Test step history (breadcrumb trail)
- **Acceptance Criteria**:
  - All artifacts saved to `storage/tests/{run-id}/`
  - Artifacts referenced in email alert
  - Artifacts accessible via filesystem
  - Artifacts cleaned up after 7 days

#### FR7: Email Alerting
- **Requirement**: Send email on test failure using Laravel Mail
- **Email Content**:
  - **Subject**: "E2E Test Failure - {run-id} - {timestamp}"
  - **Body**:
    - Summary table (test name, status, duration)
    - Failure details section for each failed test
    - Embedded screenshot (inline image)
    - Link to full artifacts
    - System context (commit hash if available, server IP, Laravel version)
- **Acceptance Criteria**:
  - Uses Laravel Mail queue for sending
  - Supports multiple recipients (from config)
  - Fails gracefully if email can't send (log error, don't block tests)
  - Email sent within 1 minute of test completion

#### FR8: Database Test Run History
- **Requirement**: Store all test runs in database for historical tracking
- **Table Schema**:
  ```sql
  CREATE TABLE test_runs (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    run_id VARCHAR(36) UNIQUE NOT NULL,
    trigger_type ENUM('manual', 'scheduled', 'post-deploy') NOT NULL,
    started_at TIMESTAMP NOT NULL,
    completed_at TIMESTAMP NULL,
    duration_seconds INT NULL,
    status ENUM('running', 'passed', 'failed', 'error') NOT NULL,
    tests_passed INT DEFAULT 0,
    tests_failed INT DEFAULT 0,
    artifacts_path VARCHAR(255) NULL,
    email_sent BOOLEAN DEFAULT FALSE,
    commit_hash VARCHAR(40) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_started_at (started_at)
  );

  CREATE TABLE test_run_details (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    test_run_id BIGINT NOT NULL,
    test_name VARCHAR(255) NOT NULL,
    status ENUM('passed', 'failed', 'skipped') NOT NULL,
    duration_seconds DECIMAL(6,2) NOT NULL,
    error_message TEXT NULL,
    screenshot_path VARCHAR(255) NULL,
    log_path VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (test_run_id) REFERENCES test_runs(id) ON DELETE CASCADE,
    INDEX idx_test_name (test_name)
  );
  ```
- **Acceptance Criteria**:
  - Record created at test start (status: running)
  - Updated at test completion (status: passed/failed)
  - Individual test results stored in details table
  - Test history queryable via API or admin panel
  - Old test runs retained indefinitely (or configurable retention)

#### FR9: Health Check Endpoint
- **Requirement**: API endpoint `/api/test-status` returning last test run status
- **Response Format**:
  ```json
  {
    "status": "ok",
    "last_run": {
      "run_id": "abc-123",
      "started_at": "2026-01-14T02:00:00Z",
      "completed_at": "2026-01-14T02:13:45Z",
      "duration_seconds": 825,
      "tests_passed": 5,
      "tests_failed": 0,
      "trigger_type": "scheduled"
    },
    "next_scheduled_run": "2026-01-15T02:00:00Z"
  }
  ```
- **Status Codes**:
  - 200 OK - Last test run passed
  - 503 Service Unavailable - Last test run failed
  - 500 Internal Server Error - No test runs found or error
- **Acceptance Criteria**:
  - No authentication required (public endpoint)
  - Cached for 5 minutes (reduce DB load)
  - Used by external monitoring (uptime checkers, dashboards)

#### FR10: Scheduled Test Execution
- **Requirement**: Daily cron job running full test suite
- **Cron Configuration**:
  ```cron
  0 2 * * * cd /opt/nexus-sms/nexus-sms && php artisan test:e2e --scheduled >> /dev/null 2>&1
  ```
- **Acceptance Criteria**:
  - Runs at 2:00 AM UTC daily
  - Marked as "scheduled" trigger type in database
  - Output logged to `storage/logs/e2e-tests.log`
  - Cron job added during setup script
  - Cron job survives server restarts

### Should Have (P1)

#### FR11: Parallel Test Execution
- **Requirement**: Run independent tests concurrently to reduce total time
- **Implementation**:
  - Auth test runs first (sequential, prerequisite for others)
  - Campaign tests run in parallel (3 concurrent browser instances)
  - Configurable via `execution.parallel` in config
- **Acceptance Criteria**:
  - Total suite time reduced to 6-10 minutes (from 15)
  - No race conditions or data conflicts
  - Resource limits respected (max 5 concurrent browsers)

#### FR12: Test-Specific Error Scenarios
- **Requirement**: Negative test cases for common error conditions
- **Scenarios**:
  - Invalid login credentials
  - Empty campaign form submission
  - Campaign with zero contacts
  - Special characters in SMS content
  - Rate limit handling (if applicable)
- **Acceptance Criteria**:
  - Error tests verify proper error messages displayed
  - System remains stable after error conditions
  - Database rollbacks work correctly

#### FR13: Retry Logic for Flaky Tests
- **Requirement**: Auto-retry failed tests once before marking as failure
- **Implementation**:
  - Retry only network-related failures (timeouts, connection errors)
  - Don't retry assertion failures (those are real bugs)
  - Log retry attempts separately
- **Acceptance Criteria**:
  - Flaky test success rate improves
  - False positive rate < 5%
  - Retry logged in test run details

#### FR14: Test Fixtures & Data Seeding
- **Requirement**: Pre-seed test account with necessary data
- **Fixtures**:
  - Contact groups with test phone numbers
  - SMS templates for campaign creation
  - API credentials (Infobip test keys if available)
- **Acceptance Criteria**:
  - Seeder command: `php artisan test:e2e:seed`
  - Idempotent (can run multiple times safely)
  - Fixtures reset before each test run

#### FR15: Video Recording (Optional)
- **Requirement**: Record full video of test run for deep debugging
- **Configuration**: `execution.record_video: true` in config
- **Acceptance Criteria**:
  - Video saved as MP4 in `storage/tests/{run-id}/video.mp4`
  - Only recorded if config enabled (disk space consideration)
  - Video included in failure email as attachment or link

### Nice to Have (P2)

#### FR16: Web Dashboard for Test History
- **Requirement**: Admin panel page showing test run history
- **URL**: `https://text.blueroots.io/admin/test-runs`
- **Features**:
  - Table of all test runs (sortable, filterable)
  - Click to view details (individual test results)
  - View screenshots inline
  - Download artifacts
  - Trigger manual test run via button
- **Acceptance Criteria**:
  - Only accessible to admin users
  - Paginated results (50 per page)
  - Real-time status updates (via polling or WebSockets)

#### FR17: Slack/Discord Integration
- **Requirement**: Send failure alerts to Slack/Discord channels
- **Configuration**: Add webhook URL to config
- **Message Format**:
  - Rich message with color coding (green = pass, red = fail)
  - Link to test run details
  - @mention on failure
- **Acceptance Criteria**:
  - Optional (doesn't block email alerts)
  - Configurable channel per trigger type (scheduled vs post-deploy)

#### FR18: Test Coverage Metrics
- **Requirement**: Track which code paths are exercised by tests
- **Metrics**:
  - Controller methods hit by tests
  - Database tables/models accessed
  - API endpoints called
- **Acceptance Criteria**:
  - Coverage report generated after each run
  - Stored in database or JSON file
  - Trend tracking over time

#### FR19: Infobip Sandbox Mode
- **Requirement**: Toggle to use Infobip sandbox instead of real SMS delivery
- **Benefits**:
  - Faster tests (no real SMS wait time)
  - No SMS costs
  - Deterministic results
- **Acceptance Criteria**:
  - Config option: `infobip.use_sandbox: true`
  - Sandbox endpoint used when enabled
  - DLR simulation for sandbox mode

#### FR20: GitLab/GitHub CI Integration
- **Requirement**: Run tests in CI pipeline before merge
- **Configuration**:
  ```yaml
  # .gitlab-ci.yml
  test:e2e:
    stage: test
    script:
      - php artisan test:e2e
    only:
      - merge_requests
  ```
- **Acceptance Criteria**:
  - Tests run on every MR/PR
  - Pipeline fails if tests fail
  - Results visible in GitLab/GitHub UI

## Technical Architecture

### System Components

```
┌─────────────────────────────────────────────────────────────┐
│                   Nexus SMS Platform                         │
│  (Laravel App - Docker Container - text.blueroots.io)       │
└────────────────┬────────────────────────────────────────────┘
                 │
    ┌────────────┴────────────┐
    │                         │
┌───▼────────────┐   ┌────────▼─────────┐
│  Artisan CMD   │   │   Cron Jobs      │
│  test:e2e      │   │  (Daily/Hourly)  │
└───┬────────────┘   └────────┬─────────┘
    │                         │
    └──────────┬──────────────┘
               │
    ┌──────────▼──────────────┐
    │   E2E Test Orchestrator │
    │  (TestRunner Service)   │
    └──────────┬──────────────┘
               │
     ┌─────────┼─────────┐
     │         │         │
┌────▼───┐ ┌──▼───┐ ┌──▼────┐
│Browser │ │Queue │ │Infobip│
│Tests   │ │Tests │ │Verif. │
└────┬───┘ └──┬───┘ └──┬────┘
     │        │        │
     └────────┼────────┘
              │
    ┌─────────▼─────────┐
    │  Result Processor │
    │  - Database       │
    │  - Email          │
    │  - Logs           │
    └───────────────────┘
```

### Core Services

#### 1. TestRunner Service
**File**: `app/Services/E2E/TestRunner.php`

**Responsibilities**:
- Orchestrate test execution
- Load configuration
- Initialize browser instances
- Execute tests in order (sequential or parallel)
- Collect results
- Handle errors and timeouts
- Trigger result processing

**Key Methods**:
```php
public function run(array $options = []): TestRunResult;
public function runTest(string $testName): TestResult;
public function cleanup(): void;
```

#### 2. BrowserController
**File**: `app/Services/E2E/BrowserController.php`

**Responsibilities**:
- Initialize agent-browser skill
- Navigate to URLs
- Interact with page elements (click, fill, type)
- Capture screenshots
- Collect console logs
- Monitor network requests
- Handle page errors

**Key Methods**:
```php
public function navigate(string $url): void;
public function click(string $selector): void;
public function fill(string $selector, string $value): void;
public function screenshot(string $filename): string;
public function consoleLogs(): array;
public function networkLogs(): array;
```

#### 3. TestCase Classes
**Files**: `app/Services/E2E/Tests/*.php`

Each test implements `E2ETestInterface`:
```php
interface E2ETestInterface {
    public function run(BrowserController $browser): TestResult;
    public function getName(): string;
    public function getDescription(): string;
    public function getTimeout(): int;
}
```

**Test Classes**:
- `AuthFlowTest` - Login/logout/session handling
- `CampaignCreationTest` - Campaign form submission
- `MessageSendingTest` - Queue processing verification
- `SMSDeliveryTest` - Infobip DLR verification
- `DashboardStatsTest` - Statistics display verification

#### 4. QueuePoller
**File**: `app/Services/E2E/QueuePoller.php`

**Responsibilities**:
- Poll Redis for queue job status
- Smart backoff algorithm
- Timeout handling
- Job state verification

**Key Methods**:
```php
public function waitForJob(string $jobId, int $timeout): bool;
public function getCampaignStatus(int $campaignId): string;
```

#### 5. InfobipVerifier
**File**: `app/Services/E2E/InfobipVerifier.php`

**Responsibilities**:
- Query Infobip API for message status
- Verify DLR received
- Compare message content
- Check database records match Infobip status

**Key Methods**:
```php
public function waitForDelivery(array $messageIds, int $timeout): array;
public function verifyMessageContent(string $messageId, string $expectedContent): bool;
```

#### 6. ResultProcessor
**File**: `app/Services/E2E/ResultProcessor.php`

**Responsibilities**:
- Save test run to database
- Generate email reports
- Save artifacts (screenshots, logs)
- Update health check endpoint
- Log to Laravel logs

**Key Methods**:
```php
public function process(TestRunResult $result): void;
public function sendEmailAlert(TestRunResult $result): void;
public function saveArtifacts(TestRunResult $result): string;
```

#### 7. CleanupService
**File**: `app/Services/E2E/CleanupService.php`

**Responsibilities**:
- Delete expired test campaigns
- Delete expired contacts
- Delete old artifacts
- Clean up Redis queue remnants

**Key Methods**:
```php
public function cleanupTestData(): CleanupReport;
public function cleanupArtifacts(int $daysToKeep): int;
```

### Data Model

#### Test Runs Table
```sql
test_runs
├── id (PK)
├── run_id (UUID, unique)
├── trigger_type (manual|scheduled|post-deploy)
├── started_at
├── completed_at
├── duration_seconds
├── status (running|passed|failed|error)
├── tests_passed
├── tests_failed
├── artifacts_path
├── email_sent
├── commit_hash
└── timestamps
```

#### Test Run Details Table
```sql
test_run_details
├── id (PK)
├── test_run_id (FK → test_runs.id)
├── test_name
├── status (passed|failed|skipped)
├── duration_seconds
├── error_message
├── screenshot_path
├── log_path
└── timestamps
```

#### Test Data Markers
Add column to existing tables to mark test data:

```sql
ALTER TABLE users ADD COLUMN is_test_data BOOLEAN DEFAULT FALSE;
ALTER TABLE campaigns ADD COLUMN is_test_data BOOLEAN DEFAULT FALSE;
ALTER TABLE contacts ADD COLUMN is_test_data BOOLEAN DEFAULT FALSE;
ALTER TABLE campaigns ADD COLUMN test_expires_at TIMESTAMP NULL;
```

This enables:
- Easy identification: `WHERE is_test_data = TRUE`
- Scheduled cleanup: `WHERE test_expires_at < NOW()`
- Production report exclusion: `WHERE is_test_data = FALSE`

### Integrations

#### 1. Agent-Browser Skill
**Connection**: Claude Code skill system
**Usage**: Browser automation via Playwright
**Commands**:
- `open <url>` - Navigate to page
- `snapshot` - Capture page state
- `click <selector>` - Click element
- `fill <selector> <value>` - Fill form field
- `capture <filename>` - Screenshot

#### 2. Laravel Queue System
**Connection**: Redis-based queue
**Usage**: Monitor campaign processing
**Queries**:
- `Redis::llen('queue:sms:{customer_id}')` - Queue depth
- `Campaign::where('id', $id)->value('status')` - Campaign status

#### 3. Infobip API
**Connection**: HTTPS REST API
**Endpoints**:
- `GET /sms/1/logs` - Message delivery reports
- `GET /sms/1/messages/{messageId}` - Single message status
**Authentication**: API key from `.env` (existing Infobip credentials)

#### 4. Laravel Mail
**Connection**: Existing Laravel Mail configuration
**Usage**: Send failure alerts
**Queue**: Use queue for email sending (don't block tests)

#### 5. Database
**Connection**: Existing MariaDB connection
**Usage**:
- Store test run history
- Query campaign/message status
- Mark test data for cleanup

### Security Model

#### Authentication
- **Test Account Credentials**: Stored in `tests/e2e.config.json` (excluded from git via .gitignore)
- **API Credentials**: Uses existing Infobip API key from `.env`
- **Email Credentials**: Uses existing Laravel Mail configuration

#### Authorization
- **Test Account Permissions**: Customer role with SMS sending capability
- **Health Check Endpoint**: Public (no authentication required)
- **Test Run Database**: Only accessible via admin panel (existing auth)

#### Data Protection
- **Test Phone Numbers**: Stored in config file (not in code)
- **Email Recipients**: Configurable (not hardcoded)
- **Config File Security**:
  - File permissions: 600 (owner read/write only)
  - Excluded from git: `tests/e2e.config.json` in `.gitignore`
  - Example template: `tests/e2e.config.example.json` committed to git

#### Secrets Management
- No new secrets required (uses existing `.env` values)
- Test account password in config file (not in code)
- Config file not accessible via web (Laravel security)

### Error Handling

#### Network Errors
- **Scenario**: Page load timeout, network unreachable
- **Handling**:
  - Retry once with exponential backoff
  - Capture network state before retry
  - If retry fails, mark test as failed with network error
  - Include network logs in failure report

#### Timeout Errors
- **Scenario**: Queue processing exceeds max wait time
- **Handling**:
  - Check queue state before timing out
  - Capture Redis queue snapshot
  - Include queue state in error message
  - Don't mark test as failed if queue is just slow (warning instead)

#### Assertion Failures
- **Scenario**: Expected element not found, wrong text displayed
- **Handling**:
  - Immediate failure (no retry)
  - Screenshot at failure point
  - Dump page HTML
  - Highlight expected vs actual values in error message

#### Browser Crashes
- **Scenario**: Playwright crashes, browser process dies
- **Handling**:
  - Catch exception
  - Mark test as "error" (not "failed")
  - Restart browser for next test
  - Log full stack trace

#### Email Send Failures
- **Scenario**: SMTP error, invalid recipient
- **Handling**:
  - Log error to Laravel log
  - Don't block test completion
  - Try sending to fallback recipient (admin email)
  - Record in database that email failed

#### Cleanup Failures
- **Scenario**: Foreign key constraint prevents deletion
- **Handling**:
  - Log specific record that couldn't be deleted
  - Continue with other records
  - Retry cleanup on next scheduled run
  - Alert if repeated failures

## Non-Functional Requirements

### Performance
- **Test Execution Time**: Full suite completes in 5-15 minutes (sequential mode)
- **Parallel Execution Time**: Full suite completes in 6-10 minutes (parallel mode)
- **Page Load Timeout**: 30 seconds per page
- **Queue Polling Overhead**: < 100ms per poll cycle
- **Database Query Performance**: Health check endpoint responds < 200ms
- **Email Send Time**: Alert email sent within 1 minute of test completion

### Scalability
- **Concurrent Tests**: Support up to 5 parallel browser instances
- **Test History Retention**: Store unlimited test runs (database size monitored)
- **Artifact Storage**: Automatically cleanup artifacts older than 7 days
- **Redis Queue Impact**: Test polling should not affect production queue performance

### Reliability
- **Test Flakiness**: < 5% false positive rate
- **Browser Stability**: Browser crashes handled gracefully (auto-restart)
- **Cleanup Success Rate**: > 99% of test data deleted within 24 hours
- **Email Delivery**: > 95% of failure alerts delivered successfully

### Maintainability
- **Code Structure**: Each test is a separate class implementing common interface
- **Configuration**: All environment-specific values in config file (not hardcoded)
- **Logging**: Comprehensive logging at INFO, WARNING, ERROR levels
- **Documentation**: Each test class has docblock explaining what it tests and why

### Observability
- **Test Run Visibility**: All runs stored in database with full details
- **Failure Diagnostics**: Full trace (screenshots + logs + network) on every failure
- **Health Monitoring**: Public endpoint for external monitoring systems
- **Trend Analysis**: Database schema supports querying historical pass/fail rates

### Security
- **Credential Storage**: Config file excluded from git, file permissions 600
- **Test Data Isolation**: Test data marked with flags, excluded from production reports
- **API Security**: Uses existing API keys (no new credentials)
- **Cleanup Guarantee**: Test data auto-deletes (no PII accumulation)

## Out of Scope

The following are explicitly NOT included in this implementation:

1. **Unit Testing Framework** - This is E2E testing only (integration/unit tests are separate)
2. **Load Testing** - Performance testing under high load is a different concern
3. **Security Penetration Testing** - XSS, SQL injection, etc. require specialized tools
4. **API Testing** - This focuses on browser UI flows, not direct API calls
5. **Mobile App Testing** - Browser-only, no native mobile app testing
6. **Cross-Browser Testing** - Single browser (Chromium via Playwright), not IE/Safari/Firefox
7. **Accessibility Testing** - WCAG compliance checks not included
8. **Visual Regression Testing** - Pixel-perfect screenshot comparison not included
9. **Test Generation from Traffic** - No auto-generation from production logs
10. **A/B Testing Integration** - Not related to quality assurance testing

## Open Questions for Implementation

These technical details should be resolved during implementation:

### 1. Agent-Browser Skill Integration
- **Question**: Does agent-browser skill support running inside Docker container?
- **Investigation**: Test agent-browser in Docker environment, may need to install Playwright dependencies
- **Fallback**: Use native Playwright PHP library if skill doesn't work in container

### 2. Infobip DLR Timing
- **Question**: How long does it actually take for Infobip to send DLR?
- **Investigation**: Send test SMS, measure time to DLR receipt
- **Decision**: Adjust timeout in config based on real-world measurements (currently 2 minutes)

### 3. Queue Worker Visibility
- **Question**: How to check if queue worker processed a specific job?
- **Investigation**: Review Laravel queue system, check if job ID is trackable
- **Fallback**: Poll campaign status in database instead of Redis queue

### 4. Email Queue Configuration
- **Question**: Should test alerts use sync or queued email driver?
- **Decision**: Use queued to avoid blocking test completion, but ensure queue worker is running
- **Validation**: Test email sending in dev environment first

### 5. Cron Job User Context
- **Question**: What user/permissions does cron job run as?
- **Investigation**: Test cron job execution, verify file write permissions to storage/
- **Fix**: May need to adjust file permissions or run cron as specific user

### 6. Artifact Size Management
- **Question**: How large are full-trace artifacts (screenshots + logs + HAR files)?
- **Investigation**: Run test with full trace, measure storage usage
- **Decision**: Adjust artifact retention policy if storage fills up quickly

### 7. Parallel Execution Safety
- **Question**: Are there any shared resources that would cause race conditions in parallel mode?
- **Investigation**: Test parallel execution with multiple browser instances
- **Fix**: Add locking mechanism if conflicts occur

### 8. Database Connection Pooling
- **Question**: Can Laravel handle multiple concurrent test threads querying database?
- **Investigation**: Monitor database connections during parallel tests
- **Fix**: Adjust Laravel database connection pool size if needed

### 9. Cleanup Job Scheduling
- **Question**: Should cleanup run as separate cron or as part of test suite?
- **Decision**: Separate hourly cron job (keeps test runtime predictable)
- **Implementation**: Add second cron entry for `php artisan test:e2e:cleanup`

### 10. Health Check Caching
- **Question**: Should health check endpoint cache be in-memory or Redis?
- **Decision**: Use Laravel cache (Redis) for consistency across multiple app containers
- **TTL**: 5 minutes (balance freshness vs DB load)

## Appendix: Research Findings

### Research 1: Browser Automation Options

**Investigated**:
- Playwright (via agent-browser skill)
- Laravel Dusk (built-in Laravel solution)
- Selenium
- Puppeteer

**Findings**:
- **Playwright** (chosen):
  - ✅ Modern, actively maintained
  - ✅ Headless by default
  - ✅ Excellent network/console log capture
  - ✅ Available via agent-browser skill
  - ❌ Requires Node.js (not native PHP)

- **Laravel Dusk**:
  - ✅ Native Laravel integration
  - ✅ Good documentation
  - ❌ ChromeDriver maintenance burden
  - ❌ Less robust error handling than Playwright

- **Selenium**:
  - ❌ Legacy, slow
  - ❌ Flaky tests common
  - ❌ Complex setup

- **Puppeteer**:
  - ✅ Chrome-only (simpler than Selenium)
  - ❌ Less features than Playwright
  - ❌ Google-specific (Playwright is Microsoft, more neutral)

**Decision**: Use agent-browser skill (Playwright) for modern capabilities and robust error handling

### Research 2: Test Data Cleanup Strategies

**Investigated**:
- Soft deletes with TTL
- Hard deletes after test completion
- Separate test database
- Database transactions with rollback

**Findings**:
- **TTL-based cleanup** (chosen):
  - ✅ Allows post-test debugging (data persists 24 hours)
  - ✅ Automatic cleanup via cron
  - ✅ No manual intervention needed
  - ❌ Slight production DB pollution

- **Immediate hard delete**:
  - ✅ Clean database
  - ❌ Can't debug after test completes
  - ❌ Need to coordinate with test execution

- **Separate test database**:
  - ✅ Complete isolation
  - ❌ Not testing real production schema
  - ❌ Infobip calls still hit production API
  - ❌ Doesn't validate migrations

- **Transaction rollback**:
  - ✅ Perfect cleanup
  - ❌ Doesn't work with queue workers (separate processes)
  - ❌ Can't test real commits

**Decision**: TTL-based cleanup with 24-hour retention provides best balance

### Research 3: Parallel Testing Safety

**Investigated**:
- Can multiple browsers create campaigns simultaneously?
- Are there shared resources (files, database locks)?
- Does Redis queue handle concurrent access?

**Findings**:
- **Campaign Creation**: Safe in parallel (no shared state)
- **Contact Import**: Each test uses unique contact list (no conflicts)
- **Redis Queue**: Thread-safe, designed for concurrency
- **Database**: Laravel handles connection pooling automatically
- **File System**: Each test writes to unique directory (`storage/tests/{run-id}/`)

**Risk**: Test phone numbers are shared (all tests send to same 2-5 numbers)
- Mitigation: Each SMS includes unique identifier in content (e.g., "Test message {run-id}-{test-name}")
- Verification: Match by message content, not just phone number

**Decision**: Parallel execution is safe with unique message content identifiers

### Research 4: Email Alert Best Practices

**Investigated**:
- HTML vs plain text emails
- Inline images vs attachments
- Email size limits

**Findings**:
- **HTML Email**:
  - ✅ Better formatting (tables, colors)
  - ✅ Can embed screenshots inline
  - ❌ Some email clients block images
  - Solution: Use both HTML and plain text (multipart)

- **Inline Images**:
  - ✅ Visible immediately (no download needed)
  - ❌ Increases email size
  - Limit: Keep total email < 10 MB

- **Screenshot Strategy**:
  - Inline: First failure screenshot (for quick triage)
  - Attached: All other screenshots as ZIP
  - Link: Full artifacts on server (for deep debugging)

**Decision**: Multipart email with first screenshot inline, others as ZIP attachment

---

## Implementation Checklist

Before marking this spec as complete, verify:

- [x] Problem statement clearly defined
- [x] Success criteria measurable
- [x] User journeys mapped in detail
- [x] All functional requirements have acceptance criteria
- [x] Technical architecture documented with components
- [x] Data model schema provided
- [x] Security model addresses credentials and permissions
- [x] Error handling covers common failure modes
- [x] Non-functional requirements specified (performance, reliability)
- [x] Out of scope items listed explicitly
- [x] Open questions documented for implementation phase
- [x] Research findings included to justify decisions

## Next Steps

**To begin implementation, say**: `implement the e2e-testing-framework spec`

This will:
1. Activate spec context with drift prevention
2. Inject requirements before each code change
3. Checkpoint progress every 5 edits
4. Validate acceptance criteria before completion

**Estimated Implementation Time**:
- Phase 1 (Core Framework): 8-12 hours
- Phase 2 (Test Cases): 6-8 hours
- Phase 3 (Integration): 4-6 hours
- Phase 4 (Documentation & Testing): 2-4 hours
- **Total**: 20-30 hours of development time

**Priority Order**:
1. TestRunner + BrowserController (foundation)
2. Single test case (AuthFlowTest) as proof of concept
3. Database schema + ResultProcessor
4. Remaining test cases
5. Email alerts + health check endpoint
6. Cleanup service + cron jobs
7. Documentation + setup scripts
