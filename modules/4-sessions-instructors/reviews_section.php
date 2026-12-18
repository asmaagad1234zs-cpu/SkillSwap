<?php
/*
 * Module 4 - PARTIAL (included by Module 1's profile.php, not opened directly).
 * Shows the average rating and the reviews a user RECEIVED.
 * Expects: $profileUserId (int)
 */
declare(strict_types=1);
require_once __DIR__ . '/reviews_functions.php';

$ratingSummary = get_rating_summary($profileUserId);
$receivedReviews = get_reviews_received($profileUserId);
?>
<section class="card">
    <h2>Reviews</h2>
    <?php if ($ratingSummary['count'] === 0): ?>
        <p class="muted mb-0">No reviews yet.</p>
    <?php else: ?>
        <p>
            <span class="stars"><?= stars($ratingSummary['average']) ?></span>
            <strong><?= number_format($ratingSummary['average'], 1) ?></strong> / 5
            <span class="muted">(<?= $ratingSummary['count'] ?> review<?= $ratingSummary['count'] === 1 ? '' : 's' ?>)</span>
        </p>
        <?php foreach ($receivedReviews as $rv): ?>
            <div class="review">
                <p class="mb-0">
                    <span class="stars"><?= stars((float) $rv['rating']) ?></span>
                    by <a href="<?= e(url('modules/1-auth-profiles/profile.php?id=' . $rv['reviewer_id'])) ?>"><?= e($rv['reviewer_name']) ?></a>
                    <span class="small muted">&middot; <?= e($rv['skill_title']) ?> &middot; <?= e(date('j M Y', strtotime($rv['created_at']))) ?></span>
                </p>
                <?php if ($rv['comment']): ?><p class="mb-0"><?= nl2br(e($rv['comment'])) ?></p><?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
