<?php
/*
 * Module 3 - Skill Exchange Requests: data access and business rules.
 * Table written by this module: swap_requests
 * The instructor of a request is NOT stored in swap_requests; it is skills.user_id (3NF).
 */
declare(strict_types=1);

const REQUEST_MESSAGE_MAX = 500;

/** The skill being requested, with its owner, if it exists and is active. */
function get_requestable_skill(int $skillId): ?array
{
    $stmt = db()->prepare(
        'SELECT s.skill_id, s.title, s.user_id, u.full_name AS instructor_name
         FROM skills s JOIN users u ON u.user_id = s.user_id
         WHERE s.skill_id = :id AND s.is_active = 1'
    );
    $stmt->execute([':id' => $skillId]);
    return $stmt->fetch() ?: null;
}

/** The learner's own active skills, to offer one in return. */
function get_offerable_skills(int $learnerId): array
{
    $stmt = db()->prepare('SELECT skill_id, title FROM skills WHERE user_id = :uid AND is_active = 1 ORDER BY title');
    $stmt->execute([':uid' => $learnerId]);
    return $stmt->fetchAll();
}

/** True if this learner already has a PENDING request for this skill (rule R5). */
function has_pending_request(int $learnerId, int $skillId): bool
{
    $stmt = db()->prepare(
        "SELECT COUNT(*) FROM swap_requests WHERE learner_id = :lid AND skill_id = :sid AND status = 'pending'"
    );
    $stmt->execute([':lid' => $learnerId, ':sid' => $skillId]);
    return (int) $stmt->fetchColumn() > 0;
}

/** Checks rules R3, R4 and R5 before a request is created. Returns error messages. */
function validate_request(int $learnerId, ?array $skill, ?int $offeredSkillId, string $message): array
{
    if ($skill === null) {
        return ['This skill does not exist or is no longer offered.']; // R3: inactive / missing
    }
    $errors = [];
    if ((int) $skill['user_id'] === $learnerId) {
        $errors[] = 'You cannot request your own skill.';                // R3
    }
    if (has_pending_request($learnerId, (int) $skill['skill_id'])) {
        $errors[] = 'You already have a pending request for this skill.'; // R5
    }
    if ($offeredSkillId !== null) {
        $ownIds = array_map(fn($s) => (int) $s['skill_id'], get_offerable_skills($learnerId));
        if (!in_array($offeredSkillId, $ownIds, true)) {
            $errors[] = 'You can only offer one of your own active skills.'; // R4
        }
    }
    if (mb_strlen($message) > REQUEST_MESSAGE_MAX) {
        $errors[] = 'Message must be at most ' . REQUEST_MESSAGE_MAX . ' characters.';
    }
    return $errors;
}

function create_request(int $learnerId, int $skillId, ?int $offeredSkillId, string $message): int
{
    $stmt = db()->prepare(
        'INSERT INTO swap_requests (skill_id, learner_id, offered_skill_id, message, status)
         VALUES (:sid, :lid, :offered, :msg, \'pending\')'
    );
    $stmt->execute([
        ':sid' => $skillId, ':lid' => $learnerId, ':offered' => $offeredSkillId,
        ':msg' => $message !== '' ? $message : null,
    ]);
    return (int) db()->lastInsertId();
}

/** Requests SENT by the user (user = learner). */
function get_sent_requests(int $userId): array
{
    $stmt = db()->prepare(
        'SELECT r.*, s.title AS skill_title, s.user_id AS instructor_id, u.full_name AS instructor_name,
                o.title AS offered_title
         FROM swap_requests r
         JOIN skills s      ON s.skill_id = r.skill_id
         JOIN users u       ON u.user_id  = s.user_id
         LEFT JOIN skills o ON o.skill_id = r.offered_skill_id
         WHERE r.learner_id = :uid
         ORDER BY r.created_at DESC'
    );
    $stmt->execute([':uid' => $userId]);
    return $stmt->fetchAll();
}

/** Requests RECEIVED by the user (user = owner of the requested skill = instructor). */
function get_received_requests(int $userId): array
{
    $stmt = db()->prepare(
        'SELECT r.*, s.title AS skill_title, u.full_name AS learner_name, o.title AS offered_title
         FROM swap_requests r
         JOIN skills s      ON s.skill_id = r.skill_id
         JOIN users u       ON u.user_id  = r.learner_id
         LEFT JOIN skills o ON o.skill_id = r.offered_skill_id
         WHERE s.user_id = :uid
         ORDER BY (r.status = \'pending\') DESC, r.created_at DESC'
    );
    $stmt->execute([':uid' => $userId]);
    return $stmt->fetchAll();
}

/**
 * Instructor accepts or rejects (rule R6).
 * The JOIN + WHERE make sure that: the user owns the skill AND the request is still pending.
 * Returns false if nothing was changed (not the owner, or not pending).
 */
function respond_to_request(int $requestId, int $instructorId, bool $accept): bool
{
    $stmt = db()->prepare(
        "UPDATE swap_requests r
         JOIN skills s ON s.skill_id = r.skill_id
         SET r.status = :status, r.responded_at = :now
         WHERE r.request_id = :rid AND s.user_id = :uid AND r.status = 'pending'"
    );
    $stmt->execute([
        ':status' => $accept ? 'accepted' : 'rejected', ':now' => now_sql(),
        ':rid' => $requestId, ':uid' => $instructorId,
    ]);
    return $stmt->rowCount() === 1;
}

/** Learner cancels their own pending request (rule R6). */
function cancel_request(int $requestId, int $learnerId): bool
{
    $stmt = db()->prepare(
        "UPDATE swap_requests SET status = 'cancelled'
         WHERE request_id = :rid AND learner_id = :lid AND status = 'pending'"
    );
    $stmt->execute([':rid' => $requestId, ':lid' => $learnerId]);
    return $stmt->rowCount() === 1;
}

/** Number of pending requests waiting for this instructor (for the dashboard). */
function count_pending_received(int $userId): int
{
    $stmt = db()->prepare(
        "SELECT COUNT(*) FROM swap_requests r JOIN skills s ON s.skill_id = r.skill_id
         WHERE s.user_id = :uid AND r.status = 'pending'"
    );
    $stmt->execute([':uid' => $userId]);
    return (int) $stmt->fetchColumn();
}
