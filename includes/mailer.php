<?php

declare(strict_types=1);

/**
 * Send a plain-text notification e-mail when mail delivery is enabled.
 *
 * Mail is disabled by default. When disabled the message is not sent and the
 * caller still receives true so that flows such as password recovery do not
 * reveal whether an address exists. Configure MAIL_ENABLED and MAIL_FROM in
 * config/config.php (or install an SMTP library) for real delivery.
 */
function send_mail(string $to, string $subject, string $body): bool
{
    $mail = config('mail', []);
    if (empty($mail['enabled'])) {
        return true;
    }
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $from = (string) ($mail['from'] ?? 'no-reply@example.com');
    $fromName = (string) ($mail['from_name'] ?? config('app.name', 'Sports League Platform'));
    if (!filter_var($from, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $headers = [
        'From'         => sprintf('%s <%s>', $fromName, $from),
        'MIME-Version' => '1.0',
        'Content-Type' => 'text/plain; charset=UTF-8',
        'X-Mailer'     => 'Sports League Platform',
    ];

    $subject = str_replace(["\r", "\n"], ' ', $subject);
    $to = str_replace(["\r", "\n"], '', $to);

    return @mail($to, $subject, $body, $headers);
}
