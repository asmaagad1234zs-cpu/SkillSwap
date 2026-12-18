<?php
/* Module 1 - Login page */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/auth_functions.php';

require_guest();

$error = '';
$email = '';

if (is_post()) {
    verify_csrf();
    $email = mb_strtolower(post_str('email'));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Please enter your email and password.';
    } else {
        $user = attempt_login($email, $password);
        if ($user === null) {
            $error = 'The email or password is incorrect.'; // same message for both cases
        } else {
            login_user((int) $user['user_id'], $user['full_name']);
            flash_set('success', 'Welcome back, ' . $user['full_name'] . '!');
            redirect('dashboard.php');
        }
    }
}

$pageTitle = 'Log in';
require __DIR__ . '/../../includes/header.php';
?>
<section class="card card-narrow">
    <h1>Log in</h1>

    <?php if ($error !== ''): ?>
        <div class="form-errors"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" data-validate>
        <?= csrf_field() ?>
        <div class="form-row">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" required data-label="Email" autocomplete="username">
        </div>
        <div class="form-row">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required data-label="Password" autocomplete="current-password">
        </div>
        <button type="submit" class="btn">Log in</button>
    </form>
    <p class="mt small">New here? <a href="<?= e(url('modules/1-auth-profiles/register.php')) ?>">Create an account</a></p>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
