# Part 5 Guide: Shared Frontend, Database & Integration

**Member:** Menna Amr Mohamed Mohamed Aboarab
**Your files:** `database/`, `config/`, `includes/`, `assets/`, `index.php`, `dashboard.php`
**You own:** the whole schema, the seed data, the PDO connection, sessions/security helpers, the layout, the CSS and shared JavaScript, and making all modules work as one system.

---

## 1. Your files

| File | What it does |
|---|---|
| `database/schema.sql` | Creates the 7 tables with PKs, 9 FKs, UNIQUE keys, CHECK constraints and indexes. Re-runnable (drops children first, creates parents first) |
| `database/seed.sql` | Demo data: 4 users (demo-only password `Demo@12345` for local testing, stored as a bcrypt hash), 6 categories, 8 skills, one request in each status, slots, 3 sessions, 2 reviews |
| `database/constraint_tests.sql` | 31 tests with expected results (accepted / rejected / value). Last run: **31/31 pass** |
| `config/config.example.php` | Settings template (committed to Git) |
| `config/config.php` | Real settings (git-ignored) |
| `config/.htaccess`, `includes/.htaccess`, `database/.htaccess` | `Require all denied`: these folders return **403** in the browser (tested) |
| `includes/init.php` | Loaded **first by every page**: config, time zone, helpers, DB, auth, error handler, secure session |
| `includes/db.php` | `db()`: one shared PDO connection; `now_sql()` |
| `includes/auth.php` | Secure session start, `current_user_id()`, `require_login()`, `require_guest()`, `login_user()`, `logout_user()` |
| `includes/helpers.php` | `e()`, `url()`, `redirect()`, `post_str()`, `input_int()`, flash messages, CSRF, display helpers |
| `includes/header.php`, `includes/footer.php` | Layout, navigation (changes when logged in), flash messages, scripts |
| `assets/css/style.css` | One responsive, mobile-first stylesheet |
| `assets/js/validation.js` | Shared client-side validation, confirm dialogs, character counters, mobile menu |
| `index.php` | Home page for visitors (latest skills) |
| `dashboard.php` | Logged-in summary reading data through Modules 2, 3 and 4 functions |

## 2. The database (`schema.sql`)

```
users ─┬─< skills >── categories
       │     │  └──────────────┐ (offered_skill_id, SET NULL)
       ├─< swap_requests >─────┘
       │        │
       ├─< availability
       │   learning_sessions >── swap_requests
       └─< reviews >── learning_sessions
```

| Foreign key | ON DELETE | Why |
|---|---|---|
| skills.user_id → users | CASCADE | A deleted user's skills go too |
| skills.category_id → categories | **RESTRICT** | A category in use cannot be deleted |
| swap_requests.skill_id → skills | CASCADE | |
| swap_requests.learner_id → users | CASCADE | |
| swap_requests.offered_skill_id → skills | **SET NULL** | Request survives; the offer is removed |
| availability.user_id → users | CASCADE | |
| learning_sessions.request_id → swap_requests | CASCADE | |
| reviews.session_id → learning_sessions | CASCADE | |
| reviews.reviewer_id → users | CASCADE | |

**Normalization (3NF):** every table has a single-column PK; every non-key column depends only on that key. Category names live only in `categories`; the instructor of a request comes from `skills`; session participants come from the request; ratings are averaged with `AVG()`, never stored.

**Every table:** `ENGINE=InnoDB` (needed for foreign keys and transactions) and `utf8mb4` / `utf8mb4_unicode_ci` (Arabic text; case-insensitive email uniqueness). Test DB-16 stores and reads back "أسماء".

**Real problem solved:** MariaDB refused a CHECK on `offered_skill_id` (error 1901: a column changed by a foreign-key action cannot be used in a CHECK). We removed that CHECK; PHP enforces the rule.

## 3. The PDO connection (`includes/db.php`)

