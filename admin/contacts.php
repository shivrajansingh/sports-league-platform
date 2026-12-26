<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pageTitle = 'Contact Messages';
$activeNav = 'admin-contacts';
include __DIR__ . '/../includes/header.php';

$messages = db_fetch_all('SELECT name, email, message, created_at FROM contact_messages ORDER BY id DESC LIMIT 200');
?>
<div class="row bg-white has-shadow">
  <div class="col-12">
    <div class="table-responsive">
      <table class="table table-bordered table-hover table-striped app-table">
        <thead>
          <tr><th>Name</th><th>Email</th><th>Message</th><th>Received</th></tr>
        </thead>
        <tbody>
          <?php if (!$messages): ?>
            <tr><td colspan="4" class="text-center text-muted">No contact messages yet.</td></tr>
          <?php endif; ?>
          <?php foreach ($messages as $message): ?>
            <tr>
              <td><?= e($message['name']) ?></td>
              <td><a href="mailto:<?= e($message['email']) ?>"><?= e($message['email']) ?></a></td>
              <td><?= nl2br(e($message['message'])) ?></td>
              <td class="text-nowrap"><?= e(format_datetime($message['created_at'], 'M j, Y H:i')) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
