# Skill Swap: Team Task Lists (planning draft)

> **Update:** the application is now implemented. The **actual** file names, functions and queries of each module are in
> `docs/guides/PART_1_GUIDE.md` … `PART_5_GUIDE.md`; the suggested file names below were the original plan.

Fill in names, then tick tasks as they are finished **and tested**.
File names below are suggestions; rename them if the team prefers, but keep each module's files inside its own folder.

| Module | Member | Folder |
|---|---|---|
| 1. Authentication & User Profiles | Samaa Hassn Gaber Hassn Mohamed Seyaam | `modules/1-auth-profiles/` |
| 2. Skills Management | Mariam Mohamed Mohamed Abdelhamied Jaafer | `modules/2-skills/` |
| 3. Skill Exchange Requests | Maram Salem Abdelaziz Elsaied Salm Amera | `modules/3-exchange-requests/` |
| 4. Availability, Sessions & Reviews | Asmaa Abouelezayem Ahmed Gad | `modules/4-sessions-instructors/` |
| 5. Shared Frontend, Database & Integration | Menna Amr Mohamed Mohamed Aboarab | `includes/`, `assets/`, `database/`, `config/` |

---

## Order of work

Detailed phases, dependencies and the shared connection design: [`IMPLEMENTATION_PLAN.md`](IMPLEMENTATION_PLAN.md).

Module 5's step 1 unblocks everyone, so it goes first. Modules 1–4 can then work in parallel; Module 3 needs a few skills to exist and Module 4 needs an accepted request, so use the seed data to test before the other modules are finished.

| Step | Who | Output |
|---|---|---|
| 1 | Everyone | Agree the "Shared agreements" table in `MODULES.md` and approve `DATABASE_DESIGN.md` |
| 2 | Module 5 | `schema.sql` + `seed.sql` imported; `db.php`, `auth.php`, header/footer, base CSS ready |
| 3 | Module 1 | Register, login, logout working (others need a logged-in user) |
| 4 | Modules 2, 3, 4 | Their pages, in parallel |
| 5 | Module 5 + everyone | Dashboard, cross-links, full end-to-end test, fixes |
| 6 | Everyone | Each member rehearses explaining their own files |

---

## Module 1: Authentication & User Profiles

**Pages (suggested):** `register.php`, `login.php`, `logout.php`, `profile.php`, `profile_edit.php`, `change_password.php`, `delete_account.php`

- [ ] Registration form (name, email, password, confirm password) with HTML5 validation attributes
- [ ] Client-side validation using Module 5's JS helpers (email format, password length, passwords match)
- [ ] Server-side validation of the same rules in PHP (never trust the browser alone)
- [ ] Check for an existing email before inserting (prepared SELECT)
- [ ] Hash the password with `password_hash()`; insert with a prepared INSERT
- [ ] Login: prepared SELECT by email, `password_verify()`, `session_regenerate_id()`, set agreed session keys
- [ ] Clear error message on wrong email/password (without saying which one was wrong)
- [ ] Logout destroys the session and redirects to the home page
- [ ] Profile page: shows name, city, bio, then `include`s Module 2's skills partial and Module 4's reviews partial (you own the page, they own the partials)
- [ ] Edit profile: prepared UPDATE, only for the logged-in user's own row
- [ ] Change password: requires current password; new one is hashed
- [ ] Delete account: confirmation step, POST only, then log out
- [ ] All output escaped with `htmlspecialchars()`

**Test before handing over:** register → log out → log in → edit profile → change password → log in with new password → wrong password rejected → duplicate email rejected → profile pages not editable by other users.

---

## Module 2: Skills Management

**Pages (suggested):** `skills_my.php`, `skill_add.php`, `skill_edit.php`, `skill_delete.php`, `skills_browse.php`, `skill_view.php`, plus one small endpoint that returns search results as JSON for `fetch()`

- [ ] Add skill form (title, category dropdown from `categories`, level, description) with validation
- [ ] Prepared INSERT with `user_id` taken from the **session**, never from the form
- [ ] "My skills" list with Edit / Activate-Deactivate / Delete actions
- [ ] Edit and delete only allowed when the skill belongs to the logged-in user (check in the WHERE clause)
- [ ] Delete uses POST and asks for confirmation (JS `confirm()` is fine)
- [ ] Browse page lists active skills with category name and instructor name (JOINs)
- [ ] Search by keyword (prepared `LIKE` with a bound parameter) and filter by category and level
- [ ] **Dynamic update:** the browse results refresh with `fetch()` as the user types or changes a filter
- [ ] Skill details page with a link to the instructor's profile (Module 1) and a "Request this skill" **link** to Module 3's `request_send.php?skill_id=`
- [ ] A partial (e.g. `skills_of_user.php`) that lists one user's active skills, for Module 1's profile page to include

