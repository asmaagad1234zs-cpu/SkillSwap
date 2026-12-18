<?php
/*
 * Module 2 - Skills Management: data access and business rules.
 * Tables written by this module: skills (categories is read-only seed data).
 */
declare(strict_types=1);

const SKILL_LEVELS = ['beginner', 'intermediate', 'advanced'];

/** All categories for dropdowns and filters. */
function get_categories(): array
{
    return db()->query('SELECT category_id, name FROM categories ORDER BY name')->fetchAll();
}

function category_exists(int $categoryId): bool
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM categories WHERE category_id = :id');
    $stmt->execute([':id' => $categoryId]);
    return (int) $stmt->fetchColumn() === 1;
}

/** One skill with its category and instructor name, or null. */
function get_skill(int $skillId): ?array
{
    $stmt = db()->prepare(
        'SELECT s.*, c.name AS category_name, u.full_name AS instructor_name, u.city AS instructor_city
         FROM skills s
         JOIN categories c ON c.category_id = s.category_id
         JOIN users u      ON u.user_id     = s.user_id
         WHERE s.skill_id = :id'
    );
    $stmt->execute([':id' => $skillId]);
    return $stmt->fetch() ?: null;
}

/**
 * A skill only if it belongs to $userId (ownership check, rule R2).
 * Used before every edit / delete / activate.
 */
function get_owned_skill(int $skillId, int $userId): ?array
{
    $stmt = db()->prepare('SELECT * FROM skills WHERE skill_id = :id AND user_id = :uid');
    $stmt->execute([':id' => $skillId, ':uid' => $userId]);
    return $stmt->fetch() ?: null;
}

/** All skills of one user. $onlyActive = true for public pages. */
function get_user_skills(int $userId, bool $onlyActive = false): array
{
    $sql = 'SELECT s.*, c.name AS category_name,
                   (SELECT COUNT(*) FROM swap_requests r WHERE r.skill_id = s.skill_id AND r.status = \'pending\') AS pending_requests
            FROM skills s
            JOIN categories c ON c.category_id = s.category_id
            WHERE s.user_id = :uid' . ($onlyActive ? ' AND s.is_active = 1' : '') . '
            ORDER BY s.created_at DESC';
    $stmt = db()->prepare($sql);
    $stmt->execute([':uid' => $userId]);
    return $stmt->fetchAll();
}

/** Server-side validation of the add/edit skill form. */
function validate_skill(int $userId, string $title, int $categoryId, string $level, string $description, ?int $skillId = null): array
{
    $errors = [];
    if ($title === '' || mb_strlen($title) > 100) {
        $errors[] = 'Title is required (maximum 100 characters).';
    }
    if (!category_exists($categoryId)) {
        $errors[] = 'Please choose a valid category.';
    }
    if (!in_array($level, SKILL_LEVELS, true)) {
        $errors[] = 'Please choose a valid level.';
    }
    if (mb_strlen($description) > 2000) {
        $errors[] = 'Description must be at most 2000 characters.';
    }
    if ($title !== '') {
        // UNIQUE (user_id, title): check first to show a friendly message
        $stmt = db()->prepare('SELECT COUNT(*) FROM skills WHERE user_id = :uid AND title = :title AND skill_id <> :id');
        $stmt->execute([':uid' => $userId, ':title' => $title, ':id' => $skillId ?? 0]);
        if ((int) $stmt->fetchColumn() > 0) {
            $errors[] = 'You already offer a skill with this title.';
        }
    }
    return $errors;
}

function create_skill(int $userId, string $title, int $categoryId, string $level, string $description): int
{
    $stmt = db()->prepare(
        'INSERT INTO skills (user_id, category_id, title, description, level)
         VALUES (:uid, :cat, :title, :descr, :level)'
    );
    $stmt->execute([
        ':uid' => $userId, ':cat' => $categoryId, ':title' => $title,
        ':descr' => $description !== '' ? $description : null, ':level' => $level,
    ]);
    return (int) db()->lastInsertId();
}

/** Updates a skill; the WHERE clause also checks the owner, so another user's skill can never change. */
function update_skill(int $skillId, int $userId, string $title, int $categoryId, string $level, string $description): bool
{
    $stmt = db()->prepare(
        'UPDATE skills SET title = :title, category_id = :cat, level = :level, description = :descr
         WHERE skill_id = :id AND user_id = :uid'
    );
    $stmt->execute([
        ':title' => $title, ':cat' => $categoryId, ':level' => $level,
        ':descr' => $description !== '' ? $description : null, ':id' => $skillId, ':uid' => $userId,
    ]);
    return get_owned_skill($skillId, $userId) !== null;
}

/** Shows (1) or hides (0) a skill from browsing without deleting its history. */
function set_skill_active(int $skillId, int $userId, bool $active): bool
{
    $stmt = db()->prepare('UPDATE skills SET is_active = :active WHERE skill_id = :id AND user_id = :uid');
    $stmt->execute([':active' => $active ? 1 : 0, ':id' => $skillId, ':uid' => $userId]);
    return get_owned_skill($skillId, $userId) !== null;
}

/** Deletes an own skill. Requests for it are removed by ON DELETE CASCADE. */
function delete_skill(int $skillId, int $userId): bool
{
    $stmt = db()->prepare('DELETE FROM skills WHERE skill_id = :id AND user_id = :uid');
    $stmt->execute([':id' => $skillId, ':uid' => $userId]);
    return $stmt->rowCount() === 1;
}

/**
 * Searches ACTIVE skills by keyword (title or description), category and level.
 * The keyword is bound as a parameter; % and _ typed by the user are escaped so they are
 * treated as normal characters, not LIKE wildcards.
 */
function search_skills(string $keyword = '', ?int $categoryId = null, string $level = '', int $limit = 60): array
{
    $sql = 'SELECT s.skill_id, s.title, s.description, s.level, s.user_id,
                   c.name AS category_name, u.full_name AS instructor_name, u.city AS instructor_city
            FROM skills s
            JOIN categories c ON c.category_id = s.category_id
            JOIN users u      ON u.user_id     = s.user_id
            WHERE s.is_active = 1';
    $params = [];

    if ($keyword !== '') {
        $like = '%' . addcslashes($keyword, '%_\\') . '%';
        $sql .= ' AND (s.title LIKE :kw1 OR s.description LIKE :kw2)';
        $params[':kw1'] = $like;
        $params[':kw2'] = $like;
    }
    if ($categoryId !== null) {
        $sql .= ' AND s.category_id = :cat';
        $params[':cat'] = $categoryId;
    }
    if (in_array($level, SKILL_LEVELS, true)) {
        $sql .= ' AND s.level = :level';
        $params[':level'] = $level;
    }
    $sql .= ' ORDER BY s.created_at DESC LIMIT ' . max(1, min($limit, 100)); // integer we control

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}
