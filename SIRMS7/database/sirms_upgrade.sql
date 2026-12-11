-- SIRMS safe upgrade for an EXISTING database.
-- Select the existing `sirms` database in phpMyAdmin before importing.
-- This script does not DROP tables or delete student data.
-- MariaDB 10.4 supports ADD COLUMN IF NOT EXISTS.

ALTER TABLE profile_revisions
    ADD COLUMN IF NOT EXISTS reviewed_by INT NULL,
    ADD COLUMN IF NOT EXISTS reviewed_at DATETIME NULL;
