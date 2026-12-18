# Skill Swap: Database Design (planning draft)

> **Status:** design complete, waiting for the team's approval (see §10).
> This file describes *what* the database should contain. It contains no SQL.
> The team writes `database/schema.sql` itself, based on the version of this design it agrees on.

- **Engine:** MariaDB 10.11 (XAMPP), storage engine **InnoDB** (needed for foreign keys)
- **Database name:** `skillswap_db`
- **Character set / collation:** `utf8mb4` / `utf8mb4_unicode_ci` (supports Arabic and emoji)

---

## 1. Tables at a glance

| # | Table | What one row means | Owner module |
|---|---|---|---|
| 1 | `users` | One registered person (can teach and learn) | Module 1 |
| 2 | `categories` | One skill category (e.g. Programming, Languages) | Module 2 |
| 3 | `skills` | One skill that a user offers to teach | Module 2 |
| 4 | `swap_requests` | One request by a learner to learn a specific skill | Module 3 |
| 5 | `availability` | One weekly time slot when a user can teach | Module 4 |
| 6 | `learning_sessions` | One scheduled learning session for an accepted request | Module 4 |
| 7 | `reviews` | One rating and comment left after a session | Module 4 |

Seven tables; the assignment's minimum is four related tables.
Module 5 owns the overall schema file, the foreign keys between modules, and the seed data.

---

## 2. Relationships

```mermaid
erDiagram
    users ||--o{ skills : "teaches"
    categories ||--o{ skills : "groups"
    users ||--o{ swap_requests : "sends (as learner)"
    skills ||--o{ swap_requests : "is requested in"
    skills |o--o{ swap_requests : "is offered in return"
    users ||--o{ availability : "has"
    swap_requests ||--o{ learning_sessions : "is scheduled as"
    learning_sessions ||--o{ reviews : "receives"
    users ||--o{ reviews : "writes"
```

| Relationship | Type | Foreign key |
|---|---|---|
| A user teaches many skills | 1 : N | `skills.user_id` → `users.user_id` |
| A category contains many skills | 1 : N | `skills.category_id` → `categories.category_id` |
| A user sends many requests (as learner) | 1 : N | `swap_requests.learner_id` → `users.user_id` |
| A skill receives many requests | 1 : N | `swap_requests.skill_id` → `skills.skill_id` |
| A request may offer one of the learner's skills in return | N : 0..1 | `swap_requests.offered_skill_id` → `skills.skill_id` (nullable) |
| A user has many availability slots | 1 : N | `availability.user_id` → `users.user_id` |
| An accepted request has many sessions | 1 : N | `learning_sessions.request_id` → `swap_requests.request_id` |
| A session receives up to two reviews (one per participant) | 1 : N | `reviews.session_id` → `learning_sessions.session_id` |
| A user writes many reviews | 1 : N | `reviews.reviewer_id` → `users.user_id` |

**Users and skills are many-to-many through `swap_requests`:** a user can request many skills, and a skill can be requested by many users.

---

## 3. Table details

Legend: **PK** primary key · **FK** foreign key · **UQ** unique · **NN** not null

### 3.1 `users` (Module 1)

| Column | Suggested type | Rules |
|---|---|---|
| `user_id` | INT UNSIGNED, auto increment | **PK** |
| `full_name` | VARCHAR(100) | NN |
| `email` | VARCHAR(150) | NN, **UQ** (one account per email) |
| `password_hash` | VARCHAR(255) | NN; stores the output of PHP `password_hash()`, **never** the plain password |
| `bio` | TEXT | nullable |
| `city` | VARCHAR(100) | nullable |
| `created_at` | DATETIME | NN, default current time |
| `updated_at` | DATETIME | nullable; set when the profile is edited |

### 3.2 `categories` (Module 2)

| Column | Suggested type | Rules |
|---|---|---|
| `category_id` | INT UNSIGNED, auto increment | **PK** |
| `name` | VARCHAR(60) | NN, **UQ** |

Filled with a fixed list from the seed data (for example Programming, Design, Languages, Music, Math).

### 3.3 `skills` (Module 2)

| Column | Suggested type | Rules |
|---|---|---|
| `skill_id` | INT UNSIGNED, auto increment | **PK** |
| `user_id` | INT UNSIGNED | NN, **FK** → `users` (the instructor who offers it) |
| `category_id` | INT UNSIGNED | NN, **FK** → `categories` |
| `title` | VARCHAR(100) | NN |
| `description` | TEXT | nullable |
| `level` | ENUM('beginner','intermediate','advanced') | NN |
| `is_active` | TINYINT(1) | NN, default 1; 0 hides the skill from search without deleting history |
| `created_at` | DATETIME | NN, default current time |

