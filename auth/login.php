<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_guest();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $username = input('username');
    $password = $_POST['pass'] ?? '';
    $errors = [];

    if ($username === '' || !is_string($password) || $password === '') {
        $errors[] = 'Enter your username and password.';
    }

    if (!$errors && time() < (int) ($_SESSION['login_lock_until'] ?? 0)) {
        $errors[] = 'Too many failed attempts. Please wait a few minutes and try again.';
    }

    if (!$errors) {
        $user = db_fetch('SELECT * FROM users WHERE username = ?', [$username]);

        if ($user !== null && password_verify($password, (string) $user['password_hash'])) {
            if ($user['status'] !== 'APPROVED') {
                $errors[] = login_block_message($user);
            } else {
                if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
                    db_execute(
                        'UPDATE users SET password_hash = ? WHERE id = ?',
                        [password_hash($password, PASSWORD_DEFAULT), (int) $user['id']]
                    );
                }
                unset($_SESSION['login_attempts'], $_SESSION['login_lock_until']);
                login_user($user);
                redirect('dashboard.php');
            }
        } else {
            $attempts = (int) ($_SESSION['login_attempts'] ?? 0) + 1;
            if ($attempts >= 5) {
                $_SESSION['login_attempts'] = 0;
                $_SESSION['login_lock_until'] = time() + 300;
                $errors[] = 'Too many failed attempts. Please wait five minutes and try again.';
            } else {
                $_SESSION['login_attempts'] = $attempts;
                $errors[] = 'Incorrect username or password.';
            }
        }
    }

    foreach ($errors as $message) {
        flash('error', $message);
    }
    redirect('auth/login.php');
}

$pageTitle = 'Sign In';
$tagline = 'Welcome back. Sign in to your publisher dashboard.';
include __DIR__ . '/../includes/auth_header.php';
?>
<form id="login-form" method="post" action="<?= e(url('auth/login.php')) ?>" novalidate>
  <?= csrf_field() ?>
  <div class="form-group">
    <input id="login-username" type="text" name="username" required maxlength="50" autocomplete="username" class="input-material">
    <label for="login-username" class="label-material">Username</label>
  </div>
  <div class="form-group">
    <input id="login-password" type="password" name="pass" required maxlength="72" autocomplete="current-password" class="input-material">
    <label for="login-password" class="label-material">Password</label>
  </div>
  <button type="submit" class="btn btn-primary">Sign In</button>
</form>
<a href="<?= e(url('auth/forgot-password.php')) ?>" class="forgot-pass">Forgot password?</a><br>
<small>Do not have an account? </small><a href="<?= e(url('auth/register.php')) ?>" class="signup">Register</a>
<?php include __DIR__ . '/../includes/auth_footer.php'; ?>
