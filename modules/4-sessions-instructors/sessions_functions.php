<?php
/*
 * Module 4 - Availability and Learning Sessions: data access and business rules.
 * Tables written by this module: availability, learning_sessions
 * The two participants of a session are found through its request:
 *   learner    = swap_requests.learner_id
 *   instructor = skills.user_id (of the requested skill)
 */
declare(strict_types=1);

const SESSION_MIN_MINUTES = 15;
const SESSION_MAX_MINUTES = 240;

/* =========================== Availability =========================== */

function get_availability(int $userId): array
{
    $stmt = db()->prepare(
        'SELECT availability_id, day_of_week, start_time, end_time
         FROM availability WHERE user_id = :uid ORDER BY day_of_week, start_time'
    );
    $stmt->execute([':uid' => $userId]);
    return $stmt->fetchAll();
}

/** One slot only if it belongs to $userId (ownership check). */
function get_owned_slot(int $slotId, int $userId): ?array
{
    $stmt = db()->prepare('SELECT * FROM availability WHERE availability_id = :id AND user_id = :uid');
    $stmt->execute([':id' => $slotId, ':uid' => $userId]);
    return $stmt->fetch() ?: null;
}

/** "HH:MM" from an <input type="time"> -> "HH:MM:00", or null if invalid. */
function normalize_time(string $value): ?string
{
    return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value) ? $value . ':00' : null;
}

/**
 * Validates a slot. Rule R7: slots of the same user must not overlap on the same day.
 * Two slots overlap when  existing.start < new.end  AND  existing.end > new.start.
 */
function validate_slot(int $userId, int $day, ?string $start, ?string $end, ?int $exceptSlotId = null): array
{
    $errors = [];
    if ($day < 0 || $day > 6) {
        $errors[] = 'Please choose a valid day.';
    }
    if ($start === null || $end === null) {
        $errors[] = 'Please enter valid start and end times.';
    } elseif ($end <= $start) {
        $errors[] = 'End time must be after start time.';
    }
    if (!$errors) {
        $stmt = db()->prepare(
            'SELECT COUNT(*) FROM availability
             WHERE user_id = :uid AND day_of_week = :day AND availability_id <> :except
               AND start_time < :new_end AND end_time > :new_start'
        );
        $stmt->execute([
            ':uid' => $userId, ':day' => $day, ':except' => $exceptSlotId ?? 0,
            ':new_end' => $end, ':new_start' => $start,
        ]);
        if ((int) $stmt->fetchColumn() > 0) {
            $errors[] = 'This time overlaps another slot on the same day.';
        }
    }
    return $errors;
}

function create_slot(int $userId, int $day, string $start, string $end): void
{
    $stmt = db()->prepare(
        'INSERT INTO availability (user_id, day_of_week, start_time, end_time) VALUES (:uid, :day, :start, :end)'
    );
    $stmt->execute([':uid' => $userId, ':day' => $day, ':start' => $start, ':end' => $end]);
}

function update_slot(int $slotId, int $userId, int $day, string $start, string $end): void
{
    $stmt = db()->prepare(
        'UPDATE availability SET day_of_week = :day, start_time = :start, end_time = :end
         WHERE availability_id = :id AND user_id = :uid'
    );
    $stmt->execute([':day' => $day, ':start' => $start, ':end' => $end, ':id' => $slotId, ':uid' => $userId]);
}

function delete_slot(int $slotId, int $userId): bool
{
    $stmt = db()->prepare('DELETE FROM availability WHERE availability_id = :id AND user_id = :uid');
    $stmt->execute([':id' => $slotId, ':uid' => $userId]);
    return $stmt->rowCount() === 1;
}

/* ========================= Learning sessions ========================= */

/** A request with both participants' ids and names, or null. */
function get_request_participants(int $requestId): ?array
{
    $stmt = db()->prepare(
        'SELECT r.request_id, r.status, r.learner_id, s.user_id AS instructor_id, s.title AS skill_title,
                l.full_name AS learner_name, i.full_name AS instructor_name
         FROM swap_requests r
         JOIN skills s ON s.skill_id = r.skill_id
         JOIN users l  ON l.user_id  = r.learner_id
         JOIN users i  ON i.user_id  = s.user_id
         WHERE r.request_id = :rid'
    );
    $stmt->execute([':rid' => $requestId]);
    return $stmt->fetch() ?: null;
}

/** A session with its request and participants, or null. */
function get_session(int $sessionId): ?array
{
    $stmt = db()->prepare(
        'SELECT ls.*, r.learner_id, s.user_id AS instructor_id, s.title AS skill_title,
                l.full_name AS learner_name, i.full_name AS instructor_name
         FROM learning_sessions ls
         JOIN swap_requests r ON r.request_id = ls.request_id
         JOIN skills s        ON s.skill_id   = r.skill_id
         JOIN users l         ON l.user_id    = r.learner_id
         JOIN users i         ON i.user_id    = s.user_id
         WHERE ls.session_id = :sid'
    );
    $stmt->execute([':sid' => $sessionId]);
    return $stmt->fetch() ?: null;
}