**Test before handing over:** add → edit → deactivate (disappears from browse) → activate → delete; try editing another user's skill by changing the `?id=` in the URL (must be refused); search with quotes and `%` characters (must not break).

---

## Module 3: Skill Exchange Requests

**Pages (suggested):** `request_send.php`, `requests_sent.php`, `requests_received.php`, `request_respond.php`, `request_cancel.php`

- [ ] "Request this skill" form on the skill details page (message, optional skill offered in return from the learner's own skills)
- [ ] Refuse: requesting your own skill; offering a skill that is not yours; a second pending request for the same skill
- [ ] Prepared INSERT with `learner_id` from the session and status `pending`
- [ ] Sent-requests list (learner): skill, instructor, status, date, Cancel button while pending
- [ ] Received-requests list (instructor): skill, learner, message, offered skill, Accept / Reject buttons while pending
- [ ] Accept/reject: only the skill owner, only while pending; set `responded_at`
- [ ] Cancel: only the learner, only while pending
- [ ] Status shown with clear colors/badges (using Module 5's CSS)
- [ ] For `accepted` requests, a "Schedule session" **link** to Module 4's `session_schedule.php?request_id=`
- [ ] (Optional dynamic update) Accept/reject with `fetch()` and update the row without reloading

**Test before handing over:** user A requests B's skill → B sees it → B accepts → A sees "accepted"; repeat with reject and cancel; try accepting a request you do not own by editing the form/URL (must be refused).

---

## Module 4: Availability, Learning Sessions & Reviews

**Pages (suggested):** `availability.php`, `session_schedule.php`, `sessions_my.php`, `session_update.php`, `review_form.php`, `review_delete.php`, `reviews_section.php` (included in the profile page)

- [ ] Availability CRUD for the logged-in user (day, start time, end time; end after start; no overlapping slots on the same day)
- [ ] Schedule form only for **accepted** requests where the user is a participant; shows the instructor's availability
- [ ] Validate: not in the past, duration in range
- [ ] "My sessions" list split into upcoming and past, as instructor and as learner
- [ ] Mark completed / cancelled; reschedule (prepared UPDATE, participants only)
- [ ] Review form after a completed session: rating 1–5 and comment; one review per participant per session
- [ ] Edit and delete own review
- [ ] Reviews section with average rating (`AVG()` query), included in Module 1's profile page

**Test before handing over:** add/edit/delete slots → schedule a session for an accepted request → refuse scheduling for a pending/rejected request → complete it → both users review → second review by the same user refused → average rating updates on the profile.

---

## Module 5: Shared Frontend, Database Coordination & Integration

**Files (suggested):** `database/schema.sql`, `database/seed.sql`, `config/config.example.php`, `includes/db.php`, `includes/auth.php`, `includes/header.php`, `includes/footer.php`, `includes/helpers.php`, `assets/css/style.css`, `assets/js/validation.js`, `index.php`, `dashboard.php`

- [ ] `schema.sql` from the approved design: InnoDB, utf8mb4, all PKs, FKs with the agreed ON DELETE rules, UNIQUE and CHECK constraints
- [ ] `seed.sql`: categories and 3–4 demo users with skills, one request in each status, one completed session with reviews
- [ ] Real settings in `config/config.php` (git-ignored); a safe `config.example.php` without a password is committed instead
- [ ] One shared connection file, used by every module
- [ ] Login-required check that redirects to the login page
- [ ] Header with navigation that changes when logged in/out; footer
- [ ] Helpers: escape output, set/show flash messages
- [ ] Responsive CSS (works on a phone width and a desktop), shared styles for forms, tables, buttons, status badges
- [ ] Shared JS validation helpers (required, email, min length, matching fields, show error under the field)
- [ ] Home page for visitors; dashboard for logged-in users (my skills count, pending requests, upcoming sessions, my rating)
- [ ] Keep `README.md` correct
- [ ] Run the full end-to-end test below with two accounts and log every bug to its module owner

**End-to-end test (Module 5 runs it, everyone fixes their part):**
1. Import `schema.sql` and `seed.sql` into a fresh `skillswap_db`
2. Register user A and user B; log in as each
3. A adds a skill; B finds it with search and sends a request
4. A accepts; A adds availability; B schedules a session
5. Session marked completed; A and B review each other
6. Ratings appear on both profiles; dashboard numbers match
7. Try every "not allowed" case listed in Modules 1–4
8. Check pages on a narrow (phone) window

---

## Discussion preparation (everyone)

The assignment gives **zero** to any member who cannot explain the code. Each member should be able to answer, about their own module:

- Which tables do you read and write, and what are their keys?
- Show one prepared statement in your code and explain why it prevents SQL injection.
- How do you know which user is logged in, and how do you stop them changing someone else's data?
- Where is the validation done in the browser, and where on the server? Why both?
- How does your module connect to the others?
