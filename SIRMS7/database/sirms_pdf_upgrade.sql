-- SIRMS PDF CASE PACK - ADDITIVE UPGRADE
-- Run against the EXISTING sirms database in phpMyAdmin.
-- This migration does not DROP tables or delete existing student data.
-- It adds the profile, role, enrolment, faculty assignment and audit structures
-- required by the RIM SIRMS Student Case Pack (Version 1.0, 8 October 2026).

SET NAMES utf8mb4;

-- Expand the role column so the case-pack roles can be stored.
ALTER TABLE users MODIFY role VARCHAR(40) NOT NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS must_change_password TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE users ADD COLUMN IF NOT EXISTS updated_at DATETIME NULL;

-- Complete student profile fields. Existing columns are retained.
ALTER TABLE students ADD COLUMN IF NOT EXISTS present_address VARCHAR(300) NULL;
ALTER TABLE students ADD COLUMN IF NOT EXISTS emergency_contact_name VARCHAR(150) NULL;
ALTER TABLE students ADD COLUMN IF NOT EXISTS emergency_contact_relationship VARCHAR(60) NULL;
ALTER TABLE students ADD COLUMN IF NOT EXISTS emergency_contact_phone VARCHAR(30) NULL;
ALTER TABLE students ADD COLUMN IF NOT EXISTS emergency_phone_unavailable TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE students ADD COLUMN IF NOT EXISTS previous_institution VARCHAR(150) NULL;
ALTER TABLE students ADD COLUMN IF NOT EXISTS previous_qualification VARCHAR(150) NULL;
ALTER TABLE students ADD COLUMN IF NOT EXISTS previous_completion_year SMALLINT UNSIGNED NULL;
ALTER TABLE students ADD COLUMN IF NOT EXISTS dzongkhag_id INT NULL;
ALTER TABLE students ADD COLUMN IF NOT EXISTS gewog_id INT NULL;
ALTER TABLE students ADD COLUMN IF NOT EXISTS dzongkhag_missing_reason VARCHAR(30) NULL;
ALTER TABLE students ADD COLUMN IF NOT EXISTS gewog_missing_reason VARCHAR(30) NULL;
ALTER TABLE students ADD COLUMN IF NOT EXISTS village_name VARCHAR(150) NULL;
ALTER TABLE students ADD COLUMN IF NOT EXISTS village_missing_reason VARCHAR(30) NULL;
ALTER TABLE students ADD COLUMN IF NOT EXISTS thram_number VARCHAR(50) NULL;
ALTER TABLE students ADD COLUMN IF NOT EXISTS thram_missing_reason VARCHAR(30) NULL;
ALTER TABLE students ADD COLUMN IF NOT EXISTS house_number VARCHAR(50) NULL;
ALTER TABLE students ADD COLUMN IF NOT EXISTS house_missing_reason VARCHAR(30) NULL;
ALTER TABLE students ADD COLUMN IF NOT EXISTS profile_version INT UNSIGNED NOT NULL DEFAULT 1;
ALTER TABLE students ADD COLUMN IF NOT EXISTS updated_at DATETIME NULL;

