<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_login();

$type = $_GET['type'] ?? '';
if (!in_array($type, ['pan', 'cheque'], true)) {
    abort(400, 'Unknown document type.');
}
$column = $type === 'pan' ? 'pan_card_file' : 'cheque_file';

$targetId = (int) $user['id'];
if (isset($_GET['user']) && $_GET['user'] !== '') {
    $requested = (int) $_GET['user'];
    if ($user['role'] === 'admin') {
        $targetId = $requested;
    } elseif ($requested !== $targetId) {
        abort(403, 'You do not have permission to view this document.');
    }
}

$row = db_fetch('SELECT ' . $column . ' AS file_name FROM bank_details WHERE user_id = ?', [$targetId]);
if ($row === null || empty($row['file_name'])) {
    abort(404, 'Document not found.');
}

$uploadDir = realpath((string) config('uploads.dir'));
$fileName = basename((string) $row['file_name']);
$path = $uploadDir !== false ? realpath($uploadDir . DIRECTORY_SEPARATOR . $fileName) : false;
if ($uploadDir === false || $path === false || !str_starts_with($path, $uploadDir . DIRECTORY_SEPARATOR) || !is_file($path)) {
    abort(404, 'Document not found.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = (string) $finfo->file($path);
if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
    abort(404, 'Document not found.');
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($path));
header('Content-Disposition: inline; filename="' . $type . '-document.' . pathinfo($fileName, PATHINFO_EXTENSION) . '"');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
readfile($path);
exit;