- **UQ** (`user_id`, `title`): the same user cannot list the same skill twice.
- Index on `category_id` and `title` for browsing and search.

### 3.4 `swap_requests` (Module 3)

| Column | Suggested type | Rules |
|---|---|---|
| `request_id` | INT UNSIGNED, auto increment | **PK** |
| `skill_id` | INT UNSIGNED | NN, **FK** → `skills` (the skill the learner wants) |
| `learner_id` | INT UNSIGNED | NN, **FK** → `users` (who sends the request) |
| `offered_skill_id` | INT UNSIGNED | nullable, **FK** → `skills` (a skill the learner offers in return) |
| `message` | VARCHAR(500) | nullable |
| `status` | ENUM('pending','accepted','rejected','cancelled') | NN, default 'pending' |
| `created_at` | DATETIME | NN, default current time |
| `responded_at` | DATETIME | nullable; set when accepted or rejected |

- The **instructor is not stored here.** It is found by joining `skill_id` → `skills.user_id`. Storing it again would duplicate data (see section 5).
- **Rules the PHP code must enforce**, because a CHECK constraint cannot look into another table:
  - A learner cannot request their own skill.
  - `offered_skill_id`, if given, must belong to the learner.
  - Only the skill's owner may accept or reject; only the learner may cancel; only `pending` requests can change status.
  - Do not allow a second `pending` request from the same learner for the same skill.

### 3.5 `availability` (Module 4)

| Column | Suggested type | Rules |
|---|---|---|
| `availability_id` | INT UNSIGNED, auto increment | **PK** |
| `user_id` | INT UNSIGNED | NN, **FK** → `users` |
| `day_of_week` | TINYINT | NN, CHECK between 0 and 6 (0 = Sunday) |
| `start_time` | TIME | NN |
| `end_time` | TIME | NN, CHECK `end_time` > `start_time` |

### 3.6 `learning_sessions` (Module 4)

| Column | Suggested type | Rules |
|---|---|---|
| `session_id` | INT UNSIGNED, auto increment | **PK** |
| `request_id` | INT UNSIGNED | NN, **FK** → `swap_requests` |
| `scheduled_at` | DATETIME | NN |
| `duration_minutes` | SMALLINT | NN, CHECK between 15 and 240 |
| `location` | VARCHAR(255) | nullable (room, address or meeting link) |
| `status` | ENUM('scheduled','completed','cancelled') | NN, default 'scheduled' |
| `created_at` | DATETIME | NN, default current time |

- **PHP rules:** a session can only be created for a request whose status is `accepted`, and only by one of its two participants. It must not be scheduled in the past.
- The two participants are found through the request: `swap_requests.learner_id` and `skills.user_id`.

### 3.7 `reviews` (Module 4)

| Column | Suggested type | Rules |
|---|---|---|
| `review_id` | INT UNSIGNED, auto increment | **PK** |
| `session_id` | INT UNSIGNED | NN, **FK** → `learning_sessions` |
| `reviewer_id` | INT UNSIGNED | NN, **FK** → `users` |
| `rating` | TINYINT | NN, CHECK between 1 and 5 |
| `comment` | VARCHAR(1000) | nullable |
| `created_at` | DATETIME | NN, default current time |

- **UQ** (`session_id`, `reviewer_id`): each participant reviews a session at most once.
- **PHP rules:** only a participant of the session may review it, and only after the session is `completed`.
- The person being reviewed is "the other participant" of the session, found through the joins above.
  *Team decision point:* adding a `reviewee_id` column would make "average rating of a user" queries simpler, at the cost of storing derivable data. Discuss and decide, and be ready to justify the choice at the discussion.

---

## 4. What happens on delete (referential actions)

| Foreign key | Suggested ON DELETE | Reason |
|---|---|---|
| `skills.user_id` | CASCADE | Deleting an account removes the skills it offered |
| `skills.category_id` | RESTRICT | A category in use cannot be deleted |
| `swap_requests.skill_id` | CASCADE | Requests for a deleted skill no longer make sense |
| `swap_requests.learner_id` | CASCADE | Deleting an account removes its requests |
| `swap_requests.offered_skill_id` | SET NULL | The request survives; the offer is just removed |
| `availability.user_id` | CASCADE | Slots belong to the user |
| `learning_sessions.request_id` | CASCADE | Sessions belong to the request |
| `reviews.session_id` | CASCADE | Reviews belong to the session |
| `reviews.reviewer_id` | CASCADE | Deleting an account removes the reviews it wrote |

