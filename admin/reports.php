<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$devices = ['Desktop', 'Mobile', 'Tablet', 'Other'];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = input('action');

    if ($action === 'update_rate') {
        $rate = (float) input('earning_rate_per_1000');
        if ($rate < 0 || $rate > 1000) {
            flash('error', 'The RPM rate must be between 0 and 1000.');
            redirect('admin/reports.php');
        }
        $rate = round($rate, 2);
        db_execute(
            "INSERT INTO settings (name, value) VALUES ('earning_rate_per_1000', ?) ON DUPLICATE KEY UPDATE value = VALUES(value)",
            [number_format($rate, 2, '.', '')]
        );
        flash('success', 'RPM rate updated to ' . money($rate) . ' per 1,000 pageviews.');
        redirect('admin/reports.php');
    }

    if ($action === 'delete_report') {
        db_execute('DELETE FROM link_reports WHERE id = ?', [int_input('report_id')]);
        flash('success', 'Report row deleted.');
        redirect('admin/reports.php');
    }

    if ($action === 'save_report') {
        $reportId = max(0, int_input('report_id'));
        $userId = int_input('user_id');
        $campaignId = int_input('campaign_id');
        $reportDate = parse_date(input('report_date'));
        $device = input('device');
        $pageviews = max(0, min(10000000, int_input('pageviews')));
        $sessions = max(0, min(10000000, int_input('valid_sessions')));
        $avgSeconds = max(0.0, min(86400.0, (float) input('avg_session_seconds')));
        $bouncePercent = max(0.0, min(100.0, (float) input('bounce_percent')));
        $errors = [];

        $publisher = db_fetch("SELECT id FROM users WHERE id = ? AND role = 'publisher'", [$userId]);
        $campaign = db_fetch('SELECT id FROM campaigns WHERE id = ?', [$campaignId]);
        if ($publisher === null) {
            $errors[] = 'Choose a valid publisher.';
        }
        if ($campaign === null) {
            $errors[] = 'Choose a valid campaign.';
        }
        if ($reportDate === null) {
            $errors[] = 'Choose a valid report date.';
        }
        if (!in_array($device, $devices, true)) {
            $errors[] = 'Choose a valid device.';
        }
        if ($errors) {
            foreach ($errors as $message) {
                flash('error', $message);
            }
            redirect('admin/reports.php' . ($reportId > 0 ? '?edit=' . $reportId : ''));
        }

        $deduction = (int) (db_value('SELECT deduction_percent FROM deductions WHERE user_id = ?', [$userId]) ?? 0);
        $earnings = round(($pageviews / 1000) * earning_rate() * (1 - $deduction / 100), 2);

        try {
            if ($reportId > 0) {
                db_execute(
                    'UPDATE link_reports SET user_id = ?, campaign_id = ?, report_date = ?, device = ?, pageviews = ?, valid_sessions = ?, avg_session_seconds = ?, bounce_rate = ?, earnings = ? WHERE id = ?',
                    [$userId, $campaignId, $reportDate, $device, $pageviews, $sessions, $avgSeconds, $bouncePercent / 100, $earnings, $reportId]
                );
                flash('success', 'Report row updated. Recorded earnings: ' . money($earnings) . '.');
            } else {
                db_execute(
                    'INSERT INTO link_reports (user_id, campaign_id, report_date, device, pageviews, valid_sessions, avg_session_seconds, bounce_rate, earnings)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE pageviews = VALUES(pageviews), valid_sessions = VALUES(valid_sessions),
                         avg_session_seconds = VALUES(avg_session_seconds), bounce_rate = VALUES(bounce_rate), earnings = VALUES(earnings)',
                    [$userId, $campaignId, $reportDate, $device, $pageviews, $sessions, $avgSeconds, $bouncePercent / 100, $earnings]
                );
                flash('success', 'Report row saved. Recorded earnings: ' . money($earnings) . '.');
            }
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                flash('error', 'A report row for this publisher, campaign, date and device already exists. Edit that row instead.');
            } else {
                throw $exception;
            }
        }
        redirect('admin/reports.php');
    }

    abort(400, 'Unknown action.');
}

