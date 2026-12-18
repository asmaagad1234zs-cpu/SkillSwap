# Skill Swap

A web application where people exchange skills: anyone can offer skills they can teach, find skills they want to learn, send exchange requests, schedule learning sessions and review each other. Every user can be both an instructor and a learner.

Field Training final project, New Mansoura University, Faculty of Computer Science & Engineering, 2026/2027.

## Technologies

- **Frontend:** HTML5, CSS3 (responsive, mobile-first), vanilla JavaScript (no frameworks)
- **Backend:** PHP 8.2 with PDO (real prepared statements), sessions, `password_hash()`
- **Database:** MariaDB 10.11 (MySQL-compatible), 7 related InnoDB tables
- **Local server:** XAMPP 8.2 (Apache 2.4)

## Team and modules

Each member has a discussion guide in `docs/guides/`.

| # | Module | Member | Code | Guide |
|---|---|---|---|---|
| 1 | Authentication & User Profiles | Samaa Hassn Gaber Hassn Mohamed Seyaam | `modules/1-auth-profiles/` | [PART_1_GUIDE.md](docs/guides/PART_1_GUIDE.md) |
| 2 | Skills Management | Mariam Mohamed Mohamed Abdelhamied Jaafer | `modules/2-skills/` | [PART_2_GUIDE.md](docs/guides/PART_2_GUIDE.md) |
| 3 | Skill Exchange Requests | Maram Salem Abdelaziz Elsaied Salm Amera | `modules/3-exchange-requests/` | [PART_3_GUIDE.md](docs/guides/PART_3_GUIDE.md) |
| 4 | Availability, Learning Sessions & Reviews | Asmaa Abouelezayem Ahmed Gad | `modules/4-sessions-instructors/` | [PART_4_GUIDE.md](docs/guides/PART_4_GUIDE.md) |
| 5 | Shared Frontend, Database & Integration | Menna Amr Mohamed Mohamed Aboarab | `includes/`, `assets/`, `database/`, `config/`, `index.php`, `dashboard.php` | [PART_5_GUIDE.md](docs/guides/PART_5_GUIDE.md) |

## Project structure

```
skillswap/
├── index.php                  Home page for visitors (Module 5)
├── dashboard.php              Dashboard after login (Module 5)
├── assets/
│   ├── css/style.css          Shared responsive stylesheet (Module 5)
│   └── js/validation.js       Shared form validation, confirm dialogs, menu (Module 5)
├── config/
│   ├── config.example.php     Settings template (committed)
│   ├── config.php             Real settings - git-ignored, never committed
│   └── .htaccess              Blocks web access to this folder
├── database/
│   ├── schema.sql             Creates the 7 tables (keys, foreign keys, constraints)
│   ├── seed.sql               Demo data
│   ├── constraint_tests.sql   31 database tests (expected results documented)
│   └── .htaccess              Blocks web access to this folder
├── includes/                  Shared PHP used by every page (Module 5)
│   ├── init.php               Loaded first by every page
│   ├── db.php                 PDO connection
│   ├── auth.php               Secure session + login helpers
│   ├── helpers.php            Escaping, redirects, flash messages, CSRF
│   ├── header.php / footer.php
│   └── .htaccess
├── modules/
│   ├── 1-auth-profiles/       register, login, logout, profile, edit, password, delete
│   ├── 2-skills/              my skills, add/edit, hide/show, delete, browse + live search
│   ├── 3-exchange-requests/   send request, sent/received lists, accept/reject/cancel
│   ├── 4-sessions-instructors/ availability, schedule/reschedule, sessions, reviews
│   └── 5-frontend-db-integration/  notes (Module 5 code lives in the shared folders)
├── docs/                      Design, plan, test plan, environment, member guides
├── .gitignore
└── README.md
```

## How to install and run

### 1. Install XAMPP
Download XAMPP for Windows (PHP 8.2) from <https://www.apachefriends.org/> and install it to `C:\xampp`, with at least **Apache, MySQL, PHP and phpMyAdmin**.

### 2. Put the project in place
Copy (or `git clone`) this folder so that it is at:
```
C:\xampp\htdocs\skillswap
```

### 3. Start the servers
Open the **XAMPP Control Panel** and click **Start** next to **Apache** and **MySQL**. Both should turn green.

### 4. Create the database
1. Open <http://localhost/phpmyadmin>.
2. Create a database named **`skillswap_db`** with collation **`utf8mb4_unicode_ci`**.
3. Select it, open the **Import** tab and import `database/schema.sql`, then `database/seed.sql`.

`schema.sql` can be imported again at any time to reset the tables (it deletes their data).

### 5. Configure the connection
Copy `config/config.example.php` to `config/config.php` and set your values. XAMPP's defaults are already filled in:

| Setting | Value |
|---|---|
| Host | `127.0.0.1` |
| Port | `3306` |
| Database | `skillswap_db` |
| User | `root` |
| Password | *(empty)* |
| Time zone | `Africa/Cairo` |

### 6. Open the app
Go to <http://localhost/skillswap/>.

## Demo accounts (local testing only)

All seed accounts use the **demo-only password `Demo@12345`**. It exists only for local testing of the demo data in `database/seed.sql`, is stored as a bcrypt hash, and must never be used for a real account.

| Email | Role in the demo data |
|---|---|
| `ahmed@skillswap.test` | Instructor (PHP, JavaScript, Guitar); has pending, accepted and rejected requests; rating 5.0 |
| `mona@skillswap.test` | Learner of Ahmed's PHP skill; teaches English and Canva; rating 4.0 |
| `sara@skillswap.test` | Teaches Calculus and cooking; Ahmed is her learner |
| `omar@skillswap.test` | Outsider with one hidden skill; use him to show "not allowed" cases |

## Testing

- **Database:** `database/constraint_tests.sql` - 31 tests of keys, foreign keys, cascades and CHECK constraints. Last run: 31/31 passed.
- **Application:** `docs/TEST_PLAN.md` - test cases with the actual results recorded.

## Troubleshooting

| Problem | Fix |
|---|---|
| Apache will not start (port 80 busy) | Close Skype/IIS/other web servers, or change Apache's port in XAMPP → Apache → Config → `httpd.conf` |
| MySQL will not start (port 3306 busy) | Another MySQL/MariaDB is running; stop it in Windows Services |
| "Missing config/config.php" | Step 5 was skipped |
| "Access denied for user 'root'" | The password in `config/config.php` must match your MySQL root password |
| "Unknown database 'skillswap_db'" | Step 4 was skipped |
| "Invalid or expired form" | The page was open too long or cookies are blocked; refresh and submit again |
| Other errors | Look at `C:\xampp\apache\logs\error.log` |

## Security practices

- Every SQL statement that contains user input uses a **PDO prepared statement** with bound parameters (emulation off).
- Passwords are stored with **`password_hash()`** (bcrypt) and checked with **`password_verify()`**.
- **PHP sessions** with `httponly`, `SameSite=Lax`, strict mode, and a new session id after login.
- Every protected page calls `require_login()`; every change checks **ownership** in the SQL `WHERE` clause.
- Every form that changes data uses **POST + a CSRF token**.
- All output is escaped with **`htmlspecialchars()`**; live search inserts text with `textContent`.
- Validation in **both** the browser (JavaScript) and the server (PHP), plus database constraints.
- `config/`, `includes/` and `database/` are blocked from the web by `.htaccess`; real credentials are git-ignored.
