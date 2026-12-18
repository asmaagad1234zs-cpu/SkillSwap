-- =====================================================================
-- Skill Swap - database constraint and relationship tests
-- Run on a database that has schema.sql + seed.sql loaded.
--
-- Format of each test header:
--   -- TEST <ID> | expect=<ok | error | value:X> | <description>
--   ok      -> every statement must succeed
--   error   -> at least one statement must be rejected by the database
--   value:X -> the last SELECT must return X (X must not contain spaces)
-- Each test is run inside a transaction and rolled back, so the data is unchanged.
-- IDs DB-01..DB-08 match docs/TEST_PLAN.md section 9.
-- =====================================================================

-- TEST DB-01 | expect=value:9 | All 9 foreign keys exist
SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE();

-- TEST DB-01b | expect=value:9 | ON DELETE rules: 7 CASCADE + 1 RESTRICT + 1 SET NULL (CASCADE count)
SELECT COUNT(*) + 2 FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND DELETE_RULE = 'CASCADE';

-- TEST DB-01c | expect=value:skills.category_id=RESTRICT | Category foreign key uses RESTRICT
SELECT CONCAT(TABLE_NAME, '.', 'category_id=', DELETE_RULE) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'fk_skills_category';

-- TEST DB-01d | expect=value:SET_NULL | Offered-skill foreign key uses SET NULL
SELECT REPLACE(DELETE_RULE, ' ', '_') FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'fk_requests_offered_skill';

-- TEST DB-02 | expect=value:7 | All 7 tables are InnoDB with utf8mb4_unicode_ci
SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND ENGINE = 'InnoDB' AND TABLE_COLLATION = 'utf8mb4_unicode_ci';

-- TEST DB-03 | expect=error | Skill with a non-existent user is rejected (foreign key)
INSERT INTO skills (user_id, category_id, title, level) VALUES (999, 1, 'Ghost skill', 'beginner');

-- TEST DB-03b | expect=error | Session for a non-existent request is rejected (foreign key)
INSERT INTO learning_sessions (request_id, scheduled_at, duration_minutes) VALUES (999, '2027-01-10 10:00:00', 60);

-- TEST DB-03c | expect=error | Request offering a non-existent skill is rejected (foreign key)
INSERT INTO swap_requests (skill_id, learner_id, offered_skill_id) VALUES (6, 2, 999);

-- TEST DB-04 | expect=error | Deleting a category that has skills is rejected (RESTRICT)
DELETE FROM categories WHERE category_id = 1;

-- TEST DB-04b | expect=ok | Deleting a category with no skills is allowed
INSERT INTO categories (name) VALUES ('Unused category');
DELETE FROM categories WHERE name = 'Unused category';

-- TEST DB-05 | expect=value:0 | Deleting user 1 removes their skills, slots, related requests, sessions and reviews (CASCADE)
DELETE FROM users WHERE user_id = 1;
SELECT (SELECT COUNT(*) FROM skills WHERE user_id = 1)
     + (SELECT COUNT(*) FROM availability WHERE user_id = 1)
     + (SELECT COUNT(*) FROM swap_requests WHERE request_id IN (1, 2, 3, 5))
     + (SELECT COUNT(*) FROM learning_sessions WHERE request_id IN (1, 5))
     + (SELECT COUNT(*) FROM reviews WHERE session_id = 1);

-- TEST DB-05b | expect=value:4 | Deleting user 1 leaves other users' unrelated data (Mona's 2 skills + Sara's 2 skills; Omar's inactive skill is separate)
DELETE FROM users WHERE user_id = 1;
SELECT COUNT(*) FROM skills WHERE user_id IN (2, 4);

-- TEST DB-06 | expect=value:NULL | Deleting an offered skill keeps the request and sets offered_skill_id to NULL
DELETE FROM skills WHERE skill_id = 4;
SELECT COALESCE(offered_skill_id, 'NULL') FROM swap_requests WHERE request_id = 1;

-- TEST DB-07 | expect=error | Rating 6 is rejected (CHECK)
INSERT INTO reviews (session_id, reviewer_id, rating) VALUES (2, 2, 6);

-- TEST DB-07b | expect=error | Rating 0 is rejected (CHECK)
INSERT INTO reviews (session_id, reviewer_id, rating) VALUES (2, 2, 0);

-- TEST DB-08 | expect=error | Duplicate email is rejected (UNIQUE)
INSERT INTO users (full_name, email, password_hash) VALUES ('Copy', 'mona@skillswap.test', 'x');

