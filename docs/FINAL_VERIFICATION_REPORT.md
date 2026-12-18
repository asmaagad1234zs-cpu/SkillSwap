# Skill Swap: Final Verification Report

**Date:** 18 December 2026
**Application:** `http://localhost/skillswap/` (XAMPP 8.2.37: Apache 2.4.72, PHP 8.2.37, MariaDB 10.11.20)

**Legend:**
- **PASS** = run, and the expected result was observed.
- **FAIL** = run, and the result was wrong.
- **NOT TESTED** = not run (the reason is given).

---

## 1. Summary

| Area | Result |
|---|---|
| Functional end-to-end suite (new users + 4 demo accounts), repeated on three separate runs | **PASS**: 88/88, then 68/68 and 56/56 on the repeat runs |
| Database constraint suite (`database/constraint_tests.sql`) | **31 / 31 PASS** |
| Live schema vs `DATABASE_DESIGN.md` | **PASS**: no differences |
| Link crawl: 16 pages as visitor, 39 pages as logged-in user | **PASS**: 0 broken links, 0 PHP errors |
| Forms: 32 distinct forms | **PASS**: every POST form has a CSRF token |
| Layout at 375 px and 1280 px (17 pages each) | **PASS**: no horizontal overflow |
| Protected folders blocked from the web | **PASS**: 7/7 return 403 |
| Functional failures | **0**; known limitations are listed in §10 |

After testing, `schema.sql` + `seed.sql` were re-imported, so `skillswap_db` contains only the demo data (4 users, 6 categories, 8 skills, 5 requests, 4 slots, 3 sessions, 2 reviews).

## 2. How the verification was done

