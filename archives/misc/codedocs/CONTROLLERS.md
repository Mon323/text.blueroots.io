# Controllers & Routes

## Overview

The application has **44+ controllers** organized by user role.

## Controller Structure

```
app/Http/Controllers/
├── Admin/                 # Admin panel controllers
├── Customer/              # Customer portal controllers (44 files)
├── Auth/                  # Authentication controllers
├── WebhookController.php  # Infobip webhooks
└── Controller.php         # Base controller
```

## Customer Controllers

### Campaign Management

| Controller | File | Key Routes |
|------------|------|------------|
| `CampaignController` | 94KB | `/customer/campaigns/*` |
| `DLTCampaignController` | 31KB | `/customer/dlt-campaigns/*` |
| `DynamicCampaignController` | 16KB | `/customer/dynamic-campaigns/*` |
| `ComposeController` | 22KB | `/customer/compose` |

**CampaignController Methods**:
```php
index()           // GET /customer/campaigns
create()          // GET /customer/campaigns/create
store()           // POST /customer/campaigns
show($id)         // GET /customer/campaigns/{id}
edit($id)         // GET /customer/campaigns/{id}/edit
update($id)       // PUT /customer/campaigns/{id}
destroy($id)      // DELETE /customer/campaigns/{id}
checkDuplicates() // POST /customer/campaigns/check-duplicates
checkUpload()     // POST /customer/campaigns/check-upload
statistics($id)   // GET /customer/campaigns/{id}/statistics
```

---

### Chat & Messaging

| Controller | File | Key Routes |
|------------|------|------------|
| `ChatController` | 88KB | `/customer/chat/*` |
| `ChatResponseController` | 4KB | `/customer/chat-responses/*` |
| `InboxController` | 2KB | `/customer/inbox/*` |

**ChatController Methods**:
```php
index()              // GET /customer/chat
getConversation($id) // GET /customer/chat/{phone}
sendMessage()        // POST /customer/chat/send
markAsRead($id)      // POST /customer/chat/{id}/read
search()             // GET /customer/chat/search
```

---

### Contact Management

| Controller | File | Key Routes |
|------------|------|------------|
| `ContactController` | 19KB | `/customer/contacts/*` |
| `GroupController` | 32KB | `/customer/groups/*` |
| `LabelController` | 4KB | `/customer/labels/*` |

**ContactController Methods**:
```php
index()         // GET /customer/contacts
store()         // POST /customer/contacts
import()        // POST /customer/contacts/import
export()        // GET /customer/contacts/export
bulkDelete()    // DELETE /customer/contacts/bulk
optOut($id)     // POST /customer/contacts/{id}/opt-out
```

---

### Phone Numbers

| Controller | File | Key Routes |
|------------|------|------------|
| `NumberController` | 10KB | `/customer/numbers/*` |
| `SenderIdController` | 13KB | `/customer/sender-ids/*` |
| `InfobipNumberController` | 13KB | `/customer/infobip/numbers/*` |

---

### Keywords & Auto-Reply

| Controller | File | Key Routes |
|------------|------|------------|
| `KeywordController` | 2KB | `/customer/keywords/*` |
| `KeywordGroupController` | 4KB | `/customer/keyword-groups/*` |
| `ResponderController` | 25KB | `/customer/responders/*` |
| `ResponseScriptController` | 8KB | `/customer/response-scripts/*` |

---

### Reports & Analytics

| Controller | File | Key Routes |
|------------|------|------------|
| `ReportController` | 6KB | `/customer/reports/*` |
| `CustomerReportController` | 5KB | `/customer/customer-reports/*` |
| `CampaignResponseController` | 17KB | `/customer/campaign-responses/*` |

---

### Account Management

| Controller | File | Key Routes |
|------------|------|------------|
| `DashboardController` | 22KB | `/customer/dashboard` |
| `SettingsController` | 13KB | `/customer/settings/*` |
| `BillingController` | 4KB | `/customer/billing/*` |
| `TopUpController` | 8KB | `/customer/top-up/*` |
| `TicketController` | 5KB | `/customer/tickets/*` |

---

### Templates

