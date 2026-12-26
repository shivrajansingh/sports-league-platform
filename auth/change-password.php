<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_login();
$activeNav = 'password';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $current = $_POST['current_password'] ?? '';
    $password = $_POST['pass'] ?? '';
    $passwordRepeat = $_POST['rpass'] ?? '';
    $errors = [];

    if (!is_string($current) || !password_verify($current, (string) $user['password_hash'])) {
        $errors[] = 'Your current password is incorrect.';
    }
    if (!is_string($password) || strlen($password) < 8) {
        $errors[] = 'The new password must be at least 8 characters long.';
    } elseif (strlen($password) > 72) {
        $errors[] = 'The new password must not be longer than 72 characters.';
    } elseif (!is_string($passwordRepeat) || !hash_equals($password, $passwordRepeat)) {
        $errors[] = 'The two new passwords do not match.';
    }

    if ($errors) {
        foreach ($errors as $message) {
            flash('error', $message);
        }
        redirect('auth/change-password.php');
    }

    db_execute(
        'UPDATE users SET password_hash = ?, reset_token_hash = NULL, reset_expires_at = NULL WHERE id = ?',
        [password_hash($password, PASSWORD_DEFAULT), (int) $user['id']]
    );
    session_regenerate_id(true);

    flash('success', 'Your password has been updated.');
    redirect('auth/change-password.php');
}

$pageTitle = 'Change Password';
include __DIR__ . '/../includes/header.php';
?>
<div class="row">
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header">
        <h3 class="h4">Change your password</h3>
      </div>
      <div class="card-body">
        <form method="post" action="<?= e(url('auth/change-password.php')) ?>" novalidate>
          <?= csrf_field() ?>
          <div class="form-group">
            <label for="current-password">Current password</label>
            <input id="current-password" type="password" name="current_password" class="form-control" required maxlength="72" autocomplete="current-password">
          </div>
          <div class="form-group">
            <label for="new-password">New password</label>
            <input id="new-password" type="password" name="pass" class="form-control" required minlength="8" maxlength="72" autocomplete="new-password">
            <small class="form-text text-muted">Use at least 8 characters and avoid passwords you use on other sites.</small>
          </div>
          <div class="form-group">
            <label for="repeat-password">Repeat new password</label>
            <input id="repeat-password" type="password" name="rpass" class="form-control" required minlength="8" maxlength="72" autocomplete="new-password">
          </div>
          <button type="submit" class="btn btn-primary">Update Password</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
