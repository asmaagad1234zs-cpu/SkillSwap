# Part 1 Guide: Authentication & User Profiles

**Member:** Samaa Hassn Gaber Hassn Mohamed Seyaam
**Folder:** `modules/1-auth-profiles/`
**Table you own (write):** `users`
**Shared code you use (written by Module 5, you must understand it):** `includes/auth.php` (`login_user`, `logout_user`, `require_login`, `require_guest`), `includes/helpers.php` (`e`, `verify_csrf`, `flash_set`, `redirect`)

---

## 1. Your files

| File | What it does | CRUD |
|---|---|---|
| `auth_functions.php` | All SQL and business rules for users. Pages call these functions; there is **no SQL inside the pages** (logic separated from presentation) | n/a |
| `register.php` | Registration form → validates → creates the user → logs them in | **C**reate |
| `login.php` | Login form → checks email + password → starts the logged-in session | n/a |
| `logout.php` | Ends the session (POST only) | n/a |
| `profile.php` | Shows a profile (`profile.php` = mine, `profile.php?id=4` = someone else). Includes Module 2's skills partial and Module 4's reviews partial | **R**ead |
| `profile_edit.php` | Edit my name, email, city, bio | **U**pdate |
| `change_password.php` | Change password (needs the current one) | **U**pdate |
| `delete_account.php` | Delete my account (needs my password) | **D**elete |

## 2. The `users` table

| Column | Type | Why |
|---|---|---|
| `user_id` | INT UNSIGNED, AUTO_INCREMENT, **PK** | Unique id of each person |
| `full_name` | VARCHAR(100) NOT NULL | |
| `email` | VARCHAR(150) NOT NULL, **UNIQUE** | Login name; UNIQUE + case-insensitive collation = no two accounts with the same email |
| `password_hash` | VARCHAR(255) NOT NULL | Output of `password_hash()`, never the real password. 255 because PHP recommends room for future algorithms |
| `bio`, `city` | TEXT / VARCHAR(100), NULL | Optional |
| `created_at` | DATETIME DEFAULT CURRENT_TIMESTAMP | Filled by the database |
| `updated_at` | DATETIME NULL | Set by `update_profile()` and `change_password()` |

Other tables point to `users` with foreign keys and **ON DELETE CASCADE**, so deleting a user deletes their skills, requests, slots, sessions and reviews automatically.

## 3. Important functions (`auth_functions.php`)

| Function | How it works |
|---|---|
| `find_user_by_email($email)` | Prepared `SELECT … WHERE email = :email`. Returns the row or `null` |
| `get_user($id)` | Prepared SELECT of the public profile fields |
| `email_in_use($email, $exceptUserId)` | `SELECT COUNT(*) … WHERE email = :email AND user_id <> :except`. The "except" part lets a user keep their own email when editing (rule R1) |
| `validate_registration(...)` | Server-side checks: name 1–100 chars, `filter_var(FILTER_VALIDATE_EMAIL)`, email not used, password ≥ 8 (`PASSWORD_MIN_LENGTH`), confirmation matches. Returns an **array of error messages** |
| `create_user($name, $email, $password)` | `INSERT` with `password_hash($password, PASSWORD_DEFAULT)` (bcrypt + random salt). Returns `lastInsertId()` |
| `attempt_login($email, $password)` | Finds the user, then `password_verify()`. Returns `null` for **both** "no such email" and "wrong password", so attackers cannot discover which emails exist |
| `validate_profile(...)` / `update_profile(...)` | Same idea for the edit form; UPDATE uses `WHERE user_id = :id` with the id **from the session** |
| `change_password($id, $current, $new, $confirm)` | Verifies the current password with `password_verify()`, validates the new one, stores a new hash |
| `delete_user($id, $password)` | Verifies the password, then `DELETE FROM users WHERE user_id = :id`; CASCADE removes the rest |

### How a page uses them (example: `register.php`)

1. `require_once includes/init.php` (session, DB, helpers) and `auth_functions.php`
2. `require_guest()`: logged-in users are sent to the dashboard
3. If the request is **POST**: `verify_csrf()` → read fields with `post_str()` → email to lowercase → `validate_registration()`
4. No errors → `create_user()` → `login_user()` (new session id + session keys) → flash message → `redirect('dashboard.php')`
5. Errors → show them in a list and refill the form (values escaped with `e()`)