| Controller | File | Key Routes |
|------------|------|------------|
| `TemplateController` | 7KB | `/customer/templates/*` |
| `DLTTemplateController` | 15KB | `/customer/dlt-templates/*` |
| `DynamicTemplateController` | 6KB | `/customer/dynamic-templates/*` |
| `SmsTemplateController` | 1KB | `/customer/sms-templates/*` |

---

## Admin Controllers

Located in `app/Http/Controllers/Admin/`:

| Controller | Purpose |
|------------|---------|
| `DashboardController` | Admin dashboard |
| `CustomerController` | Manage customers |
| `PlanController` | Subscription plans |
| `ServerController` | Gateway servers |
| `SettingsController` | System settings |
| `ReportController` | System reports |
| `SenderIdController` | Sender ID approvals |
| `NumberController` | Number management |

---

## Webhook Controller

**File**: `app/Http/Controllers/WebhookController.php`

Handles all Infobip webhooks.

### Endpoints

| Method | Route | Purpose |
|--------|-------|---------|
| GET | `/api/webhooks/health` | Health check |
| POST | `/api/webhooks/infobip/sms/delivery` | SMS delivery reports |
| POST | `/api/webhooks/infobip/mms/delivery` | MMS delivery reports |
| POST | `/api/webhooks/infobip/sms/inbound` | Inbound SMS |
| POST | `/api/webhooks/infobip/mms/inbound` | Inbound MMS |

### Security Features
- HMAC SHA-256 signature validation
- IP whitelist verification (production)
- Rate limiting
- Request logging

---

## Route Files

### web.php (826 lines)

```php
// Customer routes (authenticated)
Route::middleware(['auth:customer'])->prefix('customer')->group(function () {
    Route::resource('campaigns', CampaignController::class);
    Route::resource('contacts', ContactController::class);
    Route::resource('contact-groups', ContactGroupController::class);
    // ... 100+ more routes
});

// Admin routes
Route::middleware(['auth:admin'])->prefix('admin')->group(function () {
    Route::resource('customers', CustomerController::class);
    Route::resource('plans', PlanController::class);
    // ...
});
```

### api.php (59 lines)

```php
// Webhook routes (no auth)
Route::prefix('webhooks')->group(function () {
    Route::get('health', [WebhookController::class, 'health']);
    Route::post('infobip/sms/delivery', [WebhookController::class, 'smsDelivery']);
    Route::post('infobip/mms/delivery', [WebhookController::class, 'mmsDelivery']);
    Route::post('infobip/sms/inbound', [WebhookController::class, 'smsInbound']);
    Route::post('infobip/mms/inbound', [WebhookController::class, 'mmsInbound']);
});

// API routes (token auth)
Route::middleware(['auth:api'])->group(function () {
    Route::post('sms/send', [ApiController::class, 'sendSms']);
    Route::get('sms/status/{id}', [ApiController::class, 'getStatus']);
});
```

---

## Middleware

### Applied Middleware

| Middleware | Purpose |
|------------|---------|
| `auth:customer` | Customer authentication |
| `auth:admin` | Admin authentication |
| `auth:api` | API token authentication |
| `throttle:60,1` | Rate limiting |
| `verified` | Email verification |

### Custom Middleware

| Middleware | File | Purpose |
|------------|------|---------|
| `Language` | `app/Http/Middleware/Language.php` | Locale detection |
| `CustomerStatus` | - | Check customer account status |
| `PlanLimits` | - | Enforce plan restrictions |

---

## Request Validation

### Form Requests

Located in `app/Http/Requests/`:

```php
// Example: CampaignRequest
class CampaignRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'message' => 'required|string|max:1600',
            'contact_group_id' => 'required|exists:contact_groups,id',
            'sender_id' => 'required|string',
            'schedule_at' => 'nullable|date|after:now',
        ];
    }
}
```

---

## Response Formats

### Web Responses
- Blade views with layouts
- Flash messages for feedback
- Redirect after form submission

### API Responses
```php
// Success
return response()->json([
    'success' => true,
    'data' => $data,
    'message' => 'Operation successful'
]);

// Error
return response()->json([
    'success' => false,
    'error' => 'Error message',
    'code' => 'ERROR_CODE'
], 400);
```

---

*Last Updated: January 7, 2026*
