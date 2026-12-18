<?php
/* Module 5 - Home page for visitors (logged-in users are sent to the dashboard). */
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/modules/2-skills/skills_functions.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$latest = search_skills('', null, '', 6);
$pageTitle = 'Teach what you know, learn what you don\'t';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <h1>Swap skills, not money.</h1>
    <p>Skill Swap connects people who want to learn with people who can teach. Offer what you know,
        request what you want to learn, schedule sessions, and review each other.</p>
    <div class="actions" style="justify-content:center">
        <a class="btn" href="<?= e(url('modules/1-auth-profiles/register.php')) ?>">Create a free account</a>
        <a class="btn btn-outline" href="<?= e(url('modules/2-skills/skills_browse.php')) ?>">Browse skills</a>
    </div>
</section>

<section class="grid grid-3">
    <div class="card"><h3>1. Offer a skill</h3><p class="mb-0 muted">List anything you can teach: programming, languages, music, cooking…</p></div>
    <div class="card"><h3>2. Request &amp; schedule</h3><p class="mb-0 muted">Ask to learn a skill, offer one in return, and pick a time that suits both of you.</p></div>
    <div class="card"><h3>3. Learn &amp; review</h3><p class="mb-0 muted">After each session, rate your partner so others know who teaches well.</p></div>
</section>

<?php if ($latest): ?>
    <h2 class="mt">Recently added skills</h2>
    <div class="grid grid-3">
        <?php foreach ($latest as $s): ?>
            <article class="card skill-card">
                <h3><a href="<?= e(url('modules/2-skills/skill_view.php?id=' . $s['skill_id'])) ?>"><?= e($s['title']) ?></a></h3>
                <div class="skill-meta">
                    <span class="tag"><?= e($s['category_name']) ?></span>
                    <span class="tag"><?= e(ucfirst($s['level'])) ?></span>
                </div>
                <p class="small muted mb-0">by <?= e($s['instructor_name']) ?></p>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
