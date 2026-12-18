# Skill Swap: Implementation Plan

This plan says **what to build, in what order, and how the pieces connect**. It contains no application code: each module owner writes their own.
Design reference: [`DATABASE_DESIGN.md`](DATABASE_DESIGN.md) · Ownership: [`MODULES.md`](MODULES.md) · Checklists: [`TEAM_TASKS.md`](TEAM_TASKS.md) · Tests: [`TEST_PLAN.md`](TEST_PLAN.md)

---

## 1. Dependencies between modules

```mermaid
flowchart TD
    S["Phase 0 (Module 5)<br/>schema.sql + seed.sql<br/>config + shared connection"]
    L["Phase 0 (Module 5)<br/>auth check, header/footer,<br/>helpers, base CSS + JS"]
    M1["Module 1<br/>register / login / logout"]
    M1b["Module 1<br/>profile pages"]
    M2["Module 2<br/>skills CRUD + browse"]
    M3["Module 3<br/>exchange requests"]
    M4a["Module 4<br/>availability"]
    M4b["Module 4<br/>sessions + reviews"]
    I["Phase 3 (Module 5 + all)<br/>dashboard, cross-links,<br/>end-to-end test"]

    S --> L --> M1
    M1 --> M2 & M4a & M1b
    M2 --> M3
    M3 --> M4b
    M4a --> M4b
    M2 -. "skills partial" .-> M1b
    M4b -. "reviews partial" .-> M1b
    M1b & M3 & M4b --> I
```

| Module | Needs before it can be **tested for real** | Can **start** with |
|---|---|---|
| 5 (shared) | nothing | immediately |
| 1 | the `users` table + shared connection + session start | as soon as Phase 0 is in |
| 2 | a logged-in user (Module 1 login, **or** a seed user + temporary session) | Phase 0 |
| 3 | skills from two different users (seed data) | Phase 0 (use seed skills) |
| 4 availability | a logged-in user | Phase 0 |
| 4 sessions/reviews | an `accepted` request (seed data has one) | Phase 0 (use seed data) |

**Key point:** good **seed data** lets Modules 2, 3 and 4 work in parallel without waiting for each other's pages. That is why Module 5 writes `seed.sql` in Phase 0.

---

## 2. Phases

### Phase 0: Foundation (Module 5, everyone reviews). Blocks everyone.

1. Team confirms D1–D5 (`DATABASE_DESIGN.md` §10) and the shared agreements (`MODULES.md`).
2. Module 5 writes `database/schema.sql` (see §4 below), imports it into `skillswap_db`, and runs tests DB-01 to DB-08.
3. Module 5 writes `database/seed.sql` (see §5).
4. Module 5 writes the shared connection and config (see §3) and confirms one prepared SELECT works.
5. Module 5 writes the auth check, header/footer, helpers, base CSS and the JS validation helpers.
6. Each owner reviews **their own tables** in `schema.sql` (they will be asked about them).

**Done when:** a fresh import works with no errors, and a blank test page using the shared files shows the header and can read the seed users.

### Phase 1: Identity (Module 1). Others start in parallel using seed data.

Register, login, logout. As soon as login works, everyone tests with real logins instead of seed shortcuts.

### Phase 2: Features (Modules 1, 2, 3, 4 in parallel)

| Order within each module | Module 1 | Module 2 | Module 3 | Module 4 |
|---|---|---|---|---|
| First | profile view | add + my skills | send request | availability CRUD |
| Second | edit profile, change password | edit / deactivate / delete | sent + received lists | schedule session |
| Third | delete account | browse + search (`fetch`) | accept / reject / cancel | my sessions, complete/cancel |
| Fourth | include partials | skills partial for profile | "Schedule" link for accepted | reviews + reviews partial |

### Phase 3: Integration (Module 5 leads, everyone fixes)

Dashboard, navigation links, flash messages everywhere, responsive check, then the full `TEST_PLAN.md` and the end-to-end scenario.

### Phase 4: Discussion preparation (everyone)

Each member explains their own files to another member, using the questions at the end of `TEAM_TASKS.md`.

### If time runs out, cut in this order (last = keep)

1. Reschedule a session, fetch-based accept/reject
2. Delete account, change password
3. Edit/delete own review
4. Availability overlap check (keep the simple end > start check)

**Never cut:** prepared statements, password hashing, login checks, ownership checks, server-side validation, the four-plus related tables with full CRUD. These are the marked requirements.

---

## 3. PHP connection architecture (Module 5 builds, everyone uses)

### Files and their single job

| File | Job | Committed to Git? |
|---|---|---|
| `config/config.example.php` | Shows which settings exist (host, port, database, user, **empty** password, time zone) | Yes |
| `config/config.php` | The real values on each laptop (copied from the example) | **No** (`.gitignore`) |
| `includes/db.php` | Reads the config and creates **one** database connection for the request; applies the connection settings below; on failure shows a friendly message (never the password) | Yes |
| `includes/auth.php` | Starts the session with safe cookie settings; offers a "require login" check that redirects to the login page; gives the logged-in user's id | Yes |
| `includes/helpers.php` | Escape output for HTML; set and show flash messages | Yes |
| `includes/header.php` / `footer.php` | Page layout and navigation | Yes |

