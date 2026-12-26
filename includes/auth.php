<?php

declare(strict_types=1);

/**
 * Return the signed-in user row, or null when the visitor is not signed in.
 * Accounts that are no longer APPROVED are signed out immediately.
 */
function current_user(): ?array
{
    static $loaded = false;
    static $user = null;

    if ($loaded) {
        return $user;
    }
    $loaded = true;

    $id = $_SESSION['uid'] ?? null;
    if (!is_int($id) && !(is_string($id) && ctype_digit($id))) {
        return null;
    }

    $row = db_fetch('SELECT * FROM users WHERE id = ?', [(int) $id]);
    if (!$row || $row['status'] !== 'APPROVED') {
        unset($_SESSION['uid']);
        session_regenerate_id(true);
        return null;
    }
    return $user = $row;
}

function is_admin(): bool
{
    $user = current_user();
    return $user !== null && $user['role'] === 'admin';
}

/**
 * Require an authenticated, approved account.
 */
function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        flash('error', 'Please sign in to continue.');
        redirect('auth/login.php');
    }
    return $user;
}

/**
 * Require an administrator account.
 */
function require_admin(): array
{
    $user = require_login();
    if ($user['role'] !== 'admin') {
        abort(403, 'You do not have permission to open this page.');
    }
    return $user;
}

/**
 * Redirect signed-in visitors away from guest-only pages.
 */
function require_guest(): void
{
    if (current_user() !== null) {
        redirect('dashboard.php');
    }
}

/**
 * Start an authenticated session for the given user row.
 */
function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = (int) $user['id'];
    unset($_SESSION['_csrf']);

    db_execute(
        'UPDATE users SET last_login_at = NOW(), last_ip = ? WHERE id = ?',
        [client_ip(), (int) $user['id']]
    );
}

/**
 * Destroy the current session and start a clean one for the redirect target.
 */
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $params['path'],
            'domain'   => $params['domain'],
            'secure'   => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    }
    session_destroy();
    session_start();
    session_regenerate_id(true);
}

/**
 * Human-readable reason why an account cannot sign in.
 */
function login_block_message(array $user): string
{
    switch ($user['status']) {
        case 'PENDING':
            return 'Your account is still waiting for administrator approval.';
        case 'REJECTED':
            return 'Your registration was not approved.';
        case 'BANNED':
            return 'This account has been banned.' . ($user['remarks'] !== '' ? ' Reason: ' . $user['remarks'] : '');
        case 'DISABLED':
            return 'This account has been disabled.' . ($user['remarks'] !== '' ? ' Reason: ' . $user['remarks'] : '');
        case 'DELETED':
            return 'This account has been deleted.';
        default:
            return 'Unable to sign in with the details provided.';
    }
}
