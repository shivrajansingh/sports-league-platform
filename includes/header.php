<?php

declare(strict_types=1);

if (!defined('SLP_ROOT')) {
    require_once __DIR__ . '/bootstrap.php';
}

/** @var array $user */
$user = require_login();
$appName = (string) config('app.name', 'Sports League Platform');
$pageTitle = $pageTitle ?? 'Dashboard';
$activeNav = $activeNav ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($pageTitle . ' · ' . $appName) ?></title>
  <link rel="icon" href="<?= e(url('img/favicon.ico')) ?>">
  <link rel="stylesheet" href="<?= e(url('css/bootstrap.min.css')) ?>">
  <link rel="stylesheet" href="<?= e(url('assets/css/font-awesome.min.css')) ?>">
  <link rel="stylesheet" href="<?= e(url('css/style.default.css')) ?>">
  <link rel="stylesheet" href="<?= e(url('css/custom.css')) ?>">
</head>
<body>
<div class="page home-page">
  <header class="header">
    <nav class="navbar">
      <div class="container-fluid">
        <div class="navbar-holder d-flex align-items-center justify-content-between">
          <div class="navbar-header">
            <a href="<?= e(url('dashboard.php')) ?>" class="navbar-brand">
              <div class="brand-text brand-big"><span>Sports</span> <strong>League</strong></div>
              <div class="brand-text brand-small"><strong>SLP</strong></div>
            </a>
            <a id="toggle-btn" href="#" class="menu-btn active" aria-label="Toggle navigation"><span></span><span></span><span></span></a>
          </div>
          <ul class="nav-menu list-unstyled d-flex flex-md-row align-items-md-center">
            <li class="nav-item d-none d-md-flex align-items-center">
              <span class="nav-link text-muted">Signed in as <?= e($user['username']) ?></span>
            </li>
            <li class="nav-item">
              <form method="post" action="<?= e(url('auth/logout.php')) ?>" class="m-0">
                <?= csrf_field() ?>
                <button type="submit" class="nav-link logout btn btn-link app-logout">Logout <i class="fa fa-sign-out"></i></button>
              </form>
            </li>
          </ul>
        </div>
      </div>
    </nav>
  </header>
  <div class="page-content d-flex align-items-stretch">
    <?php include __DIR__ . '/sidebar.php'; ?>
    <div class="content-inner">
      <header class="page-header">
        <div class="container-fluid">
          <h2 class="no-margin-bottom"><?= e($pageTitle) ?></h2>
        </div>
      </header>
      <section class="dashboard-counts no-padding-bottom">
        <div class="container-fluid">
          <?= render_flash() ?>
