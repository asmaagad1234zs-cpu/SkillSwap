<?php
/*
 * Module 5 - Dashboard for logged-in users.
 * READS data through the other modules' functions (it never writes their tables).
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/modules/2-skills/skills_functions.php';
require_once __DIR__ . '/modules/3-exchange-requests/requests_functions.php';
require_once __DIR__ . '/modules/4-sessions-instructors/sessions_functions.php';
require_once __DIR__ . '/modules/4-sessions-instructors/reviews_functions.php';

require_login();
$userId = current_user_id();

$mySkills = get_user_skills($userId);
$activeSkills = count(array_filter($mySkills, fn($s) => (int) $s['is_active'] === 1));
$pendingReceived = count_pending_received($userId);
$upcomingCount = count_upcoming_sessions($userId);
$rating = get_rating_summary($userId);

$now = now_sql();
$nextSessions = array_slice(array_values(array_filter(
    get_user_sessions($userId),
    fn($s) => $s['status'] === 'scheduled' && $s['scheduled_at'] >= $now
)), 0, 3);
$pendingRequests = array_slice(array_values(array_filter(
    get_received_requests($userId),
    fn($r) => $r['status'] === 'pending'
)), 0, 3);

$pageTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<h1>Hello, <?= e(current_user_name()) ?> 👋</h1>

<section class="grid grid-4">
    <a class="card stat" href="<?= e(url('modules/2-skills/skills_my.php')) ?>">
        <span class="stat-number"><?= $activeSkills ?></span><span class="stat-label">Active skills I teach</span>
    </a>
    <a class="card stat" href="<?= e(url('modules/3-exchange-requests/requests_received.php')) ?>">
        <span class="stat-number"><?= $pendingReceived ?></span><span class="stat-label">Requests waiting for me</span>
    </a>
    <a class="card stat" href="<?= e(url('modules/4-sessions-instructors/sessions_my.php')) ?>">
        <span class="stat-number"><?= $upcomingCount ?></span><span class="stat-label">Upcoming sessions</span>
    </a>
    <a class="card stat" href="<?= e(url('modules/1-auth-profiles/profile.php')) ?>">
        <span class="stat-number"><?= $rating['average'] !== null ? number_format($rating['average'], 1) : '—' ?></span>
        <span class="stat-label">My rating (<?= $rating['count'] ?> review<?= $rating['count'] === 1 ? '' : 's' ?>)</span>
    </a>
</section>

<div class="grid grid-2 mt">
    <section class="card">
        <h2>Next sessions</h2>
        <?php if (!$nextSessions): ?>
            <p class="muted mb-0">No upcoming sessions.</p>
        <?php else: ?>
            <?php foreach ($nextSessions as $s): ?>
                <p><strong><?= e(format_datetime($s['scheduled_at'])) ?></strong><br>
                    <?= e($s['skill_title']) ?> with <?= e($s['other_name']) ?>
                    <span class="small muted">(you are the <?= e($s['my_role']) ?>)</span></p>
            <?php endforeach; ?>
        <?php endif; ?>
        <a href="<?= e(url('modules/4-sessions-instructors/sessions_my.php')) ?>">All sessions →</a>
    </section>

    <section class="card">
        <h2>Requests waiting for your answer</h2>
        <?php if (!$pendingRequests): ?>
            <p class="muted mb-0">Nothing waiting.</p>
        <?php else: ?>
            <?php foreach ($pendingRequests as $r): ?>
                <p><strong><?= e($r['learner_name']) ?></strong> wants to learn <?= e($r['skill_title']) ?><br>
                    <span class="small muted"><?= e(format_datetime($r['created_at'])) ?></span></p>
            <?php endforeach; ?>
        <?php endif; ?>
        <a href="<?= e(url('modules/3-exchange-requests/requests_received.php')) ?>">All requests →</a>
    </section>
</div>

<section class="card mt">
    <h2>Quick actions</h2>
    <div class="actions">
        <a class="btn" href="<?= e(url('modules/2-skills/skill_form.php')) ?>">+ Offer a skill</a>
        <a class="btn btn-outline" href="<?= e(url('modules/2-skills/skills_browse.php')) ?>">Find a skill to learn</a>
        <a class="btn btn-outline" href="<?= e(url('modules/4-sessions-instructors/availability.php')) ?>">Set my availability</a>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