```php
$pdo = new PDO($dsn, $user, $pass, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // every SQL error throws
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // rows as ['column' => value]
    PDO::ATTR_EMULATE_PREPARES   => false,                   // REAL prepared statements
]);
$pdo->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES,…'");  // decision D3
$pdo->exec("SET time_zone = '+02:00'");                      // offset computed by PHP, decision D4
```

- **`db()` uses a `static` variable**, so the connection is created once per request and every module reuses it.
- **DSN `charset=utf8mb4`**: Arabic is sent and received correctly.
- **Emulation off**: MariaDB receives the SQL and the values separately. This is real protection against SQL injection, not PHP string escaping.
- **Strict mode**: XAMPP's default mode would silently cut a too-long value or blank an invalid ENUM; strict mode makes it an error (tests DB-10, DB-10b).
- **Time zone**: `date_default_timezone_set('Africa/Cairo')` in `init.php`, and the DB connection gets the same offset, so PHP and SQL agree on "now".

## 4. Sessions and security (`includes/auth.php`, `includes/helpers.php`)

| Protection | Code | Tested |
|---|---|---|
| Session cookie not readable by JavaScript | `httponly => true` | `document.cookie` does not contain it |
| Cookie not sent on cross-site POST | `samesite => 'Lax'` | n/a |
| PHP rejects invented session ids | `session.use_strict_mode = 1` | n/a |
| New session id at login | `session_regenerate_id(true)` in `login_user()` | Code review |
| Protected pages | `require_login()` → redirect to login | 14 protected pages redirect as a visitor |
| CSRF | `csrf_token()` (random 64 hex chars in the session), `csrf_field()` in every POST form, `verify_csrf()` with `hash_equals()` | Missing or wrong token → **400** |
| Changes only by POST | `require_post()` | GET on delete → **405** |
| XSS | `e()` = `htmlspecialchars(ENT_QUOTES, 'UTF-8')` on every output | `<script>` titles shown as text |
| Friendly errors | `set_exception_handler()` in `init.php` logs the error and shows "Something went wrong" (details only when `debug` is true) | n/a |
| Secret folders | `.htaccess` | `config/`, `includes/`, `database/` → **403** |

**Flash messages:** `flash_set('success', '…')` stores a message in the session; `header.php` calls `flash_take()`, which shows and deletes it, so it appears exactly once after a redirect (Post/Redirect/Get pattern: refreshing never resubmits a form).

## 5. Frontend (`assets/`)

- **Mobile-first CSS**: base styles are for phones; `@media (min-width: 900px)` switches the menu to a row; grids go from 1 to 2, 3 or 4 columns. Tables are wrapped in `.table-wrap` with `overflow-x: auto`. Tested at 375 px.
- **CSS variables** (`--primary`, `--danger`, …) keep one consistent look across all modules. Status colors come from `.badge-pending`, `.badge-accepted` and so on, used by Modules 2, 3 and 4.
- **`validation.js`**: every `<form data-validate>` is checked on submit using the HTML attributes (`required`, `type="email"`, `minlength`, `maxlength`, `min`/`max`, `data-match`). Errors appear under each field; the first invalid field gets focus. `data-confirm` shows a confirm dialog; textareas with `maxlength` get a live counter; the **Menu** button opens the mobile navigation.
- **Why validate twice?** JavaScript is for the user's convenience; PHP is the real check, because a request can be sent without the page (we tested this with direct POSTs).

## 6. How the modules are integrated

```
every page:   require includes/init.php  →  require its module's *_functions.php
              → require_login() if needed → handle POST (verify_csrf, validate, call function, flash, redirect)
              → include header.php → HTML with e() → include footer.php
```

- **One connection, one session, one layout, one stylesheet** for all five modules.
- **Partials:** Module 1's `profile.php` includes Module 2's `skills_of_user.php` and Module 4's `reviews_section.php`.
- **Links:** skill page → request form (2→3); accepted request → schedule session (3→4); names → profile (all→1).
- **Dashboard** (`dashboard.php`) only **reads**, using `get_user_skills()` (M2), `count_pending_received()` and `get_received_requests()` (M3), `count_upcoming_sessions()`, `get_user_sessions()` and `get_rating_summary()` (M4). Tested: 3 skills, 1 pending, 2 upcoming, 5.0 for Ahmed, all matching the database.

