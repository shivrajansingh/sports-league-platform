<?php

declare(strict_types=1);

/** @var array $user */
/** @var string $activeNav */
$admin = ($user['role'] ?? '') === 'admin';

$publisherMenu = [
    'dashboard'       => ['Dashboard', 'fa-dashboard', 'dashboard.php'],
    'campaigns'       => ['Campaigns', 'fa-bullhorn', 'account/campaigns.php'],
    'reports'         => ['Reports', 'fa-bar-chart', 'account/reports.php'],
    'payments'        => ['Payment History', 'fa-money', 'account/payment-history.php'],
    'bank'            => ['Bank Details', 'fa-bank', 'account/bank-details.php'],
    'personal'        => ['Personal Details', 'fa-user', 'account/personal-details.php'],
    'messages'        => ['Messages', 'fa-envelope', 'account/messages.php'],
];

$adminMenu = [
    'admin-overview'  => ['Overview', 'fa-th-large', 'admin/index.php'],
    'admin-users'     => ['Users', 'fa-users', 'admin/users.php'],
    'admin-requests'  => ['User Requests', 'fa-user-plus', 'admin/user-requests.php'],
    'admin-campaigns' => ['Campaigns', 'fa-newspaper-o', 'admin/campaigns.php'],
    'admin-reports'   => ['Daily Reports', 'fa-calculator', 'admin/reports.php'],
    'admin-payments'  => ['Payments', 'fa-credit-card', 'admin/payments.php'],
    'admin-deductions'=> ['Deductions', 'fa-percent', 'admin/deductions.php'],
    'admin-bank'      => ['Bank Details', 'fa-bank', 'admin/bank-details.php'],
    'admin-contacts'  => ['Contact Messages', 'fa-inbox', 'admin/contacts.php'],
    'admin-messages'  => ['Conversations', 'fa-comments', 'admin/messages.php'],
];
?>
<nav class="side-navbar" aria-label="Main navigation">
  <div class="sidebar-header d-flex align-items-center">
    <div class="avatar"><img src="<?= e(url('images/user.jpg')) ?>" alt="" class="img-fluid rounded-circle"></div>
    <div class="title">
      <h1 class="h4"><?= e($user['username']) ?></h1>
      <p><?= $admin ? 'Administrator' : 'Publisher' ?></p>
    </div>
  </div>
  <span class="heading">Main</span>
  <ul class="list-unstyled">
    <li class="<?= $activeNav === 'dashboard' ? 'active' : '' ?>">
      <a href="<?= e(url('dashboard.php')) ?>"><i class="fa fa-dashboard"></i>Dashboard</a>
    </li>
  </ul>

  <span class="heading">Publisher</span>
  <ul class="list-unstyled">
    <?php foreach ($publisherMenu as $key => [$label, $icon, $path]): ?>
      <?php if ($key === 'dashboard') { continue; } ?>
      <li class="<?= $activeNav === $key ? 'active' : '' ?>">
        <a href="<?= e(url($path)) ?>"><i class="fa <?= e($icon) ?>"></i><?= e($label) ?></a>
      </li>
    <?php endforeach; ?>
  </ul>

  <?php if ($admin): ?>
    <span class="heading">Administration</span>
    <ul class="list-unstyled">
      <?php foreach ($adminMenu as $key => [$label, $icon, $path]): ?>
        <li class="<?= $activeNav === $key ? 'active' : '' ?>">
          <a href="<?= e(url($path)) ?>"><i class="fa <?= e($icon) ?>"></i><?= e($label) ?></a>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <span class="heading">Account</span>
  <ul class="list-unstyled">
    <li class="<?= $activeNav === 'password' ? 'active' : '' ?>">
      <a href="<?= e(url('auth/change-password.php')) ?>"><i class="fa fa-key"></i>Change Password</a>
    </li>
  </ul>
</nav>
