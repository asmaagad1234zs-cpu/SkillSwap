<?php
/*
 * Skill Swap - small shared helper functions (Module 5)
 */
declare(strict_types=1);

/** Escapes text before printing it into HTML (prevents XSS). Use for EVERY value from users or the database. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Builds an absolute URL inside the project, e.g. url('dashboard.php') -> /skillswap/dashboard.php */
function url(string $path = ''): string
{
    return rtrim(app_config()['base_url'], '/') . '/' . ltrim($path, '/');
}

/** Redirects to a project page and stops the script. */
function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Reads a trimmed string from POST data ('' if missing). */
function post_str(string $key): string
{
    return trim((string) ($_POST[$key] ?? ''));
}

/** Reads a positive integer from POST or GET, or null if missing/invalid. */
function input_int(string $key, string $source = 'GET'): ?int
{
    $data = $source === 'POST' ? $_POST : $_GET;
    $value = filter_var($data[$key] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $value === false || $value === null ? null : (int) $value;
}

/* ---------- Flash messages: shown once on the next page ---------- */

/** @param string $type 'success' or 'error' */
function flash_set(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** Returns and clears all pending flash messages. */
function flash_take(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/* ---------- CSRF protection for every POST form ---------- */

/** A random token stored in the session; every form sends it back. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Hidden input to put inside every POST form. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Stops the request if the POSTed token does not match (form did not come from our site). */
function verify_csrf(): void
{
    $sent = (string) ($_POST['csrf_token'] ?? '');
    if ($sent === '' || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('Invalid or expired form. Please go back, refresh the page and try again.');
    }
}

/** Only allow POST for actions that change data; verifies CSRF too. */
function require_post(): void
{
    if (!is_post()) {
        http_response_code(405);
        exit('This action requires a form submission (POST).');
    }
    verify_csrf();
}

/* ---------- Display helpers ---------- */

/** Formats a DATETIME from the database for display, e.g. "Sat 27 Dec 2026, 18:00". */
function format_datetime(?string $value): string
{
    if ($value === null || $value === '') {
        return '';
    }
    return date('D j M Y, H:i', strtotime($value));
}

/** Names of the week days, index = day_of_week stored in the database (0 = Sunday). */
function day_names(): array
{
    return ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
}

/** Status badge HTML, e.g. <span class="badge badge-pending">pending</span> */
function status_badge(string $status): string
{
    return '<span class="badge badge-' . e($status) . '">' . e(ucfirst($status)) . '</span>';
}

/** Star rating text like ★★★★☆ for a number 1-5. */
function stars(float $rating): string
{
    $full = (int) round($rating);
    return str_repeat('★', $full) . str_repeat('☆', 5 - $full);
}
