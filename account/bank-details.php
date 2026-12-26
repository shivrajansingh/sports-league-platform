<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_login();
$userId = (int) $user['id'];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $fields = [
        'beneficiary_name' => ['beneficaryName', 150],
        'bank_name'        => ['bankName', 150],
        'account_number'   => ['accountNumber', 50],
        'ifsc_code'        => ['ifscCode', 20],
        'pan_number'       => ['pancard', 20],
        'bank_address'     => ['bankAddress', 255],
        'paytm_number'     => ['paytm', 30],
        'upi_id'           => ['upi', 100],
    ];
    $data = [];
    $errors = [];
    foreach ($fields as $column => [$inputName, $maxLength]) {
        $value = input($inputName);
        if (mb_strlen($value) > $maxLength) {
            $errors[] = 'One of the payout fields is too long.';
            break;
        }
        $data[$column] = $value;
    }

    if (!$errors) {
        if ($data['account_number'] !== '' && !preg_match('/^[0-9]{5,34}$/', $data['account_number'])) {
            $errors[] = 'Account number must contain 5 to 34 digits only.';
        }
        if ($data['ifsc_code'] !== '' && !preg_match('/^[A-Za-z0-9]{4,20}$/', $data['ifsc_code'])) {
            $errors[] = 'IFSC or SWIFT code must be 4 to 20 letters or digits.';
        }
        if ($data['pan_number'] !== '' && !preg_match('/^[A-Za-z0-9]{6,20}$/', $data['pan_number'])) {
            $errors[] = 'Tax ID / PAN must be 6 to 20 letters or digits.';
        }
        if ($data['paytm_number'] !== '' && !preg_match('/^[0-9+\-\s]{6,30}$/', $data['paytm_number'])) {
            $errors[] = 'Wallet number may contain digits, spaces, + and - only.';
        }
        if ($data['upi_id'] !== '' && !preg_match('/^[A-Za-z0-9._-]{2,64}@[A-Za-z0-9.-]{2,40}$/', $data['upi_id'])) {
            $errors[] = 'Enter a valid UPI ID, for example name@example.';
        }
    }

    if ($errors) {
        foreach ($errors as $message) {
            flash('error', $message);
        }
        redirect('account/bank-details.php');
    }

    $data['ifsc_code'] = strtoupper($data['ifsc_code']);
    $data['pan_number'] = strtoupper($data['pan_number']);

    $exists = db_value('SELECT id FROM bank_details WHERE user_id = ?', [$userId]);
    if ($exists === null) {
        db_execute(
            'INSERT INTO bank_details (user_id, beneficiary_name, bank_name, account_number, ifsc_code, pan_number, bank_address, paytm_number, upi_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $userId,
                $data['beneficiary_name'],
                $data['bank_name'],
                $data['account_number'],
                $data['ifsc_code'],
                $data['pan_number'],
                $data['bank_address'],
                $data['paytm_number'],
                $data['upi_id'],
            ]
        );
        flash('success', 'Your payout details have been saved.');
    } else {
        db_execute(
            'UPDATE bank_details SET beneficiary_name = ?, bank_name = ?, account_number = ?, ifsc_code = ?, pan_number = ?, bank_address = ?, paytm_number = ?, upi_id = ? WHERE user_id = ?',
            [
                $data['beneficiary_name'],
                $data['bank_name'],
                $data['account_number'],
                $data['ifsc_code'],
                $data['pan_number'],
                $data['bank_address'],
                $data['paytm_number'],
                $data['upi_id'],
                $userId,
            ]
        );
        flash('success', 'Your payout details have been updated.');
    }
    redirect('account/bank-details.php');
}

$pageTitle = 'Bank Details';
$activeNav = 'bank';
include __DIR__ . '/../includes/header.php';

$details = db_fetch('SELECT * FROM bank_details WHERE user_id = ?', [$userId]) ?? [];
$value = static fn(string $key): string => (string) ($details[$key] ?? '');
$hasPan = !empty($details['pan_card_file']);
$hasCheque = !empty($details['cheque_file']);
$maxMb = number_format(upload_max_bytes() / (1024 * 1024), 1);
?>