/** True if the user is the learner or the instructor of a request/session row. */
function is_participant(array $row, int $userId): bool
{
    return (int) $row['learner_id'] === $userId || (int) $row['instructor_id'] === $userId;
}

/**
 * Validates the schedule form. Rule R8 (the "accepted" and "participant" parts are checked by the page).
 * $when comes from <input type="datetime-local">, e.g. "2026-12-27T18:00".
 * Returns [errors, 'Y-m-d H:i:s' or null].
 */
function validate_session_input(string $when, int $duration, string $location): array
{
    $errors = [];
    $dt = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $when);
    if ($dt === false || $dt->format('Y-m-d\TH:i') !== $when) {
        $errors[] = 'Please choose a valid date and time.';
        $dt = null;
    } elseif ($dt <= new DateTimeImmutable('now')) {
        $errors[] = 'The session must be scheduled in the future.';
    }
    if ($duration < SESSION_MIN_MINUTES || $duration > SESSION_MAX_MINUTES) {
        $errors[] = 'Duration must be between ' . SESSION_MIN_MINUTES . ' and ' . SESSION_MAX_MINUTES . ' minutes.';
    }
    if (mb_strlen($location) > 255) {
        $errors[] = 'Location must be at most 255 characters.';
    }
    return [$errors, $dt?->format('Y-m-d H:i:s')];
}

function create_session(int $requestId, string $scheduledAt, int $duration, string $location): int
{
    $stmt = db()->prepare(
        'INSERT INTO learning_sessions (request_id, scheduled_at, duration_minutes, location)
         VALUES (:rid, :at, :dur, :loc)'
    );
    $stmt->execute([
        ':rid' => $requestId, ':at' => $scheduledAt, ':dur' => $duration,
        ':loc' => $location !== '' ? $location : null,
    ]);
    return (int) db()->lastInsertId();
}

/** Reschedule: only sessions that are still 'scheduled' can change (the page checks the participant). */
function update_session(int $sessionId, string $scheduledAt, int $duration, string $location): void
{
    $stmt = db()->prepare(
        "UPDATE learning_sessions SET scheduled_at = :at, duration_minutes = :dur, location = :loc
         WHERE session_id = :sid AND status = 'scheduled'"
    );
    $stmt->execute([
        ':at' => $scheduledAt, ':dur' => $duration,
        ':loc' => $location !== '' ? $location : null, ':sid' => $sessionId,
    ]);
}

/** Marks a scheduled session completed or cancelled (caller checks the user is a participant). */
function set_session_status(int $sessionId, string $status): bool
{
    if (!in_array($status, ['completed', 'cancelled'], true)) {
        return false;
    }
    $stmt = db()->prepare(
        "UPDATE learning_sessions SET status = :status WHERE session_id = :sid AND status = 'scheduled'"
    );
    $stmt->execute([':status' => $status, ':sid' => $sessionId]);
    return $stmt->rowCount() === 1;
}

/**
 * All sessions where the user is learner OR instructor, with the other person's name,
 * the user's role, and whether the user has already reviewed the session.
 */
function get_user_sessions(int $userId): array
{
    $stmt = db()->prepare(
        'SELECT ls.session_id, ls.request_id, ls.scheduled_at, ls.duration_minutes, ls.location, ls.status,
                s.title AS skill_title,
                CASE WHEN s.user_id = :uid1 THEN \'instructor\' ELSE \'learner\' END AS my_role,
                CASE WHEN s.user_id = :uid2 THEN r.learner_id ELSE s.user_id END AS other_id,
                CASE WHEN s.user_id = :uid3 THEN l.full_name ELSE i.full_name END AS other_name,
                rv.review_id AS my_review_id
         FROM learning_sessions ls
         JOIN swap_requests r ON r.request_id = ls.request_id
         JOIN skills s        ON s.skill_id   = r.skill_id
         JOIN users l         ON l.user_id    = r.learner_id
         JOIN users i         ON i.user_id    = s.user_id
         LEFT JOIN reviews rv ON rv.session_id = ls.session_id AND rv.reviewer_id = :uid4
         WHERE s.user_id = :uid5 OR r.learner_id = :uid6
         ORDER BY ls.scheduled_at'
    );
    $stmt->execute([':uid1' => $userId, ':uid2' => $userId, ':uid3' => $userId,
                    ':uid4' => $userId, ':uid5' => $userId, ':uid6' => $userId]);
    return $stmt->fetchAll();
}

/** Number of future scheduled sessions for the dashboard. */
function count_upcoming_sessions(int $userId): int
{
    $stmt = db()->prepare(
        "SELECT COUNT(*)
         FROM learning_sessions ls
         JOIN swap_requests r ON r.request_id = ls.request_id
         JOIN skills s        ON s.skill_id   = r.skill_id
         WHERE ls.status = 'scheduled' AND ls.scheduled_at >= :now
           AND (s.user_id = :uid1 OR r.learner_id = :uid2)"
    );
    $stmt->execute([':now' => now_sql(), ':uid1' => $userId, ':uid2' => $userId]);
    return (int) $stmt->fetchColumn();
}
