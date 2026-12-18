# Skill Swap: Development Environment

The environment used to develop and test the project, and the configuration points the code takes care of.

**Date of checks:** 18 December 2026

## Software

| Component | Version | Default XAMPP location |
|---|---|---|
| XAMPP | 8.2.37 (Control Panel 3.3.1) | `C:\xampp` |
| Apache | 2.4.72 (Win64), OpenSSL 3.5.10 | `C:\xampp\apache` |
| PHP | 8.2.37 | `C:\xampp\php` |
| MariaDB | 10.11.20 | `C:\xampp\mysql` |
| phpMyAdmin | 5.2.3 | `C:\xampp\phpMyAdmin` |
| Git for Windows | 2.56.1.2 | n/a |

The project folder is `C:\xampp\htdocs\skillswap` and opens at `http://localhost/skillswap/`.

## Environment checks

| # | Check | Method | Result |
|---|---|---|---|
| E1 | Apache running | XAMPP Control Panel shows Apache on ports 80 and 443 | Pass |
| E2 | MariaDB running | XAMPP Control Panel shows MySQL on port 3306 | Pass |
| E3 | `localhost` serves pages | `http://localhost/dashboard/` shows "Welcome to XAMPP for Windows 8.2.37" | Pass |
| E4 | PHP executes | A temporary PHP test page (not part of the project) printed PHP 8.2.37 | Pass |
| E5 | `mysqli` and `pdo_mysql` enabled | Reported loaded by PHP; both `extension=` lines active in `php.ini` | Pass |
| E6 | `password_hash()` available | Reported by PHP | Pass |
| E7 | PHP → MariaDB with prepared statements | A temporary test page ran a prepared INSERT and SELECT on a throwaway database | Pass |
| E8 | phpMyAdmin works | Opened `http://localhost/phpmyadmin`, listed and created databases | Pass |
| E9 | Project database exists | `skillswap_db` with collation `utf8mb4_unicode_ci` | Pass |
| E10 | Git installed | Git for Windows 2.56.1.2 installed | Pass |
| E11 | Git repository | `git init` and `git status` run in the project folder: branch `main` | Pass |

## Configuration points and how the code handles them

XAMPP's default settings were read from `my.ini` and `php.ini`. Instead of asking every team member to edit those files, the project's shared code (Module 5) applies safe settings at runtime, so the application behaves the same on every computer.

| Setting | XAMPP default | Risk with the default | Handled in |
|---|---|---|---|
| `sql_mode` | `NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION` (not strict) | Invalid data truncated with only a warning | `includes/db.php` sets `STRICT_ALL_TABLES` for every connection |
| `date.timezone` | `Europe/Berlin` | Wrong times for Egypt | `config/config.php` → `Africa/Cairo`, applied in `includes/init.php`; the same offset is given to the database connection in `includes/db.php` |
| `session.use_strict_mode` | `0` | PHP accepts session ids it did not create | `includes/auth.php` enables it |
| `session.cookie_httponly` | off | JavaScript could read the session cookie | `includes/auth.php` sets `httponly` |
| `session.cookie_samesite` | empty | Cookie sent on cross-site requests | `includes/auth.php` sets `Lax` |
| `display_errors` | `On` | Technical details shown to users | `includes/init.php` shows a friendly error page; details only when `debug` is `true` in the config |
| Database `root` password | empty | Fine only for local development | Real values live in `config/config.php`, which is git-ignored; only `config/config.example.php` is shared |
