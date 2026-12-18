# Skill Swap: Test Plan

> **Status:** first full run done on 18 Dec 2026 (results below). The tables further down keep empty "Result" cells
> so the team can run the plan again themselves before the discussion.
> Environment checks are recorded in [`ENVIRONMENT.md`](ENVIRONMENT.md).

## Results of the run on 18 Dec 2026

**How it was run:** in the browser against `http://localhost/skillswap/`. UI steps were done by clicking and typing in the real pages. "Tamper" tests sent POST requests directly from the browser console (bypassing the JavaScript validation and hidden buttons), using the logged-in session and a valid CSRF token unless the test was about the token. Database state was checked with read-only SELECT queries. After testing, `schema.sql` + `seed.sql` were re-imported so the demo data is clean.

| Area | Test IDs | Result | Notes |
|---|---|---|---|
| Database constraints | DB-01 … DB-16 (31 checks in `database/constraint_tests.sql`) | **31 / 31 Pass** | Run on scratch DB `skillswap_check` and on `skillswap_db` |
| Registration | REG-01, 02, 03, 04, 05, 06, 07, 08, 09, 11 | **Pass** | Hash stored as `$2y$10$…` (60 chars), plain password not stored; email saved lowercase; Arabic name OK |
| Registration | REG-10 | Not run separately | Same escaping is proven by SKL-13 (`<script>` title shown as text) |
| Login / logout | LOG-01 … LOG-07 | **Pass** | Same generic message for wrong password, unknown email and `' OR '1'='1` |
| Login | LOG-08 (session id changes) | Not measured | Cookie is `httponly` (confirmed: JavaScript cannot read it), so the id was not compared; `session_regenerate_id(true)` is in `login_user()` |
| Profiles | PRO-01 … PRO-09 | **Pass** | PRO-05: a forged `user_id` field is ignored; only the logged-in user's row changes. PRO-08: skills, slots and requests removed by CASCADE |
| Skills | SKL-01 … SKL-13 | **Pass** | SKL-06: editing/deleting another user's skill refused; SKL-09: GET delete → 405; SKL-12: injection strings return 0 rows, table intact |
| Requests | REQ-01 … REQ-13 | **Pass** | Rules R3–R6 all refused when tampered |
| Availability | AVL-01 … AVL-05 | **Pass** | Overlap refused; touching slots (10–12 and 12–13) allowed |
| Sessions | SES-01 … SES-09 | **Pass** | Entered 28 Dec 18:00 → stored `2026-12-28 18:00:00` → shown 18:00 |
| Reviews | REV-01 … REV-08 | **Pass** | Average on profile = SQL `AVG()` result |
| Security | SEC-01 … SEC-05 | **Pass** | Only 3 non-prepared statements exist and none contain input; CSRF missing/wrong → 400; `config/`, `includes/`, `database/` → 403 |
| Security | SEC-06 (`git status`), SEC-07 (MySQL stopped) | Not run | Not run in this session; to be run by the team |
| Frontend | UI-02, UI-03, UI-05, UI-06 | **Pass** | Live search updates without reload; no JavaScript errors in the console |
| Frontend | UI-01 (phone width) | Partly | Browse page and mobile menu checked at 375 px; other pages not checked one by one |
| Frontend | UI-04 (broken links) | Partly | 24 pages loaded without errors (visitor smoke test); links not crawled one by one |
| End-to-end | Steps 1–8 | **Pass** | Done with a newly registered user as "B"; dashboard numbers matched the database (3 skills, 1 pending, 2 upcoming, 5.0) |

**Bugs found and fixed during testing:**
1. `schema.sql`: MariaDB refused a CHECK on `swap_requests.offered_skill_id` (error 1901, because that column is changed by the `ON DELETE SET NULL` action). The CHECK was removed; the rule is enforced in PHP (R4).
## How to test

