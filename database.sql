-- =====================================================================
-- DELIVERABLE 3: HEALTH & FITNESS INFORMATION SYSTEM (WORKOUT MODULE)
-- DBMS: MySQL / MariaDB (XAMPP phpMyAdmin)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS health_fitness_db;
USE health_fitness_db;

-- 1. Workout Plans Table (Managed by Admin Panel, Displayed on Front-End)
CREATE TABLE IF NOT EXISTS workout_plans (
    plan_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    category ENUM('Strength', 'Cardio', 'HIIT', 'Flexibility') NOT NULL,
    difficulty_level ENUM('Beginner', 'Intermediate', 'Advanced') NOT NULL,
    duration_weeks INT NOT NULL,
    days_per_week INT NOT NULL,
    calories_per_session INT NOT NULL,
    coach_notes TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Member Enrollments Table (Submitted from Front-End Form, Viewed in Admin)
CREATE TABLE IF NOT EXISTS workout_enrollments (
    enrollment_id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(60) NOT NULL,
    last_name VARCHAR(60) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    fitness_goal VARCHAR(100) NOT NULL,
    plan_id INT NOT NULL,
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_workout_plan
        FOREIGN KEY (plan_id) REFERENCES workout_plans(plan_id)
        ON DELETE CASCADE
);

-- Seed Initial Workout Plans
INSERT INTO workout_plans (title, category, difficulty_level, duration_weeks, days_per_week, calories_per_session, coach_notes) VALUES
('10K Road Runner Conditioning', 'Cardio', 'Intermediate', 8, 4, 550, 'Structured 4-day running schedule (Mon/Wed/Fri/Sat) targeting a 6:00/km pace with tempo runs and interval sprints.'),
('Upper Body Dumbbell Hypertrophy', 'Strength', 'Intermediate', 6, 3, 420, 'Progressive overload dumbbell routine focusing on incline chest press, shoulder press, skull crushers, and hammer curls.'),
('Full-Body Metabolic HIIT', 'HIIT', 'Beginner', 4, 3, 480, 'Low-equipment 30-minute high-intensity intervals designed for cardiovascular conditioning and calorie burn.'),
('Core & Mobility Recovery Flow', 'Flexibility', 'Beginner', 4, 5, 220, 'Daily guided stretching, thoracic mobility, and core stabilization for active recovery days.');
