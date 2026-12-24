<?php

require dirname(__DIR__).'/vendor/autoload.php';

const SONIC_PHPUNIT = true;

// RefreshDatabase must never inherit a developer's database or cached configuration.
foreach (['APP_ENV', 'APP_KEY', 'APP_CONFIG_CACHE', 'DB_CONNECTION', 'DB_DATABASE', 'DB_URL'] as $key) {
    $_SERVER[$key] = $_ENV[$key];
}

if (getenv('SONIC_TEST_MYSQL') === '1') {
    $settings = [
        'DB_CONNECTION' => 'mysql',
        'DB_HOST' => '127.0.0.1',
        'DB_PORT' => '3306',
        'DB_SOCKET' => '',
        'DB_DATABASE' => 'sonic_test',
        'DB_USERNAME' => 'sonic_test',
        'DB_PASSWORD' => getenv('SONIC_TEST_PASSWORD') ?: throw new RuntimeException('Missing MySQL test password.'),
    ];

    foreach ($settings as $key => $value) {
        $_SERVER[$key] = $_ENV[$key] = $value;
    }
}