- Use **two browsers** (or one normal + one private window) to be logged in as two users at once.
- Demo accounts: **User A** (instructor) and **User B** (learner), created through the register page or the seed data.
- After each data-changing test, confirm the change in **phpMyAdmin** as well as on the page.
- "Tamper" tests: open the browser developer tools (F12) to change a hidden field, a form value or the `?id=` in the URL, or to remove the `required` attribute, then submit.
- Record failures with the module owner's name so they can fix and retest.

Result codes: **P** = pass · **F** = fail · **B** = blocked (could not run)

---

## 1. Registration (Module 1)

| ID | Steps | Expected | Result | Notes |
|---|---|---|---|---|
| REG-01 | Register with valid name, email, password, matching confirmation | Account created, redirected (to login or dashboard), row appears in `users` | | |
| REG-02 | Check the new row in phpMyAdmin | `password_hash` starts with `$2y$` (bcrypt); plain password not stored anywhere | | |
| REG-03 | Register again with the same email | Refused with a clear message; no second row | | |
| REG-04 | Same email in different letter case (`A@x.com` vs `a@x.com`) | Treated as the same email | | |
| REG-05 | Leave each required field empty | Browser blocks submit and shows a message | | |
| REG-06 | Tamper: remove `required` and submit empty fields | **Server** refuses with a message; nothing inserted | | |
| REG-07 | Invalid email (`abc`, `a@`) | Refused by browser and by server | | |
| REG-08 | Password shorter than the agreed minimum | Refused by browser and by server | | |
| REG-09 | Password and confirmation differ | Refused | | |
| REG-10 | Name containing `<script>alert(1)</script>` | Saved, but shown as plain text everywhere (no pop-up) | | |
| REG-11 | Arabic name (e.g. أسماء) | Saved and displayed correctly | | |

## 2. Login and logout (Module 1)

| ID | Steps | Expected | Result | Notes |
|---|---|---|---|---|
| LOG-01 | Log in with correct email and password | Logged in; name shown in header; dashboard opens | | |
| LOG-02 | Correct email, wrong password | Generic error ("email or password is incorrect"); not logged in | | |
| LOG-03 | Unknown email | Same generic error as LOG-02 | | |
| LOG-04 | Email field: `' OR '1'='1` with any password | Refused; no error page; not logged in | | |
| LOG-05 | Log out | Session ended; header shows Login/Register | | |
| LOG-06 | After logout, press Back and try a protected page | Redirected to login | | |
| LOG-07 | Open a protected page (e.g. "My skills") without logging in | Redirected to login | | |
| LOG-08 | Note the session cookie before and after login (F12 → Application → Cookies) | Session id changes after login (`session_regenerate_id`) | | |

## 3. Profiles (Module 1, with partials from Modules 2 and 4)

| ID | Steps | Expected | Result | Notes |
|---|---|---|---|---|
| PRO-01 | Open own profile | Shows name, city, bio, own skills, reviews section | | |
| PRO-02 | Open another user's profile via a link | Shows their public info; no edit buttons | | |
| PRO-03 | Edit own profile (bio, city) | Saved; `updated_at` set | | |
| PRO-04 | Change email to one used by another account | Refused (rule R1) | | |
| PRO-05 | Tamper: change the hidden/URL user id on the edit form to another user's id | Another user's row is **not** changed | | |
| PRO-06 | Change password with the wrong current password | Refused | | |
| PRO-07 | Change password correctly, log out, log in with new password | Works; old password no longer works | | |
| PRO-08 | Delete account (after confirmation) | Logged out; user's skills, requests, slots removed per ON DELETE rules | | |
| PRO-09 | Profile `?id=999999` (does not exist) | Friendly "not found", no PHP error | | |

## 4. Skills (Module 2)

