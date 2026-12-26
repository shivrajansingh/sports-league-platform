<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_login();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirect('account/campaigns.php');
}

$campaignId = int_input('campaign_id');
$page = max(1, int_input('page', 1));

$campaign = db_fetch("SELECT * FROM campaigns WHERE id = ? AND status = 'ACTIVE'", [$campaignId]);
if ($campaign === null) {
    flash('error', 'That campaign is not available.');
    redirect('account/campaigns.php?page=' . $page);
}

$key = bin2hex(random_bytes(6));
db_execute(
    'INSERT IGNORE INTO links (user_id, campaign_id, link_key) VALUES (?, ?, ?)',
    [(int) $user['id'], $campaignId, $key]
);

flash('success', 'Your tracking link is ready. Copy it and start sharing.');
redirect('account/campaigns.php?page=' . $page . '#campaign-' . $campaignId);
