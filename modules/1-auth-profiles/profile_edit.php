<?php
/* Module 1 - Edit own profile (Update in CRUD for users) */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/auth_functions.php';

require_login();
$userId = current_user_id(); // ALWAYS from the session, never from the form
$user = get_user($userId);

$errors = [];
$name = $user['full_name'];
$email = $user['email'];
$city = (string) $user['city'];
$bio = (string) $user['bio'];

if (is_post()) {
    verify_csrf();
    $name = post_str('full_name');
    $email = mb_strtolower(post_str('email'));
    $city = post_str('city');
    $bio = post_str('bio');

    $errors = validate_profile($userId, $name, $email, $city, $bio);
    if (!$errors) {
        update_profile($userId, $name, $email, $city, $bio);
        $_SESSION['full_name'] = $name; // keep the header up to date
        flash_set('success', 'Your profile was updated.');
        redirect('modules/1-auth-profiles/profile.php');
    }
}

$pageTitle = 'Edit profile';
require __DIR__ . '/../../includes/header.php';
?>
<section class="card card-medium">
    <h1>Edit profile</h1>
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
            <label for="city">City</label>
            <input type="text" id="city" name="city" value="<?= e($city) ?>" maxlength="100" data-label="City">
        </div>
        <div class="form-row">
            <label for="bio">About me</label>
            <textarea id="bio" name="bio" maxlength="1000" data-label="Bio"><?= e($bio) ?></textarea>
        </div>
        <div class="actions">
            <button type="submit" class="btn">Save changes</button>
            <a class="btn btn-outline" href="<?= e(url('modules/1-auth-profiles/profile.php')) ?>">Cancel</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
