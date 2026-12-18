<?php
/*
 * Module 1 - Profile page (Read in CRUD for users)
 *   profile.php        -> my own profile
 *   profile.php?id=4   -> another user's public profile
 * The skills list comes from Module 2's partial and the reviews from Module 4's partial.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/auth_functions.php';

$profileUserId = input_int('id') ?? current_user_id();
if ($profileUserId === null) {
    require_login(); // a visitor opened profile.php without an id
}

$profile = get_user($profileUserId);
if ($profile === null) {
    http_response_code(404);
    $pageTitle = 'Profile not found';
    require __DIR__ . '/../../includes/header.php';
    echo '<div class="card empty"><h1>Profile not found</h1><p>This user does not exist.</p></div>';
    require __DIR__ . '/../../includes/footer.php';
    exit;
}

$isOwnProfile = $profileUserId === current_user_id();
$pageTitle = $profile['full_name'];
require __DIR__ . '/../../includes/header.php';
?>
<section class="card">
    <div class="page-head">
        <div>
            <h1><?= e($profile['full_name']) ?></h1>
            <p class="muted mb-0">
                <?= $profile['city'] ? e($profile['city']) . ' &middot; ' : '' ?>
                Member since <?= e(date('M Y', strtotime($profile['created_at']))) ?>
            </p>
        </div>
        <?php if ($isOwnProfile): ?>
            <div class="actions">
                <a class="btn btn-outline btn-small" href="<?= e(url('modules/1-auth-profiles/profile_edit.php')) ?>">Edit profile</a>
                <a class="btn btn-outline btn-small" href="<?= e(url('modules/1-auth-profiles/change_password.php')) ?>">Change password</a>
                <a class="btn btn-danger btn-small" href="<?= e(url('modules/1-auth-profiles/delete_account.php')) ?>">Delete account</a>
            </div>
        <?php endif; ?>
    </div>
    <?php if ($profile['bio']): ?>
        <p><?= nl2br(e($profile['bio'])) ?></p>
    <?php else: ?>
        <p class="muted">No bio yet.</p>
    <?php endif; ?>
    <?php if ($isOwnProfile): ?>
        <p class="small muted mb-0">Email (only visible to you): <?= e($profile['email']) ?></p>
    <?php endif; ?>
</section>

<?php
// Module 2 partial: skills this user teaches (expects $profileUserId)
require __DIR__ . '/../2-skills/skills_of_user.php';

// Module 4 partial: reviews and average rating (expects $profileUserId)
require __DIR__ . '/../4-sessions-instructors/reviews_section.php';

require __DIR__ . '/../../includes/footer.php';
