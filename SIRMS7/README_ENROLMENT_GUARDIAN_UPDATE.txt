SIRMS ENROLMENT AND GUARDIAN UPDATE

New pages:
- programmes.php: Registration staff create programme and cohort/intake records.
- enrolments.php: Registration staff assign students to cohorts and view all enrolment history.

Student guardian/emergency contact:
- add_student.php now requires contact person name and relationship.
- Phone number is optional only when the unavailable checkbox is selected.
- view_student.php displays the saved contact details.

IMPORTANT DATABASE STEP
1. Extract this project over your existing SIRMS folder (keep your current database).
2. Open phpMyAdmin and select the existing database named sirms.
3. Import database/sirms_pdf_upgrade.sql ONCE. This is an additive migration; it does not DROP tables or delete existing student records. It adds the emergency-contact columns and enrolment/programme/cohort structures used by these pages.
4. Sign in with a Registration, Registration Supervisor, Admin, or System Administrator account.
5. Open Programmes & Cohorts and create programme/cohort entries if none exist.
6. Open Enrolments to assign a student to a cohort. A new enrolment begins as Provisional; profile verification changes it to Registered through the review workflow.

The original css/style.css was preserved byte-for-byte. PHP syntax validation was run on all PHP files. Database execution and browser testing still need to be done against your local MySQL database.
