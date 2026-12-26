<?php

declare(strict_types=1);

/**
 * Create or update an administrator account from the command line.
 *
 * Usage:
 *   php tools/create-admin.php <username> <email> [password]
 *
 * When no password is supplied it is read from standard input. Existing
 * accounts with the same username are promoted to administrator and receive
 * the new password and e-mail address.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("This script can only be run from the command line.\n");
}

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$username = $argv[1] ?? '';
$email = strtolower($argv[2] ?? '');
$password = $argv[3] ?? '';

if ($username === '' || $email === '') {
    fwrite(STDERR, "Usage: php tools/create-admin.php <username> <email> [password]\n");
    exit(1);
}
if (!preg_match('/^[A-Za-z0-9._-]{3,30}$/', $username)) {
    fwrite(STDERR, "Username must be 3 to 30 characters using letters, numbers, dots, dashes or underscores.\n");
    exit(1);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
    fwrite(STDERR, "Please provide a valid e-mail address.\n");
    exit(1);
}
if ($password === '') {
    echo "Password (minimum 8 characters): ";
    $password = trim((string) fgets(STDIN));
}
if (strlen($password) < 8 || strlen($password) > 72) {
    fwrite(STDERR, "Password must be between 8 and 72 characters long.\n");
    exit(1);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$existing = db_fetch('SELECT id FROM users WHERE username = ?', [$username]);
$emailOwner = db_value('SELECT id FROM users WHERE email = ?', [$email]);

if ($emailOwner !== null && ($existing === null || (int) $emailOwner !== (int) $existing['id'])) {
    fwrite(STDERR, "That e-mail address already belongs to another account.\n");
    exit(1);
}

if ($existing === null) {
    db_execute(
        "INSERT INTO users (username, email, password_hash, role, status, remarks) VALUES (?, ?, ?, 'admin', 'APPROVED', 'Platform administrator')",
        [$username, $email, $hash]
    );
    echo "Administrator '{$username}' created.\n";
} else {
    db_execute(
        "UPDATE users SET email = ?, password_hash = ?, role = 'admin', status = 'APPROVED', reset_token_hash = NULL, reset_expires_at = NULL WHERE id = ?",
        [$email, $hash, (int) $existing['id']]
    );
    echo "Administrator '{$username}' updated.\n";
}
