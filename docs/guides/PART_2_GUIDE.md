# Part 2 Guide: Skills Management

**Member:** Mariam Mohamed Mohamed Abdelhamied Jaafer
**Folder:** `modules/2-skills/`
**Tables you own:** `skills` (write), `categories` (read; the list is in `database/seed.sql`)
**Shared code you use:** `includes/init.php`, `require_login()`, `current_user_id()`, `e()`, `verify_csrf()`, `require_post()`, `input_int()`, `flash_set()`, `redirect()`

---

## 1. Your files

| File | What it does | CRUD |
|---|---|---|
| `skills_functions.php` | All SQL and rules for skills; pages only call these functions | n/a |
| `skills_my.php` | "My skills" table with Edit / Hide-Show / Delete buttons and pending-request count | **R**ead |
| `skill_form.php` | One page for **add** (`skill_form.php`) and **edit** (`skill_form.php?id=5`) | **C**reate, **U**pdate |
| `skill_toggle.php` | Hide/show a skill (changes `is_active`), POST only | **U**pdate |
| `skill_delete.php` | Delete own skill, POST only | **D**elete |
| `skills_browse.php` | Public browse page with search box, category and level filters | **R**ead |
| `skills_search.php` | JSON endpoint used by the live search | **R**ead |
| `browse.js` | Live search: calls `skills_search.php` with `fetch()` and rebuilds the cards without reloading | n/a |
| `skill_view.php` | Skill details page; links to the instructor profile (Module 1) and "Request this skill" (Module 3) | **R**ead |
| `skills_of_user.php` | **Partial** included by Module 1's profile page: one user's active skills | **R**ead |

## 2. Your tables

**`categories`**: `category_id` (PK), `name` (UNIQUE). Six rows from the seed data.

**`skills`**

| Column | Rule |
|---|---|
| `skill_id` | PK, AUTO_INCREMENT |
| `user_id` | FK → `users`, **ON DELETE CASCADE** (the instructor) |
| `category_id` | FK → `categories`, **ON DELETE RESTRICT** (a category in use cannot be deleted) |
| `title` | VARCHAR(100), NOT NULL; **UNIQUE (`user_id`, `title`)**: the same person cannot list a title twice |
| `description` | TEXT, NULL |
| `level` | ENUM('beginner','intermediate','advanced') |
| `is_active` | TINYINT(1) DEFAULT 1, CHECK 0 or 1; 0 = hidden from browsing but history kept |
| `created_at` | DATETIME DEFAULT CURRENT_TIMESTAMP |

Indexes on `category_id`, `title` and `is_active` make browsing and searching fast.
Other modules point to skills: `swap_requests.skill_id` (CASCADE) and `swap_requests.offered_skill_id` (SET NULL).

## 3. Important functions (`skills_functions.php`)

| Function | How it works |
|---|---|
| `SKILL_LEVELS` (constant) | The three allowed levels; used by the form dropdown **and** the validation, so they always match the ENUM |
| `get_categories()` | Fixed `SELECT … ORDER BY name` (no user input, so no parameters needed) |
| `category_exists($id)` | Prepared COUNT; protects against a forged `category_id` |
| `get_skill($id)` | SELECT with **JOIN** to `categories` and `users` to get the category name and instructor name |
| `get_owned_skill($skillId, $userId)` | `WHERE skill_id = :id AND user_id = :uid`. This is the **ownership check** (rule R2): returns null if the skill is not yours |
| `get_user_skills($userId, $onlyActive)` | My skills plus a **subquery** counting pending requests for each skill |
| `validate_skill(...)` | Title 1–100, valid category, valid level, description ≤ 2000, and a duplicate-title check (friendly message before the UNIQUE key would fail) |
| `create_skill(...)` | INSERT; `user_id` comes from the **session**, never the form |
| `update_skill(...)` / `set_skill_active(...)` / `delete_skill(...)` | Every statement has `AND user_id = :uid` in the WHERE, so another user's skill can never be changed |
| `search_skills($keyword, $categoryId, $level, $limit)` | Builds the WHERE step by step. The keyword uses `LIKE :kw1` with `%…%`; `addcslashes($keyword, '%_\\')` escapes `%` and `_` typed by the user so they are normal characters, not wildcards. Only active skills (`is_active = 1`) |

### The live search (dynamic content, `browse.js`)

