<?php
/*
 * Skill Swap - shared database connection (Module 5)
 *
 * All modules call db() to get ONE PDO connection per request.
 * Nobody opens a second connection inside a module.
 */
declare(strict_types=1);

/**
 * Returns the shared PDO connection, creating it on the first call.
 *
 * Security / reliability settings:
 *  - ERRMODE_EXCEPTION      : every SQL error throws an exception (never silently ignored)
 *  - FETCH_ASSOC            : rows come back as ['column' => value] arrays
 *  - EMULATE_PREPARES false : REAL prepared statements - MariaDB receives the SQL and the
 *                             data separately, so user input can never change the query (no SQL injection)
 *  - charset=utf8mb4        : Arabic text is stored and read correctly
 *  - strict sql_mode        : invalid data is rejected instead of silently truncated (decision D3)
 *  - time_zone              : the database clock uses the same offset as PHP (decision D4)
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $c = app_config()['db'];
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], $c['port'], $c['name']);

        $pdo = new PDO($dsn, $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        $pdo->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");

        // e.g. "+02:00" - computed by PHP from the configured time zone, not from user input
        $offset = (new DateTimeImmutable('now'))->format('P');
        $pdo->exec("SET time_zone = '$offset'");
    }

    return $pdo;
}

/** Current date-time string in the app time zone, for storing and comparing DATETIME values. */
function now_sql(): string
{
    return date('Y-m-d H:i:s');
}
