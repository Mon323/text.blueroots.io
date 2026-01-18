# Security Considerations

## Overview

This document covers security implementations, vulnerabilities addressed, and best practices.

## Recent Security Incidents

### MySQL Ransomware Attack (January 6, 2026)

**Incident**: MySQL port 3306 was exposed to the internet, allowing attackers to access and ransom the database.

**Full Details**: See `/opt/nexus-sms/SECURITY_FIXES.md` for complete incident report.

**Resolution**:
- Port 3306 closed to external access
- Database restored from backup
- MySQL now only accessible within Docker network
- UFW firewall rules updated

**Prevention**:
```yaml
# docker-compose.yml - MySQL NOT exposed
mysql:
  ports: []  # No external port mapping
  networks:
    - internal
```

**Verification**:
```bash
# Confirm MySQL is not externally accessible
sudo netstat -tlnp | grep 3306  # Should show 127.0.0.1 only
sudo ufw status | grep 3306     # Should show DENY
```

---

## Authentication & Authorization

### Customer Authentication

- Session-based authentication via Laravel
- Password hashing with bcrypt (cost factor 10)
- Email verification required
- Account lockout after failed attempts

### Two-Factor Authentication (2FA)

| Feature | Status | Notes |
|---------|--------|-------|
| Admin 2FA | ❌ Not Implemented | Not currently available |
| Customer 2FA | ❌ Not Implemented | Not currently available |
| API Key Auth | ✅ Available | Token-based API access |
| OAuth 2.0 | ❌ Not Implemented | Planned for future |

**Recommendation**: Implement Google Authenticator (TOTP) for admin accounts using `pragmarx/google2fa-laravel` package.

### API Authentication

```php
// Token-based authentication
Route::middleware(['auth:api'])->group(function () {
    // Protected API routes
});
```

### Gateway Authorization

**File**: `app/Traits/ValidatesGatewayAuthorization.php`

Multi-layer authorization for SMS gateway access:

```php
public function isAuthorizedForGateway(int $customerId, int $gatewayId): bool
{
    // 1. Check approved sender IDs
    // 2. Check historical usage
    // 3. Check global gateway access
    return $authorized;
}
```

---

## Webhook Security

### Signature Validation

**File**: `app/Http/Controllers/WebhookController.php`

```php
protected function validateSignature(Request $request): bool
{
    $signature = $request->header('X-Infobip-Signature');
    $payload = $request->getContent();
    $secret = config('services.infobip.webhook_secret');

    $expected = hash_hmac('sha256', $payload, $secret);

    return hash_equals($expected, $signature);  // Timing-safe comparison
}
```

### IP Whitelisting

```php
protected $infobipIps = [
    '185.255.9.0/24',
    '185.255.10.0/24',
    // ... Infobip IP ranges
];

protected function validateIp(Request $request): bool
{
    if (app()->environment('production')) {
        return $this->isInfobipIp($request->ip());
    }
    return true;
}
```

---

## Input Validation

### Phone Number Validation

**File**: `app/Services/PhoneValidationService.php`

```php
public function isValidTenDigitFormat(string $phone): bool
{
    // nxxnxxxxxx format (first digit of area code and exchange must be 2-9)
    return preg_match('/^[2-9]\d{2}[2-9]\d{6}$/', $phone);
}

public function normalizePhoneNumber(string $phone): string
{
    // Remove all non-digits
    $digits = preg_replace('/\D/', '', $phone);

    // Remove leading 1 if 11 digits
    if (strlen($digits) === 11 && $digits[0] === '1') {
        $digits = substr($digits, 1);
    }

    return $digits;
}
```

### XSS Prevention

**File**: `resources/views/admin/settings/api_form.blade.php`

```javascript
// Client-side sanitization
function sanitizeInput(value) {
    return value.replace(/[^a-zA-Z0-9-]/g, '').substring(0, 50);
}
```

### SQL Injection Prevention

- All queries use Eloquent ORM with parameter binding
- No raw SQL queries with user input

```php
// Safe query with binding
$messages = MessageLog::where('customer_id', $customerId)
    ->where('status', $status)
    ->get();
```

