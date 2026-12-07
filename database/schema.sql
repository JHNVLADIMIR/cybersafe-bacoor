-- CIRS database schema and initial local demonstration accounts.
CREATE DATABASE IF NOT EXISTS cirs_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE cirs_db;

CREATE TABLE IF NOT EXISTS roles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_id INT UNSIGNED NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    contact_no VARCHAR(40) NOT NULL,
    address VARCHAR(255) NOT NULL,
    status ENUM('pending','approved','rejected','suspended','locked') NOT NULL DEFAULT 'pending',
    failed_attempts INT NOT NULL DEFAULT 0,
    session_version INT UNSIGNED NOT NULL DEFAULT 0,
    privacy_notice_version VARCHAR(40) NULL,
    privacy_consented_at DATETIME NULL,
    application_token_hash CHAR(64) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS incident_types (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type_name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS incident_reports (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference_no VARCHAR(32) NOT NULL UNIQUE,
    reporter_id INT UNSIGNED NOT NULL,
    type_id INT UNSIGNED NOT NULL,
    title VARCHAR(180) NOT NULL,
    description TEXT NOT NULL,
    platform_used VARCHAR(160) NOT NULL,
    date_occurred DATE NOT NULL,
    suspect_details TEXT NULL,
    status ENUM('Submitted','Under Review','Referred','Resolved','Closed') NOT NULL DEFAULT 'Submitted',
    submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reports_reporter FOREIGN KEY (reporter_id) REFERENCES users(id),
    CONSTRAINT fk_reports_type FOREIGN KEY (type_id) REFERENCES incident_types(id),
    INDEX idx_reports_status (status),
    INDEX idx_reports_submitted (submitted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS evidence_files (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    report_id INT UNSIGNED NOT NULL,
    uploaded_by INT UNSIGNED NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    file_size INT UNSIGNED NOT NULL,
    mime_type VARCHAR(80) NOT NULL,
    sha256_hash CHAR(64) NOT NULL,
    provenance_status ENUM('verified','legacy_pending','legacy_verified','unavailable') NOT NULL DEFAULT 'verified',
    uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_evidence_report FOREIGN KEY (report_id) REFERENCES incident_reports(id) ON DELETE CASCADE,
    CONSTRAINT fk_evidence_uploader FOREIGN KEY (uploaded_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS case_updates (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    report_id INT UNSIGNED NOT NULL,
    officer_id INT UNSIGNED NOT NULL,
    status ENUM('Submitted','Under Review','Referred','Resolved','Closed') NOT NULL,
    remarks TEXT NULL,
    resident_seen_at DATETIME NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_updates_report FOREIGN KEY (report_id) REFERENCES incident_reports(id) ON DELETE CASCADE,
    CONSTRAINT fk_updates_officer FOREIGN KEY (officer_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS referrals (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    report_id INT UNSIGNED NOT NULL,
    referred_by INT UNSIGNED NOT NULL,
    agency_name ENUM('PNP-ACG','NBI','DICT') NOT NULL,
    reference_no VARCHAR(120) NOT NULL,
    referred_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_referrals_report FOREIGN KEY (report_id) REFERENCES incident_reports(id) ON DELETE CASCADE,
    CONSTRAINT fk_referrals_user FOREIGN KEY (referred_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS advisories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    posted_by INT UNSIGNED NOT NULL,
    title VARCHAR(180) NOT NULL,
    body TEXT NOT NULL,
    category VARCHAR(80) NOT NULL,
    posted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_advisories_user FOREIGN KEY (posted_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    action VARCHAR(180) NOT NULL,
    module VARCHAR(100) NOT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(512) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_audit_created (created_at),
    INDEX idx_audit_ip_created (ip_address, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO roles (id, role_name) VALUES
    (1, 'Administrator'), (2, 'Cyber Desk Officer'), (3, 'Resident');

INSERT IGNORE INTO incident_types (type_name, description) VALUES
    ('Phishing', 'Fraudulent messages or links designed to steal information.'),
    ('Online Selling Scam', 'Fraud involving online marketplace transactions.'),
    ('Account Hacking', 'Unauthorized access to an online account.'),
    ('Cyberbullying', 'Harassment or bullying carried out through digital channels.'),
    ('Data Privacy Violation', 'Unauthorized exposure, collection, or misuse of personal data.');

-- These are password_hash('Password123!', PASSWORD_BCRYPT, ['cost' => 12]) hashes generated with PHP 8.
INSERT IGNORE INTO users (role_id, full_name, email, password_hash, contact_no, address, status) VALUES
    (1, 'Poblacion Portal Administrator', 'admin@cirs.local', '$2y$12$HY4KqjSX3UUeeyCAZQwO..7uGjyumdtpQbe.IER9.8j3ntFZHsbDu', '09000000001', 'Barangay Poblacion, Bacoor, Cavite', 'approved'),
    (2, 'Cyber Desk Officer', 'officer@cirs.local', '$2y$12$HY4KqjSX3UUeeyCAZQwO..7uGjyumdtpQbe.IER9.8j3ntFZHsbDu', '09000000002', 'Barangay Poblacion, Bacoor, Cavite', 'approved'),
    (3, 'Sample Resident', 'resident@cirs.local', '$2y$12$HY4KqjSX3UUeeyCAZQwO..7uGjyumdtpQbe.IER9.8j3ntFZHsbDu', '09000000003', 'Barangay Poblacion, Bacoor, Cavite', 'approved');
