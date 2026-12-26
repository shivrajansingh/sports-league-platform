<?php

declare(strict_types=1);

if (!defined('SLP_ROOT')) {
    require_once __DIR__ . '/bootstrap.php';
}

$appName = (string) config('app.name', 'Sports League Platform');
$pageTitle = $pageTitle ?? 'Account';
$tagline = $tagline ?? '';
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
  <div class="page login-page">
    <div class="container d-flex align-items-center">
      <div class="form-holder has-shadow">
        <div class="row">
          <div class="col-lg-6">
            <div class="info d-flex align-items-center">
              <div class="content">
                <div class="logo">
                  <h1><a href="<?= e(url('index.php')) ?>"><img src="<?= e(url('images/home-icon.png')) ?>" style="width:100px" alt="<?= e($appName) ?>"></a></h1>
                  <h1><?= e($pageTitle) ?></h1>
                </div>
                <p><?= e($tagline) ?></p>
              </div>
            </div>
          </div>
          <div class="col-lg-6 bg-white">
            <div class="form d-flex align-items-center">
              <div class="content app-auth-form">
                <?= render_flash() ?>
