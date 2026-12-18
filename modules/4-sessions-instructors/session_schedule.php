<?php
/*
 * Module 4 - Schedule a new session or reschedule one (Create + Update for learning_sessions).
 *   session_schedule.php?request_id=1   -> new session for ACCEPTED request 1
 *   session_schedule.php?session_id=2   -> reschedule session 2 (must still be 'scheduled')
 * Rule R8: only for accepted requests, only by one of the two participants, only in the future.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/sessions_functions.php';

require_login();
$userId = current_user_id();

$sessionId = input_int('session_id') ?? input_int('session_id', 'POST');
$requestId = input_int('request_id') ?? input_int('request_id', 'POST');
$session = null;

if ($sessionId !== null) {
    $session = get_session($sessionId);
    if ($session === null || !is_participant($session, $userId) || $session['status'] !== 'scheduled') {
        flash_set('error', 'This session cannot be rescheduled.');
        redirect('modules/4-sessions-instructors/sessions_my.php');
    }
    $request = get_request_participants((int) $session['request_id']);
} else {
    $request = $requestId !== null ? get_request_participants($requestId) : null;
    if ($request === null || !is_participant($request, $userId) || $request['status'] !== 'accepted') {
        flash_set('error', 'Sessions can only be scheduled for your own accepted requests.');
        redirect('modules/3-exchange-requests/requests_sent.php');
    }
}

$when = $session ? date('Y-m-d\TH:i', strtotime($session['scheduled_at'])) : '';
$duration = $session ? (int) $session['duration_minutes'] : 60;
$location = $session ? (string) $session['location'] : '';
$errors = [];

if (is_post()) {
    verify_csrf();
    $when = post_str('scheduled_at');
    $duration = (int) ($_POST['duration_minutes'] ?? 0);
    $location = post_str('location');

    [$errors, $scheduledAt] = validate_session_input($when, $duration, $location);
    if (!$errors) {
        if ($session) {
            update_session((int) $session['session_id'], $scheduledAt, $duration, $location);
            flash_set('success', 'Session rescheduled.');
        } else {
            create_session((int) $request['request_id'], $scheduledAt, $duration, $location);
            flash_set('success', 'Session scheduled.');
        }
        redirect('modules/4-sessions-instructors/sessions_my.php');
    }
}

// Show the instructor's weekly availability to help choose a time
$slots = get_availability((int) $request['instructor_id']);
$days = day_names();
$pageTitle = $session ? 'Reschedule session' : 'Schedule a session';
require __DIR__ . '/../../includes/header.php';
?>
<div class="grid grid-2">
    <section class="card">
        <h1><?= e($pageTitle) ?></h1>
        <p class="muted">
            <strong><?= e($request['skill_title']) ?></strong><br>
            Instructor: <?= e($request['instructor_name']) ?> &middot; Learner: <?= e($request['learner_name']) ?>
        </p>
        <?php if ($errors): ?>
            <div class="form-errors"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <form method="post" data-validate>
            <?= csrf_field() ?>
            <?php if ($session): ?>
                <input type="hidden" name="session_id" value="<?= (int) $session['session_id'] ?>">
            <?php else: ?>
                <input type="hidden" name="request_id" value="<?= (int) $request['request_id'] ?>">
            <?php endif; ?>
            <div class="form-row">
                <label for="scheduled_at">Date and time</label>
                <input type="datetime-local" id="scheduled_at" name="scheduled_at" value="<?= e($when) ?>"
                       min="<?= e(date('Y-m-d\TH:i')) ?>" required data-label="Date and time">
            </div>
            <div class="form-row">
                <label for="duration_minutes">Duration (minutes)</label>
                <input type="number" id="duration_minutes" name="duration_minutes" value="<?= $duration ?>"
                       min="<?= SESSION_MIN_MINUTES ?>" max="<?= SESSION_MAX_MINUTES ?>" step="15" required data-label="Duration">
            </div>
            <div class="form-row">
                <label for="location">Location or meeting link (optional)</label>
                <input type="text" id="location" name="location" value="<?= e($location) ?>" maxlength="255"
                       placeholder="e.g. Faculty library, or a Google Meet link" data-label="Location">
            </div>
            <div class="actions">
                <button type="submit" class="btn"><?= $session ? 'Save new time' : 'Schedule session' ?></button>
                <a class="btn btn-outline" href="<?= e(url('modules/4-sessions-instructors/sessions_my.php')) ?>">Cancel</a>
            </div>
        </form>
    </section>

    <section class="card">
        <h2><?= e($request['instructor_name']) ?>'s availability</h2>
        <?php if (!$slots): ?>
            <p class="muted mb-0">No weekly slots set. Agree on a time by message.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($slots as $s): ?>
                    <li><?= e($days[(int) $s['day_of_week']]) ?>: <?= e(substr($s['start_time'], 0, 5)) ?> – <?= e(substr($s['end_time'], 0, 5)) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