- **Browser:** a Chromium-based browser against `localhost`. Every page was loaded, including by a crawler that followed every internal link.
- **Functional tests:** sent with the real session and a valid CSRF token, exactly as a form submits. "Tamper" tests sent forged values (another user's id, an invalid status, rating 6, a wrong token) to prove the **server** refuses them, not only the JavaScript.
- **Database state:** checked after each action with read-only SELECT queries.
- **Schema:** compared using `information_schema` (columns, keys, indexes, CHECKs, foreign keys, engine, collation).
- **Constraint tests:** run with strict SQL mode, each test inside a transaction that is rolled back, on a scratch copy of the database built from the same `schema.sql` + `seed.sql`. The structural tests were also run read-only on `skillswap_db`.
- **PHP syntax:** every PHP file was executed at least once (each page, action and partial) with no error.

## 3. Assignment requirements

| # | Requirement | Evidence | Result |
|---|---|---|---|
| A1 | Complete working web application with presentation, server logic and data layers built and integrated | §5–§8 | **PASS** |
| **Front-end** | | | |
| A2 | HTML5 | `<!DOCTYPE html>`, semantic `header/nav/main/section/article/footer`, HTML5 input types (`email`, `time`, `datetime-local`, `number`, `search`) | **PASS** |
| A3 | CSS3, hand-written | One stylesheet `assets/css/style.css` (CSS variables, grid, flexbox, media queries); no framework or CDN | **PASS** |
| A4 | Vanilla JavaScript, no framework | `assets/js/validation.js`, `modules/2-skills/browse.js`; no external scripts | **PASS** |
| A5 | Responsive layout | 17 pages × 2 widths with no overflow; mobile menu works | **PASS** |
| A6 | Client-side form validation | Every data-entry form has `data-validate`; messages shown under the fields | **PASS** |
| A7 | Dynamic content updates | Live skill search with `fetch()` + JSON, no page reload; live character counters | **PASS** |
| **Back-end** | | | |
| A8 | PHP request handling and business logic | GET/POST handling in every page; business rules R1–R9 enforced | **PASS** |
| A9 | Form processing and server-side validation | Invalid data refused by PHP with JavaScript bypassed (REG-06, SKL-04, AVL-02, SES-06, REV-06…) | **PASS** |
| A10 | Session management and authentication | Login/logout, `require_login()` on 14 protected pages, session id regenerated at login, httponly/SameSite cookie | **PASS** |
| A11 | Logic kept separate from presentation | All SQL and rules in each module's `*_functions.php`; pages only handle the request and render HTML | **PASS** (request handling and HTML share the page file; there is no separate template engine) |
| **Database** | | | |
| A12 | Normalised schema, at least 4 related tables | 7 tables, 9 foreign keys, 3NF (no derived or duplicated data) | **PASS** |
| A13 | Full CRUD exposed through the application | Matrix in §6 | **PASS** (categories are read-only seed data; see L7) |
| **Integration** | | | |
| A14 | Three layers work as one system | End-to-end flow passed; dashboard numbers equal the database | **PASS** |
| A15 | PHP reaches the DB through prepared statements | PDO with emulation off; only 3 non-prepared statements exist and none contain user input | **PASS** |
| A16 | Passwords stored hashed | `$2y$10$…` (bcrypt, 60 chars); the plain password is not stored | **PASS** |
| A17 | Runs end-to-end on a local server (XAMPP) | All tests ran on XAMPP | **PASS** |
| **Deliverables** | | | |
| A18 | Source code as a single compressed archive | `SkillSwap.zip` | **PASS** |
| A19 | Team of 3–6 students | 5 members, one module each; names listed in `README.md`, `docs/TEAM_TASKS.md`, each module README and each guide | **PASS** |

## 4. Modules and their files

All files below exist, and every one was executed during testing.

| Module | Files | Result |
|---|---|---|
| 1 Auth & Profiles | `auth_functions.php`, `register.php`, `login.php`, `logout.php`, `profile.php`, `profile_edit.php`, `change_password.php`, `delete_account.php` | **PASS** |
| 2 Skills | `skills_functions.php`, `skills_my.php`, `skill_form.php`, `skill_toggle.php`, `skill_delete.php`, `skills_browse.php`, `skills_search.php`, `browse.js`, `skill_view.php`, `skills_of_user.php` | **PASS** |
| 3 Requests | `requests_functions.php`, `request_send.php`, `requests_received.php`, `requests_sent.php`, `request_action.php`, `requests_tabs.php` | **PASS** |
| 4 Sessions & Reviews | `sessions_functions.php`, `reviews_functions.php`, `availability.php`, `session_schedule.php`, `sessions_my.php`, `session_action.php`, `review_form.php`, `review_delete.php`, `reviews_section.php` | **PASS** |
| 5 Shared / DB / Integration | `database/schema.sql`, `seed.sql`, `constraint_tests.sql`; `config/config.example.php`, 3 × `.htaccess`; `includes/init.php`, `db.php`, `auth.php`, `helpers.php`, `header.php`, `footer.php`; `assets/css/style.css`, `assets/js/validation.js`; `index.php`, `dashboard.php` | **PASS** |

Each module folder has a README pointing to its guide (`docs/guides/PART_1_GUIDE.md` … `PART_5_GUIDE.md`).

## 5. Database vs `DATABASE_DESIGN.md`

| Check | Result |
|---|---|
| 7 tables: users, categories, skills, swap_requests, availability, learning_sessions, reviews | **PASS** |
| Every column, type, NULL/NOT NULL and default matches §3 of the design | **PASS** |
| 9 foreign keys with the designed ON DELETE rules (7 CASCADE, `skills.category_id` RESTRICT, `swap_requests.offered_skill_id` SET NULL) | **PASS** |
| Unique keys: email; (user_id, title); category name; (user_id, day, start); (session_id, reviewer_id) | **PASS** |
| Indexes of §8 of the design | **PASS** |
| CHECK constraints: day 0–6, end > start, duration 15–240, rating 1–5 (+ `is_active IN (0,1)`) | **PASS** |
| All tables InnoDB, `utf8mb4_unicode_ci` | **PASS** |
| Constraint tests: FK rejections, RESTRICT, CASCADE chain, SET NULL, CHECKs, UNIQUEs, ENUM in strict mode, Arabic text, derived average rating | **31/31 PASS** |
| Documented deviation | A CHECK `offered_skill_id <> skill_id` was refused by MariaDB (error 1901, because the column is changed by a foreign-key action); the rule is enforced in PHP. Recorded in `schema.sql` and `TEST_PLAN.md` |

## 6. CRUD operations

| Entity | Create | Read | Update | Delete |
|---|---|---|---|---|
| users | REG-01 **PASS** | PRO-01, PRO-02 **PASS** | PRO-03, PRO-07 **PASS** | PRO-08 (+ cascade) **PASS** |
| skills | SKL-01 **PASS** | SKL-R1, SKL-R2, SKL-11 **PASS** | SKL-05, SKL-07 **PASS** | SKL-08 **PASS** |
| swap_requests | REQ-01, REQ-13 **PASS** | REQ-07a/b **PASS** | REQ-08, REQ-09 **PASS** | REQ-10 cancel (soft delete) **PASS** |
| availability | AVL-01 **PASS** | AVL-R **PASS** | AVL-04 **PASS** | AVL-D **PASS** |
| learning_sessions | SES-01 **PASS** | SES-02, SES-09 **PASS** | SES-07, SES-08 **PASS** | SES-08b cancel (soft delete) **PASS** |
| reviews | REV-01, REV-02 **PASS** | REV-08 **PASS** | REV-03/07 **PASS** | REV-D **PASS** |
| categories | seed data | dropdowns, filters **PASS** | n/a | n/a (see L7) |

## 7. Functional test results

| Group | Checks |
|---|---|
| Visitor pages | 6 public pages return 200 with no PHP errors |
| Demo accounts | `ahmed`, `mona`, `omar`, `sara` @skillswap.test (demo-only password for local testing, see `README.md`) → dashboard (4/4) |
| Registration | REG-01, 01b, 02 (bcrypt hash), 03 (duplicate email), 06 (server validation), 10/10b (`<script>` in a name is escaped) |
| Login / logout | LOG-01 (upper-case email works), 02/03 (same generic error), 04 (SQL injection refused), 05, 06, 07 (14/14 protected pages redirect) |
| Profiles | PRO-01, 02, 03, 04, 05/05b (forged `user_id` ignored), 06, 07, 08/08a/08b (delete + cascade + logout), 09 (404) |
| Skills | SKL-01, 02, 04, 05, 06 (another user's skill untouched), 07/07b, 08, 09 (GET delete → 405), 11 (filters), 12 (injection → 0 rows), R1, R2; CSRF wrong/missing → 400 |
| Availability | AVL-01, 02, 03 (overlap), 04, 05 (another user's slot refused), R, D |
| Requests | REQ-01/02, 03 (R4), 04 (R3), 05 (R5), 06 (inactive), 07a/b, 08, 09, 10, 11 (R6), 12, 13 |
| Sessions | SES-01, 02 (availability shown), 03 (past refused), 04 (non-accepted refused), 06, 07 (reschedule), 08/08b, 09 (time zone) |
| Reviews | REV-01, 02, 03/07 (no duplicate), 04, 05 (outsider refused), 06, 08 (averages correct), D |
| Integration | Profile shows the Module 2 and Module 4 partials; dashboard numbers equal the database |

## 8. Navigation and forms

| Check | Result |
|---|---|
| Visitor crawl from `index.php`: 16 pages | **PASS**: all 200, no PHP errors |
| Logged-in crawl from `dashboard.php`: 39 pages | **PASS**: all 200, no broken links |
| 32 distinct forms | **PASS** |
| Every POST form contains `csrf_token` | **PASS** (0 without) |
| Every data-entry form uses client validation (`data-validate`) | **PASS** |
| Destructive actions (delete, reject, cancel) ask for confirmation | **PASS** |
| Logout is a POST form on every logged-in page | **PASS** |

## 9. Desktop and mobile

| Check | Result |
|---|---|
| 17 pages at 1280 px: no horizontal overflow | **PASS** |
| 17 pages at 375 px: no horizontal overflow | **PASS** |
| Mobile menu button opens the navigation | **PASS** |
| Tables on phones | **PASS with note**: wide tables (e.g. Requests) scroll sideways inside their card |

## 10. Security and known limitations

| Check | Result |
|---|---|
| `config/`, `includes/`, `database/` blocked by `.htaccess` (7 files tested → 403) | **PASS** |
| `.gitignore` lists `config/config.php` and `.env` | **PASS** |
| Real credentials in shared files | **PASS**: only `config/config.example.php` (empty password) is included; `config/config.php` is not |
| Demo password | The demo accounts share one demo-only password for local testing, documented in `README.md` and `database/seed.sql`; it is stored as a bcrypt hash |

### Known limitations (none affect the assignment requirements)

| # | Severity | Finding | Possible improvement |
|---|---|---|---|
| L1 | Medium | No protection against password guessing (no rate limit or lockout on login) | Count failed attempts per session/IP |
| L2 | Medium | A session can be marked completed before its scheduled time, so a review can be written early | Allow "completed" only when `scheduled_at <= now` |
| L3 | Low | Scheduling shows the instructor's availability as guidance but does not enforce it or prevent overlapping sessions | Add a check when scheduling |
| L4 | Low | If an account is deleted while logged in in another browser, that other session is not ended; its next change fails with the generic error page | In `require_login()`, confirm the user still exists |
| L5 | Low | `debug => true` in the local configuration shows technical database messages | Set `false` outside local development |
| L6 | Low | No security headers (e.g. `X-Frame-Options`, `Content-Security-Policy`); no HTTPS (local project) | Add headers and HTTPS for a public server |
| L7 | Info | Categories have no create/update/delete screen (seed data only) | Full CRUD is provided for users, skills, availability and reviews |
| L8 | Info | Deleting an account also removes sessions and reviews linked to it through CASCADE, including reviews the other participant received | Design decision: account data is removed completely |

### Not tested

| Item | Reason |
|---|---|
| Session id value changing at login (LOG-08) | The cookie is `httponly` (verified), so its value cannot be read from the page; `session_regenerate_id(true)` is called in `login_user()` |
| Behaviour with MySQL stopped (SEC-07) | The database service was not stopped during testing |
| `git status` / `git check-ignore` | Not run during this verification; `.gitignore` was checked instead |
| Browsers other than a Chromium-based browser | Only one browser was used |
