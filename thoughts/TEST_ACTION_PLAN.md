# Nexus SMS Testing Action Plan
**Prioritized Task List**
**Start Date:** January 16, 2026
**Timeline:** 8 weeks to 80% coverage

---

## Week 1: Critical Fixes (MUST DO) 🔴

### Day 1-2: SendSms Job Unit Tests
**Owner:** Backend Developer
**Priority:** P0 - CRITICAL
**Estimated Time:** 8-12 hours
**Blocks:** Nothing (can start immediately)

**Tasks:**
- [ ] Create `tests/Unit/Jobs/SendSmsTest.php`
- [ ] Test 1: Successful SMS send
- [ ] Test 2: Idempotency check (prevent duplicate sends)
- [ ] Test 3: Blocked phone number handling
- [ ] Test 4: Rate limit error retry
- [ ] Test 5: Permanent error handling
- [ ] Test 6: Cost calculation accuracy
- [ ] Test 7: Wallet debit on send
- [ ] Run tests: `php artisan test tests/Unit/Jobs/SendSmsTest.php`
- [ ] Achieve 100% coverage of `app/Jobs/SendSms.php`

**Success Criteria:**
- ✅ 7/7 tests passing
- ✅ 100% code coverage of SendSms.php
- ✅ No duplicate send scenarios possible
- ✅ All error paths tested

**Dependencies:**
- Needs: Infobip mock (can build inline or use Mockery)

**Files to Create:**
- `tests/Unit/Jobs/SendSmsTest.php` (250 lines)

---

### Day 3: Infobip Mock Provider
**Owner:** Backend Developer
**Priority:** P0 - CRITICAL
**Estimated Time:** 4-6 hours
**Blocks:** All future tests using Infobip

**Tasks:**
- [ ] Create `tests/Mocks/InfobipMockProvider.php`
- [ ] Implement `sendSms()` mock (success, rate_limit, error, timeout modes)
- [ ] Implement `sendMms()` mock
- [ ] Implement webhook simulator
- [ ] Test all modes work correctly
- [ ] Update SendSmsTest to use mock
- [ ] Document usage in README

**Success Criteria:**
- ✅ Can run tests offline
- ✅ No Infobip API calls during testing
- ✅ Can simulate all error scenarios
- ✅ Test suite runs 10x faster

**Files to Create:**
- `tests/Mocks/InfobipMockProvider.php` (150 lines)
- `tests/Mocks/InfobipWebhookSimulator.php` (100 lines)

---

### Day 4: Webhook Processing Tests
**Owner:** Backend Developer
**Priority:** P0 - CRITICAL
**Estimated Time:** 4-6 hours
**Blocks:** Campaign statistics accuracy

**Tasks:**
- [ ] Create `tests/Feature/WebhookProcessingTest.php`
- [ ] Test 1: Delivery webhook updates message status
- [ ] Test 2: Failed delivery webhook handling
- [ ] Test 3: Campaign statistics update on delivery
- [ ] Test 4: Invalid webhook signature rejection
- [ ] Test 5: Malicious payload rejection
- [ ] Test 6: Duplicate webhook handling (idempotency)
- [ ] Run tests: `php artisan test tests/Feature/WebhookProcessingTest.php`

**Success Criteria:**
- ✅ 6/6 tests passing
- ✅ All webhook scenarios covered
- ✅ Security validated (signature check)

**Files to Create:**
- `tests/Feature/WebhookProcessingTest.php` (200 lines)

---

### Day 5: Fix Skeleton E2E Tests
**Owner:** QA Engineer
**Priority:** P0 - CRITICAL
**Estimated Time:** 4-6 hours
**Blocks:** E2E test reliability

**Tasks:**
- [ ] Update `app/Services/E2E/Tests/CampaignCreationTest.php`
  - [ ] Replace log statement with database assertion (line 92)
  - [ ] Add campaign ID verification
  - [ ] Add contact count verification
