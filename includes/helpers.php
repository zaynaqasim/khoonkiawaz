<?php
// Small shared helpers: escaping, redirects, flash messages, CSRF, formatting and page layout.

/** Escape text for HTML output (prevents XSS, NFR-9). */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $to): never
{
    header('Location: ' . $to, true, 303);
    exit;
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/** Trimmed string from POST (or GET with $from = $_GET). */
function input(string $key, ?array $from = null): string
{
    $src = $from ?? $_POST;
    $v = $src[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}

function flash(string $message, string $type = 'ok'): void
{
    $_SESSION['flash'][] = [$type, $message];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** "Ayesha Khan" -> "Ayesha K." so full names are not exposed publicly. */
function short_name(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    if (count($parts) < 2) {
        return $parts[0];
    }
    return $parts[0] . ' ' . mb_strtoupper(mb_substr(end($parts), 0, 1)) . '.';
}

/** "Today, 6:00 PM", "Tomorrow, 10:00 AM" or "Sun 14 Dec, 2:00 PM". */
function fmt_when(string $datetime): string
{
    $t = strtotime($datetime);
    $day = date('Y-m-d', $t);
    if ($day === date('Y-m-d')) {
        $label = 'Today';
    } elseif ($day === date('Y-m-d', strtotime('+1 day'))) {
        $label = 'Tomorrow';
    } elseif ($day === date('Y-m-d', strtotime('-1 day'))) {
        $label = 'Yesterday';
    } else {
        $label = date('D j M', $t);
    }
    return $label . ', ' . date('g:i A', $t);
}

function fmt_date(?string $date): string
{
    return $date ? date('j M Y', strtotime($date)) : '';
}

function valid_phone(string $phone): bool
{
    return (bool)preg_match('/^03\d{2}[ -]?\d{7}$/', $phone);
}

function plural(int $n, string $word): string
{
    return $n . ' ' . $word . ($n === 1 ? '' : 's');
}

/** Round blood-group badge used on every card. */
function bg_badge(string $group): string
{
    return '<span class="bg" aria-label="Blood group ' . e($group) . '">' . e($group) . '</span>';
}

function client_ip(): string
{
    return substr($_SERVER['REMOTE_ADDR'] ?? 'cli', 0, 45);
}

/** Record logins, contact attempts and reports so admins can spot abuse. */
function log_activity(?int $userId, string $action, string $detail = ''): void
{
    q('INSERT INTO activity_log (user_id, action, detail, ip) VALUES (?, ?, ?, ?)',
        [$userId, $action, mb_substr($detail, 0, 200), client_ip()]);
}

/** Only allow redirects to our own pages, e.g. "search.php?g=O-" (prevents open redirects). */
function safe_next(string $next, string $fallback): string
{
    return preg_match('/^[a-z_]+\.php(\?[^\s]*)?$/', $next) ? $next : $fallback;
}

/** Path + query of the current page, e.g. "search.php?g=O-". */
function current_page(): string
{
    $page = basename(parse_url($_SERVER['REQUEST_URI'] ?? 'index.php', PHP_URL_PATH) ?: 'index.php');
    $qs = $_SERVER['QUERY_STRING'] ?? '';
    return $page . ($qs !== '' ? '?' . $qs : '');
}

function page_header(string $title, string $active = ''): void
{
    require ROOT . '/includes/layout/header.php';
}

function page_footer(): void
{
    require ROOT . '/includes/layout/footer.php';
}

/** Stop and show an error page with the right HTTP status code. */
function abort(int $code, string $title, string $message): never
{
    http_response_code($code);
    page_header($title);
    echo '<div class="card center-card"><h1 class="h2">' . e($title) . '</h1><p class="muted">' . e($message) . '</p>'
        . '<a class="btn" href="index.php">Back to home</a></div>';
    page_footer();
    exit;
}