---

## Sensitive Data Protection

### Credential Logging

**Fixed**: API keys and passwords removed from all log outputs.

```php
// Before (insecure)
Log::debug('Infobip config', ['api_key' => $this->apiKey]);

// After (secure)
Log::debug('Infobip config loaded', ['has_key' => !empty($this->apiKey)]);
```

### Environment Variables

Sensitive data stored in `.env`, never in code:

```bash
INFOBIP_API_KEY=xxx
DB_PASSWORD=xxx
REDIS_PASSWORD=xxx
LINODE_SECRET_KEY=xxx
```

### Database Encryption

Ready for implementation:
- API keys can be encrypted at rest
- Customer data encryption available

---

## Rate Limiting

### API Endpoints

```php
// routes/api.php
Route::middleware(['throttle:60,1'])->group(function () {
    // 60 requests per minute
});
```

### Webhook Endpoints

```php
// Webhook rate limiting
Route::middleware(['throttle:1000,1'])->group(function () {
    Route::post('webhooks/infobip/sms/delivery', ...);
});
```

---

## CSRF Protection

All web forms include CSRF tokens:

```blade
<form method="POST">
    @csrf
    <!-- form fields -->
</form>
```

---

## SSL/TLS Configuration

### Nginx SSL Settings

```nginx
ssl_protocols TLSv1.2 TLSv1.3;
ssl_ciphers ECDHE-ECDSA-AES128-GCM-SHA256:ECDHE-RSA-AES128-GCM-SHA256;
ssl_prefer_server_ciphers off;
```

### Security Headers

```nginx
add_header X-Frame-Options "SAMEORIGIN" always;
add_header X-Content-Type-Options "nosniff" always;
add_header X-XSS-Protection "1; mode=block" always;
add_header Strict-Transport-Security "max-age=31536000" always;
```

---

## File Upload Security

### Allowed Types

```php
$allowedMimes = [
    'image/jpeg',
    'image/png',
    'image/gif',
    'video/mp4',
    'audio/mpeg',
];
```

### Size Limits

```php
// PHP configuration
upload_max_filesize = 50M
post_max_size = 50M

// Nginx configuration
client_max_body_size 50M;
```

### File Validation

```php
public function validateFile(UploadedFile $file): bool
{
    // Check MIME type
    if (!in_array($file->getMimeType(), $this->allowedMimes)) {
        return false;
    }

    // Check file size
    if ($file->getSize() > 50 * 1024 * 1024) {
        return false;
    }

    // Verify file contents match extension
    return $this->verifyFileContents($file);
}
```

---

## Session Security

### Configuration

```php
// config/session.php
'secure' => true,           // HTTPS only
'http_only' => true,        // No JavaScript access
'same_site' => 'lax',       // CSRF protection
'lifetime' => 120,          // 2 hour timeout
```

---

## Database Security

### Connection Security

- MySQL only accessible within Docker network
- No external port exposure
- Strong passwords required

### Backup Security

- Encrypted backups
- Secure backup storage
- Regular backup testing

---

## Audit Logging

### Security Events Logged

- Login attempts (success/failure)
- Gateway authorization failures
- Webhook signature failures
- API rate limit violations
- Admin actions

```php
Log::channel('security')->info('Gateway authorization failed', [
    'customer_id' => $customerId,
    'gateway_id' => $gatewayId,
    'ip' => request()->ip(),
]);
```

---

## Security Checklist

### Production Deployment

- [ ] `APP_DEBUG=false`
- [ ] `APP_ENV=production`
- [ ] Strong database passwords
- [ ] MySQL port not exposed
- [ ] SSL certificates valid
- [ ] Security headers enabled
- [ ] Rate limiting configured
- [ ] Webhook signatures validated
- [ ] Logs don't contain credentials
- [ ] Regular security updates

### Ongoing Maintenance

- [ ] Monitor failed login attempts
- [ ] Review audit logs weekly
- [ ] Update dependencies monthly
- [ ] Rotate API keys quarterly
- [ ] Test backup restoration
- [ ] Security vulnerability scanning

---

*Last Updated: January 7, 2026*