### Login flow (`login.php` + `includes/auth.php`)

```
form POST → verify_csrf() → attempt_login()
   └─ null  → "The email or password is incorrect."
   └─ user → login_user(id, name):
               session_regenerate_id(true)   // new id → prevents session fixation
               $_SESSION['user_id'] = id
               $_SESSION['full_name'] = name
           → redirect to dashboard
```

Every protected page in every module starts with `require_login()`, which checks `$_SESSION['user_id']`.

## 4. SQL used in your module (all prepared)

```sql
SELECT user_id, full_name, email, password_hash FROM users WHERE email = :email;
SELECT user_id, full_name, email, bio, city, created_at, updated_at FROM users WHERE user_id = :id;
SELECT COUNT(*) FROM users WHERE email = :email AND user_id <> :except;
INSERT INTO users (full_name, email, password_hash) VALUES (:name, :email, :hash);
UPDATE users SET full_name = :name, email = :email, city = :city, bio = :bio, updated_at = :now WHERE user_id = :id;
SELECT password_hash FROM users WHERE user_id = :id;
UPDATE users SET password_hash = :hash, updated_at = :now WHERE user_id = :id;
DELETE FROM users WHERE user_id = :id;
```

## 5. شرح بالمصري

**الموديول بتاعك هو "مين المستخدم".** أي حد يدخل الموقع لازم يعمل حساب ويسجل دخول، وكل الموديولز التانية بتعتمد عليك عشان تعرف مين اللي عامل login.

- **التسجيل (`register.php`):** المستخدم بيكتب اسمه وإيميله والباسورد مرتين. بنتحقق من البيانات مرتين: مرة في المتصفح بالـ JavaScript عشان يشوف الغلط بسرعة، ومرة في السيرفر بالـ PHP في `validate_registration()`. ليه مرتين؟ لأن أي حد يقدر يقفل الـ JavaScript أو يبعت الطلب بنفسه، فالسيرفر هو الحارس الحقيقي.
- **الباسورد عمره ما بيتخزن زي ما هو.** بنستخدم `password_hash()` اللي بتطلع حاجة شبه `$2y$10$...` (bcrypt)، ومعاها salt عشوائي، فلو اتنين عندهم نفس الباسورد الـ hash بيطلع مختلف. وعند الدخول بنستخدم `password_verify()` اللي بتقارن الباسورد اللي اتكتب بالـ hash.
- **الدخول (`login.php`):** لو الإيميل مش موجود أو الباسورد غلط بنقول نفس الرسالة: "الإيميل أو الباسورد غلط"، عشان محدش يعرف مين مسجل عندنا. ولو الدخول نجح بنعمل `session_regenerate_id` عشان نغيّر رقم الـ session، وده بيحمي من حاجة اسمها session fixation. بعدها بنحط `user_id` و`full_name` في `$_SESSION`.
- **الخروج (`logout.php`):** بيشتغل بـ POST بس (زرار، مش لينك) ومعاه CSRF token، عشان موقع تاني ما يقدرش يطلّعك من حسابك بلينك.
- **البروفايل:** `profile.php` من غير id بيعرض بروفايلك انت، ولو فيه `?id=4` بيعرض بروفايل حد تاني من غير زراير تعديل. الصفحة دي بتاعتك، بس جواها بنعمل `include` لجزء الـ skills من موديول 2 وجزء الريفيوهات من موديول 4.
- **التعديل:** أهم نقطة إن رقم المستخدم اللي بنعدّله **جاي من الـ session مش من الفورم**. جرّبنا نبعت `user_id=1` في الفورم والنتيجة إن الكود تجاهله وعدّل الحساب بتاعنا احنا بس.
- **تغيير الباسورد:** لازم يكتب الباسورد القديم الأول.
- **مسح الحساب:** لازم يكتب الباسورد، وبعدها قاعدة البيانات بتمسح كل حاجته لوحدها بسبب `ON DELETE CASCADE`.
- **كل الـ SQL معمول بـ prepared statements** بـ `:email` و`:id`، يعني البيانات بتتبعت لوحدها بعيد عن جملة الـ SQL، فمستحيل حد يعمل SQL injection. جرّبنا نكتب `' OR '1'='1` في الإيميل والدخول اترفض عادي.

