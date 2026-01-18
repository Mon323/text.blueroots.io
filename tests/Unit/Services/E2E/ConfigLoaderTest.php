<?php

namespace Tests\Unit\Services\E2E;

use Tests\TestCase;
use App\Services\E2E\ConfigLoader;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Unit tests for ConfigLoader class
 *
 * TDD RED PHASE: These tests are written BEFORE the implementation.
 * They should all FAIL until ConfigLoader is implemented.
 *
 * @see thoughts/shared/plans/2026-01-14-e2e-testing-implementation-plan.md (Task 1.4)
 */
class ConfigLoaderTest extends TestCase
{
    /**
     * Path to test config directory
     */
    protected string $testConfigDir;

    /**
     * Path to test config file
     */
    protected string $testConfigPath;

    /**
     * Set up test environment
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Use a temporary directory for test config files
        $this->testConfigDir = storage_path('app/tests/e2e-config-test');
        $this->testConfigPath = $this->testConfigDir . '/e2e.config.json';

        // Create test directory
        if (!File::isDirectory($this->testConfigDir)) {
            File::makeDirectory($this->testConfigDir, 0755, true);
        }

        // Reset singleton state before each test
        $this->resetConfigLoaderState();
    }

    /**
     * Clean up after each test
     */
    protected function tearDown(): void
    {
        // Clean up test config files
        if (File::isDirectory($this->testConfigDir)) {
            File::deleteDirectory($this->testConfigDir);
        }

        // Reset singleton state
        $this->resetConfigLoaderState();

        parent::tearDown();
    }

    /**
     * Reset ConfigLoader singleton state using reflection
     */
    protected function resetConfigLoaderState(): void
    {
        // Use reflection to reset the static $config property
        try {
            $reflection = new \ReflectionClass(ConfigLoader::class);
            $property = $reflection->getProperty('config');
            $property->setAccessible(true);
            $property->setValue(null, null);
        } catch (\ReflectionException $e) {
            // Class may not exist yet (TDD RED phase)
        }
    }

    /**
     * Create a valid test config file
     */
    protected function createValidConfig(): void
    {
        $config = [
            'base_url' => 'https://text.blueroots.io',
            'test_account' => [
                'email' => 'test@example.com',
                'password' => 'secret123',
                'customer_id' => 1,
            ],
            'test_phones' => ['+15551234567', '+15559876543'],
            'alerts' => [
                'email_recipients' => ['admin@example.com'],
                'email_from' => 'tests@example.com',
            ],
            'timeouts' => [
                'queue_processing_max' => 300,
                'queue_polling_interval' => 10,
                'dlr_wait_max' => 120,
                'page_load' => 30,
            ],
            'execution' => [
                'parallel' => false,
                'headless' => true,
                'screenshot_on_failure' => true,
                'full_trace' => true,
            ],
            'cleanup' => [
                'enabled' => true,
                'ttl_hours' => 24,
                'artifact_retention_days' => 7,
            ],
        ];

        File::put($this->testConfigPath, json_encode($config, JSON_PRETTY_PRINT));
    }

    // =========================================================================
    // Test: Load config from file
    // =========================================================================

    /** @test */
    public function test_load_returns_array_from_valid_config_file()
    {
        // Arrange
        $this->createValidConfig();

        // Act - using mock path injection (need to add this capability to ConfigLoader)
        $config = ConfigLoader::load($this->testConfigPath);

        // Assert
        $this->assertIsArray($config);
        $this->assertArrayHasKey('base_url', $config);
        $this->assertArrayHasKey('test_account', $config);
        $this->assertArrayHasKey('test_phones', $config);
        $this->assertArrayHasKey('alerts', $config);
    }

    /** @test */
    public function test_load_parses_json_correctly()
    {
        // Arrange
        $this->createValidConfig();

        // Act
        $config = ConfigLoader::load($this->testConfigPath);

        // Assert
        $this->assertEquals('https://text.blueroots.io', $config['base_url']);
        $this->assertEquals('test@example.com', $config['test_account']['email']);
        $this->assertCount(2, $config['test_phones']);
    }

    // =========================================================================
    // Test: Validate required config keys present
    // =========================================================================

