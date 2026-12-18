<?php
/* Module 2 - Skill details page (Read). Links to the instructor profile (Module 1) and to the request form (Module 3). */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/skills_functions.php';

$skillId = input_int('id');
$skill = $skillId !== null ? get_skill($skillId) : null;
$isOwner = $skill !== null && (int) $skill['user_id'] === current_user_id();

// Hidden (inactive) skills are only visible to their owner
if ($skill === null || (!$skill['is_active'] && !$isOwner)) {
    http_response_code(404);
    $pageTitle = 'Skill not found';
    require __DIR__ . '/../../includes/header.php';
    echo '<div class="card empty"><h1>Skill not found</h1><p>This skill does not exist or is no longer offered.</p></div>';
    require __DIR__ . '/../../includes/footer.php';
    exit;
}

$pageTitle = $skill['title'];
require __DIR__ . '/../../includes/header.php';
?>
<article class="card card-medium">
    <p class="small muted"><a href="<?= e(url('modules/2-skills/skills_browse.php')) ?>">← Back to all skills</a></p>
    <h1><?= e($skill['title']) ?></h1>
    <div class="skill-meta">
        <span class="tag"><?= e($skill['category_name']) ?></span>
        <span class="tag"><?= e(ucfirst($skill['level'])) ?></span>
        <?php if (!$skill['is_active']): ?><?= status_badge('inactive') ?><?php endif; ?>
    </div>
    <p><?= $skill['description'] ? nl2br(e($skill['description'])) : '<span class="muted">No description.</span>' ?></p>
    <p>
        Taught by
        <a href="<?= e(url('modules/1-auth-profiles/profile.php?id=' . $skill['user_id'])) ?>"><strong><?= e($skill['instructor_name']) ?></strong></a>
        <?= $skill['instructor_city'] ? '<span class="muted">· ' . e($skill['instructor_city']) . '</span>' : '' ?>
    </p>

    <div class="actions mt">
        <?php if ($isOwner): ?>
            <a class="btn btn-outline" href="<?= e(url('modules/2-skills/skill_form.php?id=' . $skill['skill_id'])) ?>">Edit this skill</a>
        <?php elseif (is_logged_in()): ?>
            <a class="btn" href="<?= e(url('modules/3-exchange-requests/request_send.php?skill_id=' . $skill['skill_id'])) ?>">Request this skill</a>
        <?php else: ?>
            <a class="btn" href="<?= e(url('modules/1-auth-profiles/login.php')) ?>">Log in to request this skill</a>
        <?php endif; ?>
    </div>
</article>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
