<?php
/* Module 3 - Requests RECEIVED for my skills (Read). Accept / Reject while pending. */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/requests_functions.php';

require_login();
$requests = get_received_requests(current_user_id());

$pageTitle = 'Requests';
$activeTab = 'received';
require __DIR__ . '/../../includes/header.php';
?>
<h1>Exchange requests</h1>
<?php require __DIR__ . '/requests_tabs.php'; ?>

<?php if (!$requests): ?>
    <div class="card empty">Nobody has requested your skills yet.</div>
<?php else: ?>
    <div class="table-wrap card">
        <table>
            <thead><tr><th>Skill</th><th>Learner</th><th>Message</th><th>Offers in return</th><th>Date</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($requests as $r): ?>
                <tr>
                    <td><?= e($r['skill_title']) ?></td>
                    <td><a href="<?= e(url('modules/1-auth-profiles/profile.php?id=' . $r['learner_id'])) ?>"><?= e($r['learner_name']) ?></a></td>
                    <td class="small"><?= $r['message'] ? nl2br(e($r['message'])) : '<span class="muted">—</span>' ?></td>
                    <td><?= $r['offered_title'] ? e($r['offered_title']) : '<span class="muted">—</span>' ?></td>
                    <td class="small"><?= e(format_datetime($r['created_at'])) ?></td>
                    <td><?= status_badge($r['status']) ?></td>
                    <td>
                        <?php if ($r['status'] === 'pending'): ?>
                            <div class="actions">
                                <form method="post" action="<?= e(url('modules/3-exchange-requests/request_action.php')) ?>" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="request_id" value="<?= (int) $r['request_id'] ?>">
                                    <input type="hidden" name="action" value="accept">
                                    <button type="submit" class="btn btn-success btn-small">Accept</button>
                                </form>
                                <form method="post" action="<?= e(url('modules/3-exchange-requests/request_action.php')) ?>" class="inline-form"
                                      data-confirm="Reject this request?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="request_id" value="<?= (int) $r['request_id'] ?>">
                                    <input type="hidden" name="action" value="reject">
                                    <button type="submit" class="btn btn-danger btn-small">Reject</button>
                                </form>
                            </div>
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
