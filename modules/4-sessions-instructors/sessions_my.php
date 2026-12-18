<?php
/* Module 4 - My sessions (as instructor and as learner), split into upcoming and past. */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/sessions_functions.php';

require_login();
$all = get_user_sessions(current_user_id());

$now = now_sql();
$upcoming = array_filter($all, fn($s) => $s['status'] === 'scheduled' && $s['scheduled_at'] >= $now);
$past = array_reverse(array_filter($all, fn($s) => !($s['status'] === 'scheduled' && $s['scheduled_at'] >= $now)));

/** Prints one table of sessions. */
function render_sessions_table(array $rows): void
{
    ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>When</th><th>Skill</th><th>With</th><th>My role</th><th>Place</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $s): ?>
                <tr>
                    <td><?= e(format_datetime($s['scheduled_at'])) ?><br><span class="small muted"><?= (int) $s['duration_minutes'] ?> min</span></td>
                    <td><?= e($s['skill_title']) ?></td>
                    <td><a href="<?= e(url('modules/1-auth-profiles/profile.php?id=' . $s['other_id'])) ?>"><?= e($s['other_name']) ?></a></td>
                    <td><?= e(ucfirst($s['my_role'])) ?></td>
                    <td class="small"><?= $s['location'] ? e($s['location']) : '<span class="muted">—</span>' ?></td>
                    <td><?= status_badge($s['status']) ?></td>
                    <td>
                        <div class="actions">
                        <?php if ($s['status'] === 'scheduled'): ?>
                            <a class="btn btn-outline btn-small" href="<?= e(url('modules/4-sessions-instructors/session_schedule.php?session_id=' . $s['session_id'])) ?>">Reschedule</a>
                            <form method="post" action="<?= e(url('modules/4-sessions-instructors/session_action.php')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="session_id" value="<?= (int) $s['session_id'] ?>">
                                <input type="hidden" name="status" value="completed">
                                <button type="submit" class="btn btn-success btn-small">Mark completed</button>
                            </form>
                            <form method="post" action="<?= e(url('modules/4-sessions-instructors/session_action.php')) ?>" class="inline-form"
                                  data-confirm="Cancel this session?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="session_id" value="<?= (int) $s['session_id'] ?>">
                                <input type="hidden" name="status" value="cancelled">
                                <button type="submit" class="btn btn-danger btn-small">Cancel</button>
                            </form>
                        <?php elseif ($s['status'] === 'completed'): ?>
                            <a class="btn btn-small <?= $s['my_review_id'] ? 'btn-outline' : '' ?>"
                               href="<?= e(url('modules/4-sessions-instructors/review_form.php?session_id=' . $s['session_id'])) ?>">
                                <?= $s['my_review_id'] ? 'Edit my review' : 'Write a review' ?>
                            </a>
                        <?php else: ?>
                            <span class="muted small">—</span>
                        <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}

$pageTitle = 'My sessions';
require __DIR__ . '/../../includes/header.php';
?>
<h1>My learning sessions</h1>

<section class="card">
    <h2>Upcoming</h2>
    <?php if ($upcoming): render_sessions_table($upcoming); else: ?>
        <p class="muted mb-0">No upcoming sessions. Accepted requests can be scheduled from the
            <a href="<?= e(url('modules/3-exchange-requests/requests_sent.php')) ?>">requests page</a>.</p>
    <?php endif; ?>
</section>

<section class="card">
    <h2>Past and cancelled</h2>
    <?php if ($past): render_sessions_table($past); else: ?>
        <p class="muted mb-0">Nothing here yet.</p>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
