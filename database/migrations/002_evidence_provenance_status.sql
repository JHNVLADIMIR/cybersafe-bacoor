-- Apply once after 001_security_hardening.sql on an upgraded database.
USE cirs_db;

ALTER TABLE evidence_files
    ADD COLUMN provenance_status
        ENUM('verified','legacy_pending','legacy_verified','unavailable')
        NOT NULL DEFAULT 'legacy_pending' AFTER sha256_hash;

ALTER TABLE evidence_files
    ALTER COLUMN provenance_status SET DEFAULT 'verified';
