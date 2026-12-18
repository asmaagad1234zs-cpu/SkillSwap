<?php
/*
 * Skill Swap - configuration TEMPLATE (Module 5)
 *
 * Copy this file to config/config.php and change the values for your computer.
 * config/config.php is listed in .gitignore, so real passwords never reach GitHub.
 */
return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'skillswap_db',
        'user' => 'root',
        'pass' => '',            // XAMPP default: empty password for root
    ],
    // URL path of the project folder inside htdocs (no trailing slash)
    'base_url' => '/skillswap',
    // Egypt. Used for PHP dates AND copied to the database connection (decision D4)
    'timezone' => 'Africa/Cairo',
    // true while developing: shows the technical error message. Set false for a public server.
    'debug' => true,
];
