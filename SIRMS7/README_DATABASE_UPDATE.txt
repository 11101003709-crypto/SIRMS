SIRMS PDF CASE PACK DATABASE UPDATE

For an existing database, select sirms in phpMyAdmin and import:
  database/sirms_pdf_upgrade.sql

This is an additive migration. It does not DROP tables or delete student records.
Back up the database before applying any migration.

Do NOT import database/sirms_schema.sql over an existing database.
