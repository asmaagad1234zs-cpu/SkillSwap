# Part 3 Guide: Skill Exchange Requests

**Member:** Maram Salem Abdelaziz Elsaied Salm Amera
**Folder:** `modules/3-exchange-requests/`
**Table you own:** `swap_requests`
**Tables you read:** `skills`, `users`
**Shared code you use:** `require_login()`, `current_user_id()`, `require_post()`, `verify_csrf()`, `input_int()`, `post_str()`, `status_badge()`, `format_datetime()`, `flash_set()`, `redirect()`, `e()`

---

## 1. Your files

| File | What it does | CRUD |
|---|---|---|
| `requests_functions.php` | All SQL and rules R3–R6 for requests | n/a |
| `request_send.php` | Form opened from a skill page (`?skill_id=1`): message + optional skill offered in return | **C**reate |
| `requests_received.php` | Requests for **my** skills (I am the instructor): Accept / Reject while pending, "Schedule session" when accepted | **R**ead |
| `requests_sent.php` | Requests **I** sent (I am the learner): Cancel while pending, "Schedule session" when accepted | **R**ead |
| `request_action.php` | Receives POST `action=accept/reject/cancel` and calls the right function | **U**pdate |
| `requests_tabs.php` | Small partial: the two tab buttons (Received / Sent) | n/a |

There is no hard delete: **cancel** acts as a soft delete, so both users keep a history.

## 2. The `swap_requests` table

| Column | Rule |
|---|---|
| `request_id` | PK |
| `skill_id` | FK → `skills`, ON DELETE CASCADE (the skill the learner wants) |
| `learner_id` | FK → `users`, ON DELETE CASCADE (who sent it) |
| `offered_skill_id` | FK → `skills`, **ON DELETE SET NULL**, nullable (a skill offered in return; if it is deleted the request stays) |
| `message` | VARCHAR(500), NULL |
| `status` | ENUM('pending','accepted','rejected','cancelled') DEFAULT 'pending' |
| `created_at` / `responded_at` | DATETIME; `responded_at` set on accept/reject |

**Where is the instructor?** Not stored. The instructor is `skills.user_id` of the requested skill, found with a JOIN. Storing it again would be redundant (3NF): if it were stored, it could disagree with the skill's owner.

**Many-to-many:** users ↔ skills are connected through `swap_requests` (one user can request many skills; one skill can be requested by many users).

Indexes `(skill_id, status)` and `(learner_id, status)` make the two lists fast.

## 3. Business rules and where they are enforced

| Rule | Code |
|---|---|
| R3: cannot request your own skill or an inactive one | `get_requestable_skill()` (only `is_active = 1`) + `validate_request()` compares the owner with the learner |
| R4: the offered skill must be yours | `validate_request()` checks the id is in `get_offerable_skills($learnerId)` |
| R5: only one **pending** request per learner per skill | `has_pending_request()`. Not a UNIQUE key, because old rejected/cancelled requests for the same skill are allowed |
| R6: only the skill owner accepts/rejects; only the learner cancels; only while pending | Inside the SQL WHERE of `respond_to_request()` and `cancel_request()` |

**Note:** we first tried a CHECK constraint `offered_skill_id <> skill_id` in the database. MariaDB refused it (error 1901) because that column is changed automatically by `ON DELETE SET NULL`. So the rule lives in PHP. This is a real problem we hit and solved during testing.

## 4. Important functions (`requests_functions.php`)

| Function | How it works |
|---|---|
| `get_requestable_skill($id)` | SELECT skill + owner name, only if `is_active = 1` |
| `get_offerable_skills($learnerId)` | The learner's own active skills (for the dropdown) |
| `has_pending_request($learnerId, $skillId)` | COUNT with `status = 'pending'` |
| `validate_request(...)` | Returns a list of errors for R3, R4, R5 and message length |
| `create_request(...)` | INSERT with `status 'pending'`, `learner_id` from the session |
| `get_sent_requests($userId)` | JOIN skills + users (instructor) + **LEFT JOIN** skills again as `o` for the offered skill (LEFT because it may be NULL) |
| `get_received_requests($userId)` | Same idea, filtered by `s.user_id = me`; pending ones first: `ORDER BY (r.status = 'pending') DESC` |
| `respond_to_request($requestId, $instructorId, $accept)` | **UPDATE with JOIN**: `UPDATE swap_requests r JOIN skills s … SET r.status = … WHERE r.request_id = :rid AND s.user_id = :uid AND r.status = 'pending'`. Returns `rowCount() === 1`. If you are not the owner or it is not pending, 0 rows change → error message |
| `cancel_request($requestId, $learnerId)` | `UPDATE … WHERE request_id = :rid AND learner_id = :lid AND status = 'pending'` |
| `count_pending_received($userId)` | Used by the dashboard (Module 5) |