## 7. شرح بالمصري

**انت "الأساس" اللي كل التيم واقف عليه.** أي صفحة في المشروع أول سطر فيها `require 'includes/init.php'`، والملف ده بيعمل 5 حاجات: يقرأ الإعدادات، يظبط التوقيت على القاهرة، يحمّل الدوال المشتركة، يجهّز الاتصال بالداتابيز، ويبدأ session آمنة.

- **الداتابيز:** 7 جداول، وكلها InnoDB عشان الـ foreign keys تشتغل، وutf8mb4 عشان العربي يتخزن صح.
  - كل علاقة ليها قرار يحصل إيه لما الأب يتمسح:
    - CASCADE: يتمسح معاه.
    - RESTRICT: ممنوع تمسحه، زي التصنيف اللي عليه مهارات.
    - SET NULL: الطلب يفضل والعرض بس يتشال.
  - عملنا 31 اختبار للداتابيز في `constraint_tests.sql` وكلهم نجحوا.
  - وقابلنا مشكلة حقيقية: MariaDB رفضت CHECK على عمود عليه `ON DELETE SET NULL`، فشلناه وخلّينا PHP هي اللي تتحقق.
- **الاتصال (`db.php`):** دالة `db()` بترجّع اتصال واحد بس للصفحة كلها (`static`). والإعدادات المهمة:
  - **EXCEPTION**: أي غلط في SQL يطلع error بدل ما يعدّي في السكوت.
  - **EMULATE_PREPARES = false**: الـ prepared statements حقيقية، يعني الداتابيز نفسها بتستلم الجملة لوحدها والبيانات لوحدها، وده اللي بيمنع SQL injection.
  - **strict mode**: لو حد بعت قيمة غلط، زي level اسمه expert، تترفض بدل ما تتخزن فاضية.
- **الأمان (`auth.php` و`helpers.php`):**
  - **الكوكي `httponly`**: الـ JavaScript ما يقدرش يقراها.
  - **`samesite=Lax`**: الكوكي ما تتبعتش مع POST جاي من موقع تاني.
  - **CSRF token**: رقم عشوائي في كل فورم، ولو مش مطابق السيرفر بيرد 400. جرّبناها.
  - **`require_post()`**: أي حاجة بتغيّر بيانات لازم تكون POST.
  - **`e()`**: أي كلام بيتعرض بيعدّي عليها، فلو حد كتب `<script>` يظهر كنص عادي.
  - **ملفات `.htaccess`**: بتقفل فولدرات `config` و`includes` و`database`، فلو حد فتحها من المتصفح ياخد 403.
- **الواجهة:**
  - **CSS واحد للموقع كله** ومعمول mobile-first: بنصمم للموبايل الأول، وبعدين `@media` تكبّر التصميم للشاشة الكبيرة.
  - **`validation.js`** بيقرأ attributes زي `required` و`minlength` من أي فورم عليه `data-validate`، ويطلّع الغلط تحت الخانة.
  - **بنتحقق مرتين**: الـ JavaScript للراحة بس، والـ PHP هو الحماية الحقيقية.
- **الربط (Integration):**
  - **الداشبورد بتاعتك** بتقرأ بس من دوال الموديولز التانية وما بتكتبش في جداولهم.
  - **رسائل الفلاش**: بتظهر مرة واحدة بعد الـ redirect، وده اسمه Post/Redirect/Get، عشان لو عملت refresh الفورم ما يتبعتش تاني.

## 8. English presentation script (about 2–3 minutes)

