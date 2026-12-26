<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $userId = int_input('user_id');
    $percent = max(0, min(100, int_input('deduction_percent')));
    $publisher = db_fetch("SELECT id, username FROM users WHERE id = ? AND role = 'publisher'", [$userId]);
    if ($publisher === null) {
        abort(404, 'Publisher not found.');
    }
    db_execute(
        'INSERT INTO deductions (user_id, deduction_percent) VALUES (?, ?) ON DUPLICATE KEY UPDATE deduction_percent = VALUES(deduction_percent)',
        [$userId, $percent]
    );
    flash('success', 'Deduction for ' . $publisher['username'] . ' set to ' . $percent . '%. It applies to report rows recorded from now on.');
    redirect('admin/deductions.php');
}

$pageTitle = 'Deductions';
$activeNav = 'admin-deductions';
include __DIR__ . '/../includes/header.php';

$publishers = db_fetch_all(
    "SELECT u.id, u.username, COALESCE(d.deduction_percent, 0) AS deduction_percent
     FROM users u LEFT JOIN deductions d ON d.user_id = u.id
     WHERE u.role = 'publisher' AND u.status = 'APPROVED'
     ORDER BY u.username"
);
?>
<div class="row bg-white has-shadow">
  <div class="col-12">
    <p class="text-muted small">
      A deduction reduces a publisher's recorded earnings by the chosen percentage when a daily report row is saved.
      Existing report rows are not recalculated automatically; edit and re-save a row to apply a new deduction.
    </p>
    <div class="table-responsive">
      <table class="table table-bordered table-hover table-striped app-table">
        <thead>
          <tr><th>User ID</th><th>Publisher</th><th>Deduction (%)</th><th></th></tr>
        </thead>
        <tbody>
          <?php if (!$publishers): ?>
            <tr><td colspan="4" class="text-center text-muted">No approved publishers yet.</td></tr>
          <?php endif; ?>
          <?php foreach ($publishers as $publisher): ?>
            <tr>
              <td><?= (int) $publisher['id'] ?></td>
              <td><?= e($publisher['username']) ?></td>
              <td>
                <input class="form-control form-control-sm" style="max-width:8rem" type="number" min="0" max="100" step="1" name="deduction_percent" form="deduction-form-<?= (int) $publisher['id'] ?>" value="<?= (int) $publisher['deduction_percent'] ?>" aria-label="Deduction percentage for <?= e($publisher['username']) ?>" required>
              </td>
              <td>
                <form id="deduction-form-<?= (int) $publisher['id'] ?>" method="post" action="<?= e(url('admin/deductions.php')) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="user_id" value="<?= (int) $publisher['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-success">Save</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
