# Skill Swap: Modules, Responsibilities and Connections (planning draft)

Five modules, one per team member. Each module lives in its own folder under `modules/`.
Shared pieces (database connection, login check, page layout, CSS, JS helpers) are built once by Module 5 and **used** by everyone, so the five parts look and behave like one application.

| # | Module | Folder | Tables owned |
|---|---|---|---|
| 1 | Authentication & User Profiles | `modules/1-auth-profiles/` | `users` |
| 2 | Skills Management | `modules/2-skills/` | `categories`, `skills` |
| 3 | Skill Exchange Requests | `modules/3-exchange-requests/` | `swap_requests` |
| 4 | Availability, Learning Sessions & Reviews | `modules/4-sessions-instructors/` | `availability`, `learning_sessions`, `reviews` |
| 5 | Shared Frontend, Database Coordination & Integration | `includes/`, `assets/`, `database/`, `config/`, root pages | whole schema + seed data |

---

## Shared agreements (decide these together on day one)

These are **contracts between modules**. Write the agreed values here so nobody has to guess.

| Agreement | Proposed value | Agreed? |
|---|---|---|
| Session key that holds the logged-in user's id | `$_SESSION['user_id']` | ☐ |
| Session key for the user's display name | `$_SESSION['full_name']` | ☐ |
| File every page includes to get the database connection | `includes/db.php` | ☐ |
| File every protected page includes to require login | `includes/auth.php` | ☐ |
| Layout files | `includes/header.php`, `includes/footer.php` | ☐ |
| Database API | **PDO** recommended (D5 in `DATABASE_DESIGN.md`); mysqli if the team knows it better. One for everyone | ☐ |
| How success/error messages are passed between pages | a "flash" message stored in the session | ☐ |
| Page that users land on after login | `dashboard.php` | ☐ |
| Form method for anything that changes data | `POST` only (never change data on a GET link) | ☐ |
| URL style for linking to a record | `?id=123` | ☐ |

---

## Module 1: Authentication & User Profiles

**Responsibility:** who the user is.

- Register (validate input, reject a duplicate email, hash the password, insert the user).
- Log in (find by email, `password_verify()`, regenerate the session id, store the agreed session keys).
- Log out (destroy the session).
- View a profile (own profile and other users' public profiles).
- Edit own profile, change password (requires the current password), delete own account.

**Provides to others:**
- The logged-in user's id in the session, used by every other module to know who is acting.
- A public profile page that Module 2 links to (the instructor of a skill) and that Module 4 extends with the user's reviews and average rating.

**Uses from others:** Module 5's database connection, layout, CSS and JS validation helpers.

---

## Module 2: Skills Management

**Responsibility:** what can be taught.

- Add, edit, deactivate/activate and delete **own** skills.
- "My skills" list.
- Browse all active skills; search by keyword; filter by category and level.
- Skill details page (shows the instructor's name, linking to Module 1's profile page).
- Category list for dropdowns (seed data).
- **Dynamic content:** live search/filter on the browse page using JavaScript `fetch()` without a full page reload.

**Provides to others:**
- The skill details page, where Module 3 places the "Request this skill" button.
- The list of the user's own skills, which Module 3 uses for "offer a skill in return".

**Uses from others:** session user id (Module 1), connection/layout/helpers (Module 5).

---

## Module 3: Skill Exchange Requests

**Responsibility:** connecting a learner with an instructor.

- Send a request for a skill (optional message, optional skill offered in return).
- "Sent requests" list for the learner, "Received requests" list for the instructor, each with status.
- Instructor accepts or rejects a pending request; learner cancels a pending request.
- Enforce the business rules in `docs/DATABASE_DESIGN.md` §3.4 (no requesting your own skill, owner-only accept/reject, no duplicate pending requests).

**Provides to others:**
- **Accepted** requests, which are the starting point for Module 4's session scheduling.
- Pending-request counts for Module 5's dashboard.

**Uses from others:** skills (Module 2), session user id (Module 1), connection/layout/helpers (Module 5).

---

## Module 4: Availability, Learning Sessions & Reviews

**Responsibility:** when learning happens and how it went.

- Instructor availability: add, view, edit and delete weekly time slots.
- Schedule a session for an **accepted** request (date/time, duration, location or link); show the instructor's availability to help choose a time.
- "My sessions" list (as instructor and as learner); mark a session completed or cancelled; reschedule.
- After a completed session, each participant can write one review (1–5 stars and a comment), then edit or delete it.
- Show reviews and the average rating on a user's profile (a section included in Module 1's profile page).

**Provides to others:** upcoming sessions and average rating for Module 5's dashboard; the reviews section for Module 1's profile page.

**Uses from others:** accepted requests (Module 3), users (Module 1), connection/layout/helpers (Module 5).

