<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
$adminUser = require_admin();

$targetId = int_input('user_id');
$target = db_fetch('SELECT * FROM users WHERE id = ?', [$targetId]);
if ($target === null) {
    abort(404, 'User not found.');
}

$status = input('status');
$role = input('role', (string) $target['role']);
$remarks = mb_substr(input('remarks'), 0, 255);
$allowedStatuses = ['PENDING', 'APPROVED', 'REJECTED', 'BANNED', 'DISABLED', 'DELETED'];
$allowedRoles = ['publisher', 'admin'];

if (!in_array($status, $allowedStatuses, true) || !in_array($role, $allowedRoles, true)) {
    flash('error', 'Invalid role or status value.');
    redirect('admin/users.php');
}

// An administrator cannot lock themselves out of their own account.
if ($targetId === (int) $adminUser['id'] && ($status !== 'APPROVED' || $role !== 'admin')) {
    flash('error', 'You cannot remove your own administrator access.');
    redirect('admin/users.php');
}

$socialSql = '';
$socialParams = [];
if (array_key_exists('social_url', $_POST)) {
    $social = input('social_url');
    if ($social !== '') {
        $isUrl = is_http_url($social);
        $isHandle = (bool) preg_match('/^[A-Za-z0-9._-]{1,100}$/', $social);
        if ((!$isUrl && !$isHandle) || mb_strlen($social) > 255) {
            flash('error', 'Enter a valid social page URL (http or https) or a page handle.');
            redirect('admin/users.php?edit=' . $targetId);
        }
    }
    $socialSql = ', social_url = ?';
    $socialParams[] = $social;
}

$tokenSql = $status !== 'APPROVED' ? ', reset_token_hash = NULL, reset_expires_at = NULL' : '';

db_execute(
    'UPDATE users SET status = ?, role = ?, remarks = ?' . $socialSql . $tokenSql . ' WHERE id = ?',
    array_merge([$status, $role, $remarks], $socialParams, [$targetId])
);

flash('success', 'User "' . $target['username'] . '" has been updated.');
$return = input('return');
if ($return === 'requests') {
    redirect('admin/user-requests.php');
}
redirect('admin/users.php?edit=' . $targetId);
