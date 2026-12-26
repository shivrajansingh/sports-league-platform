<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$conversationUser = null;
$userId = max(0, int_input('user', 0));

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $userId = int_input('user_id');
    $target = db_fetch("SELECT id, username FROM users WHERE id = ? AND role = 'publisher'", [$userId]);
    if ($target === null) {
        abort(404, 'Publisher not found.');
    }
    $body = input('body');
    if ($body === '' || mb_strlen($body) > 2000) {
        flash('error', 'Please enter a message between 1 and 2000 characters.');
        redirect('admin/messages.php?user=' . $userId);
    }
    db_execute(
        "INSERT INTO messages (user_id, sender, body, is_read) VALUES (?, 'admin', ?, 0)",
        [$userId, $body]
    );
    redirect('admin/messages.php?user=' . $userId . '#latest');
}

$pageTitle = 'Conversations';
$activeNav = 'admin-messages';
include __DIR__ . '/../includes/header.php';

if ($userId > 0) {
    $conversationUser = db_fetch("SELECT id, username, email FROM users WHERE id = ? AND role = 'publisher'", [$userId]);
    if ($conversationUser !== null) {
        db_execute("UPDATE messages SET is_read = 1 WHERE user_id = ? AND sender = 'publisher' AND is_read = 0", [$userId]);
        $thread = db_fetch_all('SELECT sender, body, created_at FROM messages WHERE user_id = ? ORDER BY id ASC', [$userId]);
    }
}

$conversations = db_fetch_all(
    "SELECT m.user_id, u.username, u.email,
            COUNT(*) AS total_messages,
            SUM(CASE WHEN m.sender = 'publisher' AND m.is_read = 0 THEN 1 ELSE 0 END) AS unread_messages,
            MAX(m.created_at) AS last_message_at
     FROM messages m
     INNER JOIN users u ON u.id = m.user_id
     GROUP BY m.user_id, u.username, u.email
     ORDER BY last_message_at DESC"
);
?>
<div class="row">
  <div class="col-lg-4 mb-4">
    <div class="card">
      <div class="card-header"><h3 class="h5 mb-0">Conversations</h3></div>
      <div class="list-group list-group-flush">
        <?php if (!$conversations): ?>
          <div class="list-group-item text-muted">No conversations yet.</div>
        <?php endif; ?>
        <?php foreach ($conversations as $item): ?>
          <a href="<?= e(url('admin/messages.php?user=' . (int) $item['user_id'])) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?= (int) $item['user_id'] === $userId ? 'active' : '' ?>">
            <span>
              <strong><?= e($item['username']) ?></strong><br>
              <small><?= e($item['email']) ?></small>
            </span>
            <?php if ((int) $item['unread_messages'] > 0): ?>
              <span class="badge badge-danger badge-pill"><?= (int) $item['unread_messages'] ?> new</span>
            <?php else: ?>
              <span class="badge badge-secondary badge-pill"><?= (int) $item['total_messages'] ?></span>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <?php if ($conversationUser === null): ?>
      <div class="card"><div class="card-body text-muted">Select a conversation to read and reply to messages.</div></div>
    <?php else: ?>
      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h3 class="h5 mb-0">Conversation with <?= e($conversationUser['username']) ?></h3>
          <a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin/messages.php?user=' . $userId)) ?>">Refresh</a>
        </div>
        <div class="card-body">
          <div class="chat">
            <?php if (!$thread): ?>
              <p class="text-muted">No messages in this conversation yet.</p>
            <?php endif; ?>
            <?php foreach ($thread as $message): ?>
              <?php $fromAdmin = $message['sender'] === 'admin'; ?>
              <div class="chat-bubble <?= $fromAdmin ? 'chat-mine' : 'chat-theirs' ?>">
                <div class="chat-meta"><?= $fromAdmin ? 'You (admin)' : e($conversationUser['username']) ?> · <?= e(format_datetime($message['created_at'])) ?></div>
                <div class="chat-body"><?= nl2br(e($message['body'])) ?></div>
              </div>
            <?php endforeach; ?>
            <span id="latest"></span>
          </div>
        </div>
        <div class="card-footer">
          <form method="post" action="<?= e(url('admin/messages.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="user_id" value="<?= $userId ?>">
            <div class="form-group">
              <label for="msg" class="sr-only">Reply</label>
              <textarea id="msg" name="body" rows="3" maxlength="2000" required class="form-control" placeholder="Write a reply..."></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Send Reply</button>
          </form>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
