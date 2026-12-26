<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$pageTitle = 'Payment History';
$activeNav = 'payments';
include __DIR__ . '/../includes/header.php';

$payments = db_fetch_all(
    'SELECT amount, txn_date, txn_mode, txn_reference, txn_status, notes FROM payments WHERE user_id = ? ORDER BY txn_date DESC, id DESC',
    [(int) $user['id']]
);
$badges = ['PAID' => 'success', 'APPROVED' => 'info', 'PENDING' => 'warning', 'REJECTED' => 'danger'];
?>
<div class="row bg-white has-shadow">
  <div class="col-12">
    <h3 class="h5 mb-3">Your payouts</h3>
    <div class="table-responsive">
      <table class="table table-bordered table-hover table-striped app-table">
        <thead>
          <tr>
            <th>Date</th>
            <th class="text-right">Amount</th>
            <th>Method</th>
            <th>Reference</th>
            <th>Status</th>
            <th>Notes</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$payments): ?>
            <tr><td colspan="6" class="text-center text-muted">No payouts have been recorded yet.</td></tr>
          <?php endif; ?>
          <?php foreach ($payments as $payment): ?>
            <tr>
              <td><?= e(date('M j, Y', strtotime((string) $payment['txn_date']))) ?></td>
              <td class="text-right"><?= e(money($payment['amount'])) ?></td>
              <td><?= e($payment['txn_mode'] !== '' ? $payment['txn_mode'] : '—') ?></td>
              <td><?= e($payment['txn_reference'] !== '' ? $payment['txn_reference'] : '—') ?></td>
              <td><span class="badge badge-<?= e($badges[$payment['txn_status']] ?? 'secondary') ?>"><?= e($payment['txn_status']) ?></span></td>
              <td><?= e($payment['notes'] !== '' ? $payment['notes'] : '—') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