Since `is_active` exists, the app should normally **deactivate** a skill rather than delete it, so that past requests and reviews are kept.

---

## 5. Normalization notes (be ready to explain these)

- **1NF:** every column holds one value. A user's skills are rows in `skills`, not a comma-separated list in `users`.
- **2NF:** every table has a single-column primary key, so no column can depend on only part of the key.
- **3NF:** no column depends on another non-key column:
  - The category *name* lives only in `categories`; `skills` stores just `category_id`.
  - The instructor of a request is not copied into `swap_requests`; it comes from `skills.user_id`.
  - Session participants are not copied into `learning_sessions`; they come from the request.
- **Derived values are calculated, not stored:** for example, a user's average rating is computed with `AVG(rating)` in a query.

---

## 6. CRUD coverage per table

| Table | Create | Read | Update | Delete |
|---|---|---|---|---|
| `users` | Register | Profile page, instructor info | Edit profile, change password | Delete own account |
| `categories` | Seed data | Browse/filter | (optional) | (optional) |
| `skills` | Add skill | My skills, browse, search, details | Edit skill, activate/deactivate | Delete own skill |
| `swap_requests` | Send request | Sent and received lists | Accept / reject / cancel | (cancel acts as soft delete) |
| `availability` | Add slot | My slots, instructor's slots | Edit slot | Delete slot |
| `learning_sessions` | Schedule | My sessions | Reschedule, mark completed/cancelled | (cancel) |
| `reviews` | Write review | Reviews on a profile | Edit own review | Delete own review |

---

## 7. Security rules for all database code

1. **Every** query that uses user input goes through a **prepared statement** with bound parameters. Never build SQL by joining strings with input.
2. Passwords: `password_hash()` when registering, `password_verify()` when logging in.
3. Every page that changes data checks that a user is logged in (session) **and** that the logged-in user owns the row being changed.
4. Output from the database is escaped with `htmlspecialchars()` before it is printed into HTML.
5. Real connection settings live in `config/config.php`, which is in `.gitignore` and is never pushed.

---

## 8. Keys, unique constraints and indexes (complete list)

| Table | Primary key | Unique | Other indexes (for searching and joins) |
|---|---|---|---|
| `users` | `user_id` | `email` | n/a |
| `categories` | `category_id` | `name` | n/a |
| `skills` | `skill_id` | (`user_id`, `title`) | `category_id`, `title`, `is_active` |
| `swap_requests` | `request_id` | n/a (see note) | (`skill_id`, `status`), (`learner_id`, `status`), `offered_skill_id` |
| `availability` | `availability_id` | (`user_id`, `day_of_week`, `start_time`) | n/a |
| `learning_sessions` | `session_id` | n/a | `request_id`, `scheduled_at` |
| `reviews` | `review_id` | (`session_id`, `reviewer_id`) | `reviewer_id` |

InnoDB creates an index on every foreign-key column automatically if one does not exist already.

**Note on `swap_requests`:** "only one *pending* request per learner per skill" cannot be a plain UNIQUE constraint, because a learner may legitimately have older `rejected` or `cancelled` requests for the same skill. The PHP code checks it before inserting.

**All business rules that PHP must enforce (because SQL constraints cannot express them):**

| # | Rule | Module |
|---|---|---|
| R1 | A user cannot change their email to one that another account already uses | 1 |
| R2 | Only the owner of a skill can edit, deactivate or delete it | 2 |
| R3 | A learner cannot request their own skill, or request an inactive skill | 3 |
| R4 | `offered_skill_id` must belong to the learner | 3 |
| R5 | Only one `pending` request per learner per skill | 3 |
| R6 | Only the skill owner accepts/rejects; only the learner cancels; only `pending` requests change | 3 |
| R7 | Availability slots of the same user must not overlap on the same day | 4 |
| R8 | Sessions only for `accepted` requests, only by a participant, not in the past | 4 |
| R9 | Reviews only for `completed` sessions, only by a participant | 4 |

---

## 9. MariaDB implementation notes (checked on this computer's XAMPP)

These were read from `C:\xampp\mysql\bin\my.ini` and `C:\xampp\php\php.ini` on 18 Dec 2026.

