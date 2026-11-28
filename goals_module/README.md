# Goals and Progress module - Deliverable 3 (Mitchelle)

Stack (**Step 1**): MySQL + PHP + Bootstrap 5 + Chart.js, run through XAMPP (Option A in the brief). Bootstrap and Chart.js are bundled in `public/assets/vendor/`, so no internet is needed.

## Run it (5 minutes)
1. Install XAMPP. In the XAMPP control panel start **Apache** and **MySQL**.
2. Copy this folder to `C:\xampp\htdocs\healthfitness_goals\`.
3. Open http://localhost/phpmyadmin -> **Import** -> choose `database/01_schema.sql` -> Go. Then import `database/02_seed.sql`. (**Step 2**)
4. If your MySQL root password is not empty, edit `config/config.php`.
5. Open http://localhost/healthfitness_goals/public/login.php

| Log in as | Email | Password |
|---|---|---|
| User (matches the mock-up) | amina@mail.com | Test@1234 |
| Admin | admin@healthfit.test | Admin@123 |
| Blocked user (should be refused) | grace@mail.com | Test@1234 |

## What is where
| Step | Files |
|---|---|
| 2 Database | `database/01_schema.sql` (tables + keys + CHECK constraints), `02_seed.sql` (sample data) |
| 3 Back-end | `api/goals.php` (list/create/edit/remove), `api/weight_history.php` (chart), `api/export.php` (CSV), `includes/goal_logic.php` (validation + progress maths), `includes/bootstrap.php` (DB, login check, CSRF) |
| 4 Front-end | `public/goals.php`, `public/assets/js/goals.js`, `public/assets/css/app.css` (Figure 13) |
| 5 Admin panel | `admin/goals.php`, `admin/admin.js`, `api/admin_goals.php` (admins only) |
| 6 Test and debug | `tests/run_tests.py` (50 automated checks), `docs/BUG_LOG.md`, manual checks below |

## How progress is worked out (explain this at marking)
Progress is **never stored**; it is calculated each time from the other modules' data, so it cannot go stale.
- **Weight goal:** `(start weight - latest weight) / (start weight - target)`, kept between 0 and 100. Works for losing and gaining. The start weight is saved when the goal is created. Reaching 100% marks the goal *achieved* automatically.
- **Weekly distance / active minutes:** total of `activities.distance_km` or `duration_min` from Monday 00:00 to Sunday 23:59, divided by the target. These goals repeat every week, so they stay *active*.
- Removing a goal as a user only marks it `abandoned` (history is kept). An admin delete removes the row.

## Progress-marking demo script
1. phpMyAdmin: show the `goals` table with its foreign key to `users`, and the seed rows (requirement 1).
2. Log in as Amina: show the Goals screen, ring 60%, bar 85%, weight chart (requirement 2).
3. Click **New goal** -> Weekly active time, 150 -> Save. Then in phpMyAdmin refresh `goals`: the new row is there (requirement 4).
4. Try bad input live: empty target, -5, a second goal of the same type - show the friendly error messages.
5. Log in as admin: show Goals page, stats cards, filter. Click **Mark achieved** on a goal, then refresh `goals` in phpMyAdmin: `status` changed (requirements 3 and 5).

## Manual checks (tick on your own PC)
- [ ] Goals screen looks right on a phone-width window (F12 -> device toolbar).
- [ ] Add a weight reading in phpMyAdmin (`measurements`) -> reload the screen -> ring and chart update.
- [ ] Add an activity for this week -> the weekly bar updates.
- [ ] Block a user in phpMyAdmin (`status='blocked'`) while they are logged in -> their next click sends them to login.
- [ ] Log in as Amina, open `/admin/goals.php` directly -> "403 - Admins only".
- [ ] Export downloads a CSV that opens in Excel.

## Assumptions to confirm with the group (I did not have your Deliverable 2 schema)
- Table and column names for the shared tables (`users`, `measurements`, `activities`, ...) are my simplified versions. If yours differ, change the names in `includes/goal_logic.php` (3 queries) and `api/weight_history.php`.
- Weight comes from `measurement_types.name = 'Weight'` (Kephar's module); distance and minutes come from `activities` (Vianna's module).
- `public/login.php` is a temporary login so this module runs alone. Keisha's login replaces it; it only needs to set `$_SESSION['user_id']`.
- Goal types supported: weight target, weekly distance, weekly active minutes. The mock-up shows the first two; the third was added because the admin seed user needed a non-weight example. Remove it from `GOAL_TYPES` and the form if you do not want it.
- Bottom navigation links to other modules are `#` placeholders until those pages exist.