    /** @test */
    public function test_validates_base_url_is_present()
    {
        // Arrange - create config without base_url
        $config = [
            'test_account' => ['email' => 'test@example.com', 'password' => 'pass'],
            'test_phones' => ['+15551234567'],
            'alerts' => ['email_recipients' => ['admin@example.com']],
        ];
        File::put($this->testConfigPath, json_encode($config));

        // Assert
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('base_url');

        // Act
        ConfigLoader::load($this->testConfigPath);
    }

    /** @test */
    public function test_validates_test_account_email_is_present()
    {
        // Arrange - create config without test_account.email
        $config = [
            'base_url' => 'https://example.com',
            'test_account' => ['password' => 'pass'],
            'test_phones' => ['+15551234567'],
            'alerts' => ['email_recipients' => ['admin@example.com']],
        ];
        File::put($this->testConfigPath, json_encode($config));

        // Assert
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('test_account.email');

        // Act
        ConfigLoader::load($this->testConfigPath);
    }

    /** @test */
    public function test_validates_test_account_password_is_present()
    {
        // Arrange - create config without test_account.password
        $config = [
            'base_url' => 'https://example.com',
            'test_account' => ['email' => 'test@example.com'],
            'test_phones' => ['+15551234567'],
            'alerts' => ['email_recipients' => ['admin@example.com']],
        ];
        File::put($this->testConfigPath, json_encode($config));

        // Assert
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('test_account.password');

        // Act
        ConfigLoader::load($this->testConfigPath);
    }

    /** @test */
    public function test_validates_test_phones_is_present()
    {
        // Arrange - create config without test_phones
        $config = [
            'base_url' => 'https://example.com',
            'test_account' => ['email' => 'test@example.com', 'password' => 'pass'],
            'alerts' => ['email_recipients' => ['admin@example.com']],
        ];
        File::put($this->testConfigPath, json_encode($config));

        // Assert
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('test_phones');

        // Act
        ConfigLoader::load($this->testConfigPath);
    }

    /** @test */
    public function test_validates_test_phones_is_array_with_at_least_one_number()
    {
        // Arrange - create config with empty test_phones array
        $config = [
            'base_url' => 'https://example.com',
            'test_account' => ['email' => 'test@example.com', 'password' => 'pass'],
            'test_phones' => [],
            'alerts' => ['email_recipients' => ['admin@example.com']],
        ];
        File::put($this->testConfigPath, json_encode($config));

        // Assert
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('test_phones');

        // Act
        ConfigLoader::load($this->testConfigPath);
    }

    /** @test */
    public function test_validates_alerts_email_recipients_is_present()
    {
        // Arrange - create config without alerts.email_recipients
        $config = [
            'base_url' => 'https://example.com',
            'test_account' => ['email' => 'test@example.com', 'password' => 'pass'],
            'test_phones' => ['+15551234567'],
            'alerts' => ['email_from' => 'tests@example.com'],
        ];
        File::put($this->testConfigPath, json_encode($config));

        // Assert
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('alerts.email_recipients');

        // Act
        ConfigLoader::load($this->testConfigPath);
    }

    /** @test */
    public function test_validates_alerts_email_recipients_is_array_with_at_least_one_email()
    {
        // Arrange - create config with empty email_recipients array
        $config = [
            'base_url' => 'https://example.com',
            'test_account' => ['email' => 'test@example.com', 'password' => 'pass'],
            'test_phones' => ['+15551234567'],
            'alerts' => ['email_recipients' => []],
        ];
        File::put($this->testConfigPath, json_encode($config));

        // Assert
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('alerts.email_recipients');

        // Act
        ConfigLoader::load($this->testConfigPath);
    }

    // =========================================================================
    // Test: Throw exception if config file missing
    // =========================================================================

    /** @test */
    public function test_throws_exception_when_config_file_not_found()
    {
        // Arrange
        $nonExistentPath = $this->testConfigDir . '/nonexistent.json';

        // Assert
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('not found');

        // Act
        ConfigLoader::load($nonExistentPath);
    }

