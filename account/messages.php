<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_login();
$userId = (int) $user['id'];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $body = input('body');
    if ($body === '' || mb_strlen($body) > 2000) {
        flash('error', 'Please enter a message between 1 and 2000 characters.');
        redirect('account/messages.php');
    }
    db_execute(
        "INSERT INTO messages (user_id, sender, body, is_read) VALUES (?, 'publisher', ?, 0)",
        [$userId, $body]
    );
    redirect('account/messages.php#latest');
}

db_execute("UPDATE messages SET is_read = 1 WHERE user_id = ? AND sender = 'admin' AND is_read = 0", [$userId]);
$messages = db_fetch_all(
    'SELECT sender, body, created_at FROM messages WHERE user_id = ? ORDER BY id ASC',
    [$userId]
);

$pageTitle = 'Messages';
$activeNav = 'messages';
include __DIR__ . '/../includes/header.php';
?>
<div class="row">
  <div class="col-lg-10">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="h4 mb-0">Conversation with the team</h3>
        <a class="btn btn-sm btn-outline-primary" href="<?= e(url('account/messages.php')) ?>">Refresh</a>
      </div>
      <div class="card-body">
        <div class="chat">
          <?php if (!$messages): ?>
            <p class="text-muted">No messages yet. Send a message below and the team will reply here.</p>
          <?php endif; ?>
          <?php foreach ($messages as $message): ?>
            <?php $mine = $message['sender'] === 'publisher'; ?>
            <div class="chat-bubble <?= $mine ? 'chat-mine' : 'chat-theirs' ?>">
              <div class="chat-meta"><?= $mine ? 'You' : 'Support team' ?> · <?= e(format_datetime($message['created_at'])) ?></div>
              <div class="chat-body"><?= nl2br(e($message['body'])) ?></div>
            </div>
          <?php endforeach; ?>
          <span id="latest"></span>
        </div>
      </div>
      <div class="card-footer">
        <form method="post" action="<?= e(url('account/messages.php')) ?>">
          <?= csrf_field() ?>
          <div class="form-group">
            <label for="msg" class="sr-only">Message</label>
            <textarea id="msg" name="body" rows="3" maxlength="2000" required class="form-control" placeholder="Type your message here"></textarea>
          </div>
          <button type="submit" class="btn btn-primary">Send Message</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
