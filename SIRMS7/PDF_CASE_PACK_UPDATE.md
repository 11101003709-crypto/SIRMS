# SIRMS update against the RIM Student Case Pack (Version 1.0)

This update is based on the supplied PDF, not a cosmetic repackaging. Existing `css/style.css`, logo, Bootstrap layout and existing page design are retained.

## Updated in this package

- Additive database migration: profile fields from the case pack, expanded roles, programme/cohort/enrolment tables, faculty assignments, import batch/row structures and audit events.
- Protected-request account revalidation: inactive accounts are refused and role/student-link changes are refreshed on the next request.
- Role guards for Registration, Registration Supervisor, Faculty, Management and System Administrator.
- One-time password replacement endpoint.
- Correction review now locks the exact Submitted revision, checks profile version, acknowledges missing-information exceptions, changes the trusted profile only on verification, registers a provisional enrolment in the same transaction, and writes audit events in that transaction. Return leaves the trusted profile unchanged.
- Faculty roster only lists assigned cohorts and the permitted roster fields.
- Completion report distinguishes completion events from distinct students, uses inclusive completion dates, and exports aggregate-only CSV with an audit event.

## Important implementation boundary

The PDF defines a larger release than the original ZIP. This package adds the database foundation and selected working increments, but it does **not** claim that every FR01-FR16 / AT01-AT20 requirement is complete. In particular, the full student submission form for all newly added profile fields, complete programme/cohort administration, supervisor enrolment transition UI, historical CSV preview/quarantine/approval/commit workflow, account administration protections, and full concurrency/rollback test evidence still require implementation and testing. Do not deploy this classroom project as an operational RIM service.

## Apply to an existing database

1. Make a database backup first.
2. Select the existing `sirms` database in phpMyAdmin.
3. Import `database/sirms_pdf_upgrade.sql`. It is additive and does not drop existing tables.
4. Copy the updated project folder over the existing project, preserving `includes/config.php` settings.
5. Ensure your existing `users.role` values remain valid; old `Admin`, `Registration` and `Student` roles continue to work.
6. Test login, inactive-account denial, student ownership, correction review and report filters using synthetic data.

## Important database note

Do not import the original `database/sirms_schema.sql` into an existing database. It contains DROP statements and an intentionally incomplete students-table placeholder. Use the additive upgrade script above.
