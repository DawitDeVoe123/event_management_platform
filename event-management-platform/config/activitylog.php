<?php

return [
    'connection' => env('ACTIVITY_LOGGER_DB_CONNECTION', 'mysql'),
    'table_name' => 'activity_log',
    'activity_model' => \Spatie\Activitylog\Models\Activity::class,
    'default_log_name' => 'default',
    'default_auth_guard' => 'web',
    'causer_model' => null,
    'subject_model' => null,
    'database_connection' => env('ACTIVITY_LOGGER_DB_CONNECTION', 'mysql'),
];
