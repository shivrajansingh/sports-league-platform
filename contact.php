<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirect('index.php#contact');
}

$name = input('name');
$email = input('email');
$message = input('message');
$honeypot = input('website');

// Bots that fill the hidden honeypot field receive the normal success message.
if ($honeypot !== '') {
    flash('success', 'Thank you! Your message has been received.');
    redirect('index.php#contact');
}

$errors = [];
if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
    $errors[] = 'Please enter your name (2 to 100 characters).';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
    $errors[] = 'Please enter a valid e-mail address.';
}
if (mb_strlen($message) < 10 || mb_strlen($message) > 3000) {
    $errors[] = 'Please enter a message between 10 and 3000 characters.';
}

$lastSent = (int) ($_SESSION['last_contact_at'] ?? 0);
if (time() - $lastSent < 30) {
    $errors[] = 'Please wait a few seconds before sending another message.';
}

if ($errors) {
    foreach ($errors as $error) {
        flash('error', $error);
    }
    redirect('index.php#contact');
}

db_execute(
    'INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)',
    [$name, $email, $message]
);
$_SESSION['last_contact_at'] = time();

flash('success', 'Thank you! Your message has been received and the team will get back to you.');
redirect('index.php#contact');
