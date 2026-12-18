<?php
/*
 * Module 2 - JSON endpoint for live search (called by browse.js with fetch()).
 *   GET skills_search.php?q=php&category=1&level=beginner
 * Returns: {"count": 2, "skills": [ {...}, {...} ]}
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/skills_functions.php';

$keyword = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
$skills = search_skills($keyword, input_int('category'), (string) ($_GET['level'] ?? ''));

// Send only the fields the page needs
$data = array_map(fn(array $s) => [
    'skill_id'        => (int) $s['skill_id'],
    'title'           => $s['title'],
    'description'     => mb_strimwidth((string) $s['description'], 0, 140, '…'),
    'level'           => $s['level'],
    'category_name'   => $s['category_name'],
    'instructor_name' => $s['instructor_name'],
    'instructor_city' => (string) $s['instructor_city'],
], $skills);

header('Content-Type: application/json; charset=utf-8');
echo json_encode(['count' => count($data), 'skills' => $data], JSON_UNESCAPED_UNICODE);
