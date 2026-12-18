<?php
/* Module 1 - Delete own account (Delete in CRUD for users). Requires the password. */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/auth_functions.php';

require_login();
$error = '';

if (is_post()) {
    verify_csrf();
    if (delete_user(current_user_id(), (string) ($_POST['password'] ?? ''))) {
        logout_user();
        start_secure_session();
        flash_set('success', 'Your account and all its data were deleted.');
        redirect('index.php');
    }
    $error = 'Password is incorrect. Your account was not deleted.';
}

$pageTitle = 'Delete account';
require __DIR__ . '/../../includes/header.php';
?>
<section class="card card-narrow">
    <h1>Delete account</h1>
    <p>This permanently deletes your profile, your skills, your requests, your availability, your sessions and the reviews you wrote. <strong>This cannot be undone.</strong></p>
    <?php if ($error !== ''): ?>
        <div class="form-errors"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post" data-validate data-confirm="Delete your account permanently?">
        <?= csrf_field() ?>
        <div class="form-row">
            <label for="password">Enter your password to confirm</label>
            <input type="password" id="password" name="password" required data-label="Password" autocomplete="current-password">
        </div>
        <div class="actions">
            <button type="submit" class="btn btn-danger">Delete my account</button>
            <a class="btn btn-outline" href="<?= e(url('modules/1-auth-profiles/profile.php')) ?>">Cancel</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
