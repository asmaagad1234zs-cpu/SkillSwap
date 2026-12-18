<?php
/*
 * Module 4 - Write or edit my review of a session (Create + Update for reviews).
 *   review_form.php?session_id=1
 * Rule R9: only participants, only after the session is completed. One review per participant (UNIQUE key).
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/sessions_functions.php';
require_once __DIR__ . '/reviews_functions.php';

require_login();
$userId = current_user_id();

$sessionId = input_int('session_id') ?? input_int('session_id', 'POST');
$session = $sessionId !== null ? get_session($sessionId) : null;

if ($session === null || !is_participant($session, $userId) || $session['status'] !== 'completed') {
    flash_set('error', 'You can only review completed sessions that you took part in.');
    redirect('modules/4-sessions-instructors/sessions_my.php');
}

$existing = get_my_review($sessionId, $userId);
$otherName = (int) $session['instructor_id'] === $userId ? $session['learner_name'] : $session['instructor_name'];

$rating = $existing ? (int) $existing['rating'] : 5;
$comment = $existing ? (string) $existing['comment'] : '';
$errors = [];

if (is_post()) {
    verify_csrf();
    $rating = (int) ($_POST['rating'] ?? 0);
    $comment = post_str('comment');
    $errors = validate_review($rating, $comment);
    if (!$errors) {
        if ($existing) {
            update_review((int) $existing['review_id'], $userId, $rating, $comment);
            flash_set('success', 'Your review was updated.');
        } else {
            create_review($sessionId, $userId, $rating, $comment);
            flash_set('success', 'Thank you! Your review was saved.');
        }
        redirect('modules/4-sessions-instructors/sessions_my.php');
    }
}

$pageTitle = $existing ? 'Edit review' : 'Write a review';
require __DIR__ . '/../../includes/header.php';
?>
<section class="card card-medium">
    <h1><?= e($pageTitle) ?></h1>
    <p class="muted">
        Session: <strong><?= e($session['skill_title']) ?></strong> on <?= e(format_datetime($session['scheduled_at'])) ?><br>
        You are reviewing <strong><?= e($otherName) ?></strong>.
    </p>
    <?php if ($errors): ?>
        <div class="form-errors"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <form method="post" data-validate>
        <?= csrf_field() ?>
        <input type="hidden" name="session_id" value="<?= (int) $sessionId ?>">
        <div class="form-row">
            <label for="rating">Rating</label>
            <select id="rating" name="rating" required data-label="Rating">
                <?php for ($i = 5; $i >= 1; $i--): ?>
                    <option value="<?= $i ?>" <?= $i === $rating ? 'selected' : '' ?>><?= stars($i) ?> (<?= $i ?>)</option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="form-row">
            <label for="comment">Comment (optional)</label>
            <textarea id="comment" name="comment" maxlength="<?= REVIEW_COMMENT_MAX ?>" data-label="Comment"><?= e($comment) ?></textarea>
        </div>
        <div class="actions">
            <button type="submit" class="btn"><?= $existing ? 'Save review' : 'Submit review' ?></button>
            <a class="btn btn-outline" href="<?= e(url('modules/4-sessions-instructors/sessions_my.php')) ?>">Cancel</a>
        </div>
    </form>
    <?php if ($existing): ?>
        <form method="post" action="<?= e(url('modules/4-sessions-instructors/review_delete.php')) ?>" class="mt" data-confirm="Delete your review?">
            <?= csrf_field() ?>
            <input type="hidden" name="review_id" value="<?= (int) $existing['review_id'] ?>">
            <button type="submit" class="btn btn-danger btn-small">Delete my review</button>
        </form>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
