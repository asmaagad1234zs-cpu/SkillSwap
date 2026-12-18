<?php
/*
 * Module 2 - PARTIAL (included by Module 1's profile.php, not opened directly).
 * Lists the active skills of one user.
 * Expects: $profileUserId (int)
 */
declare(strict_types=1);
require_once __DIR__ . '/skills_functions.php';

$profileSkills = get_user_skills($profileUserId, true);
?>
<section class="card">
    <h2>Skills offered</h2>
    <?php if (!$profileSkills): ?>
        <p class="muted mb-0">No skills offered yet.</p>
    <?php else: ?>
        <div class="grid grid-3">
            <?php foreach ($profileSkills as $s): ?>
                <div class="skill-card">
                    <h3><a href="<?= e(url('modules/2-skills/skill_view.php?id=' . $s['skill_id'])) ?>"><?= e($s['title']) ?></a></h3>
                    <div class="skill-meta">
                        <span class="tag"><?= e($s['category_name']) ?></span>
                        <span class="tag"><?= e(ucfirst($s['level'])) ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
