# Part 4 Guide: Availability, Learning Sessions & Reviews

**Member:** Asmaa Abouelezayem Ahmed Gad
**Folder:** `modules/4-sessions-instructors/`
**Tables you own:** `availability`, `learning_sessions`, `reviews`
**Tables you read:** `swap_requests`, `skills`, `users`
**Shared code you use:** `require_login()`, `current_user_id()`, `require_post()`, `verify_csrf()`, `input_int()`, `post_str()`, `now_sql()`, `day_names()`, `format_datetime()`, `status_badge()`, `stars()`, `e()`

---

## 1. Your files

| File | What it does | CRUD |
|---|---|---|
| `sessions_functions.php` | SQL and rules for availability (R7) and sessions (R8) | n/a |
| `reviews_functions.php` | SQL and rules for reviews (R9), average rating | n/a |
| `availability.php` | Full CRUD of my weekly slots on one page (list + add/edit form + delete) | **C R U D** |
| `session_schedule.php` | Schedule a session for an accepted request (`?request_id=`) or reschedule (`?session_id=`); shows the instructor's availability | **C**, **U** |
| `sessions_my.php` | My sessions as instructor **and** learner, split into Upcoming and Past | **R** |
| `session_action.php` | POST: mark a session completed or cancelled | **U** |
| `review_form.php` | Write or edit my review of a completed session | **C**, **U** |
| `review_delete.php` | Delete my review (POST) | **D** |
| `reviews_section.php` | **Partial** included in Module 1's profile: average rating + received reviews | **R** |

## 2. Your tables

**`availability`**: `availability_id` PK; `user_id` FK → users (CASCADE); `day_of_week` TINYINT with **CHECK 0–6** (0 = Sunday); `start_time`, `end_time` TIME with **CHECK end_time > start_time**; **UNIQUE (`user_id`, `day_of_week`, `start_time`)**.

**`learning_sessions`**: `session_id` PK; `request_id` FK → swap_requests (CASCADE); `scheduled_at` DATETIME; `duration_minutes` with **CHECK 15–240**; `location` NULL; `status` ENUM('scheduled','completed','cancelled').
The two participants are **not stored**: learner = `swap_requests.learner_id`, instructor = `skills.user_id`. (Named `learning_sessions`, not `sessions`, so it is not confused with PHP sessions; design decision D2.)

**`reviews`**: `review_id` PK; `session_id` FK → learning_sessions (CASCADE); `reviewer_id` FK → users (CASCADE); `rating` with **CHECK 1–5**; `comment` NULL; **UNIQUE (`session_id`, `reviewer_id`)**, so each participant reviews a session once.
The person reviewed is **not stored** (design decision D1): it is "the other participant" of the session.

## 3. Business rules

| Rule | Where |
|---|---|
| R7: my slots must not overlap on the same day | `validate_slot()`: two slots overlap when `existing.start < new.end AND existing.end > new.start`. Touching slots (10–12 and 12–13) are allowed |
| R8: sessions only for **accepted** requests, only by a **participant**, only in the **future**, duration 15–240 | `session_schedule.php` checks `status === 'accepted'` and `is_participant()`; `validate_session_input()` checks the date and duration; the database CHECK is the safety net |
| R9: reviews only for **completed** sessions, only by a participant, once each | `review_form.php` checks status and `is_participant()`; UNIQUE key; if a review exists the form **updates** it instead of inserting |

## 4. Important functions

**`sessions_functions.php`**

