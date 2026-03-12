-- Kwezi Learn Platform - Database Schema
-- Custom tables extending Moodle's database

-- Teacher Applications Table
CREATE TABLE IF NOT EXISTS mdl_kwezi_teacher_applications (
    id BIGINT(10) NOT NULL AUTO_INCREMENT,
    user_id BIGINT(10) NOT NULL,
    qualifications TEXT,
    resume_path VARCHAR(255),
    status VARCHAR(20) DEFAULT 'pending',
    reviewed_by BIGINT(10),
    created_at BIGINT(10) NOT NULL,
    updated_at BIGINT(10) NOT NULL,
    PRIMARY KEY (id),
    KEY user_id (user_id),
    KEY status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Teacher Profiles Table
CREATE TABLE IF NOT EXISTS mdl_kwezi_teacher_profiles (
    id BIGINT(10) NOT NULL AUTO_INCREMENT,
    user_id BIGINT(10) NOT NULL UNIQUE,
    hourly_rate DECIMAL(10,2),
    bio TEXT,
    subjects TEXT,
    rating DECIMAL(3,2) DEFAULT 0.00,
    total_sessions INT DEFAULT 0,
    status VARCHAR(20) DEFAULT 'active',
    created_at BIGINT(10) NOT NULL,
    updated_at BIGINT(10) NOT NULL,
    PRIMARY KEY (id),
    KEY user_id (user_id),
    KEY status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Subscription Plans Table
CREATE TABLE IF NOT EXISTS mdl_kwezi_subscription_plans (
    id BIGINT(10) NOT NULL AUTO_INCREMENT,
    category_id BIGINT(10) NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    duration INT DEFAULT 30,
    max_classes INT DEFAULT 0,
    max_live_hours INT DEFAULT 0,
    status VARCHAR(20) DEFAULT 'active',
    created_at BIGINT(10) NOT NULL,
    updated_at BIGINT(10) NOT NULL,
    PRIMARY KEY (id),
    KEY category_id (category_id),
    KEY status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Student Subscriptions Table
CREATE TABLE IF NOT EXISTS mdl_kwezi_student_subscriptions (
    id BIGINT(10) NOT NULL AUTO_INCREMENT,
    user_id BIGINT(10) NOT NULL,
    category_id BIGINT(10) NOT NULL,
    plan_id BIGINT(10) NOT NULL,
    start_date BIGINT(10) NOT NULL,
    end_date BIGINT(10) NOT NULL,
    status VARCHAR(20) DEFAULT 'active',
    auto_renew TINYINT(1) DEFAULT 0,
    payment_id BIGINT(10),
    created_at BIGINT(10) NOT NULL,
    updated_at BIGINT(10) NOT NULL,
    PRIMARY KEY (id),
    KEY user_id (user_id),
    KEY category_id (category_id),
    KEY plan_id (plan_id),
    KEY status (status),
    KEY end_date (end_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Teacher Assignments Table
CREATE TABLE IF NOT EXISTS mdl_kwezi_teacher_assignments (
    id BIGINT(10) NOT NULL AUTO_INCREMENT,
    teacher_id BIGINT(10) NOT NULL,
    category_id BIGINT(10) NOT NULL,
    course_id BIGINT(10),
    max_students INT DEFAULT 0,
    active_students_count INT DEFAULT 0,
    status VARCHAR(20) DEFAULT 'active',
    created_at BIGINT(10) NOT NULL,
    updated_at BIGINT(10) NOT NULL,
    PRIMARY KEY (id),
    KEY teacher_id (teacher_id),
    KEY category_id (category_id),
    KEY course_id (course_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Class Sessions Table
CREATE TABLE IF NOT EXISTS mdl_kwezi_class_sessions (
    id BIGINT(10) NOT NULL AUTO_INCREMENT,
    teacher_id BIGINT(10) NOT NULL,
    course_id BIGINT(10) NOT NULL,
    start_time BIGINT(10) NOT NULL,
    end_time BIGINT(10),
    duration_minutes INT DEFAULT 0,
    video_room_id VARCHAR(255),
    attendance_count INT DEFAULT 0,
    status VARCHAR(20) DEFAULT 'scheduled',
    created_at BIGINT(10) NOT NULL,
    updated_at BIGINT(10) NOT NULL,
    PRIMARY KEY (id),
    KEY teacher_id (teacher_id),
    KEY course_id (course_id),
    KEY start_time (start_time),
    KEY status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Session Attendance Table
CREATE TABLE IF NOT EXISTS mdl_kwezi_session_attendance (
    id BIGINT(10) NOT NULL AUTO_INCREMENT,
    session_id BIGINT(10) NOT NULL,
    user_id BIGINT(10) NOT NULL,
    join_time BIGINT(10),
    leave_time BIGINT(10),
    duration_minutes INT DEFAULT 0,
    created_at BIGINT(10) NOT NULL,
    PRIMARY KEY (id),
    KEY session_id (session_id),
    KEY user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Teacher Earnings Table
CREATE TABLE IF NOT EXISTS mdl_kwezi_teacher_earnings (
    id BIGINT(10) NOT NULL AUTO_INCREMENT,
    teacher_id BIGINT(10) NOT NULL,
    session_id BIGINT(10) NOT NULL,
    calculated_amount DECIMAL(10,2) NOT NULL,
    bonus_amount DECIMAL(10,2) DEFAULT 0.00,
    total_amount DECIMAL(10,2) NOT NULL,
    payout_status VARCHAR(20) DEFAULT 'pending',
    payout_date BIGINT(10),
    created_at BIGINT(10) NOT NULL,
    updated_at BIGINT(10) NOT NULL,
    PRIMARY KEY (id),
    KEY teacher_id (teacher_id),
    KEY session_id (session_id),
    KEY payout_status (payout_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Payment Transactions Table
CREATE TABLE IF NOT EXISTS mdl_kwezi_payments (
    id BIGINT(10) NOT NULL AUTO_INCREMENT,
    user_id BIGINT(10) NOT NULL,
    subscription_id BIGINT(10),
    amount DECIMAL(10,2) NOT NULL,
    currency VARCHAR(3) DEFAULT 'USD',
    payment_method VARCHAR(50),
    gateway_transaction_id VARCHAR(255),
    status VARCHAR(20) DEFAULT 'pending',
    metadata TEXT,
    created_at BIGINT(10) NOT NULL,
    updated_at BIGINT(10) NOT NULL,
    PRIMARY KEY (id),
    KEY user_id (user_id),
    KEY subscription_id (subscription_id),
    KEY status (status),
    KEY gateway_transaction_id (gateway_transaction_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Proctored Quiz Attempts Table
CREATE TABLE IF NOT EXISTS mdl_kwezi_proctor_attempts (
    id BIGINT(10) NOT NULL AUTO_INCREMENT,
    quiz_id BIGINT(10) NOT NULL,
    attempt_id BIGINT(10) NOT NULL,
    user_id BIGINT(10) NOT NULL,
    risk_score INT DEFAULT 0,
    violations_count INT DEFAULT 0,
    recording_path VARCHAR(255),
    status VARCHAR(20) DEFAULT 'in_progress',
    created_at BIGINT(10) NOT NULL,
    updated_at BIGINT(10) NOT NULL,
    PRIMARY KEY (id),
    KEY quiz_id (quiz_id),
    KEY attempt_id (attempt_id),
    KEY user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Proctoring Violation Logs Table
CREATE TABLE IF NOT EXISTS mdl_kwezi_proctor_violations (
    id BIGINT(10) NOT NULL AUTO_INCREMENT,
    proctor_attempt_id BIGINT(10) NOT NULL,
    violation_type VARCHAR(50) NOT NULL,
    severity VARCHAR(20) DEFAULT 'medium',
    description TEXT,
    snapshot_path VARCHAR(255),
    timestamp BIGINT(10) NOT NULL,
    created_at BIGINT(10) NOT NULL,
    PRIMARY KEY (id),
    KEY proctor_attempt_id (proctor_attempt_id),
    KEY violation_type (violation_type),
    KEY timestamp (timestamp)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- System Configuration Table
CREATE TABLE IF NOT EXISTS mdl_kwezi_config (
    id BIGINT(10) NOT NULL AUTO_INCREMENT,
    config_key VARCHAR(100) NOT NULL UNIQUE,
    config_value TEXT,
    description TEXT,
    created_at BIGINT(10) NOT NULL,
    updated_at BIGINT(10) NOT NULL,
    PRIMARY KEY (id),
    KEY config_key (config_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
