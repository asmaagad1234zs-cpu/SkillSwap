<?php
/* Module 4 - Mark a session completed or cancelled. POST only + CSRF + participant check. */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/sessions_functions.php';

require_login();
require_post();

$sessionId = input_int('session_id', 'POST');
$status = post_str('status');
$session = $sessionId !== null ? get_session($sessionId) : null;

if ($session === null || !is_participant($session, current_user_id())) {
    flash_set('error', 'Session not found, or you are not part of it.');
} elseif (set_session_status($sessionId, $status)) {
    flash_set('success', $status === 'completed'
        ? 'Session marked as completed. You can now write a review.'
        : 'Session cancelled.');
} else {
    flash_set('error', 'Only scheduled sessions can be completed or cancelled.');
}
redirect('modules/4-sessions-instructors/sessions_my.php');
