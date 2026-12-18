<?php
/*
 * Module 3 - Accept / reject / cancel a request (Update in CRUD for swap_requests).
 * POST only + CSRF. The functions check who may do what (rule R6).
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/requests_functions.php';

require_login();
require_post();

$requestId = input_int('request_id', 'POST');
$action = post_str('action');
$userId = current_user_id();

$done = false;
$back = 'modules/3-exchange-requests/requests_received.php';

if ($requestId !== null) {
    switch ($action) {
        case 'accept':
            $done = respond_to_request($requestId, $userId, true);
            $okMessage = 'Request accepted. You can now schedule a session.';
            break;
        case 'reject':
            $done = respond_to_request($requestId, $userId, false);
            $okMessage = 'Request rejected.';
            break;
        case 'cancel':
            $done = cancel_request($requestId, $userId);
            $okMessage = 'Request cancelled.';
            $back = 'modules/3-exchange-requests/requests_sent.php';
            break;
    }
}

if ($done) {
    flash_set('success', $okMessage);
} else {
    flash_set('error', 'This action is not allowed: the request is not yours or is no longer pending.');
}
redirect($back);
