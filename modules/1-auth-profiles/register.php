<?php
/* Module 1 - Registration page (Create in CRUD for users) */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/auth_functions.php';

require_guest();

$errors = [];
$name = '';
$email = '';

if (is_post()) {
    verify_csrf();
    $name = post_str('full_name');
    $email = mb_strtolower(post_str('email'));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirm'] ?? '');

    $errors = validate_registration($name, $email, $password, $confirm);
    if (!$errors) {
        $userId = create_user($name, $email, $password);
        login_user($userId, $name);
        flash_set('success', 'Welcome to Skill Swap, ' . $name . '! Your account was created.');
        redirect('dashboard.php');
    }
}

$pageTitle = 'Create an account';
require __DIR__ . '/../../includes/header.php';
?>
<section class="card card-narrow">
    <h1>Create an account</h1>
    <p class="muted">Teach what you know, learn what you don't.</p>

    <?php if ($errors): ?>
        <div class="form-errors"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="post" data-validate>
        <?= csrf_field() ?>
        <div class="form-row">
            <label for="full_name">Full name</label>
            <input type="text" id="full_name" name="full_name" value="<?= e($name) ?>" required maxlength="100" data-label="Full name">
        </div>
        <div class="form-row">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" required maxlength="150" data-label="Email">
        </div>
        <div class="form-row">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required minlength="<?= PASSWORD_MIN_LENGTH ?>" data-label="Password">
            <span class="hint">At least <?= PASSWORD_MIN_LENGTH ?> characters.</span>
        </div>
        <div class="form-row">
            <label for="password_confirm">Confirm password</label>
            <input type="password" id="password_confirm" name="password_confirm" required data-match="password" data-label="Password confirmation">
        </div>
        <button type="submit" class="btn">Create account</button>
    </form>
    <p class="mt small">Already have an account? <a href="<?= e(url('modules/1-auth-profiles/login.php')) ?>">Log in</a></p>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
