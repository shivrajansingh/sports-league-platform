<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pageTitle = 'User Requests';
$activeNav = 'admin-requests';
include __DIR__ . '/../includes/header.php';

$pending = db_fetch_all("SELECT id, username, email, phone, social_url, created_at FROM users WHERE status = 'PENDING' ORDER BY created_at ASC");
?>
<div class="row bg-white has-shadow">
  <div class="col-12">
    <h3 class="h5 mb-3">Registrations waiting for review</h3>
    <?php if (!$pending): ?>
      <p class="text-muted">There are no pending registration requests.</p>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-bordered table-hover table-striped app-table">
          <thead>
            <tr>
              <th>#</th>
              <th>Username</th>
              <th>Email</th>
              <th>Phone</th>
              <th>Social URL or handle</th>
              <th>Requested</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($pending as $i => $item): ?>
              <tr>
                <td><?= $i + 1 ?></td>
                <td><?= e($item['username']) ?></td>
                <td><?= e($item['email']) ?></td>
                <td><?= e($item['phone'] !== '' ? $item['phone'] : '—') ?></td>
                <td>
                  <form id="review-<?= (int) $item['id'] ?>" method="post" action="<?= e(url('admin/user-update.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="user_id" value="<?= (int) $item['id'] ?>">
                    <input type="hidden" name="role" value="publisher">
                    <input type="hidden" name="remarks" value="">
                    <input type="hidden" name="return" value="requests">
                    <input type="text" name="social_url" value="<?= e($item['social_url']) ?>" maxlength="255" class="form-control form-control-sm" aria-label="Social URL or handle for <?= e($item['username']) ?>">
                  </form>
                </td>
                <td><?= e(format_datetime($item['created_at'], 'M j, Y H:i')) ?></td>
                <td class="text-nowrap">
                  <button type="submit" form="review-<?= (int) $item['id'] ?>" name="status" value="APPROVED" class="btn btn-sm btn-success">Approve</button>
                  <button type="submit" form="review-<?= (int) $item['id'] ?>" name="status" value="REJECTED" class="btn btn-sm btn-danger">Reject</button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