| ID | Steps | Expected | Result | Notes |
|---|---|---|---|---|
| SKL-01 | Add a skill with all fields | Appears in "My skills" and in browse; row has the logged-in `user_id` | | |
| SKL-02 | Add the same title twice | Refused (UNIQUE `user_id`,`title`) with a friendly message | | |
| SKL-03 | Required fields empty / tampered | Refused by browser and server | | |
| SKL-04 | Tamper: change `level` to `expert` or category to a non-existent id | Refused by server | | |
| SKL-05 | Edit own skill | Saved | | |
| SKL-06 | Tamper: open `skill_edit.php?id=` of User B's skill while logged in as A | Refused / not found; nothing changed (rule R2) | | |
| SKL-07 | Deactivate a skill | Disappears from browse/search; still in "My skills" | | |
| SKL-08 | Delete own skill (confirm) | Row removed; requests for it removed (CASCADE) | | |
| SKL-09 | Delete via a GET link typed in the address bar | Nothing deleted (POST only) | | |
| SKL-10 | Browse page | Lists active skills with category and instructor names | | |
| SKL-11 | Search a keyword; filter by category and level | Correct results; updates without full page reload (`fetch`) | | |
| SKL-12 | Search for `'`, `%`, `_`, `"; DROP TABLE skills; --` | No SQL error; no data lost; sensible results | | |
| SKL-13 | Skill description with `<b>` and `<script>` | Shown as text, not executed | | |

## 5. Exchange requests (Module 3)

| ID | Steps | Expected | Result | Notes |
|---|---|---|---|---|
| REQ-01 | B requests A's skill with a message | Row in `swap_requests`, status `pending`, `learner_id` = B | | |
| REQ-02 | B offers one of B's own skills in return | `offered_skill_id` saved | | |
| REQ-03 | Tamper: B sets `offered_skill_id` to a skill owned by A | Refused (rule R4) | | |
| REQ-04 | A tries to request A's own skill (button hidden + tampered URL) | Refused (rule R3) | | |
| REQ-05 | B sends a second request for the same skill while the first is pending | Refused (rule R5) | | |
| REQ-06 | Request an inactive skill via URL | Refused (rule R3) | | |
| REQ-07 | B's "Sent" list and A's "Received" list | Each shows the request with correct status | | |
| REQ-08 | A accepts | Status `accepted`, `responded_at` set; B sees "accepted" | | |
| REQ-09 | A rejects another request | Status `rejected`; B sees it | | |
| REQ-10 | B cancels a pending request | Status `cancelled` | | |
| REQ-11 | Tamper: B posts "accept" for a request on A's skill | Refused (rule R6) | | |
| REQ-12 | Try to accept a request that is already rejected/cancelled | Refused (rule R6) | | |
| REQ-13 | After REQ-09/10, B requests the same skill again | Allowed (only *pending* duplicates are blocked) | | |

## 6. Availability (Module 4)

| ID | Steps | Expected | Result | Notes |
|---|---|---|---|---|
| AVL-01 | A adds Sunday 10:00–12:00 | Saved and listed | | |
| AVL-02 | End time before start time | Refused by browser, server and the CHECK constraint | | |
| AVL-03 | Overlapping slot Sunday 11:00–13:00 | Refused (rule R7) | | |
| AVL-04 | Edit and delete own slot | Works | | |
| AVL-05 | Tamper: edit/delete B's slot id while logged in as A | Refused | | |

## 7. Learning sessions (Module 4)

| ID | Steps | Expected | Result | Notes |
|---|---|---|---|---|
| SES-01 | From an accepted request, schedule a session (future date, 60 min) | Row in `learning_sessions`, status `scheduled`; both users see it | | |
| SES-02 | Instructor's availability is shown on the schedule form | Correct slots shown | | |
| SES-03 | Schedule in the past | Refused (rule R8) | | |
| SES-04 | Tamper: `request_id` of a pending/rejected request | Refused (rule R8) | | |
| SES-05 | Tamper: a third user (C) schedules for A–B's request | Refused (rule R8) | | |
| SES-06 | Duration 5 or 500 minutes | Refused (server + CHECK) | | |
| SES-07 | Reschedule | New time saved | | |
| SES-08 | Mark completed; mark another cancelled | Status changes; lists update (upcoming / past) | | |
| SES-09 | Times shown match the time entered (time zone check) | Same hour shown as entered (see decision D4) | | |

## 8. Reviews (Module 4, shown by Module 1)

