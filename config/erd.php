<?php

return [
    'enabled' => env(
        'ERD_ENABLED',
        env('APP_ENV', 'production') !== 'production'
    ),

    'route' => [
        'prefix' => 'erd',
        'middleware' => [],
    ],

    'storage' => [
        'path' => storage_path('erd'),
    ],

    'paths' => [
        'migrations' => database_path('migrations'),
        'models' => [app_path('Models')],
    ],
];
