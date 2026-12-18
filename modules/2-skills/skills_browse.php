<?php
/*
 * Module 2 - Browse and search skills (public page).
 * Works without JavaScript (the form submits normally with GET);
 * with JavaScript, browse.js updates the results live using fetch() and skills_search.php.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/skills_functions.php';

$keyword = trim((string) ($_GET['q'] ?? ''));
$categoryId = input_int('category');
$level = (string) ($_GET['level'] ?? '');

$skills = search_skills($keyword, $categoryId, $level);
$categories = get_categories();

$pageTitle = 'Browse skills';
$extraScripts = ['modules/2-skills/browse.js'];
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Browse skills</h1>
    <?php if (is_logged_in()): ?>
        <a class="btn btn-outline" href="<?= e(url('modules/2-skills/skill_form.php')) ?>">+ Offer a skill</a>
    <?php endif; ?>
</div>

<form id="skill-filters" class="card filters" method="get" action="">
    <div>
        <label for="q">Search</label>
        <input type="search" id="q" name="q" value="<?= e($keyword) ?>" placeholder="e.g. PHP, guitar, English" maxlength="100">
    </div>
    <div>
        <label for="category">Category</label>
        <select id="category" name="category">
            <option value="">All categories</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['category_id'] ?>" <?= (int) $c['category_id'] === $categoryId ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="level">Level</label>
        <select id="level" name="level">
            <option value="">All levels</option>
            <?php foreach (SKILL_LEVELS as $lv): ?>
                <option value="<?= e($lv) ?>" <?= $lv === $level ? 'selected' : '' ?>><?= e(ucfirst($lv)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <noscript><button type="submit" class="btn">Search</button></noscript>
</form>

<p id="result-count" class="muted" aria-live="polite"><?= count($skills) ?> skill(s) found</p>

<div id="skill-results" class="grid grid-3"
     data-endpoint="<?= e(url('modules/2-skills/skills_search.php')) ?>"
     data-view-url="<?= e(url('modules/2-skills/skill_view.php?id=')) ?>">
    <?php foreach ($skills as $s): ?>
        <article class="card skill-card">
            <h3><a href="<?= e(url('modules/2-skills/skill_view.php?id=' . $s['skill_id'])) ?>"><?= e($s['title']) ?></a></h3>
            <div class="skill-meta">
                <span class="tag"><?= e($s['category_name']) ?></span>
                <span class="tag"><?= e(ucfirst($s['level'])) ?></span>
            </div>
            <p class="small"><?= e(mb_strimwidth((string) $s['description'], 0, 140, '…')) ?></p>
            <p class="small muted mb-0">by <?= e($s['instructor_name']) ?><?= $s['instructor_city'] ? ' · ' . e($s['instructor_city']) : '' ?></p>
        </article>
    <?php endforeach; ?>
</div>
<?php if (!$skills): ?>
    <div id="no-results" class="card empty">No skills match your search.</div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
