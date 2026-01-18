# Known Issues - Nexus SMS Platform

**Last Updated:** October 28, 2025

---

## 1. Personalized Campaign Tags Not Working with Bulk Send

### Issue Description
Campaigns using personalization tags (e.g., `{first_name}`, `{last_name}`) fail to send messages when using the bulk send API.

### Root Cause
- **Tag Replacement Works:** Tags are correctly replaced with contact data in `/app/Jobs/CampaignCreateChunk.php` (lines 100-133)
- **Problem:** The `BatchSendSms` job groups messages by content hash in `groupMessagesByContent()` at line 390-394
- **Result:** Each personalized message has different content (e.g., "Hello Kevin" vs "Hello Jefferson")
- **Consequence:** Messages are split into separate groups with only 1 recipient each
- **Failure:** Infobip bulk API requires **minimum 2 recipients** per API call
- **Error:** `"Bulk send requires at least 2 recipients"` from `/app/SmsProvider/Infobip.php:794`

### Affected Files
- `/app/Jobs/BatchSendSms.php` (lines 390-394: groupMessagesByContent)
- `/app/SmsProvider/Infobip.php` (lines 788-794: bulk recipient validation)
- `/app/Jobs/CampaignCreateChunk.php` (lines 96-133: tag replacement)

### Current Status
**NOT FIXED** - Campaigns with tags will fail to send

### Proposed Solution
Modify `BatchSendSms.php` to fallback to individual `send()` method when recipient count < 2:

```php
protected function sendBulkChunk($chunk, $gatewayId)
{
    $recipients = $chunk->pluck('to')->toArray();

    // Fallback to individual send for small batches
    if (count($recipients) < 2) {
        return $this->sendIndividualChunk($chunk, $gatewayId);
    }

    // Continue with bulk send for 2+ recipients
    // ... existing code ...
}
```

### Test Case
- **Scenario:** Create campaign with 2 contacts using message: "Hello {first_name} {last_name}"
- **Expected:** 2 messages sent successfully
- **Actual:** Both messages fail with "Bulk send requires at least 2 recipients"
- **Campaign IDs:** 186, 189 (failed), Campaign 190 (succeeded without tags)

---

## 2. Malformed Phone Numbers in Queue (Double "1" Prefix)

### Issue Description
Phone numbers in `sms_queues` table contain extra leading "1", resulting in format like `112149575957` instead of `12149575957`.

### Root Cause
- **Contacts Table:** Stores numbers correctly as `2149575957` with separate `contact_dial_code` field (`1` or `+1`)
- **Problem Location:** `/app/Jobs/CampaignCreateChunk.php:136`
- **Incorrect Concatenation:**
  ```php
  $toNumber = $contact->contact_dial_code . $contact->number;
  ```
- **Result:**
  - dial_code = `1`
  - number = `12149575957` (already includes country code)
  - concatenated = `112149575957` (double "1")

### Why It Still Works
Infobip API is tolerant and internally corrects the malformed numbers:
- **Sent to Infobip:** `112149575957` (with double "1")
- **Actually delivers to:** `12149575957` (correct format)
- **Inbound replies show:** `18176662444` (correct format)

**Evidence:** Campaign 190 delivered successfully despite malformed queue numbers.

### Affected Files
- `/app/Jobs/CampaignCreateChunk.php` (line 136: phone concatenation)
- Database table: `sms_queues.to` field

### Current Status
**WORKING BUT INCORRECT** - Messages deliver successfully despite wrong format in database

### Proposed Solution
Normalize phone numbers during queue creation:

```php
// Check if number already has country code
if (substr($contact->number, 0, 1) === '1') {
    // Number already has country code, use as-is
    $toNumber = $contact->number;
} else {
    // Add country code from dial_code field
    $toNumber = ltrim($contact->contact_dial_code, '+') . $contact->number;
}
```

### Impact
- **Low Priority:** System functions correctly despite incorrect format
- **Database Cleanup:** Should eventually fix historical malformed numbers
- **Chat Display:** Already handled by phone variation matching in ChatController.php (lines 915, 924)

---

## 3. Campaign Status Auto-Update System

### Issue Description
Campaigns remain in "running" status after all messages are completed.

### Resolution
**FIXED** - October 28, 2025

### Solution Applied
1. **Created Cron Job:** Laravel scheduler configured in container
   ```bash
   * * * * * cd /var/www && php artisan schedule:run >> /dev/null 2>&1
   ```

2. **Auto-Update Command:** `campaigns:update-status` runs every 5 minutes
   - Checks all "running" campaigns
   - Updates to "completed" if all messages delivered/failed
   - Updates to "failed" if no successful sends

3. **Files Modified:**
   - `/app/Console/Kernel.php` (line 42: scheduled task)
   - `/app/Console/Commands/UpdateCampaignStatus.php` (status update logic)

### Current Status
**FIXED** - Campaigns automatically transition to correct status within 5 minutes

---

## 4. Chat Display - Malformed Phone Number Matching

### Issue Description
Messages not appearing in chat beta when contacts have malformed phone numbers in database.

### Resolution
**FIXED** - October 27, 2025

### Solution Applied
Added additional phone number variations to search query in `/app/Http/Controllers/Customer/ChatController.php`:

```php
// Lines 915, 924: Support malformed "11" prefix
$phoneVariations = [
    $baseNumber,                    // 8176662444
    '1' . $baseNumber,             // 18176662444
    '11' . $baseNumber,            // 118176662444 (malformed format)
    // ... additional variations ...
];
```

### Current Status
**FIXED** - Chat displays messages correctly regardless of phone number format

---

## Summary

| Issue | Status | Priority | Impact |
|-------|--------|----------|---------|
| Personalized tags + bulk send | **NOT FIXED** | High | Campaigns with tags fail completely |
| Malformed phone numbers in queue | **WORKS** | Low | Infobip handles it gracefully |
| Campaign status auto-update | **FIXED** | Medium | Was confusing, now works automatically |
| Chat phone number matching | **FIXED** | Medium | Messages now display correctly |

---

## Recommendations

1. **Immediate:** Fix personalized tag bulk send issue (prevents campaign failures)
2. **Medium Term:** Clean up phone number concatenation logic
3. **Low Priority:** Database cleanup to fix historical malformed numbers

---

**Document maintained by:** Claude Code AI Assistant
**Project:** Nexus SMS Platform - Infobip Integration
**Environment:** Production (text.blueroots.io)
