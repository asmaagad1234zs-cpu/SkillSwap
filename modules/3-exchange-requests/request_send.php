<?php
/* Module 3 - Send a request for a skill (Create in CRUD for swap_requests). Opened from Module 2's skill page. */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/requests_functions.php';

require_login();
$learnerId = current_user_id();

$skillId = input_int('skill_id') ?? input_int('skill_id', 'POST');
$skill = $skillId !== null ? get_requestable_skill($skillId) : null;

if ($skill === null) {
    flash_set('error', 'This skill does not exist or is no longer offered.');
    redirect('modules/2-skills/skills_browse.php');
}
if ((int) $skill['user_id'] === $learnerId) {
    flash_set('error', 'You cannot request your own skill.');
    redirect('modules/2-skills/skill_view.php?id=' . $skill['skill_id']);
}

$errors = [];
$message = '';
$offeredSkillId = null;

if (is_post()) {
    verify_csrf();
    $message = post_str('message');
    $offeredSkillId = input_int('offered_skill_id', 'POST'); // null = nothing offered

    $errors = validate_request($learnerId, $skill, $offeredSkillId, $message);
    if (!$errors) {
        create_request($learnerId, (int) $skill['skill_id'], $offeredSkillId, $message);
        flash_set('success', 'Your request was sent to ' . $skill['instructor_name'] . '.');
        redirect('modules/3-exchange-requests/requests_sent.php');
    }
} elseif (has_pending_request($learnerId, (int) $skill['skill_id'])) {
    $errors[] = 'You already have a pending request for this skill.';
}

$offerable = get_offerable_skills($learnerId);
$pageTitle = 'Request a skill';
require __DIR__ . '/../../includes/header.php';
?>
<section class="card card-medium">
    <h1>Request: <?= e($skill['title']) ?></h1>
    <p class="muted">Instructor: <?= e($skill['instructor_name']) ?></p>

    <?php if ($errors): ?>
        <div class="form-errors"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="post" data-validate>
        <?= csrf_field() ?>
        <input type="hidden" name="skill_id" value="<?= (int) $skill['skill_id'] ?>">
        <div class="form-row">
            <label for="message">Message to the instructor (optional)</label>
            <textarea id="message" name="message" maxlength="<?= REQUEST_MESSAGE_MAX ?>" data-label="Message"
                      placeholder="Introduce yourself and say what you want to learn."><?= e($message) ?></textarea>
        </div>
        <div class="form-row">
            <label for="offered_skill_id">Offer one of your skills in return (optional)</label>
            <select id="offered_skill_id" name="offered_skill_id">
                <option value="">— Nothing, just learning —</option>
                <?php foreach ($offerable as $o): ?>
                    <option value="<?= (int) $o['skill_id'] ?>" <?= (int) $o['skill_id'] === $offeredSkillId ? 'selected' : '' ?>><?= e($o['title']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (!$offerable): ?>
                <span class="hint">You have no active skills to offer. <a href="<?= e(url('modules/2-skills/skill_form.php')) ?>">Add one</a>.</span>
            <?php endif; ?>
        </div>
        <div class="actions">
            <button type="submit" class="btn">Send request</button>
            <a class="btn btn-outline" href="<?= e(url('modules/2-skills/skill_view.php?id=' . $skill['skill_id'])) ?>">Cancel</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
