<?php
/* Module 2 - "My skills": list of the logged-in user's skills with edit / hide / delete */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/skills_functions.php';

require_login();
$skills = get_user_skills(current_user_id());

$pageTitle = 'My skills';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>My skills</h1>
    <a class="btn" href="<?= e(url('modules/2-skills/skill_form.php')) ?>">+ Add a skill</a>
</div>

<?php if (!$skills): ?>
    <div class="card empty">
        <p>You are not offering any skills yet.</p>
        <a class="btn" href="<?= e(url('modules/2-skills/skill_form.php')) ?>">Add your first skill</a>
    </div>
<?php else: ?>
    <div class="table-wrap card">
        <table>
            <thead>
            <tr><th>Skill</th><th>Category</th><th>Level</th><th>Status</th><th>Pending requests</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($skills as $s): ?>
                <tr>
                    <td><a href="<?= e(url('modules/2-skills/skill_view.php?id=' . $s['skill_id'])) ?>"><?= e($s['title']) ?></a></td>
                    <td><?= e($s['category_name']) ?></td>
                    <td><?= e(ucfirst($s['level'])) ?></td>
                    <td><?= status_badge($s['is_active'] ? 'active' : 'inactive') ?></td>
                    <td><?= (int) $s['pending_requests'] ?></td>
                    <td>
                        <div class="actions">
                            <a class="btn btn-outline btn-small" href="<?= e(url('modules/2-skills/skill_form.php?id=' . $s['skill_id'])) ?>">Edit</a>
                            <form method="post" action="<?= e(url('modules/2-skills/skill_toggle.php')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="skill_id" value="<?= (int) $s['skill_id'] ?>">
                                <input type="hidden" name="active" value="<?= $s['is_active'] ? 0 : 1 ?>">
                                <button type="submit" class="btn btn-outline btn-small"><?= $s['is_active'] ? 'Hide' : 'Show' ?></button>
                            </form>
                            <form method="post" action="<?= e(url('modules/2-skills/skill_delete.php')) ?>" class="inline-form"
                                  data-confirm="Delete &quot;<?= e($s['title']) ?>&quot;? Its requests will also be deleted.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="skill_id" value="<?= (int) $s['skill_id'] ?>">
                                <button type="submit" class="btn btn-danger btn-small">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
