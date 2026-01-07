<?php

return [
    'namespace' => 'Modules',
    'paths' => [
        'modules' => base_path('Modules'),
        'assets' => public_path('modules'),
        'migration' => base_path('database/migrations'),
        'generator' => [
            'config' => base_path('Modules'),
            'migration' => base_path('Modules/*/Database/Migrations'),
            'seeder' => base_path('Modules/*/Database/Seeders'),
            'factory' => base_path('Modules/*/Database/factories'),
            'model' => base_path('Modules/*/Entities'),
            'routes' => base_path('Modules/*/Routes/web.php'),
            'controller' => base_path('Modules/*/Http/Controllers'),
            'middleware' => base_path('Modules/*/Http/Middleware'),
            'request' => base_path('Modules/*/Http/Requests'),
            'provider' => base_path('Modules/*/Http/Providers'),
            'assets' => base_path('Modules/*/Resources/assets'),
            'lang' => base_path('Modules/*/Resources/lang'),
            'views' => base_path('Modules/*/Resources/views'),
            'test' => base_path('Modules/*/Tests/Unit'),
            'test-feature' => base_path('Modules/*/Tests/Feature'),
        ],
    ],
    'scan' => [
        'enabled' => false,
        'paths' => [
            base_path('vendor/*/*'),
        ],
    ],
    'composer' => [
        'vendor' => 'nwidart',
        'author' => [
            'name' => 'Nicolas Widart',
            'email' => 'n.widart@thecodingmachine.com',
        ],
    ],
    'cache' => [
        'enabled' => false,
        'key' => 'laravel-modules',
        'lifetime' => 60,
    ],
    'register' => [
        'files' => [],
    ],
];
