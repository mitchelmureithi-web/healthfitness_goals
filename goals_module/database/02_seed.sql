-- ============================================================
-- Step 2 (continued): sample data
-- Test logins:  admin@healthfit.test / Admin@123   (admin)
--               amina@mail.com / Test@1234          (user, matches the mock-up)
--               john@mail.com  / Test@1234          (user)
--               grace@mail.com / Test@1234          (BLOCKED user)
-- ============================================================
USE healthfitness;

INSERT INTO users (full_name, email, password_hash, role, status) VALUES
 ('Admin',      'admin@healthfit.test', '$2y$10$MDRuKt6ri17IyXYv1FuHGOTgkNfRGoW9iQCF6jWBJjSuGoR2r0bu6', 'admin', 'active'),
 ('Amina K.',   'amina@mail.com',       '$2y$10$XDUDKq2lNQBSUOYD3EC0zezz3aKE3Z2WRebwOPvj9kbUZJbZyptk6', 'user',  'active'),
 ('John M.',    'john@mail.com',        '$2y$10$XDUDKq2lNQBSUOYD3EC0zezz3aKE3Z2WRebwOPvj9kbUZJbZyptk6', 'user',  'active'),
 ('Grace W.',   'grace@mail.com',       '$2y$10$XDUDKq2lNQBSUOYD3EC0zezz3aKE3Z2WRebwOPvj9kbUZJbZyptk6', 'user',  'blocked');

INSERT INTO measurement_types (name, unit) VALUES
 ('Weight','kg'), ('Height','cm'), ('Heart rate','bpm'),
 ('Systolic blood pressure','mmHg'), ('Diastolic blood pressure','mmHg');

INSERT INTO activity_types (name) VALUES
 ('Running'), ('Walking'), ('Cycling'), ('Swimming');

-- Amina's weight history (matches the "Weight over time" chart: 75 -> 72 kg)
INSERT INTO measurements (user_id, type_id, value, measured_at) VALUES
 (2, 1, 75.00, '2026-07-05 08:00:00'),
 (2, 1, 74.20, '2026-08-05 08:00:00'),
 (2, 1, 73.50, '2026-09-05 08:00:00'),
 (2, 1, 72.40, '2026-10-05 08:00:00'),
 (2, 1, 72.00, '2026-11-02 08:00:00'),
 (3, 1, 60.00, '2026-09-10 08:00:00'),
 (3, 1, 62.00, '2026-11-01 08:00:00');

INSERT INTO measurements (user_id, type_id, value, measured_at) VALUES
 (2, 2, 168.00, '2026-11-02 08:00:00'),
 (2, 3, 72.00, '2026-11-02 08:05:00'),
 (2, 4, 118.00, '2026-11-02 08:10:00'),
 (2, 5, 78.00, '2026-11-02 08:15:00'),
 (3, 2, 175.00, '2026-11-01 08:00:00'),
 (3, 3, 68.00, '2026-11-01 08:05:00');

-- Amina's runs THIS week (Monday of the current week) = 6 + 5 + 6 = 17 km
INSERT INTO activities (user_id, activity_type_id, distance_km, duration_min, calories, logged_at)
SELECT 2, 1, d, m, c, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY), t)
FROM (SELECT 6.00 d, 40 m, 420 c, '06:00:00' t
      UNION ALL SELECT 5.00, 33, 350, '07:00:00'
      UNION ALL SELECT 6.00, 38, 410, '08:00:00') x;

-- Goals
INSERT INTO goals (user_id, goal_type, title, start_value, target_value, deadline, status) VALUES
 (2, 'weight',          'Lose 5 kg',         75.00, 70.00, '2026-12-30', 'active'),
 (2, 'weekly_distance', 'Run 20 km / week',  NULL,  20.00, NULL,         'active'),
 (3, 'weight',          'Gain 5 kg',         60.00, 65.00, '2027-02-28', 'active'),
 (4, 'weekly_active_minutes', 'Be active 150 min / week', NULL, 150.00, NULL, 'active');
