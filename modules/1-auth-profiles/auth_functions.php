<?php
/*
 * Module 1 - Authentication & User Profiles: data access and business rules.
 * Every query uses a prepared statement with bound parameters.
 * Table written by this module: users
 */
declare(strict_types=1);

const PASSWORD_MIN_LENGTH = 8;

/** Finds a user by email (used by login and registration). Returns the row or null. */
function find_user_by_email(string $email): ?array
{
    $stmt = db()->prepare('SELECT user_id, full_name, email, password_hash FROM users WHERE email = :email');
    $stmt->execute([':email' => $email]);
    return $stmt->fetch() ?: null;
}

/** Public profile data of one user, or null if it does not exist. */
function get_user(int $userId): ?array
{
    $stmt = db()->prepare(
        'SELECT user_id, full_name, email, bio, city, created_at, updated_at FROM users WHERE user_id = :id'
    );
    $stmt->execute([':id' => $userId]);
    return $stmt->fetch() ?: null;
}

/** True if another account (not $exceptUserId) already uses this email. Rule R1. */
function email_in_use(string $email, ?int $exceptUserId = null): bool
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM users WHERE email = :email AND user_id <> :except');
    $stmt->execute([':email' => $email, ':except' => $exceptUserId ?? 0]);
    return (int) $stmt->fetchColumn() > 0;
}

/**
 * Server-side validation of the registration form.
 * Returns a list of error messages (empty list = valid).
 */
function validate_registration(string $name, string $email, string $password, string $confirm): array
{
    $errors = [];
    if ($name === '' || mb_strlen($name) > 100) {
        $errors[] = 'Full name is required (maximum 100 characters).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        $errors[] = 'Please enter a valid email address.';
    } elseif (email_in_use($email)) {
        $errors[] = 'An account with this email already exists.';
    }
    if (mb_strlen($password) < PASSWORD_MIN_LENGTH) {
        $errors[] = 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Password and confirmation do not match.';
    }
    return $errors;
}

/** Creates the account with a HASHED password and returns the new user id. */
function create_user(string $name, string $email, string $password): int
{
    $stmt = db()->prepare(
        'INSERT INTO users (full_name, email, password_hash) VALUES (:name, :email, :hash)'
    );
    $stmt->execute([
        ':name'  => $name,
        ':email' => $email,
        ':hash'  => password_hash($password, PASSWORD_DEFAULT), // bcrypt, includes a random salt
    ]);
    return (int) db()->lastInsertId();
}

/**
 * Checks email + password. Returns the user row on success, null on failure.
 * The same null is returned for "unknown email" and "wrong password" so attackers
 * cannot find out which emails are registered.
 */
function attempt_login(string $email, string $password): ?array
{
    $user = find_user_by_email($email);
    if ($user === null || !password_verify($password, $user['password_hash'])) {
        return null;
    }
    return $user;
}

/** Validation for the edit-profile form. */
function validate_profile(int $userId, string $name, string $email, string $city, string $bio): array
{
    $errors = [];
    if ($name === '' || mb_strlen($name) > 100) {
        $errors[] = 'Full name is required (maximum 100 characters).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        $errors[] = 'Please enter a valid email address.';
    } elseif (email_in_use($email, $userId)) {
        $errors[] = 'Another account already uses this email.';
    }
    if (mb_strlen($city) > 100) {
        $errors[] = 'City must be at most 100 characters.';
    }
    if (mb_strlen($bio) > 1000) {
        $errors[] = 'Bio must be at most 1000 characters.';
    }
    return $errors;
}

/** Updates the profile of $userId only (the id always comes from the session). */
function update_profile(int $userId, string $name, string $email, string $city, string $bio): void
{
    $stmt = db()->prepare(
        'UPDATE users SET full_name = :name, email = :email, city = :city, bio = :bio, updated_at = :now
         WHERE user_id = :id'
    );
    $stmt->execute([
        ':name'  => $name,
        ':email' => $email,
        ':city'  => $city !== '' ? $city : null,
        ':bio'   => $bio !== '' ? $bio : null,
        ':now'   => now_sql(),
        ':id'    => $userId,
    ]);
}

/** Verifies the current password and stores a new hash. Returns error messages. */
function change_password(int $userId, string $current, string $new, string $confirm): array
{
    $stmt = db()->prepare('SELECT password_hash FROM users WHERE user_id = :id');
    $stmt->execute([':id' => $userId]);
    $hash = (string) $stmt->fetchColumn();

    $errors = [];
    if (!password_verify($current, $hash)) {
        $errors[] = 'Your current password is incorrect.';
    }
    if (mb_strlen($new) < PASSWORD_MIN_LENGTH) {
        $errors[] = 'New password must be at least ' . PASSWORD_MIN_LENGTH . ' characters.';
    }
    if ($new !== $confirm) {
        $errors[] = 'New password and confirmation do not match.';
    }
    if ($errors) {
        return $errors;
    }

    $stmt = db()->prepare('UPDATE users SET password_hash = :hash, updated_at = :now WHERE user_id = :id');
    $stmt->execute([':hash' => password_hash($new, PASSWORD_DEFAULT), ':now' => now_sql(), ':id' => $userId]);
    return [];
}

/**
 * Deletes the account after checking the password.
 * Foreign keys with ON DELETE CASCADE remove the user's skills, requests,
 * availability, sessions and reviews automatically.
 */
function delete_user(int $userId, string $password): bool
{
    $stmt = db()->prepare('SELECT password_hash FROM users WHERE user_id = :id');
    $stmt->execute([':id' => $userId]);
    if (!password_verify($password, (string) $stmt->fetchColumn())) {
        return false;
    }
    $stmt = db()->prepare('DELETE FROM users WHERE user_id = :id');
    $stmt->execute([':id' => $userId]);
    return $stmt->rowCount() === 1;
}
