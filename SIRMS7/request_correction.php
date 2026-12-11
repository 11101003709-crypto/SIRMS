<?php
// request_correction.php — create or edit a Draft/Returned profile correction
require_once __DIR__ . '/includes/require_login.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/db_functions.php';

if ($_SESSION['role'] !== 'Student' || $_SESSION['student_id'] === null) {
    http_response_code(403);
    exit('Access denied. Only students can request profile corrections.');
}

$student = find_student_by_id($pdo, $_SESSION['student_id']);
if ($student === false) {
    http_response_code(404);
    exit('Student record not found.');
}

// Find the student's latest enrolment and its course/cohort details.
$enrolmentSql = "SELECT e.enrolment_id, e.cohort_id, e.start_date, e.completion_date,
                        e.status, c.cohort_code, c.intake_year,
                        p.programme_name, p.programme_code
                 FROM enrolments e
                 JOIN cohorts c ON c.cohort_id = e.cohort_id
                 JOIN programmes p ON p.programme_id = c.programme_id
                 WHERE e.student_id = :student_id
                 ORDER BY e.enrolment_id DESC LIMIT 1";
$enrolmentStmt = $pdo->prepare($enrolmentSql);
$enrolmentStmt->execute([':student_id' => (int) $student['student_id']]);
$currentEnrolment = $enrolmentStmt->fetch(PDO::FETCH_ASSOC) ?: [];

// Course choices are cohorts because enrolments.cohort_id references cohorts.
$cohorts = $pdo->query(
    "SELECT c.cohort_id, c.cohort_code, c.intake_year, p.programme_name, p.programme_code
     FROM cohorts c
     JOIN programmes p ON p.programme_id = c.programme_id
     WHERE c.is_active = 1 AND p.is_active = 1
     ORDER BY p.programme_name, c.intake_year DESC, c.cohort_code"
)->fetchAll(PDO::FETCH_ASSOC);

// Permanent address choices.
$dzongkhags = $pdo->query(
    'SELECT dzongkhag_id, dzongkhag_name FROM dzongkhags ORDER BY dzongkhag_name'
);

$revisionStmt = $pdo->prepare(
    "SELECT * FROM profile_revisions
     WHERE student_id = :id AND status IN ('Draft', 'Submitted', 'Returned')
     ORDER BY revision_id DESC LIMIT 1"
);
$revisionStmt->execute([':id' => (int) $student['student_id']]);
$revision = $revisionStmt->fetch(PDO::FETCH_ASSOC) ?: false;

$errors = [];
$fullName = $student['full_name'] ?? '';
$email = $student['email'] ?? '';
$mobile = $student['mobile'] ?? '';
$previousSchool = $student['previous_school'] ?? '';
$noDirectContact = (int) ($student['no_direct_contact'] ?? 0);
$guardianName = $student['emergency_contact_name'] ?? '';
$guardianRelationship = $student['emergency_contact_relationship'] ?? '';
$guardianPhone = $student['emergency_contact_phone'] ?? '';
$guardianPhoneUnavailable = (int) ($student['emergency_phone_unavailable'] ?? 0);
$villageId = (string) ($student['village_id'] ?? '');
$cohortId = (string) ($currentEnrolment['cohort_id'] ?? '');
$startDate = $currentEnrolment['start_date'] ?? '';
$completionDate = $currentEnrolment['completion_date'] ?? '';

if ($revision !== false && in_array($revision['status'], ['Draft', 'Returned'], true)) {
    foreach ([
        'full_name' => 'fullName', 'email' => 'email', 'mobile' => 'mobile',
        'previous_school' => 'previousSchool',
        'no_direct_contact' => 'noDirectContact',
        'emergency_contact_name' => 'guardianName',
        'emergency_contact_relationship' => 'guardianRelationship',
        'emergency_contact_phone' => 'guardianPhone',
        'emergency_phone_unavailable' => 'guardianPhoneUnavailable',
        'village_id' => 'villageId', 'cohort_id' => 'cohortId',
        'start_date' => 'startDate', 'completion_date' => 'completionDate'
    ] as $column => $variable) {
        if (array_key_exists($column, $revision)) {
            $$variable = $revision[$column] ?? '';
        }
    }
    $noDirectContact = (int) $noDirectContact;
    $guardianPhoneUnavailable = (int) $guardianPhoneUnavailable;
}

