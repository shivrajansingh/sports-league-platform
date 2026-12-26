<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
$adminUser = require_admin();

$pageTitle = 'Users';
$activeNav = 'admin-users';
include __DIR__ . '/../includes/header.php';

$statuses = ['PENDING', 'APPROVED', 'REJECTED', 'BANNED', 'DISABLED', 'DELETED'];
$statusFilter = in_array($_GET['status'] ?? '', $statuses, true) ? (string) $_GET['status'] : '';
$search = trim((string) ($_GET['q'] ?? ''));
$search = mb_substr($search, 0, 60);

$where = [];
$params = [];
if ($statusFilter !== '') {
    $where[] = 'status = ?';
    $params[] = $statusFilter;
}
if ($search !== '') {
    $like = '%' . addcslashes($search, '%_\\') . '%';
    $where[] = '(username LIKE ? OR email LIKE ?)';
    $params[] = $like;
    $params[] = $like;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$perPage = 25;
$page = current_page();
$total = (int) db_value('SELECT COUNT(*) FROM users' . $whereSql, $params);
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = db()->prepare('SELECT id, username, email, role, status, phone, social_url, remarks, created_at, last_login_at FROM users' . $whereSql . ' ORDER BY id ASC LIMIT ' . $perPage . ' OFFSET ' . $offset);
$stmt->execute($params);
$users = $stmt->fetchAll();

$editUser = null;
$editId = max(0, int_input('edit', 0));
if ($editId > 0) {
    $editUser = db_fetch('SELECT * FROM users WHERE id = ?', [$editId]);
}

$badgeMap = ['APPROVED' => 'success', 'PENDING' => 'warning', 'REJECTED' => 'danger', 'BANNED' => 'danger', 'DISABLED' => 'secondary', 'DELETED' => 'dark'];

$queryBase = ['q' => $search, 'status' => $statusFilter];
$linkWith = static function (array $extra) use ($queryBase): string {
    return url('admin/users.php?' . http_build_query(array_filter($extra + $queryBase, static fn($v): bool => $v !== '' && $v !== null)));
};
?>
<?php if ($editUser !== null): ?>
  <div class="row mb-4">
    <div class="col-lg-8">
      <div class="card border-primary">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h3 class="h5 mb-0">Edit user: <?= e($editUser['username']) ?> (#<?= (int) $editUser['id'] ?>)</h3>
          <a class="btn btn-sm btn-outline-secondary" href="<?= e($linkWith([])) ?>">Close</a>
        </div>
        <div class="card-body">
          <p class="small text-muted mb-3">
            E-mail: <?= e($editUser['email']) ?> · Phone: <?= e($editUser['phone'] !== '' ? $editUser['phone'] : '—') ?> ·
            Social: <?= e($editUser['social_url'] !== '' ? $editUser['social_url'] : '—') ?> ·
            Registered: <?= e(format_datetime($editUser['created_at'])) ?> ·
            Last sign-in: <?= e(format_datetime($editUser['last_login_at'])) ?>
          </p>
          <form method="post" action="<?= e(url('admin/user-update.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="user_id" value="<?= (int) $editUser['id'] ?>">
            <input type="hidden" name="return" value="edit">
            <div class="form-row">
              <div class="form-group col-md-4">
                <label for="edit-role">Role</label>
                <select id="edit-role" name="role" class="form-control">
                  <option value="publisher" <?= $editUser['role'] === 'publisher' ? 'selected' : '' ?>>Publisher</option>
                  <option value="admin" <?= $editUser['role'] === 'admin' ? 'selected' : '' ?>>Administrator</option>
                </select>
              </div>
              <div class="form-group col-md-4">
                <label for="edit-status">Status</label>
                <select id="edit-status" name="status" class="form-control">
                  <?php foreach ($statuses as $status): ?>
                    <option value="<?= e($status) ?>" <?= $editUser['status'] === $status ? 'selected' : '' ?>><?= e(ucfirst(strtolower($status))) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group col-md-4">
                <label for="edit-social">Social URL or handle</label>
                <input id="edit-social" type="text" name="social_url" class="form-control" maxlength="255" value="<?= e($editUser['social_url']) ?>">
              </div>
            </div>
            <div class="form-group">
              <label for="edit-remarks">Remarks (shown to the user when banned or disabled)</label>
              <input id="edit-remarks" type="text" name="remarks" class="form-control" maxlength="255" value="<?= e($editUser['remarks']) ?>">
            </div>
            <button type="submit" class="btn btn-primary">Save User</button>
          </form>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>

<div class="row bg-white has-shadow">
  <div class="col-12">
    <form method="get" action="<?= e(url('admin/users.php')) ?>" class="form-inline mb-3">
      <label class="sr-only" for="q">Search</label>
      <input id="q" type="search" name="q" value="<?= e($search) ?>" placeholder="Search username or e-mail" class="form-control mr-2 mb-2">
      <label class="sr-only" for="status">Status</label>
      <select id="status" name="status" class="form-control mr-2 mb-2">
        <option value="">All statuses</option>
        <?php foreach ($statuses as $status): ?>
          <option value="<?= e($status) ?>" <?= $statusFilter === $status ? 'selected' : '' ?>><?= e(ucfirst(strtolower($status))) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-primary mb-2">Filter</button>
    </form>

    <div class="table-responsive">
      <table class="table table-bordered table-hover table-striped app-table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Username</th>
            <th>Email</th>
            <th>Role</th>
            <th>Status</th>
            <th>Registered</th>
            <th>Last sign-in</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$users): ?>
            <tr><td colspan="8" class="text-center text-muted">No users match the selected filters.</td></tr>
          <?php endif; ?>
          <?php foreach ($users as $item): ?>
            <tr>
              <td><?= (int) $item['id'] ?></td>
              <td><?= e($item['username']) ?></td>
              <td><?= e($item['email']) ?></td>
              <td><?= e(ucfirst($item['role'])) ?></td>
              <td><span class="badge badge-<?= e($badgeMap[$item['status']] ?? 'secondary') ?>"><?= e($item['status']) ?></span></td>
              <td><?= e(format_datetime($item['created_at'], 'M j, Y')) ?></td>
              <td><?= e(format_datetime($item['last_login_at'], 'M j, Y H:i')) ?></td>
              <td><a class="btn btn-sm btn-outline-primary" href="<?= e($linkWith(['edit' => (int) $item['id'], 'page' => $page])) ?>#edit">Edit</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="d-flex justify-content-between align-items-center">
      <?php if ($page > 1): ?>
        <a class="btn btn-outline-primary btn-sm" href="<?= e($linkWith(['page' => $page - 1])) ?>">&laquo; Previous</a>
      <?php else: ?><span></span><?php endif; ?>
      <span class="text-muted small">Page <?= $page ?> of <?= $totalPages ?> · <?= $total ?> user(s)</span>
      <?php if ($page < $totalPages): ?>
        <a class="btn btn-outline-primary btn-sm" href="<?= e($linkWith(['page' => $page + 1])) ?>">Next &raquo;</a>
      <?php else: ?><span></span><?php endif; ?>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
