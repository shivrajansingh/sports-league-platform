<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$statuses = ['PENDING', 'APPROVED', 'PAID', 'REJECTED'];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = input('action');

    if ($action === 'mark_paid') {
        db_execute("UPDATE payments SET txn_status = 'PAID' WHERE id = ?", [int_input('payment_id')]);
        flash('success', 'Payment marked as PAID.');
        redirect('admin/payments.php');
    }

    if ($action === 'delete') {
        db_execute('DELETE FROM payments WHERE id = ?', [int_input('payment_id')]);
        flash('success', 'Payment entry deleted.');
        redirect('admin/payments.php');
    }

    if ($action === 'save') {
        $userId = int_input('user_id');
        $amount = round((float) input('amount'), 2);
        $txnDate = parse_date(input('txn_date'));
        $mode = mb_substr(input('txn_mode'), 0, 50);
        $reference = mb_substr(input('txn_reference'), 0, 100);
        $status = input('txn_status', 'PENDING');
        $notes = mb_substr(input('notes'), 0, 255);
        $errors = [];

        $publisher = db_fetch("SELECT id FROM users WHERE id = ? AND role = 'publisher'", [$userId]);
        if ($publisher === null) {
            $errors[] = 'Choose a valid publisher.';
        }
        if ($amount <= 0 || $amount > 1000000) {
            $errors[] = 'Amount must be greater than zero.';
        }
        if ($txnDate === null) {
            $errors[] = 'Choose a valid transaction date.';
        }
        if (!in_array($status, $statuses, true)) {
            $errors[] = 'Choose a valid transaction status.';
        }
        if ($errors) {
            foreach ($errors as $message) {
                flash('error', $message);
            }
            redirect('admin/payments.php');
        }

        $existing = db_value('SELECT id FROM payments WHERE user_id = ? AND txn_date = ?', [$userId, $txnDate]);
        if ($existing === null) {
            db_execute(
                'INSERT INTO payments (user_id, amount, txn_date, txn_mode, txn_reference, txn_status, notes) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$userId, $amount, $txnDate, $mode, $reference, $status, $notes]
            );
            flash('success', 'Payment entry added.');
        } else {
            db_execute(
                'UPDATE payments SET amount = ?, txn_mode = ?, txn_reference = ?, txn_status = ?, notes = ? WHERE id = ?',
                [$amount, $mode, $reference, $status, $notes, (int) $existing]
            );
            flash('success', 'Existing payment entry for that publisher and date was updated.');
        }
        redirect('admin/payments.php');
    }

    abort(400, 'Unknown action.');
}

$pageTitle = 'Payments';
$activeNav = 'admin-payments';
include __DIR__ . '/../includes/header.php';

$publishers = db_fetch_all("SELECT id, username FROM users WHERE role = 'publisher' ORDER BY username");
$payments = db_fetch_all(
    'SELECT p.*, u.username FROM payments p INNER JOIN users u ON u.id = p.user_id ORDER BY p.txn_date DESC, p.id DESC LIMIT 100'
);
$badges = ['PAID' => 'success', 'APPROVED' => 'info', 'PENDING' => 'warning', 'REJECTED' => 'danger'];
?>
<div class="row">
  <div class="col-lg-4 mb-4">
    <div class="card">
      <div class="card-header"><h3 class="h5 mb-0">Record a payout</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(url('admin/payments.php')) ?>" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save">
          <div class="form-group">
            <label for="user_id">Publisher</label>
            <select id="user_id" name="user_id" class="form-control" required>
              <option value="0">Select publisher</option>
              <?php foreach ($publishers as $publisher): ?>
                <option value="<?= (int) $publisher['id'] ?>"><?= e($publisher['username']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-row">
            <div class="form-group col-6">
              <label for="amount">Amount (<?= e((string) config('app.currency', '$')) ?>)</label>
              <input id="amount" type="number" step="0.01" min="0.01" max="1000000" name="amount" class="form-control" required>
            </div>
            <div class="form-group col-6">
              <label for="txn_date">Date</label>
              <input id="txn_date" type="date" name="txn_date" class="form-control" required value="<?= e(date('Y-m-d')) ?>">
            </div>
          </div>
          <div class="form-row">
            <div class="form-group col-6">
              <label for="txn_mode">Method</label>
              <select id="txn_mode" name="txn_mode" class="form-control">
                <option value="Bank transfer">Bank transfer</option>
                <option value="UPI">UPI</option>
                <option value="Wallet">Wallet</option>
                <option value="Other">Other</option>
              </select>
            </div>
            <div class="form-group col-6">
              <label for="txn_status">Status</label>
              <select id="txn_status" name="txn_status" class="form-control">
                <option value="PENDING">Pending</option>
                <option value="APPROVED">Approved</option>
                <option value="PAID">Paid</option>
                <option value="REJECTED">Rejected</option>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label for="txn_reference">Reference (optional)</label>
            <input id="txn_reference" type="text" name="txn_reference" maxlength="100" class="form-control" placeholder="EXAMPLE-REF-0001">
          </div>
          <div class="form-group">
            <label for="notes">Notes (optional)</label>
            <input id="notes" type="text" name="notes" maxlength="255" class="form-control">
          </div>
          <p class="small text-muted">Saving with the same publisher and date updates the existing entry.</p>
          <button type="submit" class="btn btn-primary">Save Payment</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card">
      <div class="card-header"><h3 class="h5 mb-0">Payment history</h3></div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-striped table-hover mb-0 app-table">
            <thead>
              <tr>
                <th>ID</th>
                <th>Publisher</th>
                <th>Date</th>
                <th class="text-right">Amount</th>
                <th>Method / Reference</th>
                <th>Status</th>
                <th>Notes</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$payments): ?>
                <tr><td colspan="8" class="text-center text-muted">No payments recorded yet.</td></tr>
              <?php endif; ?>
              <?php foreach ($payments as $payment): ?>
                <tr>
                  <td><?= (int) $payment['id'] ?></td>
                  <td><?= e($payment['username']) ?></td>
                  <td><?= e(date('M j, Y', strtotime((string) $payment['txn_date']))) ?></td>
                  <td class="text-right"><?= e(money($payment['amount'])) ?></td>
                  <td>
                    <?= e($payment['txn_mode'] !== '' ? $payment['txn_mode'] : '—') ?>
                    <?php if ($payment['txn_reference'] !== ''): ?><br><small class="text-muted"><?= e($payment['txn_reference']) ?></small><?php endif; ?>
                  </td>
                  <td><span class="badge badge-<?= e($badges[$payment['txn_status']] ?? 'secondary') ?>"><?= e($payment['txn_status']) ?></span></td>
                  <td><small><?= e($payment['notes']) ?></small></td>
                  <td class="text-nowrap">
                    <?php if ($payment['txn_status'] !== 'PAID'): ?>
                      <form method="post" action="<?= e(url('admin/payments.php')) ?>" class="d-inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="mark_paid">
                        <input type="hidden" name="payment_id" value="<?= (int) $payment['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-success">Mark Paid</button>
                      </form>
                    <?php endif; ?>
                    <form method="post" action="<?= e(url('admin/payments.php')) ?>" class="d-inline" onsubmit="return confirm('Delete this payment entry?');">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="payment_id" value="<?= (int) $payment['id'] ?>">
                      <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