- [ ] Update `app/Services/E2E/Tests/MessageSendingTest.php`
  - [ ] Implement real QueuePoller (replace stub)
  - [ ] Add message status verification
  - [ ] Add delivery confirmation check
- [ ] Test both E2E flows end-to-end
- [ ] Update E2E test documentation

**Success Criteria:**
- ✅ CampaignCreationTest has real assertions
- ✅ MessageSendingTest verifies actual queue processing
- ✅ Both tests pass reliably

**Files to Update:**
- `app/Services/E2E/Tests/CampaignCreationTest.php` (add 10 lines)
- `app/Services/E2E/Tests/MessageSendingTest.php` (add 20 lines)
- `app/Services/E2E/QueuePoller.php` (implement stub)

---

## Week 2: Load Testing & Performance 🔴

### Day 6-7: Large Campaign Load Tests
**Owner:** DevOps + Backend Developer
**Priority:** P0 - CRITICAL
**Estimated Time:** 12-16 hours
**Blocks:** Production deployments with 100k+ campaigns

**Tasks:**
- [ ] Create `tests/Performance/LargeCampaignLoadTest.php`
- [ ] Test 1: 100k contact campaign completes in < 5 min
- [ ] Test 2: Memory usage < 4GB (no OOM)
- [ ] Test 3: No HTTP 502/524 errors
- [ ] Test 4: LargeExcelImportJob handles 100k contacts
- [ ] Test 5: 500k contact stress test (find breaking point)
- [ ] Test 6: Campaign pause/resume with 100k contacts
- [ ] Run load tests on staging server
- [ ] Profile memory usage with Blackfire
- [ ] Document performance benchmarks

**Success Criteria:**
- ✅ 100k campaign: < 300s, < 4GB RAM
- ✅ 500k campaign: < 900s, < 8GB RAM
- ✅ No OOM errors
- ✅ No timeouts

**Files to Create:**
- `tests/Performance/LargeCampaignLoadTest.php` (300 lines)
- `tests/Performance/MemoryProfilingTest.php` (150 lines)

**Hardware Requirements:**
- Staging server with 8GB RAM
- Docker container limits: 4GB app, 2GB workers

---

### Day 8: Campaign Flow Integration Tests
**Owner:** Backend Developer
**Priority:** P1 - HIGH
**Estimated Time:** 6-8 hours
**Blocks:** Campaign reliability

**Tasks:**
- [ ] Create `tests/Feature/CampaignFlowTest.php`
- [ ] Test 1: Create campaign with CSV upload
- [ ] Test 2: Schedule campaign for future date
- [ ] Test 3: Campaign queues messages correctly
- [ ] Test 4: Campaign statistics update accurately
- [ ] Test 5: Campaign pause/resume works
- [ ] Test 6: Campaign cancellation works
- [ ] Test 7: Campaign completion triggers webhook

**Success Criteria:**
- ✅ Full campaign lifecycle tested
- ✅ All status transitions covered
- ✅ Statistics accuracy verified

**Files to Create:**
- `tests/Feature/CampaignFlowTest.php` (250 lines)

---

### Day 9-10: Code Review & Bug Fixes
**Owner:** Team Lead + Senior Developer
**Priority:** P0
**Estimated Time:** 8-12 hours

**Tasks:**
- [ ] Review all Week 1-2 test code
- [ ] Fix any discovered bugs
- [ ] Refactor duplicated test code
- [ ] Add test documentation
- [ ] Run full test suite (unit + feature + E2E)
- [ ] Measure code coverage (goal: 70%)
- [ ] Deploy to staging
- [ ] Update team wiki with testing guidelines

**Success Criteria:**
- ✅ All tests passing
- ✅ Code coverage > 70%
- ✅ No critical bugs found
- ✅ Team trained on new tests

---

## Week 3: Core Features 🟠

### Day 11-12: MMS End-to-End Tests
**Owner:** Backend Developer
**Priority:** P1 - HIGH
**Estimated Time:** 8-10 hours