> "I was responsible for Module 5: the database, the shared PHP foundation, the frontend and integration.
> The database has seven InnoDB tables in third normal form, with nine foreign keys. Each foreign key has a deliberate delete rule: CASCADE for data that belongs to its parent, RESTRICT so a used category cannot be deleted, and SET NULL so a request survives when its offered skill is removed. CHECK constraints protect ratings, durations, days and times, and UNIQUE keys stop duplicate emails, duplicate skill titles and duplicate reviews. I wrote 31 database tests, and all of them pass.
> Every page starts by including `init.php`. It loads the configuration, sets the Cairo time zone, opens one shared PDO connection and starts a secure session. The connection uses exceptions, real prepared statements with emulation turned off so SQL injection is impossible, utf8mb4 for Arabic, and strict SQL mode so invalid data is rejected.
> For security, the session cookie is httponly and SameSite, every form has a CSRF token, data-changing actions require POST, all output is escaped with htmlspecialchars, and the config, includes and database folders are blocked from the browser.
> The frontend uses one mobile-first stylesheet and a shared validation script. Validation runs in the browser for convenience and again in PHP for security.
> Finally, the dashboard integrates the modules by reading from Modules 2, 3 and 4. We tested the whole flow end to end in the browser."

## 9. Questions the professor may ask

| Question | Answer |
|---|---|
| How many tables and how are they related? | Seven; users–skills 1:N, categories–skills 1:N, users↔skills M:N through swap_requests, request–sessions 1:N, session–reviews 1:N, users–availability 1:N. |
| Prove it is normalized. | Atomic columns (1NF), single-column keys (2NF), no transitive dependencies: instructor, participants, category names and averages are not duplicated (3NF). |
| Why InnoDB? | MyISAM ignores foreign keys; InnoDB enforces them and supports transactions. |
| What does `ATTR_EMULATE_PREPARES => false` change? | MariaDB does the preparing; the query and data travel separately. With emulation, PDO builds the SQL string itself. |
| Why strict SQL mode? | Without it MariaDB truncates bad data with only a warning; strict mode turns it into an error. |
| What is CSRF and how do you prevent it? | Another site making the user's browser send a POST to our site. We put a random session token in every form and check it with `hash_equals()`. |
| What is XSS and how do you prevent it? | Injecting a script into a page. Every output is escaped with `htmlspecialchars()`; JavaScript uses `textContent`. |
| Why `.htaccess` in config/includes/database? | So nobody can download the config, the SQL scripts or run include files directly (they return 403). |
| What is Post/Redirect/Get? | After a successful POST we redirect; the browser then does a GET, so refreshing does not resubmit the form. Flash messages carry the result. |
| What is mobile-first? | Base CSS targets small screens; `min-width` media queries add the desktop layout. |
| How do the modules communicate? | Shared session (`user_id`), shared `db()` connection, links with ids, partials included in the profile page, and the dashboard calling other modules' functions. |
| Where is the password for the database? | In `config/config.php`, which is in `.gitignore`; only `config.example.php` (empty password) is committed. |
| How did you test the database? | `constraint_tests.sql`: each test runs in a transaction that is rolled back, expecting "accepted", "rejected" or a value; 31/31 pass. |

## 10. Demonstration

1. phpMyAdmin → `skillswap_db` → **Designer** (or each table's **Relation view**) → show the 7 tables and their links.
2. Open `database/schema.sql` → explain one table with FKs, e.g. `swap_requests` (CASCADE vs SET NULL).
3. In phpMyAdmin **SQL** tab run `DELETE FROM categories WHERE category_id = 1;` → rejected by RESTRICT. (Safe: nothing is deleted.)
4. Open `http://localhost/skillswap/config/config.php` → **403 Forbidden**.
5. Open `includes/db.php` in the editor and explain the PDO options.
6. Show `docs/TEST_PLAN.md` → results table, and `constraint_tests.sql`.
7. Show the site at phone width (browser dev tools, F12 → device toolbar) → **Menu** button.
8. Log in as `ahmed@skillswap.test` / `Demo@12345` (demo-only password, local testing) → **Dashboard** numbers → click each card to show it leads into the other modules.
