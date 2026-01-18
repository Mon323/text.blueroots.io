# Run E2E Test NOW - Step by Step
**Date:** January 15, 2026
**Test Account Ready:** ✅
**Test File Ready:** ✅

---

## ✅ Pre-Flight Status

```
✓ Application running: https://text.blueroots.io (HTTP 200)
✓ Docker containers: All healthy
✓ Test account created: test-e2e@blueroots.io
✓ Test file available: /tmp/import1.xlsx (5 contacts)
✓ Wallet balance: $1,000.00 (enough for ~133,333 messages)
```

---

## 🚀 Method 1: Manual Browser Test (RECOMMENDED FOR FIRST TEST)

### Step 1: Login to Customer Portal

1. Open browser: https://text.blueroots.io/customer/login

2. Enter credentials:
   ```
   Email: test-e2e@blueroots.io
   Password: Test123!E2E
   ```

3. Click "Login"

4. ✅ **Verify:** You see the customer dashboard

---

### Step 2: Create Campaign with XLSX Upload

1. Navigate to: **Campaigns → Create New Campaign**
   - Or go directly to: https://text.blueroots.io/customer/campaign/create

2. Fill out the campaign form:
   ```
   Campaign Name: E2E Test Campaign - Jan 15 2026
   Message: Test message from E2E automation. Time: [current timestamp]
   ```

3. **Upload contact file:**
   - Click "Upload Contacts" or similar button
   - Select file: `/home/agent/import1.xlsx`
   - Wait for upload to complete (should be instant - 5 contacts, ~10KB file)

4. **Select send schedule:**
   - Choose "Send Immediately" (not scheduled)

5. Click "Create Campaign" or "Submit"

6. ✅ **Verify:**
   - Success message appears
   - Redirected to campaigns list
   - New campaign visible in list

---

### Step 3: Verify Campaign Details

1. From campaigns list, click "View" or "Details" on your new campaign

2. ✅ **Verify campaign information:**
   ```
   Campaign Name: E2E Test Campaign - Jan 15 2026
   Status: Pending → Processing → Completed (should change within 30-60 seconds)
   Total Contacts: 5
   Message: [Your test message]
   ```

3. **Check contact list:**
   - Click "Contacts" or "View Contacts"
   - ✅ **Verify:** 5 contacts imported:
     - 8176662444 (Jefferson)
     - 2149575957 (Kevin)
     - 5550001309 (test)
     - Plus 2 others

---

### Step 4: Monitor Queue Processing

**Option A: Watch in browser (Easy)**

1. Stay on campaign details page
2. Refresh page every 10 seconds
3. Watch status change: `Pending → Processing → Completed`
4. Watch counts update: `Sent`, `Delivered`, `Failed`

**Option B: Monitor via command line (Advanced)**

```bash
# Watch campaign status in real-time
watch -n 5 "sudo docker exec nexus-sms-mysql-prod mariadb -u root -p'oa5tEUWuDO3+prAxruZVFujuoj//He7gOIiQvxgH738=' nexus_sms -e \"SELECT id, name, status, sent_count, delivered_count, failed_count FROM campaigns WHERE name LIKE '%E2E Test%' ORDER BY id DESC LIMIT 1;\""
```

**Expected Timeline:**
- **0-5s:** Campaign status = "Pending"
- **5-15s:** Campaign status = "Processing", messages queuing
- **15-30s:** Messages sending to Infobip API
- **30-60s:** Campaign status = "Completed"
- **60-120s:** Delivery reports arrive via webhook

---

### Step 5: Verify Messages Sent

1. Navigate to: **Messages → All Messages**
   - Or: https://text.blueroots.io/customer/messages

2. Filter by your campaign name

3. ✅ **Verify 5 messages with:**
   - Status: "Sent" or "Delivered" or "Failed"
   - Infobip Message ID: (long alphanumeric string)
   - Cost: $0.0075 each (or similar)
   - Phone numbers: 8176662444, 2149575957, etc.

---

### Step 6: Check Wallet & Billing

1. Navigate to: **Wallet → Transaction History**
   - Or: https://text.blueroots.io/customer/wallet

2. ✅ **Verify:**
   - **Debit entries:** 5 transactions of ~$0.0075 each
   - **Total deducted:** ~$0.04 (5 messages × $0.0075)
   - **New balance:** $999.96 (was $1,000.00)
   - **Transaction descriptions:** "SMS sent" or similar

---

### Step 7: Review Campaign Statistics

1. Go back to: **Campaigns → [Your campaign]**

2. Click "Statistics" or "View Stats"

3. ✅ **Verify statistics page shows:**
   ```
   Total Contacts: 5
   Sent: 5 (or less if some failed)
   Delivered: X (will update as webhooks arrive)
   Failed: Y (ideally 0, but may have some)
   Click Rate: 0% (no links in message)
   ```

