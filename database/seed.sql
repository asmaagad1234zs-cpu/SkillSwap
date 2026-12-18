-- =====================================================================
-- Skill Swap - demo / test data
-- Run AFTER schema.sql, on empty tables.
--
-- Demo accounts (LOCAL TESTING ONLY) - all use the password: Demo@12345
--   1 Ahmed Hassan  ahmed@skillswap.test  (instructor "A")
--   2 Mona Ali      mona@skillswap.test   (learner "B")
--   3 Omar Khaled   omar@skillswap.test   (outsider "C", for "not allowed" tests)
--   4 Sara Youssef  sara@skillswap.test
-- The value stored is the bcrypt hash produced by PHP password_hash(),
-- never the plain password.
-- =====================================================================

SET NAMES utf8mb4;

INSERT INTO users (user_id, full_name, email, password_hash, bio, city, created_at) VALUES
(1, 'Ahmed Hassan', 'ahmed@skillswap.test', '$2y$10$BTJpaoPCKId8.r1fGt1lRe1RWt1v0NGQItgQJ6JIHnBtfJJhHjpsa',
    'Web developer who enjoys teaching PHP and JavaScript. I also play the guitar.', 'Mansoura', '2026-12-01 10:00:00'),
(2, 'Mona Ali', 'mona@skillswap.test', '$2y$10$BTJpaoPCKId8.r1fGt1lRe1RWt1v0NGQItgQJ6JIHnBtfJJhHjpsa',
    'English teacher learning to code. Happy to help with conversation practice.', 'Mansoura', '2026-12-02 11:30:00'),
(3, 'Omar Khaled', 'omar@skillswap.test', '$2y$10$BTJpaoPCKId8.r1fGt1lRe1RWt1v0NGQItgQJ6JIHnBtfJJhHjpsa',
    'Design student.', 'Talkha', '2026-12-03 09:15:00'),
(4, 'Sara Youssef', 'sara@skillswap.test', '$2y$10$BTJpaoPCKId8.r1fGt1lRe1RWt1v0NGQItgQJ6JIHnBtfJJhHjpsa',
    'Math tutor and home cook.', 'Cairo', '2026-12-04 14:45:00');

INSERT INTO categories (category_id, name) VALUES
(1, 'Programming'),
(2, 'Design'),
(3, 'Languages'),
(4, 'Music'),
(5, 'Mathematics'),
(6, 'Cooking');

INSERT INTO skills (skill_id, user_id, category_id, title, description, level, is_active, created_at) VALUES
(1, 1, 1, 'PHP & MySQL basics', 'Build dynamic pages with PHP and store data in MySQL using prepared statements.', 'intermediate', 1, '2026-12-05 10:00:00'),
(2, 1, 1, 'JavaScript for beginners', 'Variables, functions, DOM and events in plain JavaScript.', 'beginner', 1, '2026-12-05 10:05:00'),
(3, 1, 4, 'Guitar basics', 'Chords, strumming and your first three songs.', 'beginner', 1, '2026-12-05 10:10:00'),
(4, 2, 3, 'English conversation', 'Speaking practice for everyday situations and interviews.', 'intermediate', 1, '2026-12-06 12:00:00'),
(5, 2, 2, 'Graphic design with Canva', 'Posters, social media posts and presentations.', 'beginner', 1, '2026-12-06 12:10:00'),
(6, 4, 5, 'Calculus I', 'Limits, derivatives and integrals with solved exercises.', 'advanced', 1, '2026-12-07 15:00:00'),
(7, 4, 6, 'Egyptian home cooking', 'Koshari, molokhia and mahshi step by step.', 'beginner', 1, '2026-12-07 15:10:00'),
(8, 3, 2, 'Photoshop editing', 'Photo retouching and layers.', 'intermediate', 0, '2026-12-08 09:30:00');

-- One request in every status
INSERT INTO swap_requests (request_id, skill_id, learner_id, offered_skill_id, message, status, created_at, responded_at) VALUES
(1, 1, 2, 4, 'Hi Ahmed, I would love to learn PHP. I can help you with English in return.', 'accepted', '2026-12-08 18:00:00', '2026-12-09 09:00:00'),
(2, 3, 2, NULL, 'Could you teach me guitar on weekends?', 'pending', '2026-12-15 20:00:00', NULL),
(3, 2, 4, NULL, 'I need JavaScript for a project.', 'rejected', '2026-12-10 13:00:00', '2026-12-11 08:30:00'),
(4, 4, 3, NULL, 'English practice please.', 'cancelled', '2026-12-12 16:00:00', NULL),
(5, 6, 1, 3, 'I want to refresh calculus; I can teach you guitar.', 'accepted', '2026-12-13 10:00:00', '2026-12-13 19:00:00');

-- day_of_week: 0 = Sunday ... 6 = Saturday
INSERT INTO availability (availability_id, user_id, day_of_week, start_time, end_time) VALUES
(1, 1, 0, '10:00:00', '12:00:00'),
(2, 1, 2, '18:00:00', '20:00:00'),
(3, 2, 1, '17:00:00', '19:00:00'),
(4, 4, 6, '12:00:00', '14:00:00');

INSERT INTO learning_sessions (session_id, request_id, scheduled_at, duration_minutes, location, status, created_at) VALUES
(1, 1, '2026-12-10 18:00:00', 60, 'Online - Google Meet', 'completed', '2026-12-09 09:30:00'),
(2, 1, '2026-12-27 18:00:00', 90, 'Faculty library', 'scheduled', '2026-12-12 10:00:00'),
(3, 5, '2026-12-26 12:00:00', 60, 'Online - Zoom', 'scheduled', '2026-12-14 11:00:00');

-- Both participants of the completed session reviewed each other
INSERT INTO reviews (review_id, session_id, reviewer_id, rating, comment, created_at) VALUES
(1, 1, 2, 5, 'Very clear explanation of prepared statements. Thank you!', '2026-12-10 20:00:00'),
(2, 1, 1, 4, 'Great student, asked good questions.', '2026-12-10 20:30:00');