---

## Module 5: Shared Frontend, Database Coordination & Integration

**Responsibility:** making five parts work as one system.

- **Database:** writes `database/schema.sql` (all tables, keys, constraints, from the agreed design) and `database/seed.sql` (categories and demo users/skills for the discussion). Keeps the schema in sync when other modules need a change.
- **Shared PHP:** database connection, login-required check, header/footer with navigation, small helpers (escaping output, flash messages).
- **Shared frontend:** one responsive stylesheet (mobile and desktop), reusable form styles, and a JavaScript file with client-side validation helpers that every module's forms use.
- **Root pages:** home/landing page and the logged-in dashboard (summarizing data from Modules 2, 3 and 4).
- **Integration:** checks that links between modules work, runs the full end-to-end test (see `TEAM_TASKS.md`), and maintains `README.md`.

**Provides to others:** everything in the "Shared agreements" table above.

---

## Ownership matrix (one owner per file and per table)

Every page, partial and table has **exactly one owner**. "Reads" means the module may SELECT from a table in a JOIN; only the owner INSERTs, UPDATEs or DELETEs.

### Tables

| Table | Writes (owner) | Reads |
|---|---|---|
| `users` | Module 1 | 2, 3, 4, 5 (names, for display) |
| `categories` | Module 2 (decides the list; Module 5 puts it in `seed.sql`) | 5 |
| `skills` | Module 2 | 1 (via Module 2's partial), 3, 4, 5 |
| `swap_requests` | Module 3 | 4, 5 |
| `availability` | Module 4 | n/a |
| `learning_sessions` | Module 4 | 5 |
| `reviews` | Module 4 | 1 (via Module 4's partial), 5 |

### Places where two modules meet, and who owns what

| Meeting point | Owner of the page | What the other module provides | How they connect |
|---|---|---|---|
| Profile page shows the user's skills | Module 1 (`profile.php`) | Module 2 owns a small **partial** that lists one user's skills | Module 1's page `include`s Module 2's partial and passes the profile's user id |
| Profile page shows reviews and average rating | Module 1 (`profile.php`) | Module 4 owns the **reviews partial** | Same as above |
| "Request this skill" on the skill page | Module 2 (`skill_view.php`) | Module 3 owns `request_send.php` (the form and all its checks) | Module 2's page only **links** to it with `?skill_id=` |
| "Offer a skill in return" dropdown | Module 3 | Module 3 runs its own read-only SELECT on `skills` for the learner | No code shared |
| "Schedule a session" from an accepted request | Module 3 (`requests_*.php` lists) | Module 4 owns `session_schedule.php` | Module 3's list **links** to it with `?request_id=` when status is `accepted` |
| Instructor name links | Modules 2, 3, 4 | Module 1 owns `profile.php` | Plain links `profile.php?id=` |
| Navigation menu | Module 5 (`header.php`) | Each module tells Module 5 its page names | Module 5 adds the links |
| Dashboard counts | Module 5 (`dashboard.php`) | n/a | Read-only SELECTs on other modules' tables |
| `schema.sql`, `seed.sql` | Module 5 | Each module reviews its own tables' section | Schema changes are requested from Module 5 |

### What is deliberately **not** shared

- No module writes another module's tables.
- No page is edited by two people. A partial (an included file) belongs to the module that owns the data it shows.
- Each module's validation is done in its own PHP files; Module 5 only provides the reusable helper functions.

---

## How a full Skill Swap flows through the modules

```mermaid
flowchart LR
    A["Register / Log in<br/>(Module 1)"] --> B["Add a skill<br/>(Module 2)"]
    B --> C["Another user browses<br/>and opens the skill<br/>(Module 2)"]
    C --> D["Sends a request<br/>(Module 3)"]
    D --> E{"Instructor<br/>accepts?<br/>(Module 3)"}
    E -- "Rejected" --> X["Request closed"]
    E -- "Accepted" --> F["Schedule a session<br/>using availability<br/>(Module 4)"]
    F --> G["Session completed<br/>(Module 4)"]
    G --> H["Both write reviews<br/>shown on profiles<br/>(Modules 4 + 1)"]
    S["Shared layout, CSS, JS,<br/>DB connection, auth check<br/>(Module 5)"] -.-> A & B & D & F
```

---

## Rules that keep modules independent

1. **Only touch your own folder** (plus agreed shared files through Module 5). If you need a change in a shared file, ask Module 5.
2. **Only write to your own tables.** Reading another module's tables in a JOIN is fine.
3. **Schema changes go through Module 5**, so `schema.sql` stays the single source of truth.
4. **Link, don't copy:** if you need another module's page, link to it instead of rewriting it.
5. Each member must be able to explain every line in their folder at the discussion.