<div class="row">
  <div class="col-lg-12">
    <div class="card mb-4">
      <div class="card-header"><h3 class="h4">Payout verification documents</h3></div>
      <div class="card-body">
        <p class="text-muted">
          Upload clear photos or scans (JPG, PNG, WebP or GIF, up to <?= e($maxMb) ?> MB).
          Documents are stored privately and can only be viewed by you and platform administrators.
        </p>
        <div class="row">
          <div class="col-md-6 mb-3">
            <div class="upload-box">
              <h4 class="h6">Tax ID / PAN document</h4>
              <?php if ($hasPan): ?>
                <p class="mb-2"><a href="<?= e(url('account/file.php?type=pan')) ?>" target="_blank" rel="noopener">View uploaded document</a></p>
              <?php else: ?>
                <p class="text-muted small mb-2">No document uploaded yet.</p>
              <?php endif; ?>
              <form method="post" action="<?= e(url('account/upload.php')) ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="type" value="pan">
                <div class="form-group">
                  <input type="file" name="document" accept="image/jpeg,image/png,image/webp,image/gif" required class="form-control-file">
                </div>
                <button type="submit" class="btn btn-primary btn-sm"><?= $hasPan ? 'Replace Document' : 'Upload Document' ?></button>
              </form>
            </div>
          </div>
          <div class="col-md-6 mb-3">
            <div class="upload-box">
              <h4 class="h6">Cancelled cheque or bank statement</h4>
              <?php if ($hasCheque): ?>
                <p class="mb-2"><a href="<?= e(url('account/file.php?type=cheque')) ?>" target="_blank" rel="noopener">View uploaded document</a></p>
              <?php else: ?>
                <p class="text-muted small mb-2">No document uploaded yet.</p>
              <?php endif; ?>
              <form method="post" action="<?= e(url('account/upload.php')) ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="type" value="cheque">
                <div class="form-group">
                  <input type="file" name="document" accept="image/jpeg,image/png,image/webp,image/gif" required class="form-control-file">
                </div>
                <button type="submit" class="btn btn-primary btn-sm"><?= $hasCheque ? 'Replace Document' : 'Upload Document' ?></button>
              </form>
            </div>
          </div>
        </div>
        <p class="text-danger small mb-0">
          <strong>Note:</strong> Payouts above <?= e(money(10000)) ?> require complete bank details, Tax ID / PAN and a cancelled cheque or bank statement.
          Smaller payouts can also be sent through a wallet number or UPI ID.
        </p>
      </div>
    </div>

    <div class="card mb-4">
      <div class="card-header"><h3 class="h4">Your payout details</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(url('account/bank-details.php')) ?>" novalidate>
          <?= csrf_field() ?>
          <div class="row">
            <div class="col-md-6 form-group">
              <label for="beneficaryName">Beneficiary name</label>
              <input type="text" class="form-control" id="beneficaryName" name="beneficaryName" maxlength="150" value="<?= e($value('beneficiary_name')) ?>" placeholder="Alex Morgan">
            </div>
            <div class="col-md-6 form-group">
              <label for="bankName">Bank name</label>
              <input type="text" class="form-control" id="bankName" name="bankName" maxlength="150" value="<?= e($value('bank_name')) ?>" placeholder="Sample National Bank">
            </div>
            <div class="col-md-6 form-group">
              <label for="accountNumber">Account number</label>
              <input type="text" inputmode="numeric" class="form-control" id="accountNumber" name="accountNumber" maxlength="34" value="<?= e($value('account_number')) ?>" placeholder="000123456789">
            </div>
            <div class="col-md-6 form-group">
              <label for="ifscCode">IFSC / SWIFT code</label>
              <input type="text" class="form-control" id="ifscCode" name="ifscCode" maxlength="20" value="<?= e($value('ifsc_code')) ?>" placeholder="EXAM0000123">
            </div>
            <div class="col-md-6 form-group">
              <label for="pancard">Tax ID / PAN number</label>
              <input type="text" class="form-control" id="pancard" name="pancard" maxlength="20" value="<?= e($value('pan_number')) ?>" placeholder="ABCDE1234F">
            </div>
            <div class="col-md-6 form-group">
              <label for="bankAddress">Bank branch address</label>
              <input type="text" class="form-control" id="bankAddress" name="bankAddress" maxlength="255" value="<?= e($value('bank_address')) ?>" placeholder="123 Example Street, Sample City">
            </div>
            <div class="col-md-6 form-group">
              <label for="paytm">Wallet number</label>
              <input type="text" class="form-control" id="paytm" name="paytm" maxlength="30" value="<?= e($value('paytm_number')) ?>" placeholder="+1 555 0101">
            </div>
            <div class="col-md-6 form-group">
              <label for="upi">UPI ID</label>
              <input type="text" class="form-control" id="upi" name="upi" maxlength="100" value="<?= e($value('upi_id')) ?>" placeholder="alex@example">
            </div>
          </div>
          <button type="submit" class="btn btn-primary">Save Details</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
