<?php

declare(strict_types=1);

if (!defined('SLP_ROOT')) {
    require_once __DIR__ . '/bootstrap.php';
}

$appName = (string) config('app.name', 'Sports League Platform');
$pageTitle = $pageTitle ?? $appName . ' — Publisher rewards for sports content';
$pageDescription = $pageDescription ?? 'Sports League Platform helps sports publishers share campaign links, track audience engagement and receive payouts.';
?>
<!DOCTYPE HTML>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="<?= e($pageDescription) ?>">
  <link rel="icon" href="<?= e(url('img/favicon.ico')) ?>">
  <link rel="stylesheet" href="<?= e(url('assets/css/main.css')) ?>">
  <link rel="stylesheet" href="<?= e(url('css/public.css')) ?>">
</head>
<body class="landing">
<a class="skip-link" href="#main-content">Skip to content</a>

<header id="header">
  <div class="logo"><a href="<?= e(url('index.php')) ?>">Sports <span>League</span></a></div>
  <a href="#menu"><span>Menu</span></a>
</header>

<nav id="menu" aria-label="Site menu">
  <ul class="links">
    <li><a href="<?= e(url('index.php')) ?>">Home</a></li>
    <li><a href="<?= e(url('auth/login.php')) ?>">Login</a></li>
    <li><a href="<?= e(url('auth/register.php')) ?>">Register</a></li>
    <li><a href="<?= e(url('terms.php')) ?>">Terms and Conditions</a></li>
    <li><a href="<?= e(url('privacy.php')) ?>">Privacy Policy</a></li>
  </ul>
</nav>

<main id="main-content">