### What every page does, in order

```mermaid
sequenceDiagram
    participant B as Browser
    participant P as Module page (e.g. skill_add.php)
    participant A as includes/auth.php
    participant D as includes/db.php
    participant M as MariaDB

    B->>P: request (GET shows form, POST submits)
    P->>A: include; start session; require login
    A-->>B: redirect to login (if not logged in)
    P->>D: include; get the shared connection
    Note over P: POST: validate input on the server<br/>check the user owns the row
    P->>M: prepared statement + bound parameters
    M-->>P: rows / success / constraint error
    P-->>B: redirect with flash message (POST)<br/>or HTML with escaped output (GET)
```

### Settings the shared connection must apply (decisions D3, D4, D5)

| Setting | Why |
|---|---|
| Character set `utf8mb4` on the connection | Arabic text saved and read correctly |
| Errors raised as **exceptions** | A failed query cannot be silently ignored |
| Real (non-emulated) prepared statements (PDO) | The database itself separates SQL from data |
| Strict SQL mode for this connection (D3) | Invalid data is rejected, not silently changed |
| PHP time zone `Africa/Cairo` (D4) | Correct "now" for scheduling checks |

### Session settings `auth.php` must apply (see `ENVIRONMENT.md`)

| Setting | Value | Why |
|---|---|---|
| Cookie `httponly` | on | JavaScript cannot read the session cookie |
| Cookie `samesite` | `Lax` | Basic protection against cross-site form posts |
| Strict mode | on | PHP rejects session ids it did not create |
| Regenerate id | right after successful login (Module 1) | Prevents session fixation |

### Rules for module code using the connection

1. Include the shared files; **never** open a second connection inside a module.
2. Every query containing user input: prepare → bind → execute. No string-joined SQL.
3. The acting user's id comes from the **session**, never from a form field.
4. Ownership checks go in the WHERE clause (e.g. "… WHERE skill_id = ? AND user_id = ?") and the page checks how many rows changed.
5. After a successful POST, redirect (so refreshing does not resubmit).

---

## 4. Writing `database/schema.sql` (Module 5)

The design is final in `DATABASE_DESIGN.md`. Module 5 translates it into SQL. Every member should be able to read their own tables' part.

### Order of statements (parents before children)

| # | Table | Depends on |
|---|---|---|
| 1 | `users` | n/a |
| 2 | `categories` | n/a |
| 3 | `skills` | users, categories |
| 4 | `swap_requests` | skills, users |
| 5 | `availability` | users |
| 6 | `learning_sessions` | swap_requests |
| 7 | `reviews` | learning_sessions, users |

To make the script re-runnable, drop the tables first in **reverse** order (7 → 1).

### Checklist per table (what to translate from the design)

- [ ] Column names and types exactly as in §3 of the design
- [ ] `NOT NULL` where marked NN; defaults where listed
- [ ] `PRIMARY KEY` with auto increment
- [ ] Every `UNIQUE` from §8
- [ ] Every `FOREIGN KEY … REFERENCES …` from §2 with the `ON DELETE` rule from §4
- [ ] Every `CHECK` (day 0–6, end > start, duration 15–240, rating 1–5)
- [ ] `ENUM` values exactly as listed (lowercase)
- [ ] Indexes from §8
- [ ] `ENGINE=InnoDB` and `utf8mb4` / `utf8mb4_unicode_ci` on every table
- [ ] Foreign-key column types **identical** to the referenced column (both `INT UNSIGNED`), otherwise MariaDB refuses the key

### Official references for the syntax

- CREATE TABLE: <https://mariadb.com/kb/en/create-table/>
- Foreign keys and ON DELETE: <https://mariadb.com/kb/en/foreign-keys/>
- CHECK constraints: <https://mariadb.com/kb/en/constraint/>
- ENUM: <https://mariadb.com/kb/en/enum/>

### Review before the team relies on it

Import into a **scratch** database first (e.g. `skillswap_check`), then run `TEST_PLAN.md` DB-01 to DB-08. Only when all pass, import into `skillswap_db`.

---

## 5. `database/seed.sql` (Module 5)

Enough data for every module to test alone and for the demo:

| Data | Purpose |
|---|---|
| 5–6 categories | Dropdowns and filters (Module 2) |
| 3 users (A instructor, B learner, C outsider) with known demo passwords **hashed** with `password_hash()` | Logins; C is used for "not allowed" tests |
| 2–3 skills each for A and B | Browse/search; B can offer a skill in return |
| One request in each status: pending, accepted, rejected, cancelled | Module 3 lists; Module 4 needs the accepted one |
| A few availability slots for A | Module 4 schedule form |
| One scheduled and one completed session on the accepted request | Module 4 lists |
| One review on the completed session | Profile rating |

The demo passwords must be hashed values in the file. Generate each hash once with PHP and paste the result; never store the plain password in SQL. Write the plain demo passwords only in the README's "Demo accounts" section, clearly marked as local test accounts.
