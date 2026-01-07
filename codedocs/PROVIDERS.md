# SMS/MMS Providers

## Overview

The application supports **48 SMS gateway providers** with Infobip as the primary provider.

## Production Status

| Status | Description |
|--------|-------------|
| ✅ **Production** | Actively used in production, fully tested |
| 🧪 **Tested** | Tested but not primary provider |
| ⚠️ **Untested** | Available but not verified |

## Provider Directory

```
app/SmsProvider/
├── InfobipCustom.php      # Primary provider (custom implementation)
├── Infobip.php            # Standard Infobip integration
├── Twilio.php             # Twilio SMS/MMS
├── TwilioCopilot.php      # Twilio Copilot
├── Bandwidth.php          # Bandwidth.com
├── Telnyx.php             # Telnyx
├── Plivo.php              # Plivo
├── PlivoPowerpack.php     # Plivo Powerpack
├── Nexmo.php              # Vonage (Nexmo)
├── ClickSend.php          # ClickSend
├── Signalwire.php         # SignalWire
├── FlowRoute.php          # FlowRoute
├── ThinQ.php              # ThinQ
├── ... (37 more)
└── smpp/                  # SMPP protocol support
```

## Primary Provider: Infobip

### InfobipCustom

**File**: `app/SmsProvider/InfobipCustom.php`

Custom Infobip implementation optimized for this platform.

#### Configuration

```php
// .env settings
INFOBIP_BASE_URL=https://yp1yep.api.infobip.com
INFOBIP_API_KEY=your-api-key-here
```

#### SMS Sending (v2 API)

**Endpoint**: `POST /sms/2/text/advanced`

```php
public function sendSms(array $params): array
{
    $payload = [
        'messages' => [[
            'from' => $params['sender_id'],
            'destinations' => [['to' => $params['to']]],
            'text' => $params['message'],
        ]]
    ];

    return $this->post('/sms/2/text/advanced', $payload);
}
```

#### MMS Sending (v2 API)

**Endpoint**: `POST /mms/2/messages`

```php
public function sendMms(array $params): array
{
    $payload = [
        'messages' => [[
            'sender' => $params['sender_id'],  // Note: 'sender' not 'from'
            'destinations' => [['to' => $params['to']]],
            'content' => [
                'title' => 'MMS Message',
                'messageSegments' => [
                    ['type' => 'LINK', 'contentType' => 'image/jpeg', 'contentUrl' => $params['media_url']],
                    ['type' => 'TEXT', 'text' => $params['message']],
                ]
            ]
        ]]
    ];

    return $this->post('/mms/2/messages', $payload);
}
```

#### Authentication

```php
// API Key Header method (recommended)
'Authorization' => 'App ' . $this->apiKey
```

#### Response Format

```json
{
    "messages": [{
        "messageId": "abc123",
        "status": {
            "groupId": 1,
            "groupName": "PENDING",
            "id": 7,
            "name": "PENDING_ACCEPTED",
            "description": "Message accepted"
        }
    }]
}
```

---

## US Providers

| Provider | Status | MMS | Notes |
|----------|--------|-----|-------|
| Infobip | ✅ **Production** | Yes | Primary provider |
| Twilio | 🧪 Tested | Yes | Backup option |
| Bandwidth | ⚠️ Untested | Yes | Available |
| Telnyx | ⚠️ Untested | Yes | Available |
| SignalWire | ⚠️ Untested | Yes | Available |
| Plivo | ⚠️ Untested | Yes | Available |
| Nexmo/Vonage | ⚠️ Untested | No | Available |

### Twilio

**File**: `app/SmsProvider/Twilio.php`

```php
// Configuration
TWILIO_SID=xxx
TWILIO_AUTH_TOKEN=xxx
TWILIO_FROM=+1234567890
```

### Bandwidth

**File**: `app/SmsProvider/Bandwidth.php`

```php
// Configuration
BANDWIDTH_USER_ID=xxx
BANDWIDTH_API_TOKEN=xxx
BANDWIDTH_API_SECRET=xxx
```

### Telnyx

**File**: `app/SmsProvider/Telnyx.php`

```php
// Configuration
TELNYX_API_KEY=xxx
TELNYX_PROFILE_ID=xxx
```

### SignalWire

**File**: `app/SmsProvider/Signalwire.php`

```php
// Configuration
SIGNALWIRE_PROJECT_ID=xxx
SIGNALWIRE_API_TOKEN=xxx
SIGNALWIRE_SPACE_URL=xxx
```

---

## International Providers

| Provider | Status | Region | Notes |
|----------|--------|--------|-------|
| Nexmo/Vonage | ⚠️ Untested | Global | Enterprise option |
| Plivo | ⚠️ Untested | Global | Available |
| ClickSend | ⚠️ Untested | Global | Available |
| MessageBird | ⚠️ Untested | Global | Available |
| SMS Global | ⚠️ Untested | Global | Available |

### Nexmo (Vonage)

