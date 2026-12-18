<?php
/* Module 3 - Requests I SENT as a learner (Read). Cancel while pending. */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/requests_functions.php';

require_login();
$requests = get_sent_requests(current_user_id());

$pageTitle = 'Requests';
$activeTab = 'sent';
require __DIR__ . '/../../includes/header.php';
?>
<h1>Exchange requests</h1>
<?php require __DIR__ . '/requests_tabs.php'; ?>

<?php if (!$requests): ?>
    <div class="card empty">
        <p>You have not requested any skills yet.</p>
        <a class="btn" href="<?= e(url('modules/2-skills/skills_browse.php')) ?>">Browse skills</a>
    </div>
<?php else: ?>
    <div class="table-wrap card">
        <table>
            <thead><tr><th>Skill</th><th>Instructor</th><th>You offered</th><th>Sent</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($requests as $r): ?>
                <tr>
                    <td><a href="<?= e(url('modules/2-skills/skill_view.php?id=' . $r['skill_id'])) ?>"><?= e($r['skill_title']) ?></a></td>
                    <td><a href="<?= e(url('modules/1-auth-profiles/profile.php?id=' . $r['instructor_id'])) ?>"><?= e($r['instructor_name']) ?></a></td>
                    <td><?= $r['offered_title'] ? e($r['offered_title']) : '<span class="muted">—</span>' ?></td>
                    <td class="small"><?= e(format_datetime($r['created_at'])) ?></td>
                    <td><?= status_badge($r['status']) ?></td>
                    <td>
                        <?php if ($r['status'] === 'pending'): ?>
                            <form method="post" action="<?= e(url('modules/3-exchange-requests/request_action.php')) ?>" class="inline-form"
                                  data-confirm="Cancel this request?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="request_id" value="<?= (int) $r['request_id'] ?>">
                                <input type="hidden" name="action" value="cancel">
                                <button type="submit" class="btn btn-outline btn-small">Cancel</button>
                            </form>
                        <?php elseif ($r['status'] === 'accepted'): ?>
                            <a class="btn btn-small" href="<?= e(url('modules/4-sessions-instructors/session_schedule.php?request_id=' . $r['request_id'])) ?>">Schedule session</a>
                        <?php else: ?>
                            <span class="muted small">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
