<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Dashboard';
$activeNav = 'dashboard';
include __DIR__ . '/includes/header.php';

$isAdmin = $user['role'] === 'admin';
$userId = (int) $user['id'];
$yesterday = date('Y-m-d', strtotime('-1 day'));

if ($isAdmin) {
    $stats = [
        'yesterday_earning' => (float) db_value('SELECT COALESCE(SUM(earnings), 0) FROM link_reports WHERE report_date = ?', [$yesterday]),
        'total_earning'     => (float) db_value('SELECT COALESCE(SUM(earnings), 0) FROM link_reports'),
        'total_paid'        => (float) db_value("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE txn_status = 'PAID'"),
        'yesterday_views'   => (int) db_value('SELECT COALESCE(SUM(pageviews), 0) FROM link_reports WHERE report_date = ?', [$yesterday]),
        'total_views'       => (int) db_value('SELECT COALESCE(SUM(pageviews), 0) FROM link_reports'),
        'pending_payout'    => (float) db_value("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE txn_status IN ('PENDING', 'APPROVED')"),
        'pending_users'     => (int) db_value("SELECT COUNT(*) FROM users WHERE status = 'PENDING'"),
    ];
} else {
    $stats = [
        'yesterday_earning' => (float) db_value('SELECT COALESCE(SUM(earnings), 0) FROM link_reports WHERE user_id = ? AND report_date = ?', [$userId, $yesterday]),
        'total_earning'     => (float) db_value('SELECT COALESCE(SUM(earnings), 0) FROM link_reports WHERE user_id = ?', [$userId]),
        'total_paid'        => (float) db_value("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE user_id = ? AND txn_status = 'PAID'", [$userId]),
        'yesterday_views'   => (int) db_value('SELECT COALESCE(SUM(pageviews), 0) FROM link_reports WHERE user_id = ? AND report_date = ?', [$userId, $yesterday]),
        'total_views'       => (int) db_value('SELECT COALESCE(SUM(pageviews), 0) FROM link_reports WHERE user_id = ?', [$userId]),
        'pending_payout'    => (float) db_value("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE user_id = ? AND txn_status IN ('PENDING', 'APPROVED')", [$userId]),
        'pending_users'     => 0,
    ];
}
$rate = earning_rate();

// Report filters (GET).
$today = date('Y-m-d');
$from = parse_date($_GET['from'] ?? null) ?? date('Y-m-d', strtotime('-29 days'));
$to = parse_date($_GET['to'] ?? null) ?? $today;
if ($from > $to) {
    [$from, $to] = [$to, $from];
}
if ((strtotime($to) - strtotime($from)) > 366 * 86400) {
    $from = date('Y-m-d', strtotime($to . ' -366 days'));
}
$devices = ['misc', 'all', 'Mobile', 'Desktop', 'Tablet', 'Other'];
$device = in_array($_GET['device'] ?? '', $devices, true) ? (string) $_GET['device'] : 'misc';

$params = [$from, $to];
$where = 'r.report_date BETWEEN ? AND ?';
if (!$isAdmin) {
    $where .= ' AND r.user_id = ?';
    $params[] = $userId;
}

if ($device === 'all') {
    $sql = "SELECT r.report_date, '—' AS device, COALESCE(SUM(r.pageviews), 0) AS pageviews, COALESCE(SUM(r.valid_sessions), 0) AS sessions,
                   COALESCE(SUM(r.earnings), 0) AS earnings, COALESCE(AVG(r.bounce_rate), 0) AS bounce_rate, COALESCE(AVG(r.avg_session_seconds), 0) AS avg_seconds
            FROM link_reports r WHERE $where GROUP BY r.report_date ORDER BY r.report_date DESC";
    $rows = db_fetch_all($sql, $params);
    $showDevice = false;
} else {
    $sql = "SELECT r.report_date, r.device, COALESCE(SUM(r.pageviews), 0) AS pageviews, COALESCE(SUM(r.valid_sessions), 0) AS sessions,
                   COALESCE(SUM(r.earnings), 0) AS earnings, COALESCE(AVG(r.bounce_rate), 0) AS bounce_rate, COALESCE(AVG(r.avg_session_seconds), 0) AS avg_seconds
            FROM link_reports r WHERE $where";
    if ($device !== 'misc') {
        $sql .= ' AND r.device = ?';
        $params[] = $device;
    }
    $sql .= ' GROUP BY r.report_date, r.device ORDER BY r.report_date DESC, r.device';
    $rows = db_fetch_all($sql, $params);
    $showDevice = true;
}
?>
<?php if ($isAdmin && $stats['pending_users'] > 0): ?>
  <div class="alert alert-info app-alert" role="status">
    <?= (int) $stats['pending_users'] ?> publisher registration(s) are waiting for review.
    <a href="<?= e(url('admin/user-requests.php')) ?>" class="alert-link">Open user requests</a>
  </div>
