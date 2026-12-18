<?php
/*
 * Module 2 - Add or edit a skill (Create + Update in CRUD for skills)
 *   skill_form.php        -> add a new skill
 *   skill_form.php?id=5   -> edit skill 5 (only if it belongs to the logged-in user)
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/skills_functions.php';

require_login();
$userId = current_user_id();
$skillId = input_int('id');
$isEdit = $skillId !== null;

$title = '';
$categoryId = 0;
$level = 'beginner';
$description = '';

if ($isEdit) {
    $skill = get_owned_skill($skillId, $userId); // ownership check (rule R2)
    if ($skill === null) {
        flash_set('error', 'Skill not found, or it is not yours.');
        redirect('modules/2-skills/skills_my.php');
    }
    $title = $skill['title'];
    $categoryId = (int) $skill['category_id'];
    $level = $skill['level'];
    $description = (string) $skill['description'];
}

$errors = [];
if (is_post()) {
    verify_csrf();
    $title = post_str('title');
    $categoryId = input_int('category_id', 'POST') ?? 0;
    $level = post_str('level');
    $description = post_str('description');

    $errors = validate_skill($userId, $title, $categoryId, $level, $description, $skillId);
    if (!$errors) {
        if ($isEdit) {
            update_skill($skillId, $userId, $title, $categoryId, $level, $description);
            flash_set('success', 'Skill updated.');
        } else {
            create_skill($userId, $title, $categoryId, $level, $description);
            flash_set('success', 'Skill added. Other users can now find it.');
        }
        redirect('modules/2-skills/skills_my.php');
    }
}

$categories = get_categories();
$pageTitle = $isEdit ? 'Edit skill' : 'Add a skill';
require __DIR__ . '/../../includes/header.php';
?>
<section class="card card-medium">
    <h1><?= e($pageTitle) ?></h1>
    <?php if ($errors): ?>
        <div class="form-errors"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <form method="post" data-validate>
        <?= csrf_field() ?>
        <div class="form-row">
            <label for="title">Skill title</label>
            <input type="text" id="title" name="title" value="<?= e($title) ?>" required maxlength="100" data-label="Title"
                   placeholder="e.g. Python for beginners">
        </div>
        <div class="grid grid-2">
            <div class="form-row">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id" required data-label="Category">
                    <option value="">Choose…</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int) $c['category_id'] ?>" <?= (int) $c['category_id'] === $categoryId ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-row">
                <label for="level">Level</label>
                <select id="level" name="level" required data-label="Level">
                    <?php foreach (SKILL_LEVELS as $lv): ?>
                        <option value="<?= e($lv) ?>" <?= $lv === $level ? 'selected' : '' ?>><?= e(ucfirst($lv)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-row">
            <label for="description">Description</label>
            <textarea id="description" name="description" maxlength="2000" data-label="Description"
                      placeholder="What will learners be able to do after your sessions?"><?= e($description) ?></textarea>
        </div>
        <div class="actions">
            <button type="submit" class="btn"><?= $isEdit ? 'Save changes' : 'Add skill' ?></button>
            <a class="btn btn-outline" href="<?= e(url('modules/2-skills/skills_my.php')) ?>">Cancel</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
