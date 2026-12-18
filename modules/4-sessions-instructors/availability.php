<?php
/*
 * Module 4 - Manage my weekly availability (full CRUD on one page).
 *   GET  availability.php            -> list + "add" form
 *   GET  availability.php?edit=3     -> list + "edit slot 3" form
 *   POST action=save   (slot_id empty = create, otherwise update)
 *   POST action=delete (slot_id)
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/sessions_functions.php';

require_login();
$userId = current_user_id();
$errors = [];

$editId = input_int('edit');
$editing = $editId !== null ? get_owned_slot($editId, $userId) : null;
$day = $editing ? (int) $editing['day_of_week'] : 0;
$start = $editing ? substr($editing['start_time'], 0, 5) : '';
$end = $editing ? substr($editing['end_time'], 0, 5) : '';

if (is_post()) {
    verify_csrf();
    $action = post_str('action');
    $slotId = input_int('slot_id', 'POST');

    if ($action === 'delete') {
        if ($slotId !== null && delete_slot($slotId, $userId)) {
            flash_set('success', 'Time slot deleted.');
        } else {
            flash_set('error', 'Slot not found, or it is not yours.');
        }
        redirect('modules/4-sessions-instructors/availability.php');
    }

    // action = save
    $day = (int) ($_POST['day_of_week'] ?? -1);
    $start = post_str('start_time');
    $end = post_str('end_time');
    $editing = $slotId !== null ? get_owned_slot($slotId, $userId) : null;

    if ($slotId !== null && $editing === null) {
        $errors[] = 'Slot not found, or it is not yours.';
    } else {
        $errors = validate_slot($userId, $day, normalize_time($start), normalize_time($end), $slotId);
    }
    if (!$errors) {
        if ($editing) {
            update_slot($slotId, $userId, $day, normalize_time($start), normalize_time($end));
            flash_set('success', 'Time slot updated.');
        } else {
            create_slot($userId, $day, normalize_time($start), normalize_time($end));
            flash_set('success', 'Time slot added.');
        }
        redirect('modules/4-sessions-instructors/availability.php');
    }
}

$slots = get_availability($userId);
$days = day_names();
$pageTitle = 'My availability';
require __DIR__ . '/../../includes/header.php';
?>
<h1>My availability</h1>
<p class="muted">Weekly times when you can teach. Learners see these when they schedule a session with you.</p>

<div class="grid grid-2">
    <section class="card">
        <h2>Current slots</h2>
        <?php if (!$slots): ?>
            <p class="muted mb-0">No time slots yet.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Day</th><th>From</th><th>To</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($slots as $s): ?>
                        <tr>
                            <td><?= e($days[(int) $s['day_of_week']]) ?></td>
                            <td><?= e(substr($s['start_time'], 0, 5)) ?></td>
                            <td><?= e(substr($s['end_time'], 0, 5)) ?></td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-outline btn-small" href="?edit=<?= (int) $s['availability_id'] ?>">Edit</a>
                                    <form method="post" class="inline-form" data-confirm="Delete this time slot?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="slot_id" value="<?= (int) $s['availability_id'] ?>">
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
    </section>

    <section class="card">
        <h2><?= $editing ? 'Edit slot' : 'Add a slot' ?></h2>
        <?php if ($errors): ?>
            <div class="form-errors"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <form method="post" data-validate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="slot_id" value="<?= $editing ? (int) $editing['availability_id'] : '' ?>">
            <div class="form-row">
                <label for="day_of_week">Day</label>
                <select id="day_of_week" name="day_of_week" required data-label="Day">
                    <?php foreach ($days as $i => $name): ?>
                        <option value="<?= $i ?>" <?= $i === $day ? 'selected' : '' ?>><?= e($name) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-2">
                <div class="form-row">
                    <label for="start_time">From</label>
                    <input type="time" id="start_time" name="start_time" value="<?= e($start) ?>" required data-label="Start time">
                </div>
                <div class="form-row">
                    <label for="end_time">To</label>
                    <input type="time" id="end_time" name="end_time" value="<?= e($end) ?>" required data-label="End time">
                </div>
            </div>
            <div class="actions">
                <button type="submit" class="btn"><?= $editing ? 'Save slot' : 'Add slot' ?></button>
                <?php if ($editing): ?><a class="btn btn-outline" href="availability.php">Cancel</a><?php endif; ?>
            </div>
        </form>
    </section>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