4. **Check graphs/charts:**
   - Messages over time chart should show spike
   - Status distribution pie chart should show breakdown

---

## 🤖 Method 2: Automated Test Script

If you prefer automation, run this script:

```bash
sudo docker exec nexus-sms-app-prod php artisan tinker --execute="
\$customer = \App\Models\Customer::where('email', 'test-e2e@blueroots.io')->first();
if (!\$customer) die('Customer not found');

// Import contacts from XLSX
\$reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader('Xlsx');
\$spreadsheet = \$reader->load('/tmp/import1.xlsx');
\$sheet = \$spreadsheet->getActiveSheet();
\$rows = \$sheet->toArray();
array_shift(\$rows); // Remove header

\$contactIds = [];
foreach (\$rows as \$row) {
    \$phone = \$row[0] ?? null;
    if (empty(\$phone)) continue;

    // Format phone to E.164
    \$phone = preg_replace('/[^0-9]/', '', \$phone);
    if (strlen(\$phone) === 10) \$phone = '+1' . \$phone;
    elseif (\$phone[0] !== '+') \$phone = '+' . \$phone;

    \$firstName = \$row[2] ?? 'Test';
    \$lastName = \$row[3] ?? 'Contact';

    \$contact = \App\Models\Contact::firstOrCreate(
        ['customer_id' => \$customer->id, 'phone' => \$phone],
        [
            'first_name' => \$firstName,
            'last_name' => \$lastName,
            'is_test_data' => true,
            'test_expires_at' => now()->addHours(24),
        ]
    );
    \$contactIds[] = \$contact->id;
}

echo '✓ Imported ' . count(\$contactIds) . ' contacts' . PHP_EOL;

// Create campaign
\$campaign = \App\Models\Campaign::create([
    'customer_id' => \$customer->id,
    'name' => 'E2E Test Campaign - ' . now()->format('Y-m-d H:i:s'),
    'message' => 'Test message from E2E automation. Time: ' . now()->toDateTimeString(),
    'status' => 'pending',
    'schedule_type' => 'immediate',
    'is_test_data' => true,
    'test_expires_at' => now()->addHours(24),
]);

\$campaign->contacts()->attach(\$contactIds);

echo '✓ Created campaign: ' . \$campaign->id . PHP_EOL;
echo '✓ Campaign name: ' . \$campaign->name . PHP_EOL;

// Queue for processing
\App\Jobs\CampaignCreateJob::dispatch(\$campaign)->onQueue('campaigns');

echo '✓ Campaign queued for processing' . PHP_EOL;
echo PHP_EOL;
echo 'View at: https://text.blueroots.io/customer/campaigns/' . \$campaign->id . PHP_EOL;
"
```

**Then monitor progress:**

```bash
# Watch for 60 seconds
for i in {1..12}; do
    echo "=== Check $i/12 (${i}0s elapsed) ==="
    sudo docker exec nexus-sms-mysql-prod mariadb -u root -p'oa5tEUWuDO3+prAxruZVFujuoj//He7gOIiQvxgH738=' nexus_sms -e "
        SELECT id, name, status, sent_count, delivered_count, failed_count
        FROM campaigns
        WHERE name LIKE '%E2E Test%'
        ORDER BY id DESC
        LIMIT 1;
    "
    sleep 5
done
```

---

## ✅ Success Criteria Checklist

After completing the test, check all these boxes:

### Campaign Creation
- [ ] Login successful with test account
- [ ] XLSX file uploaded without errors
- [ ] 5 contacts imported (verify count)
- [ ] Campaign created successfully
- [ ] Campaign visible in campaigns list

### Queue Processing
- [ ] Campaign status changed from "Pending" to "Processing"
- [ ] Campaign status changed from "Processing" to "Completed"
- [ ] Processing completed within 120 seconds
- [ ] No timeout errors (502/524)
- [ ] No OOM errors

### Message Sending
- [ ] 5 messages created in sms_queue table
- [ ] All messages have Infobip message IDs
- [ ] All messages have status "Sent" or "Delivered"
- [ ] Message costs calculated (~$0.0075 each)
- [ ] No messages stuck in "Pending"

### Billing
- [ ] Wallet debited correctly (~$0.04 total)
- [ ] 5 transaction entries in wallet history
- [ ] Transaction descriptions are clear
- [ ] No duplicate charges
- [ ] Wallet balance accurate ($999.96)

### Statistics
- [ ] Campaign statistics page loads
- [ ] Total contacts = 5
- [ ] Sent count = 5 (or less if failures)
- [ ] Charts/graphs display correctly
- [ ] Click tracking shows 0% (no links)