| ID | Steps | Expected | Result | Notes |
|---|---|---|---|---|
| REV-01 | B reviews a completed session: 5 stars + comment | Saved; shown on A's profile | | |
| REV-02 | A reviews the same session | Saved; shown on B's profile | | |
| REV-03 | B tries a second review of the same session | Refused (UNIQUE `session_id`,`reviewer_id`) | | |
| REV-04 | Review a `scheduled` (not completed) session | Refused (rule R9) | | |
| REV-05 | Tamper: user C reviews A–B's session | Refused (rule R9) | | |
| REV-06 | Tamper: rating 0 or 6 | Refused (server + CHECK) | | |
| REV-07 | Edit and delete own review | Works; average rating updates | | |
| REV-08 | Average rating on profile | Equals the true average of that user's received ratings | | |

## 9. Database relationships and constraints (Module 5, in phpMyAdmin)

| ID | Steps | Expected | Result | Notes |
|---|---|---|---|---|
| DB-01 | Open each table's Structure → Relation view | All foreign keys from `DATABASE_DESIGN.md` §2 exist with the agreed ON DELETE | | |
| DB-02 | Check each table's engine and collation | InnoDB, utf8mb4 | | |
| DB-03 | Insert a skill with a non-existent `user_id` | Rejected by foreign key | | |
| DB-04 | Delete a category that has skills | Rejected (RESTRICT) | | |
| DB-05 | Delete a user that has skills, requests, sessions, reviews | Dependent rows removed as designed; no orphans left | | |
| DB-06 | Delete a skill used as `offered_skill_id` | The request remains with `offered_skill_id` = NULL | | |
| DB-07 | Insert a review with rating 6 directly | Rejected by CHECK | | |
| DB-08 | Insert a duplicate email directly | Rejected by UNIQUE | | |

## 10. Security checks across all modules

| ID | Steps | Expected | Result | Notes |
|---|---|---|---|---|
| SEC-01 | Search all `.php` files for queries built with `.` or `"$var"` and user input | None; every query with input uses `prepare` + bound parameters | | |
| SEC-02 | Search for `password_hash` / `password_verify` usage | Used for register, login, change password; no `md5`/`sha1` for passwords | | |
| SEC-03 | Every page that changes data: opened while logged out | Redirects to login | | |
| SEC-04 | Every page with `?id=`: tamper with another user's id | Cannot view private data or change anything | | |
| SEC-05 | Every place user text is shown | Escaped with `htmlspecialchars` (XSS payload shows as text) | | |
| SEC-06 | `git status` before committing | `config/config.php` is **not** listed | | |
| SEC-07 | Trigger a database error on purpose (e.g. stop MySQL) | Friendly message, no password or full SQL shown | | |

## 11. Frontend (Module 5 + all)

| ID | Steps | Expected | Result | Notes |
|---|---|---|---|---|
| UI-01 | Resize to phone width (~375 px) on every page | Readable, no horizontal scrolling, menu usable | | |
| UI-02 | Every form | Client-side validation shows a message next to the field | | |
| UI-03 | Dynamic update (skill search) | Results change without reloading the page | | |
| UI-04 | Navigation links on every page | No broken links (no 404) | | |
| UI-05 | Success and error messages after each action | Clear flash message shown once | | |
| UI-06 | Open the browser console (F12) on each page | No JavaScript errors | | |

## 12. End-to-end scenario (run last, before the discussion)

| Step | Action | Expected | Result |
|---|---|---|---|
| 1 | Fresh import of `schema.sql` + `seed.sql` | No import errors | |
| 2 | Register A and B | Both can log in | |
| 3 | A adds a skill and availability | Visible in browse | |
| 4 | B searches, finds it, sends a request | A sees it in "Received" | |
| 5 | A accepts | B sees "accepted" and a "Schedule" link | |
| 6 | B schedules a session within A's availability | Both see it | |
| 7 | Session marked completed; both review | Ratings on both profiles | |
| 8 | Dashboard of A and B | Counts match the data | |

---

## Test log

| Date | Tester | Tests run | Failed IDs | Fixed by |
|---|---|---|---|---|
| | | | | |