// Resolve selected village's parent IDs so the dependent address dropdowns can be refilled.
$gewogId = '';
$dzongkhagId = '';
if ($villageId !== '' && ctype_digit((string) $villageId)) {
    $addressStmt = $pdo->prepare(
        'SELECT g.gewog_id, g.dzongkhag_id
         FROM villages v JOIN gewogs g ON g.gewog_id = v.gewog_id
         WHERE v.village_id = :village'
    );
    $addressStmt->execute([':village' => (int) $villageId]);
    $addressParents = $addressStmt->fetch(PDO::FETCH_ASSOC);
    if ($addressParents) {
        $gewogId = (string) $addressParents['gewog_id'];
        $dzongkhagId = (string) $addressParents['dzongkhag_id'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/includes/csrf_check.php';

    if ($revision !== false && $revision['status'] === 'Submitted') {
        $errors[] = 'You already have a submitted correction waiting for review.';
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $mobile = trim($_POST['mobile'] ?? '');
        $previousSchool = trim($_POST['previous_school'] ?? '');
        $noDirectContact = isset($_POST['no_direct_contact']) ? 1 : 0;
        $guardianName = trim($_POST['emergency_contact_name'] ?? '');
        $guardianRelationship = trim($_POST['emergency_contact_relationship'] ?? '');
        $guardianPhone = trim($_POST['emergency_contact_phone'] ?? '');
        $guardianPhoneUnavailable = isset($_POST['emergency_phone_unavailable']) ? 1 : 0;
        $villageId = trim($_POST['village_id'] ?? '');
        $dzongkhagId = trim($_POST['dzongkhag_id'] ?? '');
        $gewogId = trim($_POST['gewog_id'] ?? '');
        $cohortId = trim($_POST['cohort_id'] ?? '');
        $startDate = trim($_POST['start_date'] ?? '');
        $completionDate = trim($_POST['completion_date'] ?? '');

        if ($fullName === '' || mb_strlen($fullName) > 150) $errors[] = 'Enter a full name (maximum 150 characters).';
        if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254)) $errors[] = 'Enter a valid email address.';
        if (strlen($mobile) > 30) $errors[] = 'Mobile number must be 30 characters or fewer.';
        if (strlen($previousSchool) > 150) $errors[] = 'Previous School must be 150 characters or fewer.';
        if ($guardianName === '' || $guardianRelationship === '') $errors[] = 'Guardian/emergency contact name and relationship are required.';
        if ($guardianPhone === '' && !$guardianPhoneUnavailable) $errors[] = 'Enter the guardian phone number or select phone unavailable.';
        if ($guardianPhone !== '' && $guardianPhoneUnavailable) $errors[] = 'Enter a guardian phone number OR mark it unavailable, not both.';
        if (strlen($guardianPhone) > 30) $errors[] = 'Guardian phone number must be 30 characters or fewer.';

        $validDate = static function ($value) {
            if ($value === '') return true;
            $date = DateTime::createFromFormat('Y-m-d', $value);
            return $date && $date->format('Y-m-d') === $value;
        };
        if (!$validDate($startDate) || !$validDate($completionDate)) $errors[] = 'Enter valid course dates.';
        if ($startDate !== '' && $completionDate !== '' && $completionDate < $startDate) $errors[] = 'Actual course completion date cannot be earlier than the course start date.';

        // Validate selected course/cohort.
        if ($cohortId !== '') {
            if (!ctype_digit($cohortId)) {
                $errors[] = 'Choose a valid course/cohort.';
            } else {
                $courseCheck = $pdo->prepare(
                    'SELECT COUNT(*) FROM cohorts c JOIN programmes p ON p.programme_id = c.programme_id
                     WHERE c.cohort_id = :cohort AND c.is_active = 1 AND p.is_active = 1'
                );
                $courseCheck->execute([':cohort' => (int) $cohortId]);
                if ((int) $courseCheck->fetchColumn() !== 1) $errors[] = 'The selected course/cohort is not available.';
            }
        }

        // Validate that village belongs to the selected Gewog and Dzongkhag.
        if ($villageId === '' || !ctype_digit($villageId) || !ctype_digit($gewogId) || !ctype_digit($dzongkhagId)) {
            $errors[] = 'Please choose the Dzongkhag, Gewog and Village.';
        } else {
            $addressCheck = $pdo->prepare(
                'SELECT COUNT(*) FROM villages v JOIN gewogs g ON g.gewog_id = v.gewog_id
                 WHERE v.village_id = :village AND g.gewog_id = :gewog AND g.dzongkhag_id = :dzongkhag'
            );
            $addressCheck->execute([
                ':village' => (int) $villageId,
                ':gewog' => (int) $gewogId,
                ':dzongkhag' => (int) $dzongkhagId
            ]);
            if ((int) $addressCheck->fetchColumn() !== 1) $errors[] = 'That address does not exist. Please choose the address again.';
        }

        if (!$errors) {
            $params = [
                ':name' => $fullName,
                ':email' => $email === '' ? null : $email,
                ':mobile' => $mobile === '' ? null : $mobile,
                ':previous_school' => $previousSchool === '' ? null : $previousSchool,
                ':no_contact' => $noDirectContact,
                ':guardian_name' => $guardianName,
                ':guardian_relationship' => $guardianRelationship,
                ':guardian_phone' => $guardianPhone === '' ? null : $guardianPhone,
                ':guardian_unavailable' => $guardianPhoneUnavailable,
                ':village' => (int) $villageId,
                ':cohort' => $cohortId === '' ? null : (int) $cohortId,
                ':start_date' => $startDate === '' ? null : $startDate,
                ':completion_date' => $completionDate === '' ? null : $completionDate
            ];

            if ($revision !== false) {
                $saveSql = "UPDATE profile_revisions SET
                    full_name = :name, email = :email, mobile = :mobile,
                    previous_school = :previous_school, no_direct_contact = :no_contact,
                    emergency_contact_name = :guardian_name,
                    emergency_contact_relationship = :guardian_relationship,
                    emergency_contact_phone = :guardian_phone,
                    emergency_phone_unavailable = :guardian_unavailable,
                    village_id = :village, cohort_id = :cohort,
                    start_date = :start_date, completion_date = :completion_date
                    WHERE revision_id = :revision_id AND student_id = :student_id
                      AND status IN ('Draft', 'Returned')";
                $params[':revision_id'] = (int) $revision['revision_id'];
                $params[':student_id'] = (int) $student['student_id'];
            } else {
                $saveSql = "INSERT INTO profile_revisions
                    (student_id, full_name, email, mobile, previous_school, no_direct_contact,
                     emergency_contact_name, emergency_contact_relationship,
                     emergency_contact_phone, emergency_phone_unavailable,
                     village_id, cohort_id, start_date, completion_date, status)
                    VALUES (:student_id, :name, :email, :mobile, :previous_school, :no_contact,
                     :guardian_name, :guardian_relationship, :guardian_phone, :guardian_unavailable,
                     :village, :cohort, :start_date, :completion_date, 'Draft')";
                $params[':student_id'] = (int) $student['student_id'];
            }

            $pdo->beginTransaction();
            try {
                $saveStmt = $pdo->prepare($saveSql);
                $saveStmt->execute($params);
                $pdo->commit();
                header('Location: my_corrections.php?saved=1');
                exit;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                throw $e;
            }
        }
    }
}

