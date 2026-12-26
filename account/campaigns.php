<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$pageTitle = 'Campaigns';
$activeNav = 'campaigns';
include __DIR__ . '/../includes/header.php';

$perPage = 9;
$page = current_page();
$total = (int) db_value("SELECT COUNT(*) FROM campaigns WHERE status = 'ACTIVE'");
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = db()->prepare("SELECT * FROM campaigns WHERE status = 'ACTIVE' ORDER BY created_at DESC, id DESC LIMIT :limit OFFSET :offset");
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$campaigns = $stmt->fetchAll();

$linksByCampaign = [];
if ($campaigns) {
    $ids = array_map(static fn(array $c): int => (int) $c['id'], $campaigns);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $rows = db_fetch_all(
        "SELECT campaign_id, link_key FROM links WHERE user_id = ? AND campaign_id IN ($placeholders)",
        array_merge([(int) $user['id']], $ids)
    );
    foreach ($rows as $row) {
        $linksByCampaign[(int) $row['campaign_id']] = $row;
    }
}
?>

<div class="row">
  <?php if (!$campaigns): ?>
    <div class="col-12">
      <div class="card"><div class="card-body text-muted">There are no active campaigns right now. Please check back later.</div></div>
    </div>
  <?php endif; ?>

  <?php foreach ($campaigns as $campaign): ?>
    <?php
      $cid = (int) $campaign['id'];
      $link = $linksByCampaign[$cid] ?? null;
      $tracking = $link ? tracking_url($campaign, $link, (int) $user['id']) : '';
    ?>
    <div class="col-lg-4 col-md-6 mb-4" id="campaign-<?= $cid ?>">
      <div class="card campaign-card h-100">
        <?php if (is_http_url((string) $campaign['image_url'])): ?>
          <div class="campaign-image" role="img" aria-label="<?= e($campaign['title']) ?>" style="background-image: linear-gradient(135deg, rgba(22, 34, 74, .35), rgba(63, 127, 209, .35)), url('<?= e($campaign['image_url']) ?>');"></div>
        <?php else: ?>
          <div class="campaign-image campaign-placeholder"><i class="fa fa-trophy" aria-hidden="true"></i></div>
        <?php endif; ?>
        <div class="card-body d-flex flex-column">
          <span class="badge badge-info align-self-start mb-2"><?= e($campaign['category']) ?></span>
          <h3 class="h5 card-title"><?= e($campaign['title']) ?></h3>
          <p class="card-text text-muted small mb-3">
            Destination: <a href="<?= e($campaign['destination_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e(parse_url((string) $campaign['destination_url'], PHP_URL_HOST) ?: $campaign['destination_url']) ?></a>
          </p>
          <div class="mt-auto">
            <?php if ($link !== null): ?>
              <label class="small text-muted mb-1" for="tracking-<?= $cid ?>">Your tracking link</label>
              <div class="input-group">
                <input id="tracking-<?= $cid ?>" type="text" readonly class="form-control form-control-sm tracking-link" value="<?= e($tracking) ?>">
                <div class="input-group-append">
                  <button type="button" class="btn btn-sm btn-outline-primary copy-link" data-copy-target="tracking-<?= $cid ?>">Copy</button>
                </div>
              </div>
            <?php else: ?>
              <form method="post" action="<?= e(url('account/link.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="campaign_id" value="<?= $cid ?>">
                <input type="hidden" name="page" value="<?= $page ?>">
                <button type="submit" class="btn btn-primary btn-block">Get Tracking Link</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php if ($totalPages > 1): ?>
  <nav aria-label="Campaign pages" class="d-flex justify-content-between align-items-center">
    <?php if ($page > 1): ?>
      <a class="btn btn-outline-primary" href="<?= e(url('account/campaigns.php?page=' . ($page - 1))) ?>">&laquo; Previous</a>
    <?php else: ?>
      <span></span>
    <?php endif; ?>
    <span class="text-muted small">Page <?= $page ?> of <?= $totalPages ?></span>
    <?php if ($page < $totalPages): ?>
      <a class="btn btn-outline-primary" href="<?= e(url('account/campaigns.php?page=' . ($page + 1))) ?>">Next &raquo;</a>
    <?php else: ?>
      <span></span>
    <?php endif; ?>
  </nav>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
