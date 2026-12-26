<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$statuses = ['ACTIVE', 'PAUSED', 'ARCHIVED'];

/**
 * Return a unique campaign slug, appending a numeric suffix when needed.
 */
function unique_campaign_slug(string $base, int $ignoreId = 0): string
{
    $slug = slugify($base);
    if ($slug === '') {
        $slug = 'campaign';
    }
    $slug = substr($slug, 0, 150);
    $candidate = $slug;
    $suffix = 2;
    while (db_value('SELECT id FROM campaigns WHERE slug = ? AND id <> ?', [$candidate, $ignoreId]) !== null) {
        $candidate = $slug . '-' . $suffix;
        $suffix++;
    }
    return $candidate;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = input('action');
    $errors = [];
    $title = input('title');
    $destination = input('destination_url');
    $image = input('image_url');
    $category = input('category', 'General');
    $status = input('status', 'ACTIVE');
    $slugInput = input('slug');

    if ($action === 'delete') {
        $id = int_input('id');
        db_execute('DELETE FROM campaigns WHERE id = ?', [$id]);
        flash('success', 'Campaign deleted. Related tracking links and report rows were removed as well.');
        redirect('admin/campaigns.php');
    }

    if (!in_array($action, ['create', 'update'], true)) {
        abort(400, 'Unknown action.');
    }
    if (mb_strlen($title) < 2 || mb_strlen($title) > 160) {
        $errors[] = 'Title must be between 2 and 160 characters.';
    }
    if (!is_http_url($destination) || mb_strlen($destination) > 500) {
        $errors[] = 'Destination URL must be a valid http(s) URL of at most 500 characters.';
    }
    if ($image !== '' && (!is_http_url($image) || mb_strlen($image) > 500)) {
        $errors[] = 'Image URL must be empty or a valid http(s) URL of at most 500 characters.';
    }
    if (mb_strlen($category) > 60 || $category === '') {
        $errors[] = 'Category is required and must be at most 60 characters.';
    }
    if (!in_array($status, $statuses, true)) {
        $errors[] = 'Invalid status.';
    }
    if ($slugInput !== '' && !preg_match('/^[a-z0-9-]{2,150}$/', $slugInput)) {
        $errors[] = 'Slug may only contain lowercase letters, numbers and dashes.';
    }

    $id = $action === 'update' ? int_input('id') : 0;
    if ($action === 'update' && db_value('SELECT id FROM campaigns WHERE id = ?', [$id]) === null) {
        $errors[] = 'Campaign not found.';
    }
    if ($errors) {
        foreach ($errors as $message) {
            flash('error', $message);
        }
        redirect('admin/campaigns.php' . ($action === 'update' ? '?edit=' . $id : ''));
    }

    $slug = unique_campaign_slug($slugInput !== '' ? $slugInput : $title, $id);

    if ($action === 'create') {
        db_execute(
            'INSERT INTO campaigns (title, slug, destination_url, image_url, category, status) VALUES (?, ?, ?, ?, ?, ?)',
            [$title, $slug, $destination, $image, $category, $status]
        );
        flash('success', 'Campaign created.');
    } else {
        db_execute(
            'UPDATE campaigns SET title = ?, slug = ?, destination_url = ?, image_url = ?, category = ?, status = ? WHERE id = ?',
            [$title, $slug, $destination, $image, $category, $status, $id]
        );
        flash('success', 'Campaign updated.');
    }
    redirect('admin/campaigns.php');
}

$pageTitle = 'Campaigns';
$activeNav = 'admin-campaigns';
include __DIR__ . '/../includes/header.php';

