<?php
/*
 * Module 4 - Reviews: data access and business rules.
 * Table written: reviews
 * Design decision D1: the person being reviewed is NOT stored; it is
 * "the other participant" of the session, found with joins.
 */
declare(strict_types=1);

const REVIEW_COMMENT_MAX = 1000;

/** The user's own review of a session, or null. */
function get_my_review(int $sessionId, int $userId): ?array
{
    $stmt = db()->prepare('SELECT * FROM reviews WHERE session_id = :sid AND reviewer_id = :uid');
    $stmt->execute([':sid' => $sessionId, ':uid' => $userId]);
    return $stmt->fetch() ?: null;
}

function validate_review(int $rating, string $comment): array
{
    $errors = [];
    if ($rating < 1 || $rating > 5) {
        $errors[] = 'Please choose a rating from 1 to 5 stars.';
    }
    if (mb_strlen($comment) > REVIEW_COMMENT_MAX) {
        $errors[] = 'Comment must be at most ' . REVIEW_COMMENT_MAX . ' characters.';
    }
    return $errors;
}

function create_review(int $sessionId, int $reviewerId, int $rating, string $comment): void
{
    $stmt = db()->prepare(
        'INSERT INTO reviews (session_id, reviewer_id, rating, comment) VALUES (:sid, :uid, :rating, :comment)'
    );
    $stmt->execute([
        ':sid' => $sessionId, ':uid' => $reviewerId, ':rating' => $rating,
        ':comment' => $comment !== '' ? $comment : null,
    ]);
}

/** Updates a review only if it belongs to $reviewerId. */
function update_review(int $reviewId, int $reviewerId, int $rating, string $comment): void
{
    $stmt = db()->prepare(
        'UPDATE reviews SET rating = :rating, comment = :comment WHERE review_id = :rid AND reviewer_id = :uid'
    );
    $stmt->execute([
        ':rating' => $rating, ':comment' => $comment !== '' ? $comment : null,
        ':rid' => $reviewId, ':uid' => $reviewerId,
    ]);
}

function delete_review(int $reviewId, int $reviewerId): bool
{
    $stmt = db()->prepare('DELETE FROM reviews WHERE review_id = :rid AND reviewer_id = :uid');
    $stmt->execute([':rid' => $reviewId, ':uid' => $reviewerId]);
    return $stmt->rowCount() === 1;
}

/**
 * Reviews RECEIVED by a user (the user took part in the session but did not write the review).
 * Same join as test DB-15 in database/constraint_tests.sql.
 */
function get_reviews_received(int $userId): array
{
    $stmt = db()->prepare(
        'SELECT rv.rating, rv.comment, rv.created_at, rv.reviewer_id, w.full_name AS reviewer_name, s.title AS skill_title
         FROM reviews rv
         JOIN learning_sessions ls ON ls.session_id = rv.session_id
         JOIN swap_requests r      ON r.request_id  = ls.request_id
         JOIN skills s             ON s.skill_id    = r.skill_id
         JOIN users w              ON w.user_id     = rv.reviewer_id
         WHERE rv.reviewer_id <> :uid1 AND (s.user_id = :uid2 OR r.learner_id = :uid3)
         ORDER BY rv.created_at DESC'
    );
    $stmt->execute([':uid1' => $userId, ':uid2' => $userId, ':uid3' => $userId]);
    return $stmt->fetchAll();
}

/** ['average' => 4.5 or null, 'count' => 2] - calculated with AVG(), never stored. */
function get_rating_summary(int $userId): array
{
    $stmt = db()->prepare(
        'SELECT ROUND(AVG(rv.rating), 1) AS average, COUNT(*) AS total
         FROM reviews rv
         JOIN learning_sessions ls ON ls.session_id = rv.session_id
         JOIN swap_requests r      ON r.request_id  = ls.request_id
         JOIN skills s             ON s.skill_id    = r.skill_id
         WHERE rv.reviewer_id <> :uid1 AND (s.user_id = :uid2 OR r.learner_id = :uid3)'
    );
    $stmt->execute([':uid1' => $userId, ':uid2' => $userId, ':uid3' => $userId]);
    $row = $stmt->fetch();
    return [
        'average' => $row['average'] !== null ? (float) $row['average'] : null,
        'count'   => (int) $row['total'],
    ];
}
