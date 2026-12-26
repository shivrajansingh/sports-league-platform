<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pageTitle = 'Bank Details';
$activeNav = 'admin-bank';
include __DIR__ . '/../includes/header.php';

$rows = db_fetch_all(
    'SELECT b.*, u.username
     FROM bank_details b
     INNER JOIN users u ON u.id = b.user_id
     ORDER BY u.username'
);
?>
<div class="row bg-white has-shadow">
  <div class="col-12">
    <p class="text-muted small">Payout details submitted by publishers. Verification documents open privately through the access-controlled document viewer.</p>
    <div class="table-responsive">
      <table class="table table-bordered table-hover table-striped app-table">
        <thead>
          <tr>
            <th>Publisher</th>
            <th>Beneficiary</th>
            <th>Bank</th>
            <th>Account no.</th>
            <th>IFSC / SWIFT</th>
            <th>Tax ID / PAN</th>
            <th>Wallet</th>
            <th>UPI</th>
            <th>Documents</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$rows): ?>
            <tr><td colspan="9" class="text-center text-muted">No payout details have been submitted yet.</td></tr>
          <?php endif; ?>
          <?php foreach ($rows as $row): ?>
            <tr>
              <td><?= e($row['username']) ?> (#<?= (int) $row['user_id'] ?>)</td>
              <td><?= e($row['beneficiary_name'] !== '' ? $row['beneficiary_name'] : '—') ?><br><small class="text-muted"><?= e($row['bank_address']) ?></small></td>
              <td><?= e($row['bank_name'] !== '' ? $row['bank_name'] : '—') ?></td>
              <td><?= e($row['account_number'] !== '' ? $row['account_number'] : '—') ?></td>
              <td><?= e($row['ifsc_code'] !== '' ? $row['ifsc_code'] : '—') ?></td>
              <td><?= e($row['pan_number'] !== '' ? $row['pan_number'] : '—') ?></td>
              <td><?= e($row['paytm_number'] !== '' ? $row['paytm_number'] : '—') ?></td>
              <td><?= e($row['upi_id'] !== '' ? $row['upi_id'] : '—') ?></td>
              <td class="text-nowrap">
                <?php if (!empty($row['pan_card_file'])): ?>
                  <a class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener" href="<?= e(url('account/file.php?type=pan&user=' . (int) $row['user_id'])) ?>">Tax ID</a>
                <?php endif; ?>
                <?php if (!empty($row['cheque_file'])): ?>
                  <a class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener" href="<?= e(url('account/file.php?type=cheque&user=' . (int) $row['user_id'])) ?>">Cheque</a>
                <?php endif; ?>
                <?php if (empty($row['pan_card_file']) && empty($row['cheque_file'])): ?>
                  <span class="text-muted">None</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
