-- Apply once to an existing CIRS database created from the original schema.
USE cirs_db;

ALTER TABLE users
    ADD COLUMN session_version INT UNSIGNED NOT NULL DEFAULT 0 AFTER failed_attempts,
    ADD COLUMN privacy_notice_version VARCHAR(40) NULL AFTER session_version,
    ADD COLUMN privacy_consented_at DATETIME NULL AFTER privacy_notice_version,
    ADD COLUMN application_token_hash CHAR(64) NULL AFTER privacy_consented_at;

ALTER TABLE evidence_files
    ADD COLUMN uploaded_by INT UNSIGNED NULL AFTER report_id,
    ADD COLUMN file_size INT UNSIGNED NULL AFTER file_path,
    ADD COLUMN mime_type VARCHAR(80) NULL AFTER file_size,
    ADD COLUMN sha256_hash CHAR(64) NULL AFTER mime_type,
    ADD CONSTRAINT fk_evidence_uploader FOREIGN KEY (uploaded_by) REFERENCES users(id);

ALTER TABLE case_updates
    ADD COLUMN resident_seen_at DATETIME NULL AFTER remarks,
    MODIFY COLUMN status ENUM('Submitted','Under Review','Referred','Resolved','Closed') NOT NULL;

ALTER TABLE audit_logs
    ADD COLUMN ip_address VARCHAR(45) NULL AFTER module,
    ADD COLUMN user_agent VARCHAR(512) NULL AFTER ip_address,
    ADD INDEX idx_audit_ip_created (ip_address, created_at);
