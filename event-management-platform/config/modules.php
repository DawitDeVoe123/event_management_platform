<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Module Settings
    |--------------------------------------------------------------------------
    */

    'events' => [
        'enabled' => true,
        'version' => '1.0.0',
        'depends_on' => ['core'],
    ],

    'registration' => [
        'enabled' => true,
        'version' => '1.0.0',
        'depends_on' => ['core'],
    ],

    'attendee' => [
        'enabled' => true,
        'version' => '1.0.0',
        'depends_on' => ['core', 'events'],
    ],

    'analytics' => [
        'enabled' => true,
        'version' => '1.0.0',
        'depends_on' => ['core', 'events', 'attendee'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Module Paths
    |--------------------------------------------------------------------------
    */
    'paths' => [
        'modules' => app_path('Modules'),
        'assets' => public_path('modules'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Module Caching
    |--------------------------------------------------------------------------
    */
    'cache' => [
        'enabled' => env('MODULE_CACHE_ENABLED', false),
        'key' => 'module-manifest',
        'duration' => 3600,
    ],

    /*
    |--------------------------------------------------------------------------
    | Module Scanner
    |--------------------------------------------------------------------------
    */
    'scan' => [
        'enabled' => true,
        'paths' => [
            app_path('Modules/*/Providers'),
        ],
    ],
];