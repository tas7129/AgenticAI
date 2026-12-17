-- Interview Coach: database schema
-- On shared hosting the database is usually created from the control panel.
-- In that case select your database in phpMyAdmin and run only the CREATE TABLE.
CREATE DATABASE IF NOT EXISTS interview_coach CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE interview_coach;

CREATE TABLE IF NOT EXISTS registrations (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    full_name       VARCHAR(100) NOT NULL,
    email           VARCHAR(150) NOT NULL UNIQUE,
    phone           VARCHAR(15)  NOT NULL,
    dob             DATE         NOT NULL,
    gender          VARCHAR(20)  NOT NULL,
    college         VARCHAR(150) NOT NULL,
    branch          VARCHAR(60)  NOT NULL,
    year_of_study   VARCHAR(20)  NOT NULL,
    target_roles    VARCHAR(500) NOT NULL,  -- multiple checkbox values, comma separated
    focus_areas     VARCHAR(255) NOT NULL,  -- multiple checkbox values, comma separated
    session_mode    VARCHAR(30)  NOT NULL,
    preferred_date  DATE         NOT NULL,
    time_slot       VARCHAR(40)  NOT NULL,
    profile_link    VARCHAR(255) DEFAULT NULL,
    goals           TEXT         NOT NULL,
    resume_name     VARCHAR(255) NOT NULL,  -- original file name
    resume_path     VARCHAR(255) NOT NULL,  -- stored file name inside uploads/
    created_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
