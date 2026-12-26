<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pageTitle = 'Admin Overview';
$activeNav = 'admin-overview';
include __DIR__ . '/../includes/header.php';

$counts = [
    'pending_users'   => (int) db_value("SELECT COUNT(*) FROM users WHERE status = 'PENDING'"),
    'publishers'      => (int) db_value("SELECT COUNT(*) FROM users WHERE role = 'publisher' AND status = 'APPROVED'"),
    'active_campaigns'=> (int) db_value("SELECT COUNT(*) FROM campaigns WHERE status = 'ACTIVE'"),
    'total_earning'   => (float) db_value('SELECT COALESCE(SUM(earnings), 0) FROM link_reports'),
    'total_paid'      => (float) db_value("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE txn_status = 'PAID'"),
    'pending_payout'  => (float) db_value("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE txn_status IN ('PENDING', 'APPROVED')"),
    'unread_messages' => (int) db_value("SELECT COUNT(*) FROM messages WHERE sender = 'publisher' AND is_read = 0"),
    'contacts'        => (int) db_value('SELECT COUNT(*) FROM contact_messages'),
];

$pendingUsers = db_fetch_all("SELECT id, username, email, created_at FROM users WHERE status = 'PENDING' ORDER BY created_at DESC LIMIT 5");
$recentPayments = db_fetch_all(
    'SELECT p.amount, p.txn_date, p.txn_status, u.username FROM payments p INNER JOIN users u ON u.id = p.user_id ORDER BY p.txn_date DESC, p.id DESC LIMIT 5'
);
$recentContacts = db_fetch_all('SELECT name, email, message, created_at FROM contact_messages ORDER BY id DESC LIMIT 5');
$badges = ['PAID' => 'success', 'APPROVED' => 'info', 'PENDING' => 'warning', 'REJECTED' => 'danger'];
?>
<div class="row">
  <div class="col-lg-3 col-md-6 mb-3">
    <div class="overview-card">
      <span>Pending registrations</span>
      <strong><?= $counts['pending_users'] ?></strong>
      <a href="<?= e(url('admin/user-requests.php')) ?>">Review requests</a>
    </div>
  </div>
  <div class="col-lg-3 col-md-6 mb-3">
    <div class="overview-card">
      <span>Approved publishers</span>
      <strong><?= $counts['publishers'] ?></strong>
      <a href="<?= e(url('admin/users.php')) ?>">Manage users</a>
    </div>
  </div>
  <div class="col-lg-3 col-md-6 mb-3">
    <div class="overview-card">
      <span>Active campaigns</span>
      <strong><?= $counts['active_campaigns'] ?></strong>
      <a href="<?= e(url('admin/campaigns.php')) ?>">Manage campaigns</a>
    </div>
  </div>
  <div class="col-lg-3 col-md-6 mb-3">
    <div class="overview-card">
      <span>Unread messages</span>
      <strong><?= $counts['unread_messages'] ?></strong>
      <a href="<?= e(url('admin/messages.php')) ?>">Open conversations</a>
    </div>
  </div>
  <div class="col-lg-4 col-md-6 mb-3">
    <div class="overview-card">
      <span>Total recorded earnings</span>
      <strong><?= e(money($counts['total_earning'])) ?></strong>
      <a href="<?= e(url('admin/reports.php')) ?>">Daily reports</a>
    </div>
  </div>
  <div class="col-lg-4 col-md-6 mb-3">
    <div class="overview-card">
      <span>Total paid out</span>
      <strong><?= e(money($counts['total_paid'])) ?></strong>
      <a href="<?= e(url('admin/payments.php')) ?>">Payments</a>
    </div>
  </div>
  <div class="col-lg-4 col-md-6 mb-3">
    <div class="overview-card">
      <span>Pending payouts</span>
      <strong><?= e(money($counts['pending_payout'])) ?></strong>
      <a href="<?= e(url('admin/payments.php')) ?>">Process payouts</a>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-lg-6 mb-4">
    <div class="card h-100">
      <div class="card-header"><h3 class="h5 mb-0">Latest registration requests</h3></div>
      <div class="card-body p-0">
        <table class="table table-sm table-striped mb-0 app-table">
          <thead><tr><th>Username</th><th>Email</th><th>Requested</th></tr></thead>
          <tbody>
            <?php if (!$pendingUsers): ?>
              <tr><td colspan="3" class="text-center text-muted">No pending requests.</td></tr>
            <?php endif; ?>
            <?php foreach ($pendingUsers as $item): ?>
              <tr>
                <td><?= e($item['username']) ?></td>
                <td><?= e($item['email']) ?></td>
                <td><?= e(format_datetime($item['created_at'], 'M j, Y')) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-6 mb-4">
    <div class="card h-100">
      <div class="card-header"><h3 class="h5 mb-0">Recent payouts</h3></div>
      <div class="card-body p-0">
        <table class="table table-sm table-striped mb-0 app-table">
          <thead><tr><th>Publisher</th><th>Date</th><th class="text-right">Amount</th><th>Status</th></tr></thead>
          <tbody>
            <?php if (!$recentPayments): ?>
              <tr><td colspan="4" class="text-center text-muted">No payouts recorded yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($recentPayments as $payment): ?>
              <tr>
                <td><?= e($payment['username']) ?></td>
                <td><?= e(date('M j, Y', strtotime((string) $payment['txn_date']))) ?></td>
                <td class="text-right"><?= e(money($payment['amount'])) ?></td>
                <td><span class="badge badge-<?= e($badges[$payment['txn_status']] ?? 'secondary') ?>"><?= e($payment['txn_status']) ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-12 mb-4">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="h5 mb-0">Recent contact messages</h3>
        <a href="<?= e(url('admin/contacts.php')) ?>" class="btn btn-sm btn-outline-primary">View all (<?= $counts['contacts'] ?>)</a>
      </div>
      <div class="card-body p-0">
        <table class="table table-sm table-striped mb-0 app-table">
          <thead><tr><th>Name</th><th>Email</th><th>Message</th><th>Received</th></tr></thead>
          <tbody>
            <?php if (!$recentContacts): ?>
              <tr><td colspan="4" class="text-center text-muted">No contact messages yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($recentContacts as $contact): ?>
              <tr>
                <td><?= e($contact['name']) ?></td>
                <td><?= e($contact['email']) ?></td>
                <td><?= e(mb_strimwidth($contact['message'], 0, 120, '…')) ?></td>
                <td><?= e(format_datetime($contact['created_at'], 'M j, Y H:i')) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