    /** @test */
    public function test_exception_message_includes_file_path_when_not_found()
    {
        // Arrange
        $nonExistentPath = $this->testConfigDir . '/missing-config.json';

        // Act & Assert
        try {
            ConfigLoader::load($nonExistentPath);
            $this->fail('Expected RuntimeException was not thrown');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('missing-config.json', $e->getMessage());
        }
    }

    // =========================================================================
    // Test: Throw exception if JSON invalid
    // =========================================================================

    /** @test */
    public function test_throws_exception_for_invalid_json()
    {
        // Arrange - write invalid JSON
        File::put($this->testConfigPath, '{ invalid json content }');

        // Assert
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid JSON');

        // Act
        ConfigLoader::load($this->testConfigPath);
    }

    /** @test */
    public function test_throws_exception_for_malformed_json_syntax()
    {
        // Arrange - write JSON with syntax error (trailing comma)
        File::put($this->testConfigPath, '{"base_url": "https://example.com",}');

        // Assert
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid JSON');

        // Act
        ConfigLoader::load($this->testConfigPath);
    }

    /** @test */
    public function test_throws_exception_for_empty_file()
    {
        // Arrange - write empty file
        File::put($this->testConfigPath, '');

        // Assert
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid JSON');

        // Act
        ConfigLoader::load($this->testConfigPath);
    }

    // =========================================================================
    // Test: Get config value by dot notation
    // =========================================================================

    /** @test */
    public function test_get_returns_value_by_dot_notation()
    {
        // Arrange
        $this->createValidConfig();
        ConfigLoader::load($this->testConfigPath);

        // Act
        $email = ConfigLoader::get('test_account.email');

        // Assert
        $this->assertEquals('test@example.com', $email);
    }

    /** @test */
    public function test_get_returns_nested_value_by_dot_notation()
    {
        // Arrange
        $this->createValidConfig();
        ConfigLoader::load($this->testConfigPath);

        // Act
        $queueMax = ConfigLoader::get('timeouts.queue_processing_max');

        // Assert
        $this->assertEquals(300, $queueMax);
    }

    /** @test */
    public function test_get_returns_default_when_key_not_found()
    {
        // Arrange
        $this->createValidConfig();
        ConfigLoader::load($this->testConfigPath);

        // Act
        $value = ConfigLoader::get('nonexistent.key', 'default_value');

        // Assert
        $this->assertEquals('default_value', $value);
    }

    /** @test */
    public function test_get_returns_null_when_key_not_found_and_no_default()
    {
        // Arrange
        $this->createValidConfig();
        ConfigLoader::load($this->testConfigPath);

        // Act
        $value = ConfigLoader::get('nonexistent.key');

        // Assert
        $this->assertNull($value);
    }

    /** @test */
    public function test_get_returns_array_for_nested_object()
    {
        // Arrange
        $this->createValidConfig();
        ConfigLoader::load($this->testConfigPath);

        // Act
        $testAccount = ConfigLoader::get('test_account');

        // Assert
        $this->assertIsArray($testAccount);
        $this->assertArrayHasKey('email', $testAccount);
        $this->assertArrayHasKey('password', $testAccount);
    }

    /** @test */
    public function test_get_returns_entire_config_when_key_is_null()
    {
        // Arrange
        $this->createValidConfig();
        ConfigLoader::load($this->testConfigPath);

        // Act
        $config = ConfigLoader::get(null);

        // Assert
        $this->assertIsArray($config);
        $this->assertArrayHasKey('base_url', $config);
    }

    /** @test */
    public function test_get_auto_loads_config_if_not_loaded()
    {
        // Arrange
        $this->createValidConfig();
        // Note: ConfigLoader should auto-load when get() is called
        // This test verifies lazy loading behavior

        // Act - call get() without explicitly calling load() first
        // This requires ConfigLoader to know the default path or accept it
        $result = ConfigLoader::get('base_url', null, $this->testConfigPath);

        // Assert
        $this->assertEquals('https://text.blueroots.io', $result);
    }

    // =========================================================================
    // Test: Singleton pattern (config loaded once)
    // =========================================================================

    /** @test */
    public function test_singleton_returns_same_config_on_multiple_loads()
    {
        // Arrange
        $this->createValidConfig();

        // Act
        $config1 = ConfigLoader::load($this->testConfigPath);
        $config2 = ConfigLoader::load($this->testConfigPath);

        // Assert - should be the exact same array reference
        $this->assertSame($config1, $config2);
    }

