# Kephar - Health Measurements Module

This module belongs to Kephar Kanyua and implements recording and reviewing height, weight, heart rate, systolic blood pressure, and diastolic blood pressure.

## Run

1. Import `../goals_module/database/01_schema.sql` and `../goals_module/database/02_seed.sql` in phpMyAdmin.
2. Start Apache and MySQL.
3. Open `http://127.0.0.1/healthfitness_goals/goals_module/public/login.php`.
4. Log in as `amina@mail.com` / `Test@1234`.
5. Open the Health measurement page.

## Main files

- `public/measurements.php` - user interface
- `api/measurements.php` - create measurements
- `api/history.php` - latest readings and history
- `api/admin_measurements.php` - admin measurement-type management
- `admin/measurements.php` - admin interface