**File**: `app/SmsProvider/Nexmo.php`

### Plivo

**File**: `app/SmsProvider/Plivo.php`

### ClickSend

**File**: `app/SmsProvider/ClickSend.php`

### MessageBird

**File**: `app/SmsProvider/Message_bird.php`

### SMS Global

**File**: `app/SmsProvider/SmsGlobal.php`

---

## Regional Providers

All regional providers are **⚠️ Untested** - available for use but require verification.

### Africa
- `Africastalking.php` - Africa's Talking
- `BeemAfrica.php` - Beem Africa

### Asia
- `AdnSms.php` - ADN SMS (Bangladesh)
- `BulksmsBd.php` - Bulk SMS BD
- `GreenWebBD.php` - Green Web BD
- `ElitBuzzBD.php` - ElitBuzz BD
- `HutchLk.php` - Hutch Sri Lanka

### Europe
- `Tyntec.php` - Tyntec
- `Teletopiasms.php` - Teletopia

### Latin America
- `HablameV2.php` - Hablame SMS

---

## Provider Interface

All providers implement a common interface:

```php
interface SmsProviderInterface
{
    public function send(array $params): array;
    public function sendBulk(array $messages): array;
    public function getBalance(): float;
    public function getDeliveryStatus(string $messageId): array;
}
```

### Common Parameters

```php
$params = [
    'to' => '18176662444',        // Recipient (E.164 format)
    'message' => 'Hello!',         // Message text
    'sender_id' => 'COMPANY',      // Sender ID or number
    'media_url' => 'https://...',  // MMS media URL (optional)
    'schedule' => null,            // Scheduled time (optional)
];
```

---

## Provider Selection

### Gateway Configuration

Stored in `servers` table:

```php
Server::create([
    'name' => 'Infobip US',
    'type' => 'InfobipCustom',
    'settings' => json_encode([
        'api_key' => 'xxx',
        'base_url' => 'https://yp1yep.api.infobip.com',
    ]),
    'status' => 'active',
]);
```

### Dynamic Selection

```php
// In SendSms job
$gateway = Server::find($message->gateway_id);
$providerClass = 'App\\SmsProvider\\' . $gateway->type;
$provider = new $providerClass($gateway->settings);
$result = $provider->send($params);
```

---

## MMS Support

### Providers with MMS

| Provider | MMS Support | Max Size |
|----------|-------------|----------|
| Infobip | Yes | 1MB |
| Twilio | Yes | 5MB |
| Bandwidth | Yes | 3.75MB |
| Telnyx | Yes | 1MB |

### MMS Workflow

```
1. Upload file → MmsFileProcessor
2. Convert/optimize → LinodeObjectStorage
3. Get CDN URL
4. Send via provider with media_url
```

---

## Delivery Reports

### Webhook Configuration

Each provider sends delivery reports to:
- `POST /api/webhooks/{provider}/delivery`

### Status Mapping

```php
// Infobip status codes
$statusMap = [
    'PENDING_ACCEPTED' => 'pending',
    'PENDING_ENROUTE' => 'pending',
    'DELIVERED' => 'delivered',
    'REJECTED' => 'failed',
    'UNDELIVERABLE' => 'failed',
    'EXPIRED' => 'failed',
];
```

---

## Rate Limiting

### Per-Provider Limits

| Provider | Rate Limit |
|----------|------------|
| Infobip | 100/sec |
| Twilio | 1/sec (default) |
| Bandwidth | 60/sec |
| Telnyx | 100/sec |

### Handling

```php
// BatchSendSms handles rate limiting
public function handle(): void
{
    foreach ($this->messages->chunk($this->batchSize) as $batch) {
        $this->sendBatch($batch);
        sleep(1);  // Rate limit pause
    }
}
```

---

## Error Handling

### Common Errors

| Error | Cause | Solution |
|-------|-------|----------|
| Invalid number | Bad phone format | Validate E.164 |
| Insufficient balance | Low account balance | Top up account |
| Rate limited | Too many requests | Add delays |
| Invalid sender | Unregistered sender ID | Register sender |

### Retry Logic

```php
// In SendSms job
public $tries = 3;
public $backoff = [30, 60, 120];

public function failed(Throwable $e): void
{
    SmsQueue::where('id', $this->queueId)
        ->update([
            'status' => 'failed',
            'error' => $e->getMessage()
        ]);
}
```

---

## Adding New Provider

1. Create provider class in `app/SmsProvider/`
2. Implement `SmsProviderInterface`
3. Add to gateway type dropdown in admin
4. Configure credentials in server settings

```php
// Example: NewProvider.php
namespace App\SmsProvider;

class NewProvider implements SmsProviderInterface
{
    protected $apiKey;
    protected $baseUrl;

    public function __construct(array $settings)
    {
        $this->apiKey = $settings['api_key'];
        $this->baseUrl = $settings['base_url'];
    }

    public function send(array $params): array
    {
        // Implementation
    }
}
```

---

*Last Updated: January 7, 2026*
