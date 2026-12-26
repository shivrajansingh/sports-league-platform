<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_login();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirect('account/bank-details.php');
}

$userId = (int) $user['id'];
$type = input('type');
if (!in_array($type, ['pan', 'cheque'], true)) {
    abort(400, 'Unknown document type.');
}
$column = $type === 'pan' ? 'pan_card_file' : 'cheque_file';

$file = $_FILES['document'] ?? null;
if (!is_array($file) || !isset($file['error'], $file['tmp_name'], $file['size']) || is_array($file['error'])) {
    flash('error', 'Please choose a document to upload.');
    redirect('account/bank-details.php');
}

if ($file['error'] !== UPLOAD_ERR_OK) {
    $limitMb = number_format(upload_max_bytes() / (1024 * 1024), 1);
    flash('error', in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
        ? 'The selected file is too large. The maximum size is ' . $limitMb . ' MB.'
        : 'The upload did not complete. Please try again.');
    redirect('account/bank-details.php');
}

if ($file['size'] <= 0 || $file['size'] > upload_max_bytes()) {
    flash('error', 'The selected file is empty or too large.');
    redirect('account/bank-details.php');
}

if (!is_uploaded_file((string) $file['tmp_name'])) {
    flash('error', 'The upload could not be verified.');
    redirect('account/bank-details.php');
}

// Validate real image content instead of trusting the file name or browser MIME type.
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = (string) $finfo->file((string) $file['tmp_name']);
$allowed = [
    'image/jpeg' => ['jpg', IMAGETYPE_JPEG],
    'image/png'  => ['png', IMAGETYPE_PNG],
    'image/webp' => ['webp', IMAGETYPE_WEBP],
    'image/gif'  => ['gif', IMAGETYPE_GIF],
];
$imageInfo = @getimagesize((string) $file['tmp_name']);
if (!isset($allowed[$mime]) || $imageInfo === false || (int) ($imageInfo[2] ?? 0) !== $allowed[$mime][1]) {
    flash('error', 'Only JPG, PNG, WebP or GIF images are accepted.');
    redirect('account/bank-details.php');
}

$uploadDir = (string) config('uploads.dir');
if (!is_dir($uploadDir) && !@mkdir($uploadDir, 0770, true) && !is_dir($uploadDir)) {
    throw new RuntimeException('Upload directory is not writable.');
}

$fileName = bin2hex(random_bytes(16)) . '.' . $allowed[$mime][0];
$destination = $uploadDir . DIRECTORY_SEPARATOR . $fileName;
if (!move_uploaded_file((string) $file['tmp_name'], $destination)) {
    throw new RuntimeException('Unable to store the uploaded document.');
}
@chmod($destination, 0640);

$existing = db_fetch('SELECT id, ' . $column . ' AS current_file FROM bank_details WHERE user_id = ?', [$userId]);
if ($existing === null) {
    db_execute('INSERT INTO bank_details (user_id, ' . $column . ') VALUES (?, ?)', [$userId, $fileName]);
} else {
    db_execute('UPDATE bank_details SET ' . $column . ' = ? WHERE user_id = ?', [$fileName, $userId]);
    if (!empty($existing['current_file'])) {
        $oldFile = $uploadDir . DIRECTORY_SEPARATOR . basename((string) $existing['current_file']);
        if (is_file($oldFile)) {
            @unlink($oldFile);
        }
    }
}

flash('success', 'Your document has been uploaded.');
redirect('account/bank-details.php');