**Tasks:**
- [ ] Create `tests/Feature/MmsSendingTest.php`
- [ ] Test 1: Upload MMS with image (< 5MB)
- [ ] Test 2: Linode CDN upload verification
- [ ] Test 3: Infobip MMS API call
- [ ] Test 4: Temp directory cleanup
- [ ] Test 5: Permission handling (755 vs 777)
- [ ] Test 6: Large file rejection (> 5MB)
- [ ] Test 7: Invalid file type rejection
- [ ] Create `tests/Unit/Services/MmsProcessorTest.php`
- [ ] Test file validation logic
- [ ] Test CDN upload logic

**Success Criteria:**
- ✅ Full MMS flow tested
- ✅ All V2.3 permission issues covered
- ✅ No temp directory errors

**Files to Create:**
- `tests/Feature/MmsSendingTest.php` (200 lines)
- `tests/Unit/Services/MmsProcessorTest.php` (150 lines)

---

### Day 13: Wallet Transaction Tests
**Owner:** Backend Developer
**Priority:** P1 - HIGH
**Estimated Time:** 4-6 hours

**Tasks:**
- [ ] Create `tests/Unit/Models/WalletTest.php`
- [ ] Test 1: Debit accuracy
- [ ] Test 2: Credit accuracy
- [ ] Test 3: Insufficient balance handling
- [ ] Test 4: Transaction history logging
- [ ] Test 5: Concurrent transaction safety (race conditions)
- [ ] Create `tests/Feature/BillingIntegrationTest.php`
- [ ] Test campaign cost calculation
- [ ] Test wallet debit on message send
- [ ] Test refund on failed delivery

**Success Criteria:**
- ✅ All wallet operations tested
- ✅ Billing accuracy verified
- ✅ No race conditions possible

**Files to Create:**
- `tests/Unit/Models/WalletTest.php` (150 lines)
- `tests/Feature/BillingIntegrationTest.php` (120 lines)

---

### Day 14: CSV Import Tests
**Owner:** Backend Developer
**Priority:** P1 - HIGH
**Estimated Time:** 4-6 hours

**Tasks:**
- [ ] Create `tests/Feature/ContactImportTest.php`
- [ ] Test 1: Small CSV (100 contacts)
- [ ] Test 2: Large CSV (10k contacts)
- [ ] Test 3: Malformed CSV (missing columns)
- [ ] Test 4: Duplicate phone number detection
- [ ] Test 5: Invalid phone number formats
- [ ] Test 6: Unicode names (international characters)
- [ ] Test 7: Empty CSV handling
- [ ] Test 8: CSV with BOM (byte-order mark)

**Success Criteria:**
- ✅ All CSV edge cases covered
- ✅ Duplicate detection works
- ✅ Error messages are helpful

**Files to Create:**
- `tests/Feature/ContactImportTest.php` (200 lines)

---

### Day 15: Phone Blocking Tests
**Owner:** Backend Developer
**Priority:** P1 - HIGH (compliance)
**Estimated Time:** 2-4 hours

**Tasks:**
- [ ] Create `tests/Unit/Services/PhoneBlockingServiceTest.php`
- [ ] Test 1: Blocked number is skipped
- [ ] Test 2: DNC (Do Not Call) list respected
- [ ] Test 3: Opt-out list respected
- [ ] Test 4: International blocking rules
- [ ] Test 5: Block list caching works
- [ ] Update SendSmsTest to include blocking checks

**Success Criteria:**
- ✅ No messages sent to blocked numbers
- ✅ Compliance verified
- ✅ Performance acceptable (cached blocking list)

**Files to Create:**
- `tests/Unit/Services/PhoneBlockingServiceTest.php` (120 lines)

---

## Week 4: Error Recovery & Security 🟡

### Day 16-17: Error Recovery Tests
**Owner:** Backend Developer
**Priority:** P2 - MEDIUM
**Estimated Time:** 8-10 hours

