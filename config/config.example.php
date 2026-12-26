<?php

/**
 * Sports League Platform - example configuration.
 *
 * Copy this file to config/config.php and adjust the values for your server.
 * config/config.php is ignored by git and must never be committed.
 *
 * Every value can also be supplied through an environment variable, which is
 * convenient for containers and hosting panels that manage env vars.
 */

return [
    'app' => [
        'name'     => getenv('APP_NAME') ?: 'Sports League Platform',
        'url'      => rtrim(getenv('APP_URL') ?: 'http://localhost:8000', '/'),
        'debug'    => filter_var(getenv('APP_DEBUG') ?: 'false', FILTER_VALIDATE_BOOL),
        'timezone' => getenv('APP_TIMEZONE') ?: 'UTC',
        'currency' => getenv('APP_CURRENCY') ?: '$',
    ],

    'db' => [
        'host'   => getenv('DB_HOST') ?: '127.0.0.1',
        'port'   => (int) (getenv('DB_PORT') ?: 3306),
        'name'   => getenv('DB_NAME') ?: 'sports_league_platform',
        'user'   => getenv('DB_USER') ?: 'sports_app',
        'pass'   => getenv('DB_PASS') ?: 'change-me',
        'socket' => getenv('DB_SOCKET') ?: '',
    ],

    'mail' => [
        'enabled'   => filter_var(getenv('MAIL_ENABLED') ?: 'false', FILTER_VALIDATE_BOOL),
        'from'      => getenv('MAIL_FROM') ?: 'no-reply@example.com',
        'from_name' => getenv('MAIL_FROM_NAME') ?: 'Sports League Platform',
    ],

    'uploads' => [
        'dir'       => dirname(__DIR__) . '/storage/uploads',
        'max_bytes' => (int) (getenv('UPLOAD_MAX_BYTES') ?: 2 * 1024 * 1024),
    ],
];
