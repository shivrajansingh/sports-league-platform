<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_login();
$userId = (int) $user['id'];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = input('action', 'update');

    if ($action === 'delete_account') {
        $anonymousEmail = 'deleted-' . $userId . '-' . bin2hex(random_bytes(6)) . '@example.invalid';
        db_execute(
            "UPDATE users
             SET username = ?, email = ?, password_hash = ?, phone = '', social_url = '',
                 status = 'DELETED', remarks = 'Account deleted by owner', reset_token_hash = NULL, reset_expires_at = NULL
             WHERE id = ?",
            [
                'deleted_user_' . $userId,
                $anonymousEmail,
                password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT),
                $userId,
            ]
        );
        logout_user();
        flash('success', 'Your account has been deleted and your personal details have been removed.');
        redirect('index.php');
    }

    $email = strtolower(input('email'));
    $phone = input('phone');
    $social = input('social_url');
    $errors = [];

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
        $errors[] = 'Please enter a valid e-mail address.';
    } elseif ((int) db_value('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?', [$email, $userId]) > 0) {
        $errors[] = 'That e-mail address is already used by another account.';
    }
    if ($phone !== '' && !preg_match('/^[0-9+()\-\s.]{6,30}$/', $phone)) {
        $errors[] = 'Please enter a valid phone number (6 to 30 characters, digits and + ( ) - . only).';
    }
    if ($social !== '') {
        $isUrl = is_http_url($social);
        $isHandle = (bool) preg_match('/^[A-Za-z0-9._-]{1,100}$/', $social);
        if ((!$isUrl && !$isHandle) || mb_strlen($social) > 255) {
            $errors[] = 'Enter a valid social page URL (http or https) or a page handle.';
        }
    }

    if ($errors) {
        foreach ($errors as $message) {
            flash('error', $message);
        }
        redirect('account/personal-details.php');
    }

    db_execute(
        'UPDATE users SET email = ?, phone = ?, social_url = ? WHERE id = ?',
        [$email, $phone, $social, $userId]
    );
    flash('success', 'Your personal details have been updated.');
    redirect('account/personal-details.php');
}

$pageTitle = 'Personal Details';
$activeNav = 'personal';
include __DIR__ . '/../includes/header.php';
?>
<div class="row">
  <div class="col-lg-8">
    <div class="card mb-4">
      <div class="card-header"><h3 class="h4">Hi <?= e($user['username']) ?>, update your personal details</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(url('account/personal-details.php')) ?>" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="update">
          <div class="form-group">
            <label for="social">Social page URL or handle</label>
            <input class="form-control" id="social" type="text" name="social_url" maxlength="255" value="<?= e($user['social_url']) ?>" placeholder="https://example.com/your-page">
          </div>
          <div class="form-group">
            <label for="email">E-mail address</label>
            <input class="form-control" id="email" type="email" name="email" maxlength="190" required value="<?= e($user['email']) ?>">
          </div>
          <div class="form-group">
            <label for="phone">Phone number</label>
            <input class="form-control" id="phone" type="text" name="phone" maxlength="30" value="<?= e($user['phone']) ?>" placeholder="+1 555 0100">
          </div>
          <p class="text-muted small">Username: <strong><?= e($user['username']) ?></strong> (cannot be changed)</p>
          <button type="submit" class="btn btn-primary">Save Changes</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card border-danger mb-4">
      <div class="card-header bg-danger text-white"><h3 class="h4 mb-0">Delete account</h3></div>
      <div class="card-body">
        <p class="small text-muted">
          Deleting your account closes your access immediately and removes your personal details.
          Earning and payout records are kept in anonymised form for financial reporting.
        </p>
        <form method="post" action="<?= e(url('account/personal-details.php')) ?>" onsubmit="return confirm('Are you sure you want to delete your account? This cannot be undone.');">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="delete_account">
          <button type="submit" class="btn btn-outline-danger">Delete My Account</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
