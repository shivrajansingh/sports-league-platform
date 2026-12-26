<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_guest();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $email = strtolower(input('email'));
    $genericMessage = 'If an account matches that e-mail address, a password reset link has been sent.';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
        flash('error', 'Please enter a valid e-mail address.');
        redirect('auth/forgot-password.php');
    }

    $user = db_fetch('SELECT * FROM users WHERE email = ? AND status = ?', [$email, 'APPROVED']);
    if ($user !== null) {
        $token = bin2hex(random_bytes(32));
        db_execute(
            'UPDATE users SET reset_token_hash = ?, reset_expires_at = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE id = ?',
            [hash('sha256', $token), (int) $user['id']]
        );
        $link = url('auth/reset-password.php?token=' . $token);
        send_mail(
            $email,
            'Password reset request',
            "Hello " . $user['username'] . ",\n\n"
            . "Use the link below within one hour to choose a new password:\n" . $link . "\n\n"
            . "If you did not request a password reset you can ignore this message.\n\n"
            . config('app.name', 'Sports League Platform')
        );
    }

    flash('success', $genericMessage);
    redirect('auth/login.php');
}

$pageTitle = 'Forgot Password';
$tagline = 'Enter your account e-mail address and we will send you a reset link.';
include __DIR__ . '/../includes/auth_header.php';
?>
<form id="forgot-form" method="post" action="<?= e(url('auth/forgot-password.php')) ?>" novalidate>
  <?= csrf_field() ?>
  <div class="form-group">
    <input id="forgot-email" type="email" name="email" required maxlength="190" autocomplete="email" class="input-material">
    <label for="forgot-email" class="label-material">Email</label>
  </div>
  <button type="submit" class="btn btn-primary">Send Reset Link</button>
</form>
Already have an account? <a href="<?= e(url('auth/login.php')) ?>" class="forgot-pass">Sign in</a><br>
<small>Do not have an account? </small><a href="<?= e(url('auth/register.php')) ?>" class="signup">Register</a>
<?php include __DIR__ . '/../includes/auth_footer.php'; ?>
