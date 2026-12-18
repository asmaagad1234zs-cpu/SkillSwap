<?php
/* Module 1 - Change password (requires the current password) */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/auth_functions.php';

require_login();
$errors = [];

if (is_post()) {
    verify_csrf();
    $errors = change_password(
        current_user_id(),
        (string) ($_POST['current_password'] ?? ''),
        (string) ($_POST['new_password'] ?? ''),
        (string) ($_POST['new_password_confirm'] ?? '')
    );
    if (!$errors) {
        session_regenerate_id(true);
        flash_set('success', 'Your password was changed.');
        redirect('modules/1-auth-profiles/profile.php');
    }
}

$pageTitle = 'Change password';
require __DIR__ . '/../../includes/header.php';
?>
<section class="card card-narrow">
    <h1>Change password</h1>
    <?php if ($errors): ?>
        <div class="form-errors"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <form method="post" data-validate>
        <?= csrf_field() ?>
        <div class="form-row">
            <label for="current_password">Current password</label>
            <input type="password" id="current_password" name="current_password" required data-label="Current password" autocomplete="current-password">
        </div>
        <div class="form-row">
            <label for="new_password">New password</label>
            <input type="password" id="new_password" name="new_password" required minlength="<?= PASSWORD_MIN_LENGTH ?>" data-label="New password" autocomplete="new-password">
        </div>
        <div class="form-row">
            <label for="new_password_confirm">Confirm new password</label>
            <input type="password" id="new_password_confirm" name="new_password_confirm" required data-match="new_password" data-label="Confirmation" autocomplete="new-password">
        </div>
        <div class="actions">
            <button type="submit" class="btn">Change password</button>
            <a class="btn btn-outline" href="<?= e(url('modules/1-auth-profiles/profile.php')) ?>">Cancel</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