## 5. SQL used in your module

```sql
SELECT s.skill_id, s.title, s.user_id, u.full_name AS instructor_name
  FROM skills s JOIN users u ON u.user_id = s.user_id WHERE s.skill_id = :id AND s.is_active = 1;
SELECT skill_id, title FROM skills WHERE user_id = :uid AND is_active = 1 ORDER BY title;
SELECT COUNT(*) FROM swap_requests WHERE learner_id = :lid AND skill_id = :sid AND status = 'pending';
INSERT INTO swap_requests (skill_id, learner_id, offered_skill_id, message, status) VALUES (:sid, :lid, :offered, :msg, 'pending');
SELECT r.*, s.title AS skill_title, s.user_id AS instructor_id, u.full_name AS instructor_name, o.title AS offered_title
  FROM swap_requests r JOIN skills s ON s.skill_id = r.skill_id JOIN users u ON u.user_id = s.user_id
  LEFT JOIN skills o ON o.skill_id = r.offered_skill_id WHERE r.learner_id = :uid ORDER BY r.created_at DESC;
SELECT r.*, s.title AS skill_title, u.full_name AS learner_name, o.title AS offered_title
  FROM swap_requests r JOIN skills s ON s.skill_id = r.skill_id JOIN users u ON u.user_id = r.learner_id
  LEFT JOIN skills o ON o.skill_id = r.offered_skill_id WHERE s.user_id = :uid
  ORDER BY (r.status = 'pending') DESC, r.created_at DESC;
UPDATE swap_requests r JOIN skills s ON s.skill_id = r.skill_id SET r.status = :status, r.responded_at = :now
  WHERE r.request_id = :rid AND s.user_id = :uid AND r.status = 'pending';
UPDATE swap_requests SET status = 'cancelled' WHERE request_id = :rid AND learner_id = :lid AND status = 'pending';
SELECT COUNT(*) FROM swap_requests r JOIN skills s ON s.skill_id = r.skill_id WHERE s.user_id = :uid AND r.status = 'pending';
```

## 6. شرح بالمصري

**الموديول بتاعك هو اللي بيوصّل الطالب بالمدرّس.**

- **إرسال الطلب:** من صفحة المهارة (موديول 2) فيه زرار "Request this skill" بيفتح `request_send.php?skill_id=1`. المستخدم يكتب رسالة، واختياري يعرض مهارة من مهاراته في المقابل، وده معنى "swap" (تبادل).
- **القواعد اللي بنمنعها:**
  - ما ينفعش تطلب مهارتك انت (R3).
  - ما ينفعش تعرض مهارة مش بتاعتك (R4): جرّبنا نبعت رقم مهارة أحمد كأنها بتاعتنا واترفضت.
  - ما ينفعش تبعت طلبين pending لنفس المهارة (R5). بس لو الطلب القديم اتلغى أو اترفض عادي تبعت تاني، وعشان كده ما استخدمناش UNIQUE في الداتابيز.