### Performance
- [ ] File upload: < 5 seconds
- [ ] Contact import: < 10 seconds
- [ ] Campaign creation: < 3 seconds
- [ ] Queue processing: < 60 seconds
- [ ] Total time: < 120 seconds

---

## 🐛 Troubleshooting

### Issue: Can't login

**Check:**
```bash
sudo docker exec nexus-sms-mysql-prod mariadb -u root -p'oa5tEUWuDO3+prAxruZVFujuoj//He7gOIiQvxgH738=' nexus_sms -e "SELECT id, email, status FROM customers WHERE email = 'test-e2e@blueroots.io';"
```

**Fix:** If status is not "active", run:
```bash
sudo docker exec nexus-sms-mysql-prod mariadb -u root -p'oa5tEUWuDO3+prAxruZVFujuoj//He7gOIiQvxgH738=' nexus_sms -e "UPDATE customers SET status = 'active' WHERE email = 'test-e2e@blueroots.io';"
```

---

### Issue: Campaign stuck in "Pending"

**Check queue workers:**
```bash
sudo docker ps | grep queue
# Should show 5 queue workers running
```

**Check Redis:**
```bash
sudo docker exec nexus-sms-redis-prod redis-cli ping
# Should return: PONG
```

**Restart queue workers:**
```bash
sudo docker restart nexus-sms-queue-1 nexus-sms-queue-2 nexus-sms-queue-3 nexus-sms-queue-4 nexus-sms-queue-5
```

---

### Issue: Messages not sending

**Check Infobip API key:**
```bash
sudo docker exec nexus-sms-app-prod grep INFOBIP_API_KEY /var/www/.env
```

**Check logs:**
```bash
sudo docker exec nexus-sms-app-prod tail -50 /var/www/storage/logs/laravel.log
```

**Check queue jobs:**
```bash
sudo docker exec nexus-sms-app-prod php artisan queue:failed
```

---

### Issue: File upload fails

**Check permissions:**
```bash
sudo docker exec nexus-sms-app-prod ls -lah /var/www/storage/app/temp/
# Should show 777 permissions
```

**Fix permissions:**
```bash
sudo docker exec nexus-sms-app-prod chmod -R 777 /var/www/storage/
```

---

## 📊 Expected Results Summary

**Small Campaign (5 contacts):**
- Upload: < 2 seconds
- Import: < 5 seconds
- Queue: < 30 seconds
- Send: < 30 seconds
- **Total: < 60 seconds**

**Cost:**
- Per message: $0.0075
- Total (5 messages): $0.04
- Wallet deduction: $0.04

**Success Rate:**
- Target: 100% (all 5 sent/delivered)
- Acceptable: ≥ 80% (4+ out of 5)

---

## 📝 Test Report Template

After completing the test, fill this out:

```
## E2E Test Report
Date: January 15, 2026
Tester: [Your Name]

### Test Environment
- Application: https://text.blueroots.io
- Test Account: test-e2e@blueroots.io
- Test File: import1.xlsx (5 contacts)

### Results
- Campaign ID: ________
- Status: PASS / FAIL
- Total Time: _______ seconds

### Metrics
- Contacts Imported: 5 / 5
- Messages Sent: ___ / 5
- Messages Delivered: ___ / 5
- Messages Failed: ___
- Cost: $________

### Issues Found
1. [Issue 1 - if any]
2. [Issue 2 - if any]

### Screenshots
[Attach screenshots of campaign details, statistics, wallet]

### Conclusion
✅ Test PASSED - System working as expected
❌ Test FAILED - [Reason]

### Next Steps
[What should be done next]
```

---

## 🎯 What to Do After Test

### If Test Passes ✅

1. **Document baseline metrics**
2. **Create additional test scenarios:**
   - Larger files (100+ contacts)
   - Scheduled campaigns (not immediate)
   - MMS campaigns (with images)
   - Multiple campaigns in parallel

3. **Set up automated testing:**
   - Daily E2E tests
   - Performance monitoring
   - Alerting on failures

### If Test Fails ❌

1. **Capture evidence:**
   - Screenshots of errors
   - Full log output
   - Database state

2. **Debug systematically:**
   - Check each troubleshooting step above
   - Review logs for errors
   - Verify all services running

3. **File bug report:**
   - Include reproduction steps
   - Include error messages
   - Include expected vs actual behavior

4. **Fix and re-test**

---

## 📚 Resources

- **Full Audit:** `thoughts/E2E_TEST_AUDIT_2026-01-15.md`
- **Implementation Guide:** `thoughts/TEST_IMPLEMENTATION_GUIDE.md`
- **Action Plan:** `thoughts/TEST_ACTION_PLAN.md`
- **Execution Guide:** `thoughts/E2E_TEST_EXECUTION_GUIDE.md`

---

**Ready to begin? Start with Method 1 (Manual Browser Test) above!**
