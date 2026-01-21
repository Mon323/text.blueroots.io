# Link Tracking Toggle (Create Campaign Beta) — Work Log

Date: 2026-01-21
Branch: `sam-live-2026-01-18`

This document captures what we changed and how we verified it, so we can continue tomorrow without losing context.

---

## Goal

Add a **link tracking toggle** in **Create Campaign (Beta)**:

- If a URL is present in the message body, show a checkbox:
  - **Track ON (default):** rewrite links to our tracked short-link route and track clicks.
  - **Track OFF:** do **not** rewrite links; send the original URL unchanged.

Why:
- When tracking is ON, the system rewrites links with a per-contact parameter (`c=contact__id`), making the final message **unique per contact**, so it cannot truly “bulk send one identical message”.
- When tracking is OFF and the message has **no tags**, the message remains **identical**, so it can be sent as a true bulk group again.

Important: If the campaign uses template variables/tags (ex: first name), the message is still unique per contact even with tracking OFF, so bulk grouping won’t apply.

---

## What We Changed (Code)

### 1) UI: Create Campaign (Beta)

File: `nexus-sms/resources/views/customer/campaign/create-beta.blade.php`

- Added a “Link detected” section with a checkbox **Track link clicks**.
- The section is only shown when the message text contains a URL (`https?://...`).
- The submit logic now sends an extra field:
  - `track_links=1` (default)
  - `track_links=0`
- The form still submits `submission_token` the same way as before (duplicate prevention unchanged).

### 2) Backend: optional link rewriting

File: `nexus-sms/app/Http/Controllers/Customer/CampaignController.php`

- Wrapped the existing short-link rewrite block behind:
  - `$trackLinks = $request->has('track_links') ? $request->boolean('track_links') : true;`
- If `track_links` is missing (older forms/API callers), default remains **true** to preserve old behavior.

No other campaign/queue/duplicate logic was changed by this feature.

### 3) Documentation note

File: `nexus-sms/fair-queue-implemnetation.md`

- Added a short section documenting the new toggle and how it impacts batching.

---

## How We Verified (Real Proof)

We validated with two test campaigns from **Stuart** using Create Campaign (Beta).

### Campaign 406 (Title: “test”, tracking OFF)

Log proof shows the request included:
- `track_links:"0"`

And it performed **true bulk send** (single Infobip call for all recipients):
- Infobip response:
  - `bulkId`: `176895864802807956417455`
  - `messageId`s:
    - `176895864802807956417456` (destination `12149575957`)
    - `176895864802807956417457` (destination `15550001309`)
    - `176895864802807956417458` (destination `18176662444`)

This confirms: **tracking OFF → message stayed identical → grouped and sent as one bulk request**.

### Campaign 407 (Title: “test tracking on”, tracking ON)

Log proof shows the request included:
- `track_links:"1"`

It did **per-contact sending** (bulk endpoint but `recipient_count:1` repeated), i.e. messages were treated as unique:
- 1st:
  - `bulkId`: `176895870949207920420307`
  - `messageId`: `176895870949207920420308` (destination `12149575957`)
- 2nd:
  - `bulkId`: `176895871002207920124934`
  - `messageId`: `176895871002207920124935` (destination `15550001309`)
- 3rd:
  - `bulkId`: `176895871053707920300345`
  - `messageId`: `176895871053707920300346` (destination `18176662444`)

This confirms: **tracking ON → link rewriting/tracking path → per-contact sending**.

### Duplicate prevention checks (still active)

For these tests, logs also show duplicate checking executed normally:
- `CheckDuplicates returning result {"valid_count":3,"duplicate_count":0,"invalid_count":0}`

We did not remove/change:
- `submission_token` usage
- `processing_lock` usage
- `checkDuplicates` endpoint/logic

---

## Current Repo State / Notes

As of now:
- Branch is still `sam-live-2026-01-18`.
- These link-tracking changes are **not committed yet** (user is still testing).
- Modified files (uncommitted):
  - `nexus-sms/resources/views/customer/campaign/create-beta.blade.php`
  - `nexus-sms/app/Http/Controllers/Customer/CampaignController.php`
  - `nexus-sms/fair-queue-implemnetation.md`

---

## Next Steps (Tomorrow)

1) After testing is complete, commit the 3 modified files to `sam-live-2026-01-18` (only after explicit approval).
2) Optional: add a small UI note when tags are detected (“This will send individually because messages vary per contact”).
3) Optional: expand toggle to non-beta / API paths if desired (currently implemented for Create Campaign Beta + backend respects it everywhere via `track_links`).

