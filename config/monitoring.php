<?php

return [
    /*
    |--------------------------------------------------------------------------
    | System Monitoring Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration settings for the system health monitoring and alerting
    | system. These settings control metric collection, alert thresholds,
    | and notification preferences.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Metrics Collection Settings
    |--------------------------------------------------------------------------
    */
    'collection' => [
        'enabled' => env('MONITORING_ENABLED', true),
        'interval' => env('MONITORING_INTERVAL', 30), // seconds
        'retention_days' => env('MONITORING_RETENTION_DAYS', 90),
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Alert Thresholds
    |--------------------------------------------------------------------------
    | These are default thresholds that can be overridden per alert configuration
    */
    'thresholds' => [
        'cpu' => [
            'warning' => 80.0,
            'critical' => 95.0,
            'unit' => '%'
        ],
        'memory' => [
            'warning' => 85.0,
            'critical' => 95.0,
            'unit' => '%'
        ],
        'disk' => [
            'warning' => 85.0,
            'critical' => 95.0,
            'unit' => '%'
        ],
        'queue' => [
            'warning' => 100,
            'critical' => 500,
            'unit' => 'jobs'
        ],
        'webhook' => [
            'response_time' => [
                'warning' => 2000,
                'critical' => 5000,
                'unit' => 'ms'
            ],
            'failure_rate' => [
                'warning' => 5.0,
                'critical' => 15.0,
                'unit' => '%'
            ]
        ],
        'api' => [
            'response_time' => [
                'warning' => 1000,
                'critical' => 3000,
                'unit' => 'ms'
            ],
            'error_rate' => [
                'warning' => 2.0,
                'critical' => 10.0,
                'unit' => '%'
            ]
        ],
        'database' => [
            'query_time' => [
                'warning' => 500,
                'critical' => 2000,
                'unit' => 'ms'
            ],
            'connection_usage' => [
                'warning' => 80.0,
                'critical' => 95.0,
                'unit' => '%'
            ]
        ]
    ],

    /*
    |--------------------------------------------------------------------------
    | Health Score Weights
    |--------------------------------------------------------------------------
    | Weights for calculating overall system health score (0-100)
    */
    'health_weights' => [
        'cpu' => 0.25,
        'memory' => 0.25,
        'disk' => 0.15,
        'queue' => 0.15,
        'webhook' => 0.10,
        'api' => 0.10,
    ],

    /*
    |--------------------------------------------------------------------------
    | System Resource Monitoring
    |--------------------------------------------------------------------------
    */
    'system' => [
        'enable_cpu_monitoring' => true,
        'enable_memory_monitoring' => true,
        'enable_disk_monitoring' => true,
        'enable_load_monitoring' => true,
        'disk_paths' => [
            '/' => 'root',
            '/var/log' => 'logs',
            '/storage' => 'storage'
        ]
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue Monitoring
    |--------------------------------------------------------------------------
    */
    'queue' => [
        'connections' => ['redis'],
        'queues' => ['default', 'sms', 'mms'],
        'failed_job_threshold' => 10,
    ],

    /*
    |--------------------------------------------------------------------------
    | Database Monitoring
    |--------------------------------------------------------------------------
    */
    'database' => [
        'connections' => ['mysql'],
        'slow_query_threshold' => 1000, // milliseconds
        'enable_query_monitoring' => true,
        'monitor_connections' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Webhook Monitoring
    |--------------------------------------------------------------------------
    */
    'webhooks' => [
        'enable_health_checks' => true,
        'timeout' => 10, // seconds
        'test_endpoints' => [
            'infobip_sms' => '/api/webhooks/infobip/sms/delivery',
            'infobip_mms' => '/api/webhooks/infobip/mms/delivery',
        ]
    ],

    /*
    |--------------------------------------------------------------------------
    | API Monitoring
    |--------------------------------------------------------------------------
    */
    'api' => [
        'infobip' => [
            'monitor_rate_limits' => true,
            'monitor_response_times' => true,
            'monitor_error_rates' => true,
            'endpoints' => [
                'sms' => '/sms/2/text/advanced',
                'mms' => '/mms/2/messages',
                'numbers' => '/numbers/1/numbers'
            ]
        ]
    ],

    /*
    |--------------------------------------------------------------------------
    | Notification Settings
    |--------------------------------------------------------------------------
    */
    'notifications' => [
        'channels' => [
            'email' => [
                'enabled' => env('ALERT_EMAIL_ENABLED', true),
                'recipients' => explode(',', env('ALERT_EMAIL_RECIPIENTS', 'admin@nexus-sms.com')),
                'from_address' => env('ALERT_EMAIL_FROM', 'alerts@nexus-sms.com'),
                'from_name' => env('ALERT_EMAIL_FROM_NAME', 'Nexus SMS Alerts'),
            ],
            'sms' => [
                'enabled' => env('ALERT_SMS_ENABLED', false),
                'recipients' => explode(',', env('ALERT_SMS_RECIPIENTS', '')),
                'gateway' => env('ALERT_SMS_GATEWAY', 'infobip_custom'),
            ],
            'slack' => [
                'enabled' => env('ALERT_SLACK_ENABLED', false),
                'webhook_url' => env('ALERT_SLACK_WEBHOOK', ''),
                'channel' => env('ALERT_SLACK_CHANNEL', '#alerts'),
                'username' => env('ALERT_SLACK_USERNAME', 'Nexus SMS Monitor'),
            ],
            'webhook' => [
                'enabled' => env('ALERT_WEBHOOK_ENABLED', false),
                'url' => env('ALERT_WEBHOOK_URL', ''),
                'secret' => env('ALERT_WEBHOOK_SECRET', ''),
            ],
        ],

        /*
        |--------------------------------------------------------------------------
        | Escalation Settings
        |--------------------------------------------------------------------------
        */
        'escalation' => [
            'enabled' => env('ALERT_ESCALATION_ENABLED', true),
            'delay_minutes' => env('ALERT_ESCALATION_DELAY', 15),
            'max_attempts' => env('ALERT_ESCALATION_MAX_ATTEMPTS', 3),
            'channels' => ['email', 'sms'], // Channels to use for escalation
        ],

        /*
        |--------------------------------------------------------------------------
        | Rate Limiting
        |--------------------------------------------------------------------------
        */
        'rate_limiting' => [
            'enabled' => true,
            'max_per_hour' => 10, // Maximum alerts per hour for same type
            'cooldown_minutes' => 30, // Cooldown between same alerts
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Dashboard Settings
    |--------------------------------------------------------------------------
    */
    'dashboard' => [
        'refresh_interval' => 30, // seconds
        'chart_data_points' => 100,
        'default_time_range' => '24h',
        'enable_real_time' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Performance Settings
    |--------------------------------------------------------------------------
    */
    'performance' => [
        'cache_metrics' => true,
        'cache_ttl' => 60, // seconds
        'batch_size' => 100, // records to process at once
        'max_execution_time' => 300, // seconds
    ],
];