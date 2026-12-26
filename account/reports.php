<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$pageTitle = 'Reports';
$activeNav = 'reports';
include __DIR__ . '/../includes/header.php';

$userId = (int) $user['id'];
$today = date('Y-m-d');
$from = parse_date($_GET['from'] ?? null) ?? date('Y-m-d', strtotime('-29 days'));
$to = parse_date($_GET['to'] ?? null) ?? $today;
if ($from > $to) {
    [$from, $to] = [$to, $from];
}
if ((strtotime($to) - strtotime($from)) > 366 * 86400) {
    $from = date('Y-m-d', strtotime($to . ' -366 days'));
}

$myCampaigns = db_fetch_all(
    'SELECT DISTINCT c.id, c.title FROM campaigns c INNER JOIN link_reports r ON r.campaign_id = c.id WHERE r.user_id = ? ORDER BY c.title',
    [$userId]
);
$campaignId = max(0, int_input('campaign_id', 0));
$campaignFilter = 0;
foreach ($myCampaigns as $item) {
    if ((int) $item['id'] === $campaignId) {
        $campaignFilter = $campaignId;
        break;
    }
}

$params = [$userId, $from, $to];
$where = 'r.user_id = ? AND r.report_date BETWEEN ? AND ?';
if ($campaignFilter > 0) {
    $where .= ' AND r.campaign_id = ?';
    $params[] = $campaignFilter;
}

$rows = db_fetch_all(
    "SELECT r.report_date, r.device, c.title AS campaign_title,
            COALESCE(SUM(r.pageviews), 0) AS pageviews,
            COALESCE(SUM(r.valid_sessions), 0) AS sessions,
            COALESCE(SUM(r.earnings), 0) AS earnings,
            COALESCE(AVG(r.bounce_rate), 0) AS bounce_rate,
            COALESCE(AVG(r.avg_session_seconds), 0) AS avg_seconds
     FROM link_reports r
     INNER JOIN campaigns c ON c.id = r.campaign_id
     WHERE $where
     GROUP BY r.report_date, r.device, c.id, c.title
     ORDER BY r.report_date DESC, c.title, r.device",
    $params
);

$totalViews = 0;
$totalSessions = 0;
$totalEarnings = 0.0;
foreach ($rows as $row) {
    $totalViews += (int) $row['pageviews'];
    $totalSessions += (int) $row['sessions'];
    $totalEarnings += (float) $row['earnings'];
}
$effectiveRpm = $totalViews > 0 ? ($totalEarnings / $totalViews) * 1000 : 0.0;
?>
<div class="row bg-white has-shadow mb-3">
  <div class="col-12">
    <form method="get" action="<?= e(url('account/reports.php')) ?>" class="form-inline report-filter">
      <label for="from" class="mr-2">Start Date</label>
      <input id="from" type="date" name="from" value="<?= e($from) ?>" max="<?= e($today) ?>" required class="form-control mr-3 mb-2">
      <label for="to" class="mr-2">End Date</label>
      <input id="to" type="date" name="to" value="<?= e($to) ?>" max="<?= e($today) ?>" required class="form-control mr-3 mb-2">
      <label for="campaign" class="mr-2">Campaign</label>
      <select id="campaign" name="campaign_id" class="form-control mr-3 mb-2">
        <option value="0">All campaigns</option>
        <?php foreach ($myCampaigns as $item): ?>
          <option value="<?= (int) $item['id'] ?>" <?= $campaignFilter === (int) $item['id'] ? 'selected' : '' ?>><?= e($item['title']) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-primary mb-2">Show Report</button>
    </form>
  </div>
</div>

<div class="row bg-white has-shadow mb-3">
  <div class="col-md-4">
    <div class="metric-card metric-info"><span>Pageviews</span><strong><?= e(number_format($totalViews)) ?></strong></div>
  </div>
  <div class="col-md-4">
    <div class="metric-card metric-warning"><span>Earnings</span><strong><?= e(money($totalEarnings)) ?></strong></div>
  </div>
  <div class="col-md-4">
    <div class="metric-card metric-danger"><span>Effective RPM</span><strong><?= e(money($effectiveRpm)) ?></strong></div>
  </div>
</div>

<div class="row bg-white has-shadow">
  <div class="col-12">
    <h3 class="h5 mb-3">Report: <?= e(date('M j, Y', strtotime($from))) ?> – <?= e(date('M j, Y', strtotime($to))) ?></h3>
    <div class="table-responsive">
      <table class="table table-bordered table-hover table-striped app-table">
        <thead>
          <tr>
            <th>Date</th>
            <th>Campaign</th>
            <th>Device</th>
            <th class="text-right">Pageviews</th>
            <th class="text-right">Valid Sessions</th>
            <th class="text-right">Avg. Session</th>
            <th class="text-right">Bounce Rate</th>
            <th class="text-right">Earnings</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$rows): ?>
            <tr><td colspan="8" class="text-center text-muted">No report data for the selected period.</td></tr>
          <?php endif; ?>
          <?php foreach ($rows as $row): ?>
            <tr>
              <td><?= e(date('M j, Y', strtotime((string) $row['report_date']))) ?></td>
              <td><?= e($row['campaign_title']) ?></td>
              <td><?= e($row['device']) ?></td>
              <td class="text-right"><?= e(number_format((int) $row['pageviews'])) ?></td>
              <td class="text-right"><?= e(number_format((int) $row['sessions'])) ?></td>
              <td class="text-right"><?= e(number_format((float) $row['avg_seconds'], 1)) ?> sec</td>
              <td class="text-right"><?= e(percent($row['bounce_rate'])) ?></td>
              <td class="text-right"><?= e(money($row['earnings'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="3">Total</th>
            <th class="text-right"><?= e(number_format($totalViews)) ?></th>
            <th class="text-right"><?= e(number_format($totalSessions)) ?></th>
            <th colspan="2"></th>
            <th class="text-right"><?= e(money($totalEarnings)) ?></th>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
