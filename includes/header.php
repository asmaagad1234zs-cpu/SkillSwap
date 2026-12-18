<?php
/*
 * Skill Swap - page header and navigation (Module 5)
 *
 * Before including this file a page may set:
 *   $pageTitle  - text for the <title> and the main heading
 */
declare(strict_types=1);

$pageTitle = $pageTitle ?? 'Skill Swap';
$flashes = flash_take();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | Skill Swap</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= e(url(is_logged_in() ? 'dashboard.php' : 'index.php')) ?>">
            <span class="brand-mark">⇄</span> Skill Swap
        </a>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="main-nav">Menu</button>
        <nav id="main-nav" class="main-nav">
            <a href="<?= e(url('modules/2-skills/skills_browse.php')) ?>">Browse skills</a>
            <?php if (is_logged_in()): ?>
                <a href="<?= e(url('dashboard.php')) ?>">Dashboard</a>
                <a href="<?= e(url('modules/2-skills/skills_my.php')) ?>">My skills</a>
                <a href="<?= e(url('modules/3-exchange-requests/requests_received.php')) ?>">Requests</a>
                <a href="<?= e(url('modules/4-sessions-instructors/sessions_my.php')) ?>">Sessions</a>
                <a href="<?= e(url('modules/4-sessions-instructors/availability.php')) ?>">Availability</a>
                <a href="<?= e(url('modules/1-auth-profiles/profile.php')) ?>" class="nav-user"><?= e(current_user_name()) ?></a>
                <form method="post" action="<?= e(url('modules/1-auth-profiles/logout.php')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="link-button">Log out</button>
                </form>
            <?php else: ?>
                <a href="<?= e(url('modules/1-auth-profiles/login.php')) ?>">Log in</a>
                <a href="<?= e(url('modules/1-auth-profiles/register.php')) ?>" class="btn btn-small">Sign up</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="container main">
    <?php foreach ($flashes as $flash): ?>
        <div class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
    <?php endforeach; ?>