$editId = max(0, int_input('edit', 0));
$editCampaign = $editId > 0 ? db_fetch('SELECT * FROM campaigns WHERE id = ?', [$editId]) : null;
$campaigns = db_fetch_all(
    'SELECT c.*, (SELECT COUNT(*) FROM links l WHERE l.campaign_id = c.id) AS link_count FROM campaigns c ORDER BY c.created_at DESC, c.id DESC'
);
$badgeMap = ['ACTIVE' => 'success', 'PAUSED' => 'warning', 'ARCHIVED' => 'secondary'];
$formValues = $editCampaign ?? ['title' => '', 'slug' => '', 'destination_url' => '', 'image_url' => '', 'category' => 'General', 'status' => 'ACTIVE'];
?>
<div class="row">
  <div class="col-lg-5 mb-4">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="h5 mb-0"><?= $editCampaign ? 'Edit campaign #' . (int) $editCampaign['id'] : 'Add a campaign' ?></h3>
        <?php if ($editCampaign): ?><a class="btn btn-sm btn-outline-secondary" href="<?= e(url('admin/campaigns.php')) ?>">Cancel</a><?php endif; ?>
      </div>
      <div class="card-body">
        <form method="post" action="<?= e(url('admin/campaigns.php')) ?>" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="<?= $editCampaign ? 'update' : 'create' ?>">
          <?php if ($editCampaign): ?><input type="hidden" name="id" value="<?= (int) $editCampaign['id'] ?>"><?php endif; ?>
          <div class="form-group">
            <label for="title">Title</label>
            <input id="title" name="title" type="text" class="form-control" maxlength="160" required value="<?= e($formValues['title']) ?>" placeholder="Weekend Football Roundup">
          </div>
          <div class="form-group">
            <label for="destination_url">Destination URL</label>
            <input id="destination_url" name="destination_url" type="url" class="form-control" maxlength="500" required value="<?= e($formValues['destination_url']) ?>" placeholder="https://example.com/campaigns/football-roundup">
          </div>
          <div class="form-group">
            <label for="image_url">Image URL (optional)</label>
            <input id="image_url" name="image_url" type="url" class="form-control" maxlength="500" value="<?= e($formValues['image_url']) ?>" placeholder="https://example.com/images/football.jpg">
          </div>
          <div class="form-row">
            <div class="form-group col-md-6">
              <label for="category">Category</label>
              <input id="category" name="category" type="text" class="form-control" maxlength="60" required value="<?= e($formValues['category']) ?>">
            </div>
            <div class="form-group col-md-6">
              <label for="status">Status</label>
              <select id="status" name="status" class="form-control">
                <?php foreach ($statuses as $status): ?>
                  <option value="<?= e($status) ?>" <?= $formValues['status'] === $status ? 'selected' : '' ?>><?= e(ucfirst(strtolower($status))) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label for="slug">Slug (optional, generated from the title)</label>
            <input id="slug" name="slug" type="text" class="form-control" maxlength="150" pattern="[a-z0-9-]{2,150}" value="<?= e($formValues['slug']) ?>" placeholder="weekend-football-roundup">
          </div>
          <button type="submit" class="btn btn-primary"><?= $editCampaign ? 'Save Changes' : 'Create Campaign' ?></button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header"><h3 class="h5 mb-0">Campaign library</h3></div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-striped table-hover mb-0 app-table">
            <thead>
              <tr><th>ID</th><th>Title</th><th>Category</th><th>Status</th><th class="text-right">Links</th><th></th></tr>
            </thead>
            <tbody>
              <?php if (!$campaigns): ?>
                <tr><td colspan="6" class="text-center text-muted">No campaigns yet. Create the first one on the left.</td></tr>
              <?php endif; ?>
              <?php foreach ($campaigns as $campaign): ?>
                <tr>
                  <td><?= (int) $campaign['id'] ?></td>
                  <td>
                    <strong><?= e($campaign['title']) ?></strong><br>
                    <a class="small" href="<?= e($campaign['destination_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e(mb_strimwidth($campaign['destination_url'], 0, 48, '…')) ?></a>
                  </td>
                  <td><?= e($campaign['category']) ?></td>
                  <td><span class="badge badge-<?= e($badgeMap[$campaign['status']] ?? 'secondary') ?>"><?= e($campaign['status']) ?></span></td>
                  <td class="text-right"><?= (int) $campaign['link_count'] ?></td>
                  <td class="text-nowrap">
                    <a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin/campaigns.php?edit=' . (int) $campaign['id'])) ?>">Edit</a>
                    <form method="post" action="<?= e(url('admin/campaigns.php')) ?>" class="d-inline" onsubmit="return confirm('Delete this campaign? Its tracking links and report rows will also be removed.');">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= (int) $campaign['id'] ?>">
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
