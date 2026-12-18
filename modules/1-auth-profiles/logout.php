<?php
/* Module 1 - Logout (POST only, so a link or image on another site cannot log the user out) */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';

require_post();
logout_user();

// The old session was destroyed; start a fresh one just to carry the goodbye message.
start_secure_session();
flash_set('success', 'You have been logged out.');
redirect('index.php');
