<?php
/* Module 4 - Delete my own review (Delete for reviews). POST only + CSRF + owner check in the query. */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/reviews_functions.php';

require_login();
require_post();

$reviewId = input_int('review_id', 'POST');
if ($reviewId !== null && delete_review($reviewId, current_user_id())) {
    flash_set('success', 'Your review was deleted.');
} else {
    flash_set('error', 'Review not found, or it is not yours.');
}
redirect('modules/4-sessions-instructors/sessions_my.php');