    /** @test */
    public function test_singleton_does_not_reread_file_on_subsequent_calls()
    {
        // Arrange
        $this->createValidConfig();
        ConfigLoader::load($this->testConfigPath);

        // Modify the file after initial load
        $modifiedConfig = [
            'base_url' => 'https://modified.example.com',
            'test_account' => ['email' => 'modified@example.com', 'password' => 'modified'],
            'test_phones' => ['+15559999999'],
            'alerts' => ['email_recipients' => ['modified@example.com']],
        ];
        File::put($this->testConfigPath, json_encode($modifiedConfig));

        // Act - load again (should return cached version)
        $config = ConfigLoader::load($this->testConfigPath);

        // Assert - should still have original values, not modified
        $this->assertEquals('https://text.blueroots.io', $config['base_url']);
        $this->assertNotEquals('https://modified.example.com', $config['base_url']);
    }

    /** @test */
    public function test_reset_clears_singleton_cache()
    {
        // Arrange
        $this->createValidConfig();
        ConfigLoader::load($this->testConfigPath);

        // Modify the file
        $modifiedConfig = [
            'base_url' => 'https://new.example.com',
            'test_account' => ['email' => 'new@example.com', 'password' => 'newpass'],
            'test_phones' => ['+15558888888'],
            'alerts' => ['email_recipients' => ['new@example.com']],
        ];
        File::put($this->testConfigPath, json_encode($modifiedConfig));

        // Act - reset the singleton and reload
        ConfigLoader::reset();
        $config = ConfigLoader::load($this->testConfigPath);

        // Assert - should now have the modified values
        $this->assertEquals('https://new.example.com', $config['base_url']);
    }

    // =========================================================================
    // Test: Edge cases
    // =========================================================================

    /** @test */
    public function test_handles_unicode_values_in_config()
    {
        // Arrange
        $config = [
            'base_url' => 'https://example.com',
            'test_account' => ['email' => 'test@example.com', 'password' => 'pass'],
            'test_phones' => ['+15551234567'],
            'alerts' => ['email_recipients' => ['admin@example.com']],
            'custom_message' => 'Hello World - Hola Mundo - Bonjour le Monde',
        ];
        File::put($this->testConfigPath, json_encode($config, JSON_UNESCAPED_UNICODE));

        // Act
        $loadedConfig = ConfigLoader::load($this->testConfigPath);

        // Assert
        $this->assertStringContainsString('Hola', $loadedConfig['custom_message']);
    }

    /** @test */
    public function test_handles_numeric_values_correctly()
    {
        // Arrange
        $config = [
            'base_url' => 'https://example.com',
            'test_account' => ['email' => 'test@example.com', 'password' => 'pass', 'customer_id' => 12345],
            'test_phones' => ['+15551234567'],
            'alerts' => ['email_recipients' => ['admin@example.com']],
            'timeouts' => ['max_wait' => 300],
        ];
        File::put($this->testConfigPath, json_encode($config));

        // Act
        ConfigLoader::load($this->testConfigPath);
        $customerId = ConfigLoader::get('test_account.customer_id');
        $maxWait = ConfigLoader::get('timeouts.max_wait');

        // Assert
        $this->assertIsInt($customerId);
        $this->assertEquals(12345, $customerId);
        $this->assertIsInt($maxWait);
        $this->assertEquals(300, $maxWait);
    }

    /** @test */
    public function test_handles_boolean_values_correctly()
    {
        // Arrange
        $config = [
            'base_url' => 'https://example.com',
            'test_account' => ['email' => 'test@example.com', 'password' => 'pass'],
            'test_phones' => ['+15551234567'],
            'alerts' => ['email_recipients' => ['admin@example.com']],
            'execution' => ['headless' => true, 'parallel' => false],
        ];
        File::put($this->testConfigPath, json_encode($config));

        // Act
        ConfigLoader::load($this->testConfigPath);
        $headless = ConfigLoader::get('execution.headless');
        $parallel = ConfigLoader::get('execution.parallel');

        // Assert
        $this->assertTrue($headless);
        $this->assertFalse($parallel);
    }
}