$gewogs = false;
if ($dzongkhagId !== '' && ctype_digit((string) $dzongkhagId)) {
    $gewogs = $pdo->prepare('SELECT gewog_id, gewog_name FROM gewogs WHERE dzongkhag_id = :id ORDER BY gewog_name');
    $gewogs->execute([':id' => (int) $dzongkhagId]);
}
$villages = false;
if ($gewogId !== '' && ctype_digit((string) $gewogId)) {
    $villages = $pdo->prepare('SELECT village_id, village_name FROM villages WHERE gewog_id = :id ORDER BY village_name');
    $villages->execute([':id' => (int) $gewogId]);
}

$pageTitle = 'Request a Correction';
include __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4 p-md-5">
                <h2 class="mb-2">Request a Correction</h2>
                <p class="text-muted mb-4">Update the information you want to request a correction for.</p>
                <div class="alert alert-info">Your verified student profile and enrolment will not change until the correction has been reviewed and approved.</div>

                <?php if ($revision !== false && $revision['status'] === 'Submitted'): ?>
                    <div class="alert alert-warning">You already have a submitted correction waiting for review.</div>
                    <a href="my_corrections.php" class="btn btn-primary">View My Corrections</a>
                <?php else: ?>
                    <?php if ($errors): ?>
                        <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?></ul></div>
                    <?php endif; ?>

                    <form method="POST" action="request_correction.php">
                        <?php include __DIR__ . '/includes/csrf_field.php'; ?>
                        <fieldset class="mb-4">
                            <legend>Student Information</legend>
                            <div class="mb-3"><label for="full_name" class="form-label">Full Name</label><input type="text" id="full_name" name="full_name" class="form-control" maxlength="150" required value="<?= htmlspecialchars($fullName) ?>"></div>
                            <div class="mb-3"><label for="email" class="form-label">Email</label><input type="email" id="email" name="email" class="form-control" maxlength="254" value="<?= htmlspecialchars($email) ?>"></div>
                            <div class="mb-3"><label for="mobile" class="form-label">Mobile</label><input type="text" id="mobile" name="mobile" class="form-control" maxlength="30" value="<?= htmlspecialchars($mobile) ?>"></div>
                        </fieldset>

                        <fieldset class="mb-4">
                            <legend>Enrollment</legend>
                            <div class="mb-3">
                                <label for="cohort_id" class="form-label">Course</label>
                                <select id="cohort_id" name="cohort_id" class="form-select">
                                    <option value="">-- Select a course/cohort --</option>
                                    <?php foreach ($cohorts as $course): ?>
                                        <option value="<?= (int) $course['cohort_id'] ?>" <?= (string) $course['cohort_id'] === (string) $cohortId ? 'selected' : '' ?>><?= htmlspecialchars($course['programme_name'] . ' (' . $course['programme_code'] . ') — ' . $course['cohort_code'] . ' / ' . $course['intake_year']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="form-text">The course is selected through its cohort because enrolments are linked to cohorts.</small>
                            </div>
                            <div class="mb-3"><label for="start_date" class="form-label">Course Start Date</label><input type="date" id="start_date" name="start_date" class="form-control" value="<?= htmlspecialchars((string) $startDate) ?>"></div>
                            <div class="mb-3"><label for="completion_date" class="form-label">Actual Course Completion Date</label><input type="date" id="completion_date" name="completion_date" class="form-control" value="<?= htmlspecialchars((string) $completionDate) ?>"></div>
                            <div class="mb-3"><label for="previous_school" class="form-label">Previous School / Last School</label><input type="text" id="previous_school" name="previous_school" class="form-control" maxlength="150" value="<?= htmlspecialchars($previousSchool) ?>"></div>
                        </fieldset>

                        <fieldset class="mb-4">
                            <legend>Guardian / Emergency Contact</legend>
                            <div class="mb-3"><label for="emergency_contact_name" class="form-label">Contact Person Name</label><input type="text" id="emergency_contact_name" name="emergency_contact_name" class="form-control" maxlength="150" required value="<?= htmlspecialchars($guardianName) ?>"></div>
                            <div class="mb-3"><label for="emergency_contact_relationship" class="form-label">Relationship to Student</label><input type="text" id="emergency_contact_relationship" name="emergency_contact_relationship" class="form-control" maxlength="60" required value="<?= htmlspecialchars($guardianRelationship) ?>" placeholder="e.g. Parent, Guardian, Spouse"></div>
                            <div class="mb-3"><label for="emergency_contact_phone" class="form-label">Contact Phone</label><input type="text" id="emergency_contact_phone" name="emergency_contact_phone" class="form-control" maxlength="30" value="<?= htmlspecialchars($guardianPhone) ?>"></div>
                            <div class="form-check"><input type="checkbox" id="emergency_phone_unavailable" name="emergency_phone_unavailable" value="1" class="form-check-input" <?= $guardianPhoneUnavailable ? 'checked' : '' ?>><label for="emergency_phone_unavailable" class="form-check-label">Guardian phone number unavailable</label></div>
                        </fieldset>

                        <div class="form-check mb-4"><input type="checkbox" id="no_direct_contact" name="no_direct_contact" value="1" class="form-check-input" <?= $noDirectContact ? 'checked' : '' ?>><label for="no_direct_contact" class="form-check-label">No direct contact</label></div>

                        <fieldset class="mb-4">
                            <legend>Permanent Address *</legend>
                            <div class="mb-3"><label for="dzongkhag_id" class="form-label">Dzongkhag</label><select id="dzongkhag_id" name="dzongkhag_id" class="form-select" required><option value="">-- Choose a Dzongkhag --</option><?php while ($row = $dzongkhags->fetch(PDO::FETCH_ASSOC)): ?><option value="<?= (int) $row['dzongkhag_id'] ?>" <?= (string) $row['dzongkhag_id'] === (string) $dzongkhagId ? 'selected' : '' ?>><?= htmlspecialchars($row['dzongkhag_name']) ?></option><?php endwhile; ?></select></div>
                            <div class="mb-3"><label for="gewog_id" class="form-label">Gewog</label><select id="gewog_id" name="gewog_id" class="form-select" <?= $gewogs === false ? 'disabled' : '' ?> required><option value="">-- Choose a Gewog --</option><?php if ($gewogs !== false): while ($row = $gewogs->fetch(PDO::FETCH_ASSOC)): ?><option value="<?= (int) $row['gewog_id'] ?>" <?= (string) $row['gewog_id'] === (string) $gewogId ? 'selected' : '' ?>><?= htmlspecialchars($row['gewog_name']) ?></option><?php endwhile; endif; ?></select></div>
                            <div class="mb-3"><label for="village_id" class="form-label">Village</label><select id="village_id" name="village_id" class="form-select" <?= $villages === false ? 'disabled' : '' ?> required><option value="">-- Choose a Village --</option><?php if ($villages !== false): while ($row = $villages->fetch(PDO::FETCH_ASSOC)): ?><option value="<?= (int) $row['village_id'] ?>" <?= (string) $row['village_id'] === (string) $villageId ? 'selected' : '' ?>><?= htmlspecialchars($row['village_name']) ?></option><?php endwhile; endif; ?></select></div>
                            <p id="address_message" class="form-text"></p>
                        </fieldset>

                        <button type="submit" class="btn btn-primary">Save Draft</button>
                        <a href="my_corrections.php" class="btn btn-outline-secondary">Cancel</a>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<script src="js/address.js"></script>
<?php include __DIR__ . '/includes/footer.php'; ?>