-- The proposed revision stores a proposed profile separately from the trusted profile.
ALTER TABLE profile_revisions ADD COLUMN IF NOT EXISTS present_address VARCHAR(300) NULL;
ALTER TABLE profile_revisions ADD COLUMN IF NOT EXISTS emergency_contact_name VARCHAR(150) NULL;
ALTER TABLE profile_revisions ADD COLUMN IF NOT EXISTS emergency_contact_relationship VARCHAR(60) NULL;
ALTER TABLE profile_revisions ADD COLUMN IF NOT EXISTS emergency_contact_phone VARCHAR(30) NULL;
ALTER TABLE profile_revisions ADD COLUMN IF NOT EXISTS emergency_phone_unavailable TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE profile_revisions ADD COLUMN IF NOT EXISTS previous_institution VARCHAR(150) NULL;
ALTER TABLE profile_revisions ADD COLUMN IF NOT EXISTS previous_qualification VARCHAR(150) NULL;
ALTER TABLE profile_revisions ADD COLUMN IF NOT EXISTS previous_completion_year SMALLINT UNSIGNED NULL;
ALTER TABLE profile_revisions ADD COLUMN IF NOT EXISTS dzongkhag_id INT NULL;
ALTER TABLE profile_revisions ADD COLUMN IF NOT EXISTS gewog_id INT NULL;
ALTER TABLE profile_revisions ADD COLUMN IF NOT EXISTS dzongkhag_missing_reason VARCHAR(30) NULL;
ALTER TABLE profile_revisions ADD COLUMN IF NOT EXISTS gewog_missing_reason VARCHAR(30) NULL;
ALTER TABLE profile_revisions ADD COLUMN IF NOT EXISTS village_name VARCHAR(150) NULL;
ALTER TABLE profile_revisions ADD COLUMN IF NOT EXISTS village_missing_reason VARCHAR(30) NULL;
ALTER TABLE profile_revisions ADD COLUMN IF NOT EXISTS thram_number VARCHAR(50) NULL;
ALTER TABLE profile_revisions ADD COLUMN IF NOT EXISTS thram_missing_reason VARCHAR(30) NULL;
ALTER TABLE profile_revisions ADD COLUMN IF NOT EXISTS house_number VARCHAR(50) NULL;
ALTER TABLE profile_revisions ADD COLUMN IF NOT EXISTS house_missing_reason VARCHAR(30) NULL;
ALTER TABLE profile_revisions ADD COLUMN IF NOT EXISTS base_profile_version INT UNSIGNED NOT NULL DEFAULT 1;
ALTER TABLE profile_revisions ADD COLUMN IF NOT EXISTS missing_exceptions_acknowledged TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE profile_revisions ADD COLUMN IF NOT EXISTS reviewed_by INT NULL;
ALTER TABLE profile_revisions ADD COLUMN IF NOT EXISTS reviewed_at DATETIME NULL;