## 6. English presentation script (about 2 minutes)

> "I implemented Module 1: authentication and user profiles. It manages the `users` table.
> When a user registers, the form is validated twice: in the browser with JavaScript for a quick message, and on the server in `validate_registration()`, because client-side checks can be bypassed. The password is never stored. I store `password_hash()`, which uses bcrypt with a random salt, and at login I use `password_verify()`.
> Login returns the same error for an unknown email and a wrong password, so nobody can discover which emails are registered. After a successful login I call `session_regenerate_id()` to prevent session fixation, and I store the user id in the session. Every protected page in the project calls `require_login()`, which checks that session value.
> All queries are prepared statements with named parameters, so SQL injection is not possible. When editing a profile, the user id always comes from the session, never from the form, so a user cannot edit someone else's account.
> Users can view, edit, change their password and delete their account. Deleting uses foreign keys with ON DELETE CASCADE, so their skills, requests and sessions are removed automatically.
> My profile page also connects to two other modules: it includes the skills list from Module 2 and the reviews section from Module 4."

## 7. Questions the professor may ask

| Question | Answer |
|---|---|
| Why not store the password with MD5 or SHA1? | They are fast and unsalted, so they can be cracked with precomputed tables. `password_hash()` uses bcrypt, which is slow on purpose and adds a random salt. |
| What is a salt? | Random data added before hashing, so two equal passwords give different hashes. It is stored inside the hash string, so `password_verify()` can use it. |
| Why `VARCHAR(255)` for the hash? | PHP recommends 255 so stronger future algorithms fit; bcrypt itself is 60 characters. |
| What is a prepared statement and why use it? | The SQL is sent with placeholders (`:email`) and the data is sent separately, so input can never change the SQL. That prevents SQL injection. |
| Show me one prepared statement. | `find_user_by_email()`: `prepare('SELECT … WHERE email = :email')` then `execute([':email' => $email])`. |
| Why the same message for wrong email and wrong password? | So attackers cannot find out which emails have accounts (user enumeration). |
| What does `session_regenerate_id(true)` do? | Gives the session a new id after login and deletes the old one, so an attacker who knew the old id cannot use it (session fixation). |
| How does another page know who is logged in? | `$_SESSION['user_id']`, read through `current_user_id()`; `require_login()` redirects if it is missing. |
| Can I edit another user by changing the id? | No. The UPDATE uses the id from the session. We tested sending `user_id=1` in the form; it was ignored. |
| What happens to a user's data when they delete the account? | `DELETE FROM users` triggers ON DELETE CASCADE on skills, requests, availability, sessions and reviews. |
| Why is logout a POST form and not a link? | A link could be triggered by another website (an image or link). POST plus the CSRF token makes sure the user really clicked it. |
| What is the CSRF token? | A random value stored in the session and put in every form; the server rejects a POST whose token does not match (`verify_csrf()`). |
| How do you stop `<script>` in a name? | Every output goes through `e()` = `htmlspecialchars()`, so it is shown as text. |
| How is the email unique even with capital letters? | We store it in lowercase, and the column collation `utf8mb4_unicode_ci` compares case-insensitively; the UNIQUE key rejects `MONA@…` if `mona@…` exists (database test DB-08b). |

## 8. Demonstration (do it in this order)

1. Open `http://localhost/skillswap/` → click **Sign up**.
2. Click **Create account** with empty fields → show the red messages (JavaScript validation).
3. Type a 5-character password and a different confirmation → show the messages.
4. Register correctly (e.g. your own name) → you land on the dashboard, name in the header.
5. Open phpMyAdmin → `skillswap_db` → `users` → show the `password_hash` starts with `$2y$10$`.
6. Click **Log out** → try `http://localhost/skillswap/dashboard.php` → redirected to login.
7. Log in with a wrong password → generic message. Log in with `ahmed@skillswap.test` / `Demo@12345` (demo-only password, local testing).
8. Click your name → profile with skills and reviews (5.0 rating) → **Edit profile** → change city → saved.
9. **Change password** with a wrong current password → refused.
10. Open `profile.php?id=2` → Mona's profile, no edit buttons.
11. (Optional) Register a throwaway account and **Delete account** → show it disappeared in phpMyAdmin.