$pageTitle = 'Daily Reports';
$activeNav = 'admin-reports';
include __DIR__ . '/../includes/header.php';

$rate = earning_rate();
$publishers = db_fetch_all("SELECT id, username FROM users WHERE role = 'publisher' ORDER BY username");
$allCampaigns = db_fetch_all('SELECT id, title, status FROM campaigns ORDER BY title');

$editId = max(0, int_input('edit', 0));
$editRow = $editId > 0
    ? db_fetch('SELECT r.*, COALESCE(d.deduction_percent, 0) AS deduction_percent FROM link_reports r LEFT JOIN deductions d ON d.user_id = r.user_id WHERE r.id = ?', [$editId])
    : null;
if ($editRow !== null) {
    $editRow['bounce_percent'] = round(((float) $editRow['bounce_rate']) * 100, 2);
}
$form = $editRow ?? [
    'id' => 0, 'user_id' => 0, 'campaign_id' => 0, 'report_date' => date('Y-m-d'), 'device' => 'Mobile',
    'pageviews' => 0, 'valid_sessions' => 0, 'avg_session_seconds' => 0, 'bounce_percent' => 0, 'deduction_percent' => 0,
];

$reports = db_fetch_all(
    'SELECT r.*, u.username, c.title AS campaign_title, COALESCE(d.deduction_percent, 0) AS deduction_percent
     FROM link_reports r
     INNER JOIN users u ON u.id = r.user_id
     INNER JOIN campaigns c ON c.id = r.campaign_id
     LEFT JOIN deductions d ON d.user_id = r.user_id
     ORDER BY r.report_date DESC, r.id DESC LIMIT 50'
);
?>
<div class="row">
  <div class="col-xl-4 mb-4">
    <div class="card">
      <div class="card-header"><h3 class="h5 mb-0">RPM rate</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(url('admin/reports.php')) ?>" class="form-inline">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="update_rate">
          <label class="sr-only" for="earning_rate_per_1000">RPM rate</label>
          <input id="earning_rate_per_1000" type="number" step="0.01" min="0" max="1000" name="earning_rate_per_1000" value="<?= e(number_format($rate, 2, '.', '')) ?>" class="form-control mr-2" required>
          <button type="submit" class="btn btn-primary">Update Rate</button>
        </form>
        <small class="form-text text-muted">Payout per 1,000 pageviews, before publisher deductions.</small>
      </div>
    </div>
  </div>

  <div class="col-xl-8 mb-4">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="h5 mb-0"><?= $editRow ? 'Edit report #' . (int) $editRow['id'] : 'Record daily report' ?></h3>
        <?php if ($editRow): ?><a class="btn btn-sm btn-outline-secondary" href="<?= e(url('admin/reports.php')) ?>">Cancel edit</a><?php endif; ?>
      </div>
      <div class="card-body">
        <form method="post" action="<?= e(url('admin/reports.php')) ?>" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save_report">
          <input type="hidden" name="report_id" value="<?= (int) $form['id'] ?>">
          <div class="form-row">
            <div class="form-group col-md-6">
              <label for="user_id">Publisher</label>
              <select id="user_id" name="user_id" class="form-control" required>
                <option value="0">Select publisher</option>
                <?php foreach ($publishers as $publisher): ?>
                  <option value="<?= (int) $publisher['id'] ?>" <?= (int) $form['user_id'] === (int) $publisher['id'] ? 'selected' : '' ?>><?= e($publisher['username']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group col-md-6">
              <label for="campaign_id">Campaign</label>
              <select id="campaign_id" name="campaign_id" class="form-control" required>
                <option value="0">Select campaign</option>
                <?php foreach ($allCampaigns as $campaign): ?>
                  <option value="<?= (int) $campaign['id'] ?>" <?= (int) $form['campaign_id'] === (int) $campaign['id'] ? 'selected' : '' ?>><?= e($campaign['title']) ?> (<?= e(strtolower($campaign['status'])) ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group col-md-4">
              <label for="report_date">Date</label>
              <input id="report_date" type="date" name="report_date" class="form-control" max="<?= e(date('Y-m-d')) ?>" required value="<?= e($form['report_date']) ?>">
            </div>
            <div class="form-group col-md-4">
              <label for="device">Device</label>
              <select id="device" name="device" class="form-control">
                <?php foreach ($devices as $device): ?>
                  <option value="<?= e($device) ?>" <?= $form['device'] === $device ? 'selected' : '' ?>><?= e($device) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group col-md-4">
              <label for="pageviews">Pageviews</label>
              <input id="pageviews" type="number" min="0" max="10000000" name="pageviews" class="form-control" required value="<?= (int) $form['pageviews'] ?>">
            </div>
          </div>
          <div class="form-row">
            <div class="form-group col-md-4">
              <label for="valid_sessions">Valid sessions</label>
              <input id="valid_sessions" type="number" min="0" max="10000000" name="valid_sessions" class="form-control" required value="<?= (int) $form['valid_sessions'] ?>">
            </div>
            <div class="form-group col-md-4">
              <label for="avg_session_seconds">Avg. session (sec)</label>
              <input id="avg_session_seconds" type="number" min="0" max="86400" step="0.01" name="avg_session_seconds" class="form-control" required value="<?= e((string) (float) $form['avg_session_seconds']) ?>">
            </div>
            <div class="form-group col-md-4">
              <label for="bounce_percent">Bounce rate (%)</label>
              <input id="bounce_percent" type="number" min="0" max="100" step="0.01" name="bounce_percent" class="form-control" required value="<?= e((string) (float) $form['bounce_percent']) ?>">
            </div>
          </div>
          <p class="small text-muted">
            Earnings are calculated automatically as pageviews ÷ 1,000 × RPM × (1 − publisher deduction).
            <?php if ((int) $form['deduction_percent'] > 0): ?>Current publisher deduction: <?= (int) $form['deduction_percent'] ?>%.<?php endif; ?>
          </p>
          <button type="submit" class="btn btn-primary"><?= $editRow ? 'Save Report Row' : 'Record Report' ?></button>
        </form>
      </div>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-12 mb-4">
    <div class="card">
      <div class="card-header"><h3 class="h5 mb-0">Latest report rows</h3></div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-striped table-hover mb-0 app-table">
            <thead>
              <tr>
                <th>Date</th>
                <th>Publisher</th>
                <th>Campaign</th>
                <th>Device</th>
                <th class="text-right">Views</th>
                <th class="text-right">Sessions</th>
                <th class="text-right">Avg. session</th>
                <th class="text-right">Bounce</th>
                <th class="text-right">Deduction</th>
                <th class="text-right">Earnings</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$reports): ?>
                <tr><td colspan="11" class="text-center text-muted">No report rows recorded yet.</td></tr>
              <?php endif; ?>
              <?php foreach ($reports as $row): ?>
                <tr>
                  <td class="text-nowrap"><?= e(date('M j, Y', strtotime((string) $row['report_date']))) ?></td>
                  <td><?= e($row['username']) ?></td>
                  <td><?= e($row['campaign_title']) ?></td>
                  <td><?= e($row['device']) ?></td>
                  <td class="text-right"><?= e(number_format((int) $row['pageviews'])) ?></td>
                  <td class="text-right"><?= e(number_format((int) $row['valid_sessions'])) ?></td>
                  <td class="text-right"><?= e(number_format((float) $row['avg_session_seconds'], 1)) ?> sec</td>
                  <td class="text-right"><?= e(percent($row['bounce_rate'])) ?></td>
                  <td class="text-right"><?= (int) $row['deduction_percent'] ?>%</td>
                  <td class="text-right"><?= e(money($row['earnings'])) ?></td>
                  <td class="text-nowrap">
                    <a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin/reports.php?edit=' . (int) $row['id'])) ?>">Edit</a>
                    <form method="post" action="<?= e(url('admin/reports.php')) ?>" class="d-inline" onsubmit="return confirm('Delete this report row?');">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete_report">
                      <input type="hidden" name="report_id" value="<?= (int) $row['id'] ?>">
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
