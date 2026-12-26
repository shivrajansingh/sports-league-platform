<?php

declare(strict_types=1);

/**
 * Shared report summary + table.
 *
 * Expected variables:
 *   array $rows       Rows with keys report_date, device, pageviews, sessions, earnings, bounce_rate, avg_seconds
 *   bool  $showDevice Whether to render the Device column
 */

$totals = ['pageviews' => 0, 'sessions' => 0, 'earnings' => 0.0, 'bounce' => 0.0, 'seconds' => 0.0];
foreach ($rows as $row) {
    $views = (int) $row['pageviews'];
    $totals['pageviews'] += $views;
    $totals['sessions'] += (int) $row['sessions'];
    $totals['earnings'] += (float) $row['earnings'];
    $totals['bounce'] += ((float) $row['bounce_rate']) * $views;
    $totals['seconds'] += ((float) $row['avg_seconds']) * $views;
}
$avgBounce = $totals['pageviews'] > 0 ? $totals['bounce'] / $totals['pageviews'] : 0.0;
$avgSeconds = $totals['pageviews'] > 0 ? $totals['seconds'] / $totals['pageviews'] : 0.0;
$effectiveRpm = $totals['pageviews'] > 0 ? ($totals['earnings'] / $totals['pageviews']) * 1000 : 0.0;
?>
<div class="row report-metrics">
  <div class="col-md-4">
    <div class="metric-card metric-danger">
      <span>Bounce Rate</span>
      <strong><?= e(percent($avgBounce)) ?></strong>
    </div>
  </div>
  <div class="col-md-4">
    <div class="metric-card metric-warning">
      <span>Average Session Duration</span>
      <strong><?= e(number_format($avgSeconds, 2)) ?> sec</strong>
    </div>
  </div>
  <div class="col-md-4">
    <div class="metric-card metric-info">
      <span>Effective RPM</span>
      <strong><?= e(money($effectiveRpm)) ?></strong>
    </div>
  </div>
</div>

<div class="table-responsive">
  <table class="table table-bordered table-hover table-striped app-table">
    <thead>
      <tr>
        <th>Date</th>
        <?php if ($showDevice): ?><th>Device</th><?php endif; ?>
        <th class="text-right">Pageviews</th>
        <th class="text-right">Valid Sessions</th>
        <th class="text-right">Avg. Session</th>
        <th class="text-right">Bounce Rate</th>
        <th class="text-right">Earnings</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!$rows): ?>
        <tr>
          <td colspan="<?= $showDevice ? 7 : 6 ?>" class="text-center text-muted">No report data for the selected period.</td>
        </tr>
      <?php endif; ?>
      <?php foreach ($rows as $row): ?>
        <tr>
          <td><?= e(date('M j, Y', strtotime((string) $row['report_date']))) ?></td>
          <?php if ($showDevice): ?><td><?= e($row['device']) ?></td><?php endif; ?>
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
        <th colspan="<?= $showDevice ? 2 : 1 ?>">Total</th>
        <th class="text-right"><?= e(number_format($totals['pageviews'])) ?></th>
        <th class="text-right"><?= e(number_format($totals['sessions'])) ?></th>
        <th class="text-right"><?= e(number_format($avgSeconds, 1)) ?> sec</th>
        <th class="text-right"><?= e(percent($avgBounce)) ?></th>
        <th class="text-right"><?= e(money($totals['earnings'])) ?></th>
      </tr>
    </tfoot>
  </table>
</div>
