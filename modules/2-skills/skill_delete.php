<?php
/* Module 2 - Delete own skill (Delete in CRUD). POST only + CSRF token + owner check. */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/skills_functions.php';

require_login();
require_post();

$skillId = input_int('skill_id', 'POST');
if ($skillId !== null && delete_skill($skillId, current_user_id())) {
    flash_set('success', 'Skill deleted.');
} else {
    flash_set('error', 'Skill not found, or it is not yours.');
}
redirect('modules/2-skills/skills_my.php');
