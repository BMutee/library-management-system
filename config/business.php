<?php

return [
    'enabled' => env('LIBRARY_DB_ENABLED', false),
    'environment' => env('LIBRARY_DB_ENVIRONMENT'),
    'host' => env('LIBRARY_DB_HOST'),
    'port' => env('LIBRARY_DB_PORT'),
    'database' => env('LIBRARY_DB_DATABASE'),
    'uuid' => env('LIBRARY_DB_UUID'),
    'version' => env('LIBRARY_DB_VERSION'),
    'ca' => env('LIBRARY_DB_CA'),
    'verify_tls' => true,
    'connect_timeout' => env('LIBRARY_DB_CONNECT_TIMEOUT', 4),
    'query_timeout_ms' => env('LIBRARY_DB_QUERY_TIMEOUT_MS', 3000),
];