-- TEST DB-08b | expect=error | Same email in different letter case is rejected (case-insensitive UNIQUE)
INSERT INTO users (full_name, email, password_hash) VALUES ('Copy', 'MONA@SKILLSWAP.TEST', 'x');

-- TEST DB-09 | expect=error | Same user cannot list the same skill title twice (UNIQUE user_id, title)
INSERT INTO skills (user_id, category_id, title, level) VALUES (1, 1, 'PHP & MySQL basics', 'beginner');

-- TEST DB-09b | expect=ok | A different user may use the same skill title
INSERT INTO skills (user_id, category_id, title, level) VALUES (2, 1, 'PHP & MySQL basics', 'beginner');

-- TEST DB-10 | expect=error | Invalid skill level is rejected (ENUM + strict mode)
INSERT INTO skills (user_id, category_id, title, level) VALUES (2, 1, 'Bad level', 'expert');

-- TEST DB-10b | expect=error | Invalid request status is rejected (ENUM + strict mode)
UPDATE swap_requests SET status = 'done' WHERE request_id = 2;

-- TEST DB-11 | expect=error | Availability with end time before start time is rejected (CHECK)
INSERT INTO availability (user_id, day_of_week, start_time, end_time) VALUES (2, 3, '15:00:00', '14:00:00');

-- TEST DB-11b | expect=error | Availability day 7 is rejected (CHECK 0-6)
INSERT INTO availability (user_id, day_of_week, start_time, end_time) VALUES (2, 7, '10:00:00', '11:00:00');

-- TEST DB-11c | expect=error | Two slots with the same user, day and start time are rejected (UNIQUE)
INSERT INTO availability (user_id, day_of_week, start_time, end_time) VALUES (1, 0, '10:00:00', '11:00:00');

-- TEST DB-12 | expect=error | Session duration 10 minutes is rejected (CHECK 15-240)
INSERT INTO learning_sessions (request_id, scheduled_at, duration_minutes) VALUES (1, '2027-01-10 10:00:00', 10);

-- TEST DB-12b | expect=error | Session duration 300 minutes is rejected (CHECK 15-240)
INSERT INTO learning_sessions (request_id, scheduled_at, duration_minutes) VALUES (1, '2027-01-10 10:00:00', 300);

-- TEST DB-13 | expect=error | A participant cannot review the same session twice (UNIQUE session_id, reviewer_id)
INSERT INTO reviews (session_id, reviewer_id, rating) VALUES (1, 2, 3);

-- TEST DB-14 | expect=ok | A valid full chain can be inserted (request -> session -> review)
INSERT INTO swap_requests (skill_id, learner_id, status) VALUES (7, 2, 'accepted');
INSERT INTO learning_sessions (request_id, scheduled_at, duration_minutes, status) VALUES (LAST_INSERT_ID(), '2027-01-05 17:00:00', 60, 'completed');
INSERT INTO reviews (session_id, reviewer_id, rating, comment) VALUES (LAST_INSERT_ID(), 2, 5, 'Delicious!');

-- TEST DB-15 | expect=value:5.00 | Derived average rating received by Ahmed (user 1) - design decision D1 query
SELECT ROUND(AVG(r.rating), 2)
FROM reviews r
JOIN learning_sessions ls ON ls.session_id = r.session_id
JOIN swap_requests sr     ON sr.request_id = ls.request_id
JOIN skills s             ON s.skill_id   = sr.skill_id
WHERE r.reviewer_id <> 1 AND (s.user_id = 1 OR sr.learner_id = 1);

-- TEST DB-15b | expect=value:4.00 | Derived average rating received by Mona (user 2)
SELECT ROUND(AVG(r.rating), 2)
FROM reviews r
JOIN learning_sessions ls ON ls.session_id = r.session_id
JOIN swap_requests sr     ON sr.request_id = ls.request_id
JOIN skills s             ON s.skill_id   = sr.skill_id
WHERE r.reviewer_id <> 2 AND (s.user_id = 2 OR sr.learner_id = 2);

-- TEST DB-16 | expect=value:أسماء | Arabic text is stored and read back correctly (utf8mb4)
INSERT INTO users (full_name, email, password_hash) VALUES ('أسماء', 'arabic@skillswap.test', 'x');
SELECT full_name FROM users WHERE email = 'arabic@skillswap.test';
