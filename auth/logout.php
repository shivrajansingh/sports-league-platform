<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirect(!empty($_SESSION['uid']) ? 'dashboard.php' : 'auth/login.php');
}

logout_user();
flash('success', 'You have been signed out.');
redirect('auth/login.php');
