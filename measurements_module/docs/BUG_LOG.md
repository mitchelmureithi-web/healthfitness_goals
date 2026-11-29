# Bug Log

| ID | Issue | Reproduction | Cause | Fix | Status |
|---|---|---|---|---|---|
| K-001 | Invalid blood pressure or heart-rate values were accepted | Entered a value outside its range | Missing server validation | Added numeric and range checks in `api/measurements.php` | Fixed |
| K-002 | A normal user could access admin type management | Opened the admin API directly | Missing role guard | Added `api_user(true)` | Fixed |
| K-003 | A measurement type in use could be deleted | Deleted a seeded type | No usage check | Added measurement count check before deletion | Fixed |
