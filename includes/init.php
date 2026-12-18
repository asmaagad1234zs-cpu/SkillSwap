<?php
/*
 * Skill Swap - bootstrap file (Module 5)
 *
 * EVERY page includes this one file first. It:
 *   1. loads the configuration,
 *   2. sets the time zone,
 *   3. loads the shared helpers, database connection and authentication functions,
 *   4. installs a friendly error handler,
 *   5. starts a secure PHP session.
 */
declare(strict_types=1);

/** Returns the configuration array from config/config.php (loaded once). */
function app_config(): array
{
    static $config = null;
    if ($config === null) {
        $file = __DIR__ . '/../config/config.php';
        if (!is_file($file)) {
            http_response_code(500);
            exit('Missing config/config.php - copy config/config.example.php to config/config.php.');
        }
        $config = require $file;
    }
    return $config;
}

date_default_timezone_set(app_config()['timezone']);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

// Any uncaught error shows a friendly page instead of a raw PHP error with file paths.
set_exception_handler(function (Throwable $e): void {
    error_log('[SkillSwap] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    $detail = app_config()['debug'] ? $e->getMessage() : '';
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Error</title></head>'
       . '<body style="font-family:sans-serif;padding:2rem"><h1>Something went wrong</h1>'
       . '<p>Please try again. If the problem continues, contact the site team.</p>'
       . ($detail !== '' ? '<pre style="background:#f4f4f4;padding:1rem;white-space:pre-wrap">' . e($detail) . '</pre>' : '')
       . '</body></html>';
});

start_secure_session();