-- Programme and cohort catalogue.
CREATE TABLE IF NOT EXISTS programmes (
    programme_id INT AUTO_INCREMENT PRIMARY KEY,
    programme_code VARCHAR(30) NOT NULL UNIQUE,
    programme_name VARCHAR(150) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cohorts (
    cohort_id INT AUTO_INCREMENT PRIMARY KEY,
    programme_id INT NOT NULL,
    cohort_code VARCHAR(40) NOT NULL UNIQUE,
    intake_year SMALLINT UNSIGNED NOT NULL,
    start_date DATE NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_cohort_programme_code (programme_id, cohort_code),
    CONSTRAINT fk_cohorts_programme FOREIGN KEY (programme_id)
        REFERENCES programmes(programme_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS enrolments (
    enrolment_id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    cohort_id INT NOT NULL,
    status ENUM('Provisional','Registered','Active','Completed','Withdrawn') NOT NULL DEFAULT 'Provisional',
    start_date DATE NOT NULL,
    completion_date DATE NULL,
    withdrawal_date DATE NULL,
    completion_authority_ref VARCHAR(100) NULL,
    status_reason VARCHAR(300) NULL,
    version INT UNSIGNED NOT NULL DEFAULT 1,
    source_type ENUM('Live','HistoricalImport') NOT NULL DEFAULT 'Live',
    source_row_key VARCHAR(100) NULL,
    import_batch_id INT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    UNIQUE KEY uq_student_cohort (student_id, cohort_id),
    UNIQUE KEY uq_source_row_key (source_row_key),
    KEY ix_enrolment_status_date (status, completion_date),
    CONSTRAINT fk_enrolments_student FOREIGN KEY (student_id) REFERENCES students(student_id),
    CONSTRAINT fk_enrolments_cohort FOREIGN KEY (cohort_id) REFERENCES cohorts(cohort_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bring forward an older cohorts/enrolments table without deleting its rows.
ALTER TABLE programmes ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE cohorts ADD COLUMN IF NOT EXISTS intake_year SMALLINT UNSIGNED NULL;
ALTER TABLE cohorts ADD COLUMN IF NOT EXISTS start_date DATE NULL;
ALTER TABLE cohorts ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE enrolments MODIFY status VARCHAR(20) NOT NULL;
ALTER TABLE enrolments ADD COLUMN IF NOT EXISTS start_date DATE NULL;
ALTER TABLE enrolments ADD COLUMN IF NOT EXISTS withdrawal_date DATE NULL;
ALTER TABLE enrolments ADD COLUMN IF NOT EXISTS completion_authority_ref VARCHAR(100) NULL;
ALTER TABLE enrolments ADD COLUMN IF NOT EXISTS status_reason VARCHAR(300) NULL;
ALTER TABLE enrolments ADD COLUMN IF NOT EXISTS version INT UNSIGNED NOT NULL DEFAULT 1;
ALTER TABLE enrolments ADD COLUMN IF NOT EXISTS source_type VARCHAR(30) NOT NULL DEFAULT 'Live';
ALTER TABLE enrolments ADD COLUMN IF NOT EXISTS source_row_key VARCHAR(100) NULL;
ALTER TABLE enrolments ADD COLUMN IF NOT EXISTS import_batch_id BIGINT NULL;
ALTER TABLE enrolments ADD COLUMN IF NOT EXISTS updated_at DATETIME NULL;

CREATE TABLE IF NOT EXISTS faculty_assignments (
    assignment_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    cohort_id INT NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_faculty_cohort (user_id, cohort_id),
    CONSTRAINT fk_fa_user FOREIGN KEY (user_id) REFERENCES users(user_id),
    CONSTRAINT fk_fa_cohort FOREIGN KEY (cohort_id) REFERENCES cohorts(cohort_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_events (
    audit_id BIGINT AUTO_INCREMENT PRIMARY KEY,
    actor_user_id INT NULL,
    target_type VARCHAR(40) NOT NULL,
    target_id VARCHAR(80) NOT NULL,
    action VARCHAR(60) NOT NULL,
    changed_fields TEXT NULL,
    reason VARCHAR(300) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY ix_audit_target (target_type, target_id),
    KEY ix_audit_actor_time (actor_user_id, created_at),
    CONSTRAINT fk_audit_actor FOREIGN KEY (actor_user_id) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS import_batches (
    batch_id BIGINT AUTO_INCREMENT PRIMARY KEY,
    file_name VARCHAR(255) NOT NULL,
    file_sha256 CHAR(64) NOT NULL,
    status ENUM('Previewed','Approved','Committed','Rejected') NOT NULL DEFAULT 'Previewed',
    accepted_count INT UNSIGNED NOT NULL DEFAULT 0,
    rejected_count INT UNSIGNED NOT NULL DEFAULT 0,
    approval_reference VARCHAR(100) NULL,
    created_by INT NOT NULL,
    approved_by INT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    approved_at DATETIME NULL,
    committed_at DATETIME NULL,
    CONSTRAINT fk_import_creator FOREIGN KEY (created_by) REFERENCES users(user_id),
    CONSTRAINT fk_import_approver FOREIGN KEY (approved_by) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS import_rows (
    import_row_id BIGINT AUTO_INCREMENT PRIMARY KEY,
    batch_id BIGINT NOT NULL,
    source_row_key VARCHAR(100) NOT NULL,
    row_number INT UNSIGNED NOT NULL,
    row_data JSON NOT NULL,
    validation_status ENUM('Valid','Quarantined','Committed') NOT NULL,
    rejection_reason VARCHAR(500) NULL,
    enrolment_id INT NULL,
    UNIQUE KEY uq_batch_source_key (batch_id, source_row_key),
    CONSTRAINT fk_import_rows_batch FOREIGN KEY (batch_id) REFERENCES import_batches(batch_id),
    CONSTRAINT fk_import_rows_enrolment FOREIGN KEY (enrolment_id) REFERENCES enrolments(enrolment_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Legacy import source keys are unique where present. The enrolment table's
-- uq_source_row_key index prevents a source row being accepted twice.

