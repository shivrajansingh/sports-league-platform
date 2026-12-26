<?php

declare(strict_types=1);

/**
 * Escape a value for safe output in HTML text and attributes.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Read a configuration value using dot notation, e.g. config('db.host').
 */
function config(?string $key = null, mixed $default = null): mixed
{
    $config = $GLOBALS['slp_config'] ?? [];
    if ($key === null) {
        return $config;
    }
    $value = $config;
    foreach (explode('.', $key) as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }
        $value = $value[$segment];
    }
    return $value;
}

/**
 * Build an absolute URL for an application path.
 */
function url(string $path = ''): string
{
    return rtrim((string) config('app.url', ''), '/') . '/' . ltrim($path, '/');
}

/**
 * Redirect to an application path and stop execution.
 */
function redirect(string $path): never
{
    header('Location: ' . (preg_match('#^https?://#i', $path) ? $path : url($path)));
    exit;
}

/**
 * Store or read a one-time flash message. Types: success, error, info.
 */
function flash(?string $type = null, ?string $message = null): ?array
{
    if ($type !== null && $message !== null) {
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
        return null;
    }
    $messages = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $messages ?: null;
}

/**
 * Render queued flash messages and clear them.
 */
function render_flash(): string
{
    $messages = flash();
    if (!$messages) {
        return '';
    }
    $html = '';
    foreach ($messages as $item) {
        $class = in_array($item['type'], ['success', 'error', 'info'], true) ? $item['type'] : 'info';
        $role = $class === 'error' ? 'alert' : 'status';
        $html .= '<div class="alert alert-' . $class . ' app-alert" role="' . $role . '">' . e($item['message']) . '</div>';
    }
    return $html;
}

/**
 * Return the per-session CSRF token, creating it on first use.
 */
function csrf_token(): string
{
    if (empty($_SESSION['_csrf']) || !is_string($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

/**
 * Hidden CSRF input for regular HTML forms.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

/**
 * Reject POST requests that do not carry the current session's CSRF token.
 */
function enforce_csrf(): void
{
    $sent = $_POST['_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $expected = $_SESSION['_csrf'] ?? '';
    if (!is_string($sent) || $sent === '' || !is_string($expected) || $expected === '' || !hash_equals($expected, $sent)) {
        abort(419, 'Your session expired or this request could not be verified. Please reload the page and try again.');
    }
}

/**
 * Terminate the request with a minimal, escaped error page.
 */
function abort(int $status, string $message): never
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
    }
    $title = 'Request failed';
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . e($title) . '</title><style>body{font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:#f4f6fa;color:#2b2d42;margin:0;padding:3rem 1rem}'
        . '.box{max-width:32rem;margin:0 auto;background:#fff;border-radius:.75rem;padding:2rem;box-shadow:0 10px 30px rgba(17,24,39,.08)}'
        . 'h1{font-size:1.35rem;margin:0 0 .75rem}a{color:#4b7bec}</style></head><body><div class="box"><h1>' . e($title) . '</h1><p>'
        . e($message) . '</p><p><a href="' . e(url('')) . '">Return to the home page</a></p></div></body></html>';
    exit;
}

/**
 * Shared PDO connection (created lazily so public pages work before installation).
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $db = config('db', []);
    $dsn = !empty($db['socket'])
        ? sprintf('mysql:unix_socket=%s;dbname=%s;charset=utf8mb4', $db['socket'], $db['name'])
        : sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $db['host'], (int) $db['port'], $db['name']);

    $pdo = new PDO($dsn, (string) $db['user'], (string) $db['pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    return $pdo;
}

function db_query(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function db_fetch(string $sql, array $params = []): ?array
{
    $row = db_query($sql, $params)->fetch();
    return $row === false ? null : $row;
}

function db_fetch_all(string $sql, array $params = []): array
{
    return db_query($sql, $params)->fetchAll();
}

function db_value(string $sql, array $params = []): mixed
{
    $value = db_query($sql, $params)->fetchColumn();
    return $value === false ? null : $value;
}

function db_execute(string $sql, array $params = []): int
{
    return db_query($sql, $params)->rowCount();
}

/**
 * Read a value from the settings table.
 */
function setting(string $name, mixed $default = null): mixed
{
    static $cache = [];
    if (!array_key_exists($name, $cache)) {
        $value = db_value('SELECT value FROM settings WHERE name = ?', [$name]);
        $cache[$name] = $value === null ? $default : $value;
    }
    return $cache[$name];
}

/**
 * Current RPM / CPM rate: payout per 1,000 pageviews.
 */
function earning_rate(): float
{
    return max(0.0, (float) setting('earning_rate_per_1000', '4.00'));
}

/**
 * Format an amount using the configured currency symbol.
 */
function money(float|int|string|null $amount): string
{
    return (string) config('app.currency', '$') . number_format((float) $amount, 2);
}

/**
 * Format a decimal as a percentage, e.g. 0.4215 -> "42.15%".
 */
function percent(float|int|string|null $fraction): string
{
    return number_format(((float) $fraction) * 100, 2) . '%';
}

/**
 * Safe client IP address for audit logging.
 */
function client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    return is_string($ip) ? substr($ip, 0, 45) : '';
}

/**
 * Validate a YYYY-MM-DD date string and return it, or null when invalid.
 */
function parse_date(mixed $value): ?string
{
    if (!is_string($value)) {
        return null;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return ($date && $date->format('Y-m-d') === $value) ? $value : null;
}

/**
 * Trimmed POST/GET string helper.
 */
function input(string $key, string $default = ''): string
{
    $raw = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($raw) ? trim($raw) : $default;
}

/**
 * Positive integer helper for POST/GET values.
 */
function int_input(string $key, int $default = 0): int
{
    $raw = $_POST[$key] ?? $_GET[$key] ?? null;
    return is_scalar($raw) ? (int) $raw : $default;
}

/**
 * Maximum upload size in bytes.
 */
function upload_max_bytes(): int
{
    return max(1024, (int) config('uploads.max_bytes', 2 * 1024 * 1024));
}

/**
 * Current page number from ?page=, clamped to a sane range.
 */
function current_page(): int
{
    return max(1, int_input('page', 1));
}

/**
 * Format a timestamp for display.
 */
function format_datetime(?string $value, string $format = 'M j, Y H:i'): string
{
    if (!$value) {
        return '—';
    }
    $ts = strtotime($value);
    return $ts === false ? (string) $value : date($format, $ts);
}

/**
 * True when the value is a well-formed http(s) URL.
 */
function is_http_url(string $value): bool
{
    return filter_var($value, FILTER_VALIDATE_URL) !== false && (bool) preg_match('#^https?://#i', $value);
}

/**
 * Build the public tracking URL for a publisher link.
 */
function tracking_url(array $campaign, array $link, int $userId): string
{
    $base = (string) $campaign['destination_url'];
    $query = http_build_query([
        'utm_source'   => 'publisher_' . $userId,
        'utm_medium'   => 'link',
        'utm_campaign' => (string) $campaign['slug'],
        'slp'          => (string) $link['link_key'],
    ]);
    return $base . (strpos($base, '?') === false ? '?' : '&') . $query;
}

/**
 * Convert a campaign title into a URL-safe slug.
 */
function slugify(string $value): string
{
    $slug = strtolower(trim($value));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    return trim($slug, '-');
}
