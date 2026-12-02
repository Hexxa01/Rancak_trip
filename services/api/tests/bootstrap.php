<?php

require __DIR__.'/../vendor/autoload.php';

// PHPUnit may inherit process values in $_SERVER separately from getenv().
foreach ([
    'APP_ENV' => 'testing',
    'DB_CONNECTION' => 'pgsql',
    'DB_DATABASE' => 'rancak_trip_test',
    'DB_URL' => '',
    'CACHE_STORE' => 'array',
    'MAIL_MAILER' => 'array',
    'QUEUE_CONNECTION' => 'sync',
    'SESSION_DRIVER' => 'array',
] as $name => $value) {
    $_SERVER[$name] = $_ENV[$name] = $value;
    putenv("$name=$value");
}
