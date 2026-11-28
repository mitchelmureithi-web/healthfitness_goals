-- ============================================================
-- Health & Fitness System - Deliverable 3
-- Module: Goals and Progress (Mitchelle)
-- Step 2: Database schema (MySQL / MariaDB, run in phpMyAdmin)
--
-- NOTE FOR THE GROUP: the tables marked "SHARED" are the ones other
-- modules own. They are included here, in simplified form, so the Goals
-- module can run on its own. When merging, keep ONE copy of each
-- shared table (agree on the column names in your Deliverable 2 schema).
-- ============================================================

CREATE DATABASE IF NOT EXISTS healthfitness
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE healthfitness;

-- ---------- SHARED: Account Profile (Keisha) ----------
CREATE TABLE IF NOT EXISTS users (
  user_id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  full_name     VARCHAR(100) NOT NULL,
  email         VARCHAR(150) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('user','admin')      NOT NULL DEFAULT 'user',
  status        ENUM('active','blocked')  NOT NULL DEFAULT 'active',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

-- ---------- SHARED: Health Measurements (Kephar) ----------
CREATE TABLE IF NOT EXISTS measurement_types (
  type_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name    VARCHAR(50) NOT NULL,
  unit    VARCHAR(15) NOT NULL,
  PRIMARY KEY (type_id),
  UNIQUE KEY uq_mtype_name (name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS measurements (
  measurement_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id        INT UNSIGNED NOT NULL,
  type_id        INT UNSIGNED NOT NULL,
  value          DECIMAL(7,2) NOT NULL,
  measured_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (measurement_id),
  KEY idx_meas_user_type_date (user_id, type_id, measured_at),
  CONSTRAINT fk_meas_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  CONSTRAINT fk_meas_type FOREIGN KEY (type_id) REFERENCES measurement_types(type_id),
  CONSTRAINT chk_meas_value CHECK (value > 0)
) ENGINE=InnoDB;

-- ---------- SHARED: Track Physical Activity (Vianna) ----------
CREATE TABLE IF NOT EXISTS activity_types (
  activity_type_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name             VARCHAR(50) NOT NULL,
  PRIMARY KEY (activity_type_id),
  UNIQUE KEY uq_atype_name (name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS activities (
  activity_id      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id          INT UNSIGNED NOT NULL,
  activity_type_id INT UNSIGNED NOT NULL,
  distance_km      DECIMAL(6,2) NULL,
  duration_min     INT UNSIGNED NOT NULL,
  calories         INT UNSIGNED NULL,
  logged_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (activity_id),
  KEY idx_act_user_date (user_id, logged_at),
  CONSTRAINT fk_act_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  CONSTRAINT fk_act_type FOREIGN KEY (activity_type_id) REFERENCES activity_types(activity_type_id),
  CONSTRAINT chk_act_distance CHECK (distance_km IS NULL OR distance_km >= 0),
  CONSTRAINT chk_act_duration CHECK (duration_min > 0)
) ENGINE=InnoDB;

-- ---------- OWNED BY THIS MODULE: Goals and Progress (Mitchelle) ----------
-- goal_type:
--   weight                 -> reach a target body weight (kg). start_value = weight when the goal was set.
--   weekly_distance        -> cover target_value km per week (Mon-Sun), from activities.distance_km
--   weekly_active_minutes  -> be active target_value minutes per week, from activities.duration_min
-- Progress is NOT stored: it is calculated from measurements/activities
-- every time, so it can never go out of date.
CREATE TABLE IF NOT EXISTS goals (
  goal_id      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id      INT UNSIGNED NOT NULL,
  goal_type    ENUM('weight','weekly_distance','weekly_active_minutes') NOT NULL,
  title        VARCHAR(100) NOT NULL,
  start_value  DECIMAL(7,2) NULL,
  target_value DECIMAL(7,2) NOT NULL,
  deadline     DATE NULL,
  status       ENUM('active','achieved','abandoned') NOT NULL DEFAULT 'active',
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  achieved_at  DATETIME NULL,
  PRIMARY KEY (goal_id),
  KEY idx_goals_user_status (user_id, status),
  CONSTRAINT fk_goals_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  CONSTRAINT chk_goals_target CHECK (target_value > 0),
  CONSTRAINT chk_goals_weight_start CHECK (goal_type <> 'weight' OR start_value IS NOT NULL)
) ENGINE=InnoDB;
