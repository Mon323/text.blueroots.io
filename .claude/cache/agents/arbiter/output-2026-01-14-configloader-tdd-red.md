# Validation Report: ConfigLoader TDD RED Phase

**Generated:** 2026-01-14T21:15:00Z
**Phase:** TDD RED (Failing Tests Written)
**Component:** `App\Services\E2E\ConfigLoader`

## Overall Status: RED (Expected)

This is the TDD RED phase - tests are written BEFORE implementation. All tests failing is the EXPECTED outcome.

## Test Summary

| Category | Total | Passed | Failed | Skipped |
|----------|-------|--------|--------|---------|
| Unit | 27 | 0 | 27 | 0 |
| Integration | 0 | 0 | 0 | 0 |

## Test Execution

### Command
```bash
sudo docker compose exec -T app php artisan test --filter=ConfigLoaderTest
```

### Output Summary
```
Tests:    27 failed (11 assertions)
Duration: 1.59s

Error: Class "App\Services\E2E\ConfigLoader" not found
```

## Test File Created

**Location:** `/opt/nexus-sms/nexus-sms/tests/Unit/Services/E2E/ConfigLoaderTest.php`

### Tests Implemented (27 total)

#### Load Config from File (2 tests)
| Test Name | Purpose |
|-----------|---------|
| `test_load_returns_array_from_valid_config_file` | Verify load() returns array from valid JSON |
| `test_load_parses_json_correctly` | Verify JSON values are parsed correctly |

#### Validate Required Config Keys (7 tests)
| Test Name | Purpose |
|-----------|---------|
| `test_validates_base_url_is_present` | Throw RuntimeException if base_url missing |
| `test_validates_test_account_email_is_present` | Throw RuntimeException if test_account.email missing |
| `test_validates_test_account_password_is_present` | Throw RuntimeException if test_account.password missing |
| `test_validates_test_phones_is_present` | Throw RuntimeException if test_phones missing |
| `test_validates_test_phones_is_array_with_at_least_one_number` | Throw RuntimeException if test_phones empty |
| `test_validates_alerts_email_recipients_is_present` | Throw RuntimeException if alerts.email_recipients missing |
| `test_validates_alerts_email_recipients_is_array_with_at_least_one_email` | Throw RuntimeException if email_recipients empty |

#### Config File Missing (2 tests)
| Test Name | Purpose |
|-----------|---------|
| `test_throws_exception_when_config_file_not_found` | Throw RuntimeException if file doesn't exist |
| `test_exception_message_includes_file_path_when_not_found` | Exception message should include file path |

#### Invalid JSON (3 tests)
| Test Name | Purpose |
|-----------|---------|
| `test_throws_exception_for_invalid_json` | Throw RuntimeException for malformed JSON |
| `test_throws_exception_for_malformed_json_syntax` | Handle JSON syntax errors (trailing comma) |
| `test_throws_exception_for_empty_file` | Handle empty config file |

#### Dot Notation Access (7 tests)
| Test Name | Purpose |
|-----------|---------|
| `test_get_returns_value_by_dot_notation` | `get('test_account.email')` returns value |
| `test_get_returns_nested_value_by_dot_notation` | Deep nesting works |
| `test_get_returns_default_when_key_not_found` | Default value returned for missing key |
| `test_get_returns_null_when_key_not_found_and_no_default` | Null returned when no default |
| `test_get_returns_array_for_nested_object` | Can retrieve entire nested objects |
| `test_get_returns_entire_config_when_key_is_null` | `get(null)` returns full config |
| `test_get_auto_loads_config_if_not_loaded` | Lazy loading behavior |

#### Singleton Pattern (3 tests)
| Test Name | Purpose |
|-----------|---------|
| `test_singleton_returns_same_config_on_multiple_loads` | Multiple load() calls return same instance |
| `test_singleton_does_not_reread_file_on_subsequent_calls` | File not re-read after initial load |
| `test_reset_clears_singleton_cache` | `reset()` method clears cached config |

#### Edge Cases (3 tests)
| Test Name | Purpose |
|-----------|---------|
| `test_handles_unicode_values_in_config` | Unicode characters preserved |
| `test_handles_numeric_values_correctly` | Numbers not converted to strings |
| `test_handles_boolean_values_correctly` | Booleans preserved as true/false |

## Implementation Requirements

Based on the tests, the `ConfigLoader` class must:

### Required Static Methods
```php
public static function load(?string $path = null): array
public static function get(?string $key, mixed $default = null, ?string $path = null): mixed
public static function reset(): void
```

### Required Behaviors

1. **File Loading**
   - Accept optional path parameter (default: `base_path('tests/e2e.config.json')`)
   - Throw `RuntimeException` if file not found (message includes path)
   - Throw `RuntimeException` if JSON invalid (message includes "Invalid JSON")

2. **Validation**
   - Required keys: `base_url`, `test_account.email`, `test_account.password`, `test_phones`, `alerts.email_recipients`
   - `test_phones` must be non-empty array
   - `alerts.email_recipients` must be non-empty array
   - Throw `RuntimeException` with key name in message if validation fails

3. **Dot Notation Access**
   - Use Laravel's `data_get()` helper or equivalent
   - Support arbitrarily deep nesting
   - Return default value (or null) for missing keys

4. **Singleton Pattern**
   - Cache config in static property
   - Return cached config on subsequent calls
   - `reset()` clears cache for testing

## Acceptance Criteria

| Criterion | Status | Evidence |
|-----------|--------|----------|
| Load config from tests/e2e.config.json | PENDING | Tests written: `test_load_returns_array_from_valid_config_file`, `test_load_parses_json_correctly` |
| Validate required config keys present | PENDING | Tests written: 7 validation tests |
| Throw exception if config file missing | PENDING | Tests written: `test_throws_exception_when_config_file_not_found`, `test_exception_message_includes_file_path_when_not_found` |
| Throw exception if JSON invalid | PENDING | Tests written: 3 invalid JSON tests |
| Throw exception if required keys missing | PENDING | Tests written: Covered by validation tests |
| Get config value by dot notation | PENDING | Tests written: 7 dot notation tests |
| Singleton pattern (config loaded once) | PENDING | Tests written: 3 singleton tests |

## Recommendations

### Next Step: GREEN Phase
Implement `App\Services\E2E\ConfigLoader` class at:
```
/opt/nexus-sms/nexus-sms/app/Services/E2E/ConfigLoader.php
```

### Implementation Skeleton
```php
<?php

namespace App\Services\E2E;

use Illuminate\Support\Facades\File;
use RuntimeException;

class ConfigLoader
{
    private static ?array $config = null;

    public static function load(?string $path = null): array
    {
        // TODO: Implement
    }

    public static function get(?string $key, mixed $default = null, ?string $path = null): mixed
    {
        // TODO: Implement
    }

    public static function reset(): void
    {
        self::$config = null;
    }

    private static function validate(array $config): void
    {
        // TODO: Implement
    }
}
```

### Reference
Implementation plan: `thoughts/shared/plans/2026-01-14-e2e-testing-implementation-plan.md` (Task 1.4)

---

**TDD Cycle Status:** RED -> GREEN (next) -> REFACTOR
