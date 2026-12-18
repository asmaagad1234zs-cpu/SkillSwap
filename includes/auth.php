<?php
/*
 * Skill Swap - sessions and login state (Module 5, used by every module)
 *
 * Agreed session keys:
 *   $_SESSION['user_id']   - id of the logged-in user
 *   $_SESSION['full_name'] - name shown in the header
 */
declare(strict_types=1);

/** Starts the PHP session with safe cookie settings. */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    ini_set('session.use_strict_mode', '1');   // reject session ids PHP did not create
    ini_set('session.use_only_cookies', '1');  // never accept the session id from the URL
    session_name('SKILLSWAPSESSID');
    session_set_cookie_params([
        'lifetime' => 0,          // until the browser is closed
        'path'     => '/',
        'httponly' => true,       // JavaScript cannot read the cookie
        'samesite' => 'Lax',      // cookie not sent on cross-site POST requests
        'secure'   => false,      // true only when the site runs on HTTPS
    ]);
    session_start();
}

/** Id of the logged-in user, or null when nobody is logged in. */
function current_user_id(): ?int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

function current_user_name(): string
{
    return (string) ($_SESSION['full_name'] ?? '');
}

function is_logged_in(): bool
{
    return current_user_id() !== null;
}

/** Stops the page and sends visitors to the login page if they are not logged in. */
function require_login(): void
{
    if (!is_logged_in()) {
        flash_set('error', 'Please log in to continue.');
        redirect('modules/1-auth-profiles/login.php');
    }
}

/** Sends logged-in users away from pages like login/register. */
function require_guest(): void
{
    if (is_logged_in()) {
        redirect('dashboard.php');
    }
}

/** Marks the user as logged in. A NEW session id is issued to prevent session fixation. */
function login_user(int $userId, string $fullName): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    $_SESSION['full_name'] = $fullName;
}

/** Ends the session completely (data, cookie and file). */
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