| Setting | Current value | What it means for `schema.sql` |
|---|---|---|
| MariaDB version | 10.11.20 | CHECK constraints are **enforced** (MariaDB has enforced them since 10.2) |
| Default storage engine | not set, so MariaDB's default **InnoDB** | Still write `ENGINE=InnoDB` on every table so the schema works the same on teammates' machines |
| `sql_mode` | `NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION` (**not strict**) | Without `STRICT_TRANS_TABLES`, a too-long string is silently cut and an invalid ENUM value becomes an empty string with only a warning. Validate in PHP, and see §10 decision D3 |
| Server charset / collation | `utf8mb4` / `utf8mb4_uca1400_ai_ci` | `skillswap_db` was created with `utf8mb4_unicode_ci`; declare the same on every table so teammates with older MariaDB versions can import it |
| PHP `date.timezone` | `Europe/Berlin` | Egypt is `Africa/Cairo`. If PHP and MariaDB disagree, "not in the past" checks and displayed session times will be wrong. See §10 decision D4 |

---

## 10. Design decisions

Status of each: **Recommended**, waiting for the team to confirm. The rest of this document already follows the recommended choice.

### D1: Store `reviewee_id` in `reviews`?

- **(a) No, derive it** (the person reviewed is the other participant of the session). Fully normalized. The "average rating of a user" query has to join `reviews` → `learning_sessions` → `swap_requests` → `skills` and pick the participant who is not the reviewer.
- **(b) Yes, store it.** Simple rating query, but it duplicates data that can be derived, which breaks 3NF; the team must defend it as deliberate redundancy.
- **Recommended: (a).** The database design is marked on normalization, and the longer query lives in one place (Module 4's reviews partial). Module 4's owner must be able to explain that join.

### D2: Name of the learning-session table

- **Keep `sessions`:** works, but during the discussion "sessions" will be confused with PHP sessions (`$_SESSION`, login).
- **Rename to `learning_sessions`:** unambiguous.
- **Recommended and applied:** `learning_sessions`. The column `session_id` and the folder name stay as they are.

### D3: Strict SQL mode

- **Problem:** XAMPP's `sql_mode` is not strict, so invalid data is silently truncated or blanked instead of rejected. A bug can store a broken row without any error.
- **(a) Set strict mode for each connection**, once, in the shared connection file (Module 5). Same behaviour on all five laptops; no system change.
- **(b) Edit `my.ini`** on every PC: easy to forget on one machine, then the app behaves differently in the demo.
- **Recommended: (a),** with `STRICT_ALL_TABLES` added to the existing modes. PHP validation is still required; strict mode is the safety net.

### D4: Time zone

- **Problem:** PHP is set to `Europe/Berlin`. Egypt is `Africa/Cairo`. Session times would display wrong and "not in the past" checks would be off.
- **(a) Set `Africa/Cairo` at runtime** in the shared config file (Module 5): no `php.ini` change on any PC.
- **(b) Edit `php.ini`** on every PC: same risk as D3(b).
- **Recommended: (a),** plus one rule: **business-time checks are done in PHP** (PHP computes "now" and passes it as a bound parameter), not with SQL `NOW()`. XAMPP's MariaDB on Windows has no named-time-zone tables, so PHP is the reliable single time source. `created_at` defaults may still use the database clock.
- **One-time check for Module 5:** print PHP's current time and `SELECT NOW()` side by side; they must show the same hour.

### D5: mysqli or PDO

- Both support prepared statements and both are enabled in XAMPP (`docs/ENVIRONMENT.md` E5).
- **PDO:** named placeholders (`:email`) are easier to read and explain; one way to fetch results; exceptions on error. Set "real" prepared statements (no emulation) and exception error mode in the shared connection.
- **mysqli:** fine if the team already learned it in class; uses `?` placeholders and `bind_param` type strings.
- **Recommended: PDO,** **unless** most of the team already knows mysqli. What matters is that **all five modules use the same one**, through the single shared connection.

### Summary

| # | Recommended choice | Applied in this document |
|---|---|---|
| D1 | No `reviewee_id`; derive the reviewee | Yes (§3.7) |
| D2 | Table named `learning_sessions` | Yes (all sections) |
| D3 | Strict mode set per connection in the shared file | Connection architecture (`IMPLEMENTATION_PLAN.md`) |
| D4 | `Africa/Cairo` at runtime; business time comparisons in PHP | Connection architecture (`IMPLEMENTATION_PLAN.md`) |
| D5 | PDO (unless the team knows mysqli better) | Connection architecture (`IMPLEMENTATION_PLAN.md`) |