```
user types → 'input' event → wait 300 ms (debounce, so we don't call the server on every key)
   → fetch('skills_search.php?q=…&category=…&level=…')
   → server returns JSON {count, skills:[…]}
   → buildCard() creates elements with document.createElement + textContent
   → results replaced, count updated, URL updated with history.replaceState
```

- **Why `textContent` and not `innerHTML`?** A title like `<script>alert(1)</script>` is shown as text and never runs (tested).
- **Without JavaScript** the page still works: `skills_browse.php` reads `?q=&category=&level=` and prints the results on the server.

## 4. SQL used in your module (all prepared where input exists)

```sql
SELECT category_id, name FROM categories ORDER BY name;
SELECT COUNT(*) FROM categories WHERE category_id = :id;
SELECT s.*, c.name AS category_name, u.full_name AS instructor_name, u.city AS instructor_city
  FROM skills s JOIN categories c ON c.category_id = s.category_id JOIN users u ON u.user_id = s.user_id
  WHERE s.skill_id = :id;
SELECT * FROM skills WHERE skill_id = :id AND user_id = :uid;
SELECT s.*, c.name AS category_name,
       (SELECT COUNT(*) FROM swap_requests r WHERE r.skill_id = s.skill_id AND r.status = 'pending') AS pending_requests
  FROM skills s JOIN categories c ON c.category_id = s.category_id WHERE s.user_id = :uid ORDER BY s.created_at DESC;
SELECT COUNT(*) FROM skills WHERE user_id = :uid AND title = :title AND skill_id <> :id;
INSERT INTO skills (user_id, category_id, title, description, level) VALUES (:uid, :cat, :title, :descr, :level);
UPDATE skills SET title = :title, category_id = :cat, level = :level, description = :descr WHERE skill_id = :id AND user_id = :uid;
UPDATE skills SET is_active = :active WHERE skill_id = :id AND user_id = :uid;
DELETE FROM skills WHERE skill_id = :id AND user_id = :uid;
-- search (parts added only when the filter is used):
SELECT … FROM skills s JOIN categories c … JOIN users u … WHERE s.is_active = 1
  AND (s.title LIKE :kw1 OR s.description LIKE :kw2) AND s.category_id = :cat AND s.level = :level
  ORDER BY s.created_at DESC LIMIT 60;
```

## 5. شرح بالمصري

**الموديول بتاعك هو "إيه اللي ممكن يتعلّم".** أي مستخدم يقدر يضيف مهارات يعرف يعلّمها، والناس التانية تدوّر عليها.

- **إضافة وتعديل:** نفس الصفحة `skill_form.php`. لو مفيش `id` في اللينك يبقى إضافة، ولو فيه `?id=5` يبقى تعديل. في التعديل أول حاجة بنعملها `get_owned_skill()` عشان نتأكد إن المهارة دي بتاعتك. لو مش بتاعتك بيرجعك برسالة "مش بتاعتك".
- **أهم فكرة أمان عندك:** كل UPDATE وDELETE فيه `AND user_id = :uid`، وده رقمك من الـ session. يعني حتى لو حد غيّر الرقم في اللينك أو في الفورم، قاعدة البيانات مش هتلاقي صف يتعدّل. جرّبنا نعدّل ونمسح مهارة أحمد من حساب تاني والاتنين اترفضوا.
- **المسح والإخفاء:** المسح بـ POST بس ومعاه CSRF token، ولو حد فتح لينك المسح بـ GET بياخد 405. وفيه كمان "إخفاء" (`is_active = 0`): المهارة بتختفي من البحث بس مش بتتمسح، عشان الطلبات القديمة والريفيوهات تفضل موجودة.
- **مفيش عنوان مكرر:** نفس الشخص ما ينفعش يضيف نفس اسم المهارة مرتين، وده عن طريق `UNIQUE (user_id, title)` في الداتابيز. واحنا بنشيك قبلها في PHP عشان نطلّع رسالة واضحة بدل error.
- **البحث:** `search_skills()` بتبني جملة الـ SQL حتة حتة حسب الفلاتر المستخدمة، وكل قيمة بتتبعت كـ parameter. ولو حد كتب `%` في البحث بنعمل له escape عشان ما يتحسبش wildcard. جرّبنا نكتب `"; DROP TABLE skills; --` والنتيجة صفر نتائج والجدول سليم.
- **البحث اللحظي (Dynamic content):** ده المطلوب في الورقة: "dynamic content updates". أول ما تكتب، `browse.js` بيستنى 300 مللي ثانية، وبعدين يبعت `fetch()` لـ `skills_search.php` اللي بيرجع JSON، والكروت بتتبني من غير ما الصفحة تعمل reload. والنص بيتحط بـ `textContent` مش `innerHTML`، عشان لو حد كتب `<script>` في اسم المهارة ما يتنفذش.
- **الربط مع باقي الموديولز:** صفحة `skill_view.php` فيها لينك لبروفايل المدرّس (موديول 1) وزرار "Request this skill" اللي بيودّي لموديول 3. وملف `skills_of_user.php` جزء صغير بيتعرض جوه صفحة البروفايل بتاعة موديول 1.