- **ليه المدرّس مش متخزّن في الجدول؟** لأنه معروف أصلاً من المهارة (`skills.user_id`). لو خزّناه مرتين ممكن يحصل تعارض، وده ضد الـ normalization (3NF). بنجيبه بـ JOIN.
- **القبول والرفض:** أحلى حتة عندك هي `UPDATE ... JOIN`. جملة واحدة بتتأكد من 3 حاجات مع بعض: إن الطلب ده موجود، وإن المهارة بتاعتك انت، وإن حالته لسه pending. لو أي واحدة غلط عدد الصفوف المتغيّرة هيبقى صفر (`rowCount() = 0`)، فبنطلّع رسالة "مش مسموح". جرّبنا نقبل طلب على مهارة أحمد من حساب تاني واترفض.
- **الإلغاء:** الطالب بس هو اللي يلغي، وطول ما الطلب لسه pending.
- **الصفحتين:** "Received" دي الطلبات اللي جاتلي كمدرّس، و"Sent" دي اللي أنا بعتها كطالب. والطلب المقبول بيظهر جنبه زرار "Schedule session" اللي بيودّي على موديول 4، وده الربط بينكم.
- **ليه LEFT JOIN؟** لأن المهارة المعروضة في المقابل ممكن تكون NULL. لو استخدمنا JOIN عادي الطلبات اللي مفيهاش عرض كانت هتختفي من القائمة.

## 7. English presentation script (about 2 minutes)

> "I implemented Module 3: skill exchange requests, which owns the `swap_requests` table. This table creates the many-to-many relationship between users and skills.
> From a skill page, a learner sends a request with an optional message and can offer one of their own skills in return. Before inserting, `validate_request()` enforces the business rules: you cannot request your own or an inactive skill, you can only offer your own skill, and you cannot have two pending requests for the same skill. That last rule is in PHP, not a UNIQUE key, because older rejected or cancelled requests are allowed.
> I do not store the instructor in my table; it comes from the skill's owner through a JOIN, which keeps the design in third normal form.
> The instructor sees received requests and can accept or reject. I use a single `UPDATE … JOIN` whose WHERE clause checks the request id, that the logged-in user owns the skill, and that the status is still pending. If `rowCount()` is not 1, the action is refused. The learner can cancel only their own pending requests.
> Accepted requests show a 'Schedule session' button that leads to Module 4, and the dashboard in Module 5 shows the pending count from my function."

## 8. Questions the professor may ask

| Question | Answer |
|---|---|
| Why don't you store `instructor_id`? | It depends on `skill_id` (it is the skill's owner); storing it would be a transitive dependency and break 3NF. We JOIN `skills` to get it. |
| How do you stop someone accepting a request that is not theirs? | The UPDATE's WHERE includes `s.user_id = :uid` (session user) and `status = 'pending'`; we check `rowCount() === 1`. |
| Why not a UNIQUE key on (learner_id, skill_id)? | A learner may request the same skill again after a rejection or cancellation; only pending duplicates are blocked, which a plain UNIQUE cannot express. |
| Why LEFT JOIN for the offered skill? | `offered_skill_id` can be NULL; an inner JOIN would hide those requests. |
| What happens to a request if the offered skill is deleted? | ON DELETE SET NULL: the request stays, `offered_skill_id` becomes NULL (test DB-06). |
| What happens if the requested skill is deleted? | ON DELETE CASCADE removes its requests. |
| Why is there no "delete request"? | Cancel keeps history for both users; it is a soft delete. |
| What is `responded_at` for? | Records when the instructor answered; set by `respond_to_request()`. |
| How did you handle "offered skill different from requested skill"? | A CHECK was refused by MariaDB (error 1901) because the column is modified by a foreign-key action, so PHP enforces it (offered skill must be the learner's, and you cannot request your own skill). |
| Why POST for accept/reject? | They change data; POST plus a CSRF token prevents another site from triggering them. |
| What does `ORDER BY (r.status = 'pending') DESC` do? | The comparison is 1 for pending and 0 otherwise, so pending requests are listed first. |

## 9. Demonstration

1. Log in as `mona@skillswap.test` / `Demo@12345` (demo-only password, local testing) → **Browse skills** → open "JavaScript for beginners" (Ahmed) → **Request this skill** → write a message, offer "English conversation" → **Send request**.
2. Try to request it again → "You already have a pending request for this skill."
3. **Requests → Sent**: the new request is **Pending** → you could **Cancel** it.
4. Log out, log in as `ahmed@skillswap.test` → **Requests → Received** → Mona's requests at the top → **Accept** one → status **Accepted** and a **Schedule session** button appears (link to Module 4). **Reject** the other.
5. Security: open `request_send.php?skill_id=1` while logged in as Ahmed (his own skill) → "You cannot request your own skill."
6. phpMyAdmin → `swap_requests` → show `status`, `responded_at`, and that there is no instructor column.