| Function | How it works |
|---|---|
| `get_availability($userId)` | Slots ordered by day and start time |
| `get_owned_slot($slotId, $userId)` | Ownership check (`AND user_id = :uid`) |
| `normalize_time('18:30')` | Regex check for `HH:MM`, returns `'18:30:00'` or `null` |
| `validate_slot(...)` | Day 0–6, valid times, end > start, then the **overlap query** |
| `create_slot` / `update_slot` / `delete_slot` | Every statement contains `user_id = :uid` |
| `get_request_participants($requestId)` | Request + learner + instructor ids and names (JOIN skills, users twice: `l` learner, `i` instructor) |
| `get_session($sessionId)` | Same, starting from the session |
| `is_participant($row, $userId)` | True if the user is the learner or the instructor |
| `validate_session_input($when, $duration, $location)` | Parses `2026-12-28T18:00` with `DateTimeImmutable::createFromFormat`, refuses the past (PHP's clock, `Africa/Cairo`), checks duration and location length; returns `[errors, 'Y-m-d H:i:s']` |
| `create_session` / `update_session` | INSERT / UPDATE (update only while `status = 'scheduled'`) |
| `set_session_status($id, $status)` | Only `completed` or `cancelled`, only from `scheduled` |
| `get_user_sessions($userId)` | One query for both roles. `CASE WHEN s.user_id = me THEN 'instructor' ELSE 'learner'` gives my role and the other person's name; **LEFT JOIN reviews** finds whether I already reviewed |
| `count_upcoming_sessions($userId)` | For the dashboard |

**Why `:uid1 … :uid6`?** Our PDO connection uses real prepared statements (emulation off). In that mode the same named placeholder cannot appear twice, so each use gets its own name with the same value.

**`reviews_functions.php`**

| Function | How it works |
|---|---|
| `get_my_review($sessionId, $userId)` | Decides "write" vs "edit" |
| `validate_review($rating, $comment)` | 1–5, comment ≤ 1000 |
| `create_review` / `update_review` / `delete_review` | Update and delete contain `reviewer_id = :uid` |
| `get_reviews_received($userId)` | Reviews where I took part in the session but **did not write** the review (the D1 join, see below) |
| `get_rating_summary($userId)` | `ROUND(AVG(rating), 1)` and `COUNT(*)`, calculated every time, never stored |

### The D1 query: "reviews a user received"

```sql
SELECT ROUND(AVG(rv.rating), 1) AS average, COUNT(*) AS total
FROM reviews rv
JOIN learning_sessions ls ON ls.session_id = rv.session_id
JOIN swap_requests r      ON r.request_id  = ls.request_id
JOIN skills s             ON s.skill_id    = r.skill_id
WHERE rv.reviewer_id <> :uid1                       -- not written by me
  AND (s.user_id = :uid2 OR r.learner_id = :uid3);  -- but I was instructor or learner
```

Database test DB-15 checks this query: Ahmed = 5.00, Mona = 4.00 in the seed data.

## 5. Other SQL in your module

```sql
SELECT COUNT(*) FROM availability WHERE user_id = :uid AND day_of_week = :day AND availability_id <> :except
  AND start_time < :new_end AND end_time > :new_start;                      -- overlap check
INSERT INTO availability (user_id, day_of_week, start_time, end_time) VALUES (:uid, :day, :start, :end);
UPDATE availability SET day_of_week = :day, start_time = :start, end_time = :end WHERE availability_id = :id AND user_id = :uid;
DELETE FROM availability WHERE availability_id = :id AND user_id = :uid;
INSERT INTO learning_sessions (request_id, scheduled_at, duration_minutes, location) VALUES (:rid, :at, :dur, :loc);
UPDATE learning_sessions SET scheduled_at = :at, duration_minutes = :dur, location = :loc WHERE session_id = :sid AND status = 'scheduled';
UPDATE learning_sessions SET status = :status WHERE session_id = :sid AND status = 'scheduled';
INSERT INTO reviews (session_id, reviewer_id, rating, comment) VALUES (:sid, :uid, :rating, :comment);
UPDATE reviews SET rating = :rating, comment = :comment WHERE review_id = :rid AND reviewer_id = :uid;
DELETE FROM reviews WHERE review_id = :rid AND reviewer_id = :uid;
```

## 6. شرح بالمصري

**الموديول بتاعك هو "إمتى هنتعلم، وكان عامل إزاي".** عندك 3 جداول.

- **المواعيد المتاحة (availability):** كل مدرّس يحط مواعيده في الأسبوع، زي "الأحد من 10 لـ 12". الداتابيز نفسها بترفض يوم رقم 7 أو ميعاد نهايته قبل بدايته (CHECK constraints). وفي PHP بنمنع إن ميعادين يتداخلوا في نفس اليوم بالمعادلة دي: القديم بيبدأ قبل ما الجديد يخلص، **و** القديم بيخلص بعد ما الجديد يبدأ. لو الاتنين صح يبقى فيه تداخل. أما 10–12 و12–1 فمسموحين لأنهم بيلمسوا بعض بس.
- **الجلسات:** بتتعمل بس لطلب **مقبول** (من موديول 3)، وبس واحد من الطرفين اللي يعملها، وبس في المستقبل. جرّبنا تاريخ قديم واترفض، وجرّبنا حد غريب يحجز لطلب مش بتاعه واترفض. وممكن تعمل reschedule أو cancel أو "mark completed".
- **ليه الجدول اسمه `learning_sessions`؟** عشان ما يتلخبطش مع `$_SESSION` بتاعة الـ PHP اللي بنستخدمها في الـ login.
- **مين الطرفين؟** مش متخزنين في جدول الجلسات. بنجيبهم من الطلب: الطالب هو `learner_id`، والمدرّس هو صاحب المهارة. وده نفس مبدأ الـ normalization.
- **صفحة جلساتي:** query واحدة بتجيب الجلسات اللي انت فيها مدرّس **أو** طالب، و`CASE` بتقول دورك إيه واسم الطرف التاني، و`LEFT JOIN` على الريفيوهات بيقول انت كتبت تقييم ولا لأ.
- **التقييمات:** بعد ما الجلسة تخلص (completed) كل طرف يقدر يقيّم التاني من 1 لـ 5. والداتابيز بتمنع تقييمين من نفس الشخص لنفس الجلسة (UNIQUE)، وبتمنع 0 أو 6 (CHECK). ولو فتحت الفورم تاني بيعدّل التقييم القديم بدل ما يعمل واحد جديد.
- **المتوسط:** مش متخزّن في أي حتة. بيتحسب كل مرة بـ `AVG()` بالـ query الطويلة اللي فوق (4 جداول). ودي أهم query لازم تكون فاهمها: "هاتلي كل التقييمات في الجلسات اللي أنا كنت فيها، بشرط إن أنا مش اللي كاتبها".
- **ليه `:uid1` و`:uid2` ...؟** لأن الـ PDO عندنا شغّال بـ prepared statements حقيقية، وفي الوضع ده ما ينفعش تكرر نفس الاسم مرتين في نفس الجملة.

## 7. English presentation script (about 2 minutes)

> "I implemented Module 4: availability, learning sessions and reviews, with three tables.
> Instructors manage weekly availability slots with full CRUD on one page. The database rejects an invalid day or an end time before the start time with CHECK constraints, and in PHP I reject overlapping slots using the condition: existing start before new end, and existing end after new start.
> A session can only be scheduled for an accepted request, only by one of its two participants, and only in the future. The participants are not stored in the session table; they come from the request and the skill, which keeps the design normalized. I named the table `learning_sessions` to avoid confusion with PHP sessions. Users can reschedule, cancel, or mark a session completed.
> After a completed session, each participant can review the other once; a UNIQUE key on session and reviewer, and a CHECK from 1 to 5, protect this in the database.
> The average rating is never stored. It is calculated with AVG over a four-table join: reviews of sessions the user took part in, but not written by that user. My reviews partial shows it on the profile page of Module 1, and the dashboard of Module 5 shows the upcoming sessions count."

## 8. Questions the professor may ask

| Question | Answer |
|---|---|
| How do you detect overlapping slots? | `start_time < :new_end AND end_time > :new_start` for the same user and day (excluding the slot being edited). |
| Why can't a session be scheduled for a pending request? | `session_schedule.php` requires `status === 'accepted'`; otherwise it redirects with an error. |
| How do you know who the participants are? | JOIN `swap_requests` (learner) and `skills` (instructor = owner). `is_participant()` compares with the session user. |
| Why don't you store the reviewee? | Design decision D1: it is derivable (the other participant), so storing it would break 3NF. |
| How is the average rating calculated? | `AVG(rating)` over reviews of sessions where the user was learner or instructor and `reviewer_id <> user`. |
| What stops two reviews from the same user? | UNIQUE (`session_id`, `reviewer_id`) in the database, and the form updates an existing review. |
| What if someone posts rating = 6? | PHP `validate_review()` refuses it, and the CHECK constraint would also reject it (test DB-07). |
| How do you check "not in the past"? | PHP compares the parsed date with `new DateTimeImmutable('now')` in `Africa/Cairo`; the DB connection uses the same offset. |
| Why `CASE` in `get_user_sessions()`? | One query returns my role and the other person's name whether I am instructor or learner. |
| Why `LEFT JOIN reviews` there? | To know if I already reviewed (NULL = not yet) without hiding sessions that have no review. |
| What happens to sessions if a request is deleted? | ON DELETE CASCADE removes the sessions and then their reviews. |
| Why `:uid1 … :uid6`? | With real prepared statements PDO cannot reuse one named placeholder in the same statement. |

## 9. Demonstration

1. Log in as `ahmed@skillswap.test` / `Demo@12345` (demo-only password, local testing) → **Availability** → add "Monday 09:00–10:00". Try "Sunday 11:00–13:00" → "overlaps another slot". Try end before start → error. Edit and delete a slot.
2. **Sessions** → Upcoming: PHP with Mona (instructor) and Calculus with Sara (learner) → note the **My role** column.
3. **Requests → Received** → on Mona's accepted PHP request click **Schedule session** → right side shows Ahmed's availability → pick a past date → "must be in the future" → pick a future date, 90 min → saved.
4. **Mark completed** on that session → **Write a review** → 5 stars → saved.
5. Log in as Mona → **Sessions** → write her review of the same session.
6. Open Ahmed's profile → the reviews section and average rating update.
7. phpMyAdmin: `reviews` → Structure → show the UNIQUE key and the `chk_reviews_rating` CHECK.
