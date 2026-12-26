<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_guest();

$form = ['username' => '', 'email' => '', 'social_url' => '', 'phone' => ''];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $form['username'] = input('username');
    $form['email'] = strtolower(input('email'));
    $form['social_url'] = input('social_url');
    $form['phone'] = input('phone');
    $password = $_POST['pass'] ?? '';
    $passwordRepeat = $_POST['rpass'] ?? '';
    $agreement = isset($_POST['agreement']);
    $errors = [];

    if (!preg_match('/^[A-Za-z0-9._-]{3,30}$/', $form['username'])) {
        $errors[] = 'Username must be 3 to 30 characters using letters, numbers, dots, dashes or underscores.';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($form['email']) > 190) {
        $errors[] = 'Please enter a valid e-mail address.';
    }
    if ($form['social_url'] !== '') {
        $isUrl = filter_var($form['social_url'], FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $form['social_url']);
        $isHandle = (bool) preg_match('/^[A-Za-z0-9._-]{1,100}$/', $form['social_url']);
        if ((!$isUrl && !$isHandle) || mb_strlen($form['social_url']) > 255) {
            $errors[] = 'Enter a valid social page URL (http or https) or a page handle.';
        }
    }
    if ($form['phone'] !== '' && !preg_match('/^[0-9+()\-\s.]{6,30}$/', $form['phone'])) {
        $errors[] = 'Please enter a valid phone number (6 to 30 characters, digits and + ( ) - . only).';
    }
    if (!is_string($password) || strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    } elseif (strlen($password) > 72) {
        $errors[] = 'Password must not be longer than 72 characters.';
    } elseif (!is_string($passwordRepeat) || !hash_equals($password, $passwordRepeat)) {
        $errors[] = 'The two passwords do not match.';
    }
    if (!$agreement) {
        $errors[] = 'Please accept the terms and privacy policy to continue.';
    }

    if (!$errors) {
        if (db_value('SELECT id FROM users WHERE username = ?', [$form['username']]) !== null) {
            $errors[] = 'That username is already in use.';
        }
        if (db_value('SELECT id FROM users WHERE email = ?', [$form['email']]) !== null) {
            $errors[] = 'That e-mail address is already registered.';
        }
    }

    if (!$errors) {
        db_execute(
            'INSERT INTO users (username, email, password_hash, phone, social_url, status) VALUES (?, ?, ?, ?, ?, ?)',
            [
                $form['username'],
                $form['email'],
                password_hash($password, PASSWORD_DEFAULT),
                $form['phone'],
                $form['social_url'],
                'PENDING',
            ]
        );

        send_mail(
            $form['email'],
            'Registration received',
            "Hello " . $form['username'] . ",\n\n"
            . "Thank you for registering. Your account is waiting for administrator approval.\n"
            . "You will be able to sign in once your account has been approved.\n\n"
            . config('app.name', 'Sports League Platform')
        );

        flash('success', 'Registration received. An administrator will review your account before you can sign in.');
        redirect('auth/login.php');
    }

    foreach ($errors as $message) {
        flash('error', $message);
    }
}

$pageTitle = 'Create Account';
$tagline = 'Join as a publisher and start earning from sports content.';
include __DIR__ . '/../includes/auth_header.php';
?>
<form id="register-form" method="post" action="<?= e(url('auth/register.php')) ?>" novalidate>
  <?= csrf_field() ?>
  <div class="form-group">
    <input id="register-username" type="text" name="username" required maxlength="30" autocomplete="username" class="input-material" value="<?= e($form['username']) ?>">
    <label for="register-username" class="label-material">Username</label>
  </div>
  <div class="form-group">
    <input id="register-email" type="email" name="email" required maxlength="190" autocomplete="email" class="input-material" value="<?= e($form['email']) ?>">
    <label for="register-email" class="label-material">Email Address</label>
  </div>
  <div class="form-group">
    <input id="register-social" type="text" name="social_url" maxlength="255" class="input-material" value="<?= e($form['social_url']) ?>">
    <label for="register-social" class="label-material">Social Page URL or Handle</label>
  </div>
  <div class="form-group">
    <input id="register-phone" type="text" name="phone" maxlength="30" autocomplete="tel" class="input-material" value="<?= e($form['phone']) ?>">
    <label for="register-phone" class="label-material">Contact Number</label>
  </div>
  <div class="form-group">
    <input id="register-password" type="password" name="pass" required minlength="8" maxlength="72" autocomplete="new-password" class="input-material">
    <label for="register-password" class="label-material">Password</label>
  </div>
  <div class="form-group">
    <input id="register-password-repeat" type="password" name="rpass" required minlength="8" maxlength="72" autocomplete="new-password" class="input-material">
    <label for="register-password-repeat" class="label-material">Repeat Password</label>
  </div>
  <div class="form-group terms-conditions">
    <input id="license" type="checkbox" class="checkbox-template" name="agreement" value="1" required>
    <label for="license">I agree to the <a href="<?= e(url('terms.php')) ?>" target="_blank" rel="noopener">Terms and Conditions</a> and <a href="<?= e(url('privacy.php')) ?>" target="_blank" rel="noopener">Privacy Policy</a></label>
  </div>
  <button type="submit" class="btn btn-primary">Register</button>
</form>
<small>Already have an account? </small><a href="<?= e(url('auth/login.php')) ?>" class="signup">Sign in</a>
<?php include __DIR__ . '/../includes/auth_footer.php'; ?>
