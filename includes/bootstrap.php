<?php

declare(strict_types=1);

/**
 * Sports League Platform - application bootstrap.
 *
 * Loads configuration and helpers, hardens the session cookie, registers a
 * generic exception handler and enforces CSRF protection on every POST.
 */

define('SLP_ROOT', dirname(__DIR__));

$configFile = SLP_ROOT . '/config/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Sports League Platform is not configured yet.\n"
        . "Copy config/config.example.php to config/config.php and set your database credentials.\n";
    exit(1);
}

$GLOBALS['slp_config'] = require $configFile;

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/auth.php';

date_default_timezone_set((string) config('app.timezone', 'UTC'));
error_reporting(E_ALL);
ini_set('display_errors', !empty(config('app.debug')) ? '1' : '0');
ini_set('log_errors', '1');

if (session_status() !== PHP_SESSION_ACTIVE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('slp_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

set_exception_handler(static function (Throwable $e): void {
    error_log('[slp] ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    if (!empty($GLOBALS['slp_config']['app']['debug'])) {
        echo '<pre style="white-space:pre-wrap;padding:1rem">' . e($e->getMessage() . "\n" . $e->getTraceAsString()) . '</pre>';
    } else {
        echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Server error</title></head><body>'
            . '<h1>Something went wrong</h1><p>Please try again later.</p></body></html>';
    }
    exit(1);
});

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    enforce_csrf();
}
