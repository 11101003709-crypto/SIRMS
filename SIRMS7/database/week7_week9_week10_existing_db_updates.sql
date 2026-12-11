-- Safe, repeatable update for an existing SIRMS database.
-- Select the existing sirms database before running.
-- This adds review audit columns only; it does not drop or recreate tables.

ALTER TABLE profile_revisions
    ADD COLUMN IF NOT EXISTS reviewed_by INT NULL,
    ADD COLUMN IF NOT EXISTS reviewed_at DATETIME NULL;