## 6. English presentation script (about 2 minutes)

> "I implemented Module 2: skills management. It owns the `skills` table and reads the `categories` table.
> A logged-in user can add, edit, hide, show and delete their own skills. Add and edit share one page, `skill_form.php`. The main security rule is ownership: every update and delete query contains `AND user_id = :uid`, where the id comes from the session, so even if someone changes the id in the URL they cannot touch another user's skill. We tested that.
> Hiding a skill sets `is_active` to 0. It disappears from search but its history stays, which is better than deleting. A UNIQUE key on `user_id` and `title` stops duplicates, and I check it in PHP first to show a friendly message.
> Anyone can browse skills and filter by keyword, category and level. The search query is built step by step with bound parameters, and `%` and `_` are escaped so they are not wildcards.
> For dynamic content, `browse.js` listens to typing, waits 300 milliseconds, calls `skills_search.php` with `fetch`, receives JSON and rebuilds the cards without reloading the page. It uses `textContent`, so HTML in a title is never executed.
> My skill page links to the instructor's profile in Module 1 and to the request form in Module 3, and my partial shows a user's skills inside the profile page."

## 7. Questions the professor may ask

| Question | Answer |
|---|---|
| How do you prevent a user from editing someone else's skill? | `get_owned_skill()` before showing the form, and `AND user_id = :uid` (session id) in every UPDATE/DELETE. |
| Why is `user_id` not a hidden field in the form? | Hidden fields can be changed in the browser. The owner always comes from `$_SESSION`. |
| What is the difference between hide and delete? | Hide = `is_active = 0`, the row and its requests/reviews stay. Delete removes the row and CASCADE removes its requests. |
| Why can't the admin delete a category that is used? | `fk_skills_category` is ON DELETE RESTRICT (database test DB-04). |
| How is the search safe from SQL injection? | The keyword is a bound parameter (`LIKE :kw1`); only fixed SQL text is concatenated. |
| Why `addcslashes($keyword, '%_\\')`? | `%` and `_` are LIKE wildcards; escaping them makes a search for "50%" look for the real characters. |
| Why `:kw1` and `:kw2` instead of one `:kw` twice? | With real (non-emulated) prepared statements, PDO does not allow the same named placeholder twice. |
| What is debounce? | Waiting 300 ms after the last key press before calling the server, to avoid a request per letter. |
| What does `skills_search.php` return? | JSON `{"count": n, "skills": [...]}` with only the needed fields. |
| Why `textContent` instead of `innerHTML`? | `innerHTML` would run HTML/JS in a title (XSS); `textContent` inserts plain text. |
| Does the page work without JavaScript? | Yes, the form submits with GET and PHP prints the results. |
| Why is the level an ENUM? | Only three valid values; with strict SQL mode an invalid value is rejected (test DB-10). |
| What is the subquery in `get_user_skills()`? | It counts pending requests for each skill so the owner sees them in "My skills". |

## 8. Demonstration

1. As a visitor open **Browse skills** → type `guitar` → the cards change instantly (no reload). Change **Category** to Programming, **Level** to Beginner.
2. Click a skill → details page → instructor link and "Log in to request this skill".
3. Log in as `omar@skillswap.test` / `Demo@12345` (demo-only password, local testing) → **My skills** → his "Photoshop editing" is **Inactive** → click **Show** → search "photoshop" in Browse → it appears → **Hide** again.
4. **+ Add a skill**: submit empty → JavaScript messages; fill it in → saved. Try the same title again → "You already offer a skill with this title."
5. **Edit** it, then **Delete** it (confirmation dialog).
6. Security demo: while logged in as Omar open `skill_form.php?id=1` (Ahmed's skill) → redirected with "Skill not found, or it is not yours."
7. phpMyAdmin → `skills` → show `user_id`, `category_id`, `is_active`; **Structure → Relation view** shows the two foreign keys.