**Tasks:**
- [ ] Create `tests/Feature/CampaignPauseResumeTest.php`
- [ ] Test pause/resume campaign
- [ ] Test pause during active send
- [ ] Test resume continues from correct position
- [ ] Create `tests/Feature/RetryLogicTest.php`
- [ ] Test exponential backoff on failure
- [ ] Test max retry limit (3 attempts)
- [ ] Test dead letter queue for permanent failures
- [ ] Create `tests/Feature/GatewayFailoverTest.php`
- [ ] Test primary gateway failure
- [ ] Test automatic failover to secondary
- [ ] Test fallback to tertiary gateway

**Success Criteria:**
- ✅ Pause/resume works reliably
- ✅ Retry logic prevents infinite loops
- ✅ Gateway failover is automatic

**Files to Create:**
- `tests/Feature/CampaignPauseResumeTest.php` (150 lines)
- `tests/Feature/RetryLogicTest.php` (180 lines)
- `tests/Feature/GatewayFailoverTest.php` (120 lines)

---

### Day 18: Security Penetration Tests
**Owner:** Security Engineer
**Priority:** P2 - MEDIUM
**Estimated Time:** 6-8 hours

**Tasks:**
- [ ] Create `tests/Security/AdvancedSecurityTest.php`
- [ ] Test 1: CSRF protection on form submissions
- [ ] Test 2: XSS injection in campaign messages
- [ ] Test 3: SQL injection in contact search
- [ ] Test 4: File upload exploits (malicious CSV)
- [ ] Test 5: Session hijacking protection
- [ ] Test 6: Rate limiting on API endpoints
- [ ] Test 7: JWT token expiration
- [ ] Test 8: Password strength enforcement

**Success Criteria:**
- ✅ All OWASP Top 10 covered
- ✅ No security vulnerabilities found
- ✅ Rate limiting effective

**Files to Create:**
- `tests/Security/AdvancedSecurityTest.php` (200 lines)

---

### Day 19-20: Code Review & Integration
**Owner:** Team Lead
**Priority:** P1
**Estimated Time:** 8-12 hours

**Tasks:**
- [ ] Review Week 3-4 test code
- [ ] Fix discovered bugs
- [ ] Run full test suite
- [ ] Measure code coverage (goal: 75%)
- [ ] Deploy to production
- [ ] Monitor for errors
- [ ] Update documentation

**Success Criteria:**
- ✅ All tests passing
- ✅ Code coverage > 75%
- ✅ Production stable

---

## Week 5-8: Polish & Monitoring 🟢

### Week 5: Performance Regression Tests
- [ ] API response time benchmarks
- [ ] Queue throughput monitoring
- [ ] Database query performance tracking
- [ ] Memory leak detection

### Week 6: UI/UX Consistency Tests
- [ ] Campaign statistics display accuracy
- [ ] Dashboard widget correctness
- [ ] Mobile responsiveness
- [ ] Browser compatibility (Chrome, Firefox, Safari)

### Week 7: Internationalization Tests
- [ ] Unicode character encoding
- [ ] Multi-language messages (Arabic, Chinese, etc.)
- [ ] Timezone handling
- [ ] Currency formatting

### Week 8: CI/CD & Monitoring
- [ ] Setup GitHub Actions workflow
- [ ] Configure automated test runs
- [ ] Setup test result reporting
- [ ] Add code coverage badges
- [ ] Configure Slack notifications on test failures

---

## Summary Checklist

### Week 1-2 (Critical) 🔴
- [x] Architecture audit complete *(done in thoughts/)*
- [ ] SendSms unit tests (7 tests)
- [ ] Infobip mock provider
- [ ] Webhook processing tests (6 tests)
- [ ] Fix skeleton E2E tests
- [ ] Large campaign load tests (6 tests)
- [ ] Campaign flow integration tests (7 tests)

**Deliverable:** Critical business flows tested, production-safe for 100k+ campaigns

---

### Week 3-4 (Core Features) 🟠
- [ ] MMS end-to-end tests (10 tests)
- [ ] Wallet transaction tests (9 tests)
- [ ] CSV import tests (8 tests)
- [ ] Phone blocking tests (5 tests)
- [ ] Error recovery tests (12 tests)
- [ ] Security penetration tests (8 tests)

