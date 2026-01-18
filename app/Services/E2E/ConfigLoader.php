<?php

namespace App\Services\E2E;

use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Configuration loader for E2E tests
 *
 * Implements singleton pattern to cache config after first load.
 * Supports dot notation for accessing nested values.
 *
 * @see tests/Unit/Services/E2E/ConfigLoaderTest.php
 */
class ConfigLoader
{
    /**
     * Cached configuration data (singleton)
     */
    private static ?array $config = null;

    /**
     * Required configuration keys (dot notation)
     */
    private static array $requiredKeys = [
        'base_url',
        'test_account.email',
        'test_account.password',
        'test_phones',
        'alerts.email_recipients',
    ];

    /**
     * Load configuration from JSON file
     *
     * @param string $configPath Path to config file
     * @return array Configuration array
     * @throws RuntimeException If file not found, invalid JSON, or missing required keys
     */
    public static function load(string $configPath): array
    {
        // Return cached config if already loaded (singleton pattern)
        if (self::$config !== null) {
            return self::$config;
        }

        // Check file exists
        if (!File::exists($configPath)) {
            throw new RuntimeException(
                "E2E config file not found at: {$configPath}\n" .
                "Copy tests/e2e.config.example.json to tests/e2e.config.json and configure it."
            );
        }

        // Read and parse JSON
        $configContent = File::get($configPath);
        $config = json_decode($configContent, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException("Invalid JSON in config file: " . json_last_error_msg());
        }

        // Validate required keys
        self::validate($config);

        // Cache and return
        self::$config = $config;

        return $config;
    }

    /**
     * Validate configuration has all required keys
     *
     * @param array $config Configuration array
     * @throws RuntimeException If required key is missing
     */
    private static function validate(array $config): void
    {
        foreach (self::$requiredKeys as $key) {
            $value = data_get($config, $key);

            if ($value === null) {
                throw new RuntimeException("Missing required config key: {$key}");
            }

            // Special validation for arrays that must have at least one element
            if ($key === 'test_phones') {
                if (!is_array($value) || count($value) === 0) {
                    throw new RuntimeException("Config 'test_phones' must be array with at least one phone number");
                }
            }

            if ($key === 'alerts.email_recipients') {
                if (!is_array($value) || count($value) === 0) {
                    throw new RuntimeException("Config 'alerts.email_recipients' must be array with at least one email");
                }
            }
        }
    }

    /**
     * Get configuration value by dot notation
     *
     * @param string|null $key Dot notation key (e.g., 'test_account.email'), null returns entire config
     * @param mixed $default Default value if key not found
     * @param string|null $configPath Optional config path for auto-loading
     * @return mixed Configuration value or default
     */
    public static function get(?string $key, $default = null, ?string $configPath = null)
    {
        // Auto-load if not already loaded
        if (self::$config === null) {
            if ($configPath === null) {
                $configPath = base_path('tests/e2e.config.json');
            }
            self::load($configPath);
        }

        // Return entire config if key is null
        if ($key === null) {
            return self::$config;
        }

        return data_get(self::$config, $key, $default);
    }

    /**
     * Reset singleton cache (for testing)
     */
    public static function reset(): void
    {
        self::$config = null;
    }
}
