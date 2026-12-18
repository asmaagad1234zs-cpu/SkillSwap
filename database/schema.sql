-- =====================================================================
-- Skill Swap - database schema
-- Engine: MariaDB 10.11 (XAMPP) / MySQL-compatible
-- Design reference: docs/DATABASE_DESIGN.md
--
-- Re-runnable: drops the tables (children first) and creates them again
-- (parents first). Run it inside the target database (skillswap_db).
-- WARNING: re-running deletes all data in these seven tables.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS learning_sessions;
DROP TABLE IF EXISTS availability;
DROP TABLE IF EXISTS swap_requests;
DROP TABLE IF EXISTS skills;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 1. users: one row per registered person (teacher and learner)
-- ---------------------------------------------------------------------
CREATE TABLE users (
    user_id        INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    full_name      VARCHAR(100)  NOT NULL,
    email          VARCHAR(150)  NOT NULL,
    password_hash  VARCHAR(255)  NOT NULL,
    bio            TEXT          NULL,
    city           VARCHAR(100)  NULL,
    created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME      NULL,
    PRIMARY KEY (user_id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. categories: fixed list of skill categories
-- ---------------------------------------------------------------------
CREATE TABLE categories (
    category_id  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name         VARCHAR(60)  NOT NULL,
    PRIMARY KEY (category_id),
    UNIQUE KEY uq_categories_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. skills: a skill that a user offers to teach
-- ---------------------------------------------------------------------
CREATE TABLE skills (
    skill_id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id      INT UNSIGNED NOT NULL,
    category_id  INT UNSIGNED NOT NULL,
    title        VARCHAR(100) NOT NULL,
    description  TEXT         NULL,
    level        ENUM('beginner','intermediate','advanced') NOT NULL,
    is_active    TINYINT(1)   NOT NULL DEFAULT 1,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (skill_id),
    UNIQUE KEY uq_skills_user_title (user_id, title),
    KEY idx_skills_category (category_id),
    KEY idx_skills_title (title),
    KEY idx_skills_active (is_active),
    CONSTRAINT fk_skills_user
        FOREIGN KEY (user_id) REFERENCES users (user_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_skills_category
        FOREIGN KEY (category_id) REFERENCES categories (category_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_skills_active CHECK (is_active IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. swap_requests: a learner asks to learn a skill
--    (the instructor is skills.user_id - not stored again here)
-- ---------------------------------------------------------------------
CREATE TABLE swap_requests (
    request_id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    skill_id          INT UNSIGNED NOT NULL,
    learner_id        INT UNSIGNED NOT NULL,
    offered_skill_id  INT UNSIGNED NULL,
    message           VARCHAR(500) NULL,
    status            ENUM('pending','accepted','rejected','cancelled') NOT NULL DEFAULT 'pending',
    created_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    responded_at      DATETIME     NULL,
    PRIMARY KEY (request_id),
    KEY idx_requests_skill_status (skill_id, status),
    KEY idx_requests_learner_status (learner_id, status),
    KEY idx_requests_offered (offered_skill_id),
    CONSTRAINT fk_requests_skill
        FOREIGN KEY (skill_id) REFERENCES skills (skill_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_requests_learner
        FOREIGN KEY (learner_id) REFERENCES users (user_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    -- Note: MariaDB does not allow a CHECK on a column that a foreign key
    -- action (SET NULL / CASCADE) can modify, so "offered skill must differ
    -- from the requested skill and belong to the learner" is enforced in PHP (rule R4).
    CONSTRAINT fk_requests_offered_skill
        FOREIGN KEY (offered_skill_id) REFERENCES skills (skill_id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. availability: weekly time slots when a user can teach
--    day_of_week: 0 = Sunday ... 6 = Saturday
-- ---------------------------------------------------------------------
CREATE TABLE availability (
    availability_id  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id          INT UNSIGNED NOT NULL,
    day_of_week      TINYINT UNSIGNED NOT NULL,
    start_time       TIME NOT NULL,
    end_time         TIME NOT NULL,
    PRIMARY KEY (availability_id),
    UNIQUE KEY uq_availability_slot (user_id, day_of_week, start_time),
    CONSTRAINT fk_availability_user
        FOREIGN KEY (user_id) REFERENCES users (user_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_availability_day   CHECK (day_of_week BETWEEN 0 AND 6),
    CONSTRAINT chk_availability_times CHECK (end_time > start_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. learning_sessions: a scheduled session for an accepted request
--    (participants come from the request - not stored again here)
-- ---------------------------------------------------------------------
CREATE TABLE learning_sessions (
    session_id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    request_id        INT UNSIGNED NOT NULL,
    scheduled_at      DATETIME     NOT NULL,
    duration_minutes  SMALLINT UNSIGNED NOT NULL,
    location          VARCHAR(255) NULL,
    status            ENUM('scheduled','completed','cancelled') NOT NULL DEFAULT 'scheduled',
    created_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (session_id),
    KEY idx_sessions_request (request_id),
    KEY idx_sessions_scheduled (scheduled_at),
    CONSTRAINT fk_sessions_request
        FOREIGN KEY (request_id) REFERENCES swap_requests (request_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_sessions_duration CHECK (duration_minutes BETWEEN 15 AND 240)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. reviews: rating left by a participant after a completed session
--    (the reviewee is the other participant - derived, not stored)
-- ---------------------------------------------------------------------
CREATE TABLE reviews (
    review_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    session_id   INT UNSIGNED NOT NULL,
    reviewer_id  INT UNSIGNED NOT NULL,
    rating       TINYINT UNSIGNED NOT NULL,
    comment      VARCHAR(1000) NULL,
    created_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (review_id),
    UNIQUE KEY uq_reviews_session_reviewer (session_id, reviewer_id),
    KEY idx_reviews_reviewer (reviewer_id),
    CONSTRAINT fk_reviews_session
        FOREIGN KEY (session_id) REFERENCES learning_sessions (session_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_reviews_reviewer
        FOREIGN KEY (reviewer_id) REFERENCES users (user_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