**Deliverable:** Core features fully tested, robust error handling

---

### Week 5-8 (Polish) 🟢
- [ ] Performance regression tests
- [ ] UI/UX consistency tests
- [ ] Internationalization tests
- [ ] CI/CD pipeline setup
- [ ] Monitoring dashboards

**Deliverable:** Production-hardened system, 80%+ coverage

---

## Metrics Dashboard (Update Weekly)

### Code Coverage
```
Week 1: __% → Target: 50%
Week 2: __% → Target: 65%
Week 3: __% → Target: 75%
Week 4: __% → Target: 80%
```

### Test Count
```
Week 1: __ tests → Target: 20 tests
Week 2: __ tests → Target: 40 tests
Week 3: __ tests → Target: 70 tests
Week 4: __ tests → Target: 100 tests
```

### Production Incidents
```
Baseline: 3/month (V2.4 OOM, timeouts, permission errors)
Week 4: __ incidents → Target: 1/month
Week 8: __ incidents → Target: 0/month
```

---

## Resource Allocation

### Team Roles
- **Backend Developer (2):** Unit tests, feature tests, mocks
- **QA Engineer (1):** E2E tests, integration tests
- **DevOps (1):** Load tests, CI/CD setup, monitoring
- **Security Engineer (0.5):** Security tests, penetration testing
- **Team Lead (0.5):** Code review, coordination, documentation

### Time Commitment
- **Week 1-2:** 80 hours (full team, sprint mode)
- **Week 3-4:** 60 hours (normal velocity)
- **Week 5-8:** 20 hours/week (maintenance)

---

## Risk Mitigation

### Risk 1: Load Tests Take Too Long
**Mitigation:** Run load tests nightly in CI, skip in dev
```yaml
# .github/workflows/nightly.yml
on:
  schedule:
    - cron: '0 2 * * *' # 2 AM daily
```

### Risk 2: Infobip API Costs During Testing
**Mitigation:** Always use mock provider, gate real API tests
```php
if (env('USE_REAL_INFOBIP', false)) {
    // Real API test (staging only)
}
```

### Risk 3: Test Data Pollutes Production
**Mitigation:** Enforce `is_test_data` flag in all factories
```php
// database/factories/BaseFactory.php
protected function definition() {
    return array_merge(parent::definition(), [
        'is_test_data' => true,
        'test_expires_at' => now()->addHours(24),
    ]);
}
```

---

## Success Criteria (8 Weeks)

### Must Have (Pass/Fail)
- ✅ 80% code coverage
- ✅ 100% critical flow coverage
- ✅ Zero P0 bugs in production
- ✅ All tests passing in CI
- ✅ Load tests validate 100k+ campaigns

### Should Have (Goals)
- ✅ 90% code coverage
- ✅ < 5 minute test suite runtime
- ✅ Automated test runs on every PR
- ✅ Test result dashboard
- ✅ Code coverage badges

### Nice to Have (Stretch Goals)
- ✅ 95% code coverage
- ✅ Mutation testing (PITest)
- ✅ Visual regression tests
- ✅ Chaos engineering tests
- ✅ Contract testing with Infobip

---

## Daily Standup Template

### Questions:
1. What tests did you write yesterday?
2. What tests are you writing today?
3. Any blockers? (missing mocks, slow tests, unclear requirements)

### Metrics:
- Tests written: __
- Tests passing: __
- Code coverage: __%
- Bugs found: __

---

## Contact & Resources

**Project Lead:** Development Team Lead
**Test Strategy:** `thoughts/E2E_TEST_AUDIT_2026-01-15.md`
**Implementation Guide:** `thoughts/TEST_IMPLEMENTATION_GUIDE.md`
**Action Plan:** `thoughts/TEST_ACTION_PLAN.md` (this file)

**Slack Channels:**
- #nexus-sms-testing
- #nexus-sms-dev
- #nexus-sms-incidents

**Weekly Review:** Fridays @ 3 PM
**Demo Day:** End of Week 4
