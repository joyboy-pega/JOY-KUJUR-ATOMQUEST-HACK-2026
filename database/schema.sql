-- ========================================
-- ATOMQUEST HACK 2026 - Goal Tracker
-- Database Schema
-- ========================================

CREATE DATABASE IF NOT EXISTS atomquest_hack CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE atomquest_hack;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('employee', 'manager', 'admin') NOT NULL DEFAULT 'employee',
    manager_id INT DEFAULT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (manager_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_role (role),
    INDEX idx_manager (manager_id),
    INDEX idx_email (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cycles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    year YEAR NOT NULL,
    phase ENUM('goal_setting', 'q1', 'q2', 'q3', 'q4') NOT NULL,
    status ENUM('open', 'closed') NOT NULL DEFAULT 'open',
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_year_phase (year, phase),
    INDEX idx_status (status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS goal_sheets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    cycle_id INT NOT NULL,
    status ENUM('draft', 'submitted', 'approved', 'locked', 'rework') NOT NULL DEFAULT 'draft',
    total_weightage DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (cycle_id) REFERENCES cycles(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_cycle (user_id, cycle_id),
    INDEX idx_status (status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS goals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    goal_sheet_id INT NOT NULL,
    thrust_area VARCHAR(100) NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    uom ENUM('numeric_higher', 'numeric_lower', 'percentage', 'timeline', 'zero_based') NOT NULL,
    planned_target VARCHAR(100) NOT NULL,
    weightage DECIMAL(5,2) NOT NULL,
    is_shared TINYINT(1) NOT NULL DEFAULT 0,
    shared_from_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (goal_sheet_id) REFERENCES goal_sheets(id) ON DELETE CASCADE,
    FOREIGN KEY (shared_from_id) REFERENCES goals(id) ON DELETE SET NULL,
    INDEX idx_sheet (goal_sheet_id),
    INDEX idx_shared (is_shared)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS shared_goals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    thrust_area VARCHAR(100) NOT NULL,
    uom ENUM('numeric_higher', 'numeric_lower', 'percentage', 'timeline', 'zero_based') NOT NULL,
    planned_target VARCHAR(100) NOT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS shared_goal_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    shared_goal_id INT NOT NULL,
    user_id INT NOT NULL,
    weightage DECIMAL(5,2) NOT NULL,
    primary_owner_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (shared_goal_id) REFERENCES shared_goals(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (primary_owner_id) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY unique_shared_user (shared_goal_id, user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS achievements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    goal_id INT NOT NULL,
    cycle_id INT NOT NULL,
    quarter ENUM('q1', 'q2', 'q3', 'q4') NOT NULL,
    actual_achievement VARCHAR(100) DEFAULT NULL,
    status ENUM('not_started', 'on_track', 'completed') NOT NULL DEFAULT 'not_started',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (goal_id) REFERENCES goals(id) ON DELETE CASCADE,
    FOREIGN KEY (cycle_id) REFERENCES cycles(id) ON DELETE CASCADE,
    UNIQUE KEY unique_goal_cycle_quarter (goal_id, cycle_id, quarter),
    INDEX idx_quarter (quarter)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS checkin_comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    achievement_id INT NOT NULL,
    manager_id INT NOT NULL,
    comment TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (achievement_id) REFERENCES achievements(id) ON DELETE CASCADE,
    FOREIGN KEY (manager_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_achievement (achievement_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(50) NOT NULL,
    entity_id INT NOT NULL,
    old_value TEXT,
    new_value TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_action (action),
    INDEX idx_entity (entity_type, entity_id),
    INDEX idx_created (created_at)
) ENGINE=InnoDB;