<?php endif; ?>

<section class="dashboard-counts no-padding-bottom">
  <div class="container-fluid">
    <div class="row bg-white has-shadow">
      <div class="col-xl-4 col-sm-6">
        <div class="item d-flex align-items-center">
          <div class="icon bg-violet"><i class="fa fa-line-chart"></i></div>
          <div class="title"><span>Yesterday<br>Earning</span></div>
          <div class="number"><strong><?= e(money($stats['yesterday_earning'])) ?></strong></div>
        </div>
      </div>
      <div class="col-xl-4 col-sm-6">
        <div class="item d-flex align-items-center">
          <div class="icon bg-red"><i class="fa fa-shopping-cart"></i></div>
          <div class="title"><span>Total<br>Earning</span></div>
          <div class="number"><strong><?= e(money($stats['total_earning'])) ?></strong></div>
        </div>
      </div>
      <div class="col-xl-4 col-sm-6">
        <div class="item d-flex align-items-center">
          <div class="icon bg-orange"><i class="fa fa-check"></i></div>
          <div class="title"><span>Total<br>Paid</span></div>
          <div class="number"><strong><?= e(money($stats['total_paid'])) ?></strong></div>
        </div>
      </div>
    </div>
    <br>
    <div class="row bg-white has-shadow">
      <div class="col-xl-4 col-sm-6">
        <div class="item d-flex align-items-center">
          <div class="icon bg-violet"><i class="fa fa-mouse-pointer"></i></div>
          <div class="title"><span>Yesterday<br>Pageviews</span></div>
          <div class="number"><strong><?= e(number_format($stats['yesterday_views'])) ?></strong></div>
        </div>
      </div>
      <div class="col-xl-4 col-sm-6">
        <div class="item d-flex align-items-center">
          <div class="icon bg-red"><i class="fa fa-cog"></i></div>
          <div class="title"><span>Total<br>Pageviews</span></div>
          <div class="number"><strong><?= e(number_format($stats['total_views'])) ?></strong></div>
        </div>
      </div>
      <div class="col-xl-4 col-sm-6">
        <div class="item d-flex align-items-center">
          <div class="icon bg-orange"><i class="fa fa-empire"></i></div>
          <div class="title"><span>Current<br>RPM</span></div>
          <div class="number"><strong><?= e(money($rate)) ?></strong></div>
        </div>
      </div>
    </div>
    <br>
    <div class="row bg-white has-shadow">
      <div class="col-xl-4 col-sm-6">
        <div class="item d-flex align-items-center">
          <div class="icon bg-violet"><i class="fa fa-clock-o"></i></div>
          <div class="title"><span><?= $isAdmin ? 'Pending<br>Payouts' : 'Pending<br>Payout' ?></span></div>
          <div class="number"><strong><?= e(money($stats['pending_payout'])) ?></strong></div>
        </div>
      </div>
    </div>
  </div>
</section>

<br>

<section class="projects no-padding-top">
  <div class="container-fluid">
    <div class="row bg-white has-shadow">
      <div class="col-12">
        <form method="get" action="<?= e(url('dashboard.php')) ?>" class="form-inline report-filter">
          <label for="from" class="mr-2">Start Date</label>
          <input id="from" type="date" name="from" value="<?= e($from) ?>" max="<?= e($today) ?>" required class="form-control mr-3 mb-2">
          <label for="to" class="mr-2">End Date</label>
          <input id="to" type="date" name="to" value="<?= e($to) ?>" max="<?= e($today) ?>" required class="form-control mr-3 mb-2">
          <label for="device" class="mr-2">Group By</label>
          <select id="device" name="device" class="form-control mr-3 mb-2">
            <option value="misc" <?= $device === 'misc' ? 'selected' : '' ?>>Date &amp; Device</option>
            <option value="all" <?= $device === 'all' ? 'selected' : '' ?>>Date only</option>
            <?php foreach (['Mobile', 'Desktop', 'Tablet', 'Other'] as $option): ?>
              <option value="<?= e($option) ?>" <?= $device === $option ? 'selected' : '' ?>><?= e($option) ?></option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="btn btn-primary mb-2">Show Report</button>
        </form>
      </div>
    </div>
    <br>
    <div class="row bg-white has-shadow">
      <div class="col-12">
        <h3 class="h5 mb-3">Earnings report: <?= e(date('M j, Y', strtotime($from))) ?> – <?= e(date('M j, Y', strtotime($to))) ?></h3>
        <?php include __DIR__ . '/includes/report_table.php'; ?>
      </div>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
