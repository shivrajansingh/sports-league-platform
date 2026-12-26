<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_guest();

$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$token = $isPost ? input('token') : ($_GET['token'] ?? '');
$token = is_string($token) ? $token : '';

if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
    flash('error', 'This password reset link is invalid or has expired.');
    redirect('auth/forgot-password.php');
}

$tokenHash = hash('sha256', $token);
$user = db_fetch(
    'SELECT id, username FROM users WHERE reset_token_hash = ? AND reset_expires_at > NOW() AND status = ?',
    [$tokenHash, 'APPROVED']
);

if ($user === null) {
    flash('error', 'This password reset link is invalid or has expired.');
    redirect('auth/forgot-password.php');
}

if ($isPost) {
    $password = $_POST['pass'] ?? '';
    $passwordRepeat = $_POST['rpass'] ?? '';
    $errors = [];

    if (!is_string($password) || strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    } elseif (strlen($password) > 72) {
        $errors[] = 'Password must not be longer than 72 characters.';
    } elseif (!is_string($passwordRepeat) || !hash_equals($password, $passwordRepeat)) {
        $errors[] = 'The two passwords do not match.';
    }

    if ($errors) {
        foreach ($errors as $message) {
            flash('error', $message);
        }
        redirect('auth/reset-password.php?token=' . $token);
    }

    db_execute(
        'UPDATE users SET password_hash = ?, reset_token_hash = NULL, reset_expires_at = NULL WHERE id = ?',
        [password_hash($password, PASSWORD_DEFAULT), (int) $user['id']]
    );

    flash('success', 'Your password has been changed. You can now sign in.');
    redirect('auth/login.php');
}

$pageTitle = 'Choose a New Password';
$tagline = 'Pick a strong password for your account.';
include __DIR__ . '/../includes/auth_header.php';
?>
<form id="reset-form" method="post" action="<?= e(url('auth/reset-password.php')) ?>" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="token" value="<?= e($token) ?>">
  <div class="form-group">
    <input id="reset-password" type="password" name="pass" required minlength="8" maxlength="72" autocomplete="new-password" class="input-material">
    <label for="reset-password" class="label-material">New Password</label>
  </div>
  <div class="form-group">
    <input id="reset-password-repeat" type="password" name="rpass" required minlength="8" maxlength="72" autocomplete="new-password" class="input-material">
    <label for="reset-password-repeat" class="label-material">Repeat New Password</label>
  </div>
  <button type="submit" class="btn btn-primary">Save Password</button>
</form>
<a href="<?= e(url('auth/login.php')) ?>" class="forgot-pass">Back to sign in</a>
<?php include __DIR__ . '/../includes/auth_footer.php'; ?>
