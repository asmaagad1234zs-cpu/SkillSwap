<?php
/* Module 2 - Show / hide own skill (Update of is_active). POST only + CSRF token + owner check. */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/skills_functions.php';

require_login();
require_post();

$skillId = input_int('skill_id', 'POST');
$active = ($_POST['active'] ?? '') === '1';

if ($skillId !== null && set_skill_active($skillId, current_user_id(), $active)) {
    flash_set('success', $active ? 'Skill is visible again.' : 'Skill hidden from browsing.');
} else {
    flash_set('error', 'Skill not found, or it is not yours.');
}
redirect('modules/2-skills/skills_my.php');
