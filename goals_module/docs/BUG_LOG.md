# Bug log - Goals and Progress module (Step 6)

Found by running `tests/run_tests.py` (50 checks) and by using the screens in a browser.
Add a row every time you find something new; lecturers like to see this table.

| # | Where | What went wrong | How it was found | Fix | Status |
|---|-------|-----------------|------------------|-----|--------|
| 1 | `includes/bootstrap.php` (`page_user`) | A logged-out visitor opening `/admin/goals.php` was redirected to `/admin/login.php`, which does not exist (404). The redirect was relative. | Test A: "normal user blocked from admin page" returned 404, not 403 | Redirect now uses `app_base() . '/public/login.php'`, so it works from `/public/` and `/admin/` and under any XAMPP folder name | Fixed |
| 2 | `includes/bootstrap.php` (`db`) | If MySQL was off or the password was wrong, PHP crashed with an uncaught exception: an HTML error page for pages, and for the API a non-JSON reply that the screen showed as "Unexpected server response". The raw error can also expose the DB user name. | Login returned HTTP 500 on the first test run (wrong DB password) | Connection errors are caught, logged, and answered with "The database is not available. Is MySQL running?" (JSON for API calls, plain text for pages), HTTP 503 | Fixed |
| 3 | `public/assets/js/goals.js` (chart) | Chart legend showed large rectangular swatches and distracting vertical grid lines, unlike the mock-up | Looking at the screenshot against Figure 13 | `usePointStyle` legend and hidden x-axis grid | Fixed |

## Bad-input checks that passed first time (designed in from the start)
Empty / text / zero / negative / huge target; unknown goal type; 101-character title; second active goal of the same type (409);
weight goal with no, past, or impossible (30 Feb) deadline; target equal to current weight; malformed JSON; missing CSRF token;
one user editing or deleting another user's goal (404); blocked user (cannot log in); normal user calling the admin API (403);
`<script>` in a title (stored as text, shown with `textContent`); `=HYPERLINK(...)` in a title (neutralised in the CSV export).

## Still to check on your own PC (not possible in my test environment)
- Run it once under real XAMPP (Apache + MySQL) and tick the "Manual checks" list in `README.md`.
- Re-test after merging with Keisha's login (the session key must stay `$_SESSION['user_id']`).
