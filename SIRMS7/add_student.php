<?php
// add_student.php — add a student and create the student's initial enrolment
require_once __DIR__ . '/includes/require_staff.php';
require_once __DIR__ . '/includes/db.php';

// Student details
$studentNumber = '';
$fullName = '';
$email = '';
$mobile = '';
$previousSchool = '';
$cohortId = '';
$courseStartDate = '';
$courseCompletionDate = '';
$noDirectContact = 0;
$guardianName = '';
$guardianRelationship = '';
$guardianPhone = '';
$guardianPhoneUnavailable = 0;

// Permanent address
$dzongkhagId = '';
$gewogId = '';
$villageId = '';
$addressError = '';
$errors = [];

// Validate a YYYY-MM-DD date without relying only on browser validation.
function isValidFormDate(string $date): bool
{
    $parsed = DateTime::createFromFormat('Y-m-d', $date);
    return $parsed !== false && $parsed->format('Y-m-d') === $date;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/includes/csrf_check.php';

    $studentNumber = trim($_POST['student_number'] ?? '');
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');
    $previousSchool = trim($_POST['previous_school'] ?? '');
    $cohortId = trim($_POST['cohort_id'] ?? '');
    $courseStartDate = trim($_POST['course_start_date'] ?? '');
    $courseCompletionDate = trim($_POST['course_completion_date'] ?? '');
    $noDirectContact = isset($_POST['no_direct_contact']) ? 1 : 0;
    $guardianName = trim($_POST['emergency_contact_name'] ?? '');
    $guardianRelationship = trim($_POST['emergency_contact_relationship'] ?? '');
    $guardianPhone = trim($_POST['emergency_contact_phone'] ?? '');
    $guardianPhoneUnavailable = isset($_POST['emergency_phone_unavailable']) ? 1 : 0;

    if (isset($_POST['dzongkhag_id'])) $dzongkhagId = $_POST['dzongkhag_id'];
    if (isset($_POST['gewog_id'])) $gewogId = $_POST['gewog_id'];
    if (isset($_POST['village_id'])) $villageId = $_POST['village_id'];

    // Student validation
    if ($studentNumber === '') $errors[] = 'Student number is required.';
    if ($fullName === '') $errors[] = 'Full name is required.';
    if ($guardianName === '' || $guardianRelationship === '') {
        $errors[] = 'Guardian/emergency contact name and relationship are required.';
    }
    if ($guardianPhone === '' && !$guardianPhoneUnavailable) {
        $errors[] = 'Enter the guardian phone number or select phone unavailable.';
    }
    if ($guardianPhone !== '' && $guardianPhoneUnavailable) {
        $errors[] = 'Enter a guardian phone number OR mark it unavailable, not both.';
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (mb_strlen($previousSchool) > 150) {
        $errors[] = 'Previous School must be 150 characters or fewer.';
    }

    // Initial enrolment validation
    if ($cohortId === '' || !ctype_digit($cohortId)) {
        $errors[] = 'Please select a course.';
    }
    if (!isValidFormDate($courseStartDate)) {
        $errors[] = 'Please enter a valid Course Start Date.';
    }
    if ($courseCompletionDate !== '' && !isValidFormDate($courseCompletionDate)) {
        $errors[] = 'Please enter a valid actual Course Completion Date.';
    }
    if ($courseCompletionDate !== '' && isValidFormDate($courseStartDate)
        && $courseCompletionDate < $courseStartDate) {
        $errors[] = 'Course Completion Date cannot be earlier than Course Start Date.';
    }

    // Check that the selected course/cohort is active.
    if ($cohortId !== '' && ctype_digit($cohortId)) {
        $courseCheck = $pdo->prepare(
            'SELECT COUNT(*)
             FROM cohorts c
             INNER JOIN programmes p ON p.programme_id = c.programme_id
             WHERE c.cohort_id = :cohort
               AND c.is_active = 1
               AND p.is_active = 1'
        );
        $courseCheck->execute([':cohort' => (int) $cohortId]);
        if ((int) $courseCheck->fetchColumn() === 0) {
            $errors[] = 'The selected course is unavailable. Please choose an active course.';
        }
    }

    // Validate that the selected Dzongkhag, Gewog and Village belong together.
    if ($villageId === ''
        || !ctype_digit((string) $dzongkhagId)
        || !ctype_digit((string) $gewogId)
        || !ctype_digit((string) $villageId)) {
        $addressError = 'Please choose the Dzongkhag, Gewog and Village.';
    } else {
        $check = $pdo->prepare(
            'SELECT COUNT(*)
             FROM villages
             INNER JOIN gewogs ON gewogs.gewog_id = villages.gewog_id
             WHERE villages.village_id = :village
               AND gewogs.gewog_id = :gewog
               AND gewogs.dzongkhag_id = :dzongkhag'
        );
        $check->execute([
            ':village' => (int) $villageId,
            ':gewog' => (int) $gewogId,
            ':dzongkhag' => (int) $dzongkhagId,
        ]);
        if ((int) $check->fetchColumn() === 0) {
            $addressError = 'That address does not exist. Please choose again.';
        }
    }
    if ($addressError !== '') $errors[] = $addressError;

    // Save student and initial enrolment together so neither is saved alone.
    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $studentInsert = $pdo->prepare(
                'INSERT INTO students
                    (student_number, full_name, email, mobile, previous_school,
                     no_direct_contact, village_id, emergency_contact_name,
                     emergency_contact_relationship, emergency_contact_phone,
                     emergency_phone_unavailable)
                 VALUES
                    (:number, :name, :email, :mobile, :previous_school,
                     :no_contact, :village, :guardian_name, :guardian_relationship,
                     :guardian_phone, :guardian_phone_unavailable)'
            );
            $studentInsert->execute([
                ':number' => $studentNumber,
                ':name' => $fullName,
                ':email' => $email === '' ? null : $email,
                ':mobile' => $mobile === '' ? null : $mobile,
                ':previous_school' => $previousSchool === '' ? null : $previousSchool,
                ':no_contact' => $noDirectContact,
                ':village' => (int) $villageId,
                ':guardian_name' => $guardianName,
                ':guardian_relationship' => $guardianRelationship,
                ':guardian_phone' => $guardianPhone === '' ? null : $guardianPhone,
                ':guardian_phone_unavailable' => $guardianPhoneUnavailable,
            ]);

            $newStudentId = (int) $pdo->lastInsertId();
            // A supplied actual completion date means the course is completed;
            // otherwise the new enrolment enters the existing provisional workflow.
            $enrolmentStatus = $courseCompletionDate !== '' ? 'Completed' : 'Provisional';

            $enrolmentInsert = $pdo->prepare(
                'INSERT INTO enrolments
                    (student_id, cohort_id, status, start_date, completion_date, version, source_type)
                 VALUES
                    (:student_id, :cohort_id, :status, :start_date, :completion_date, 1, \'Live\')'
            );
            $enrolmentInsert->execute([
                ':student_id' => $newStudentId,
                ':cohort_id' => (int) $cohortId,
                ':status' => $enrolmentStatus,
                ':start_date' => $courseStartDate,
                ':completion_date' => $courseCompletionDate === '' ? null : $courseCompletionDate,
            ]);

            $pdo->commit();
            header('Location: students.php?added=1');
            exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($e->getCode() === '23000') {
                $errors[] = 'This student number or enrolment already exists. Please check the student record.';
            } else {
                throw $e;
            }
        }
    }
}

// Active course/cohort options. The enrolment table stores cohort_id,
// so the selection displays the programme name and its cohort code.
$courses = $pdo->query(
    'SELECT c.cohort_id, c.cohort_code, c.start_date AS cohort_start_date,
            p.programme_name, p.programme_code
     FROM cohorts c
     INNER JOIN programmes p ON p.programme_id = c.programme_id
     WHERE c.is_active = 1 AND p.is_active = 1
     ORDER BY p.programme_name, c.intake_year DESC, c.cohort_code'
);

// ---------- E. Week 11: the choices for the three address boxes
$dzongkhags = $pdo->query(
    'SELECT dzongkhag_id, dzongkhag_name
     FROM dzongkhags
     ORDER BY dzongkhag_name'
);

// After an error, refill the Gewog and Village boxes with old choices
$gewogs = false;

if ($dzongkhagId !== '' && ctype_digit((string) $dzongkhagId)) {
    $gewogs = $pdo->prepare(
        'SELECT gewog_id, gewog_name
         FROM gewogs
         WHERE dzongkhag_id = :id
         ORDER BY gewog_name'
    );

    $gewogs->bindValue(':id', (int) $dzongkhagId, PDO::PARAM_INT);
    $gewogs->execute();
}

$villages = false;

if ($gewogId !== '' && ctype_digit((string) $gewogId)) {
    $villages = $pdo->prepare(
        'SELECT village_id, village_name
         FROM villages
         WHERE gewog_id = :id
         ORDER BY village_name'
    );

    $villages->bindValue(':id', (int) $gewogId, PDO::PARAM_INT);
    $villages->execute();
}

$pageTitle = 'Add Student';
include __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">

        <div class="card shadow-sm border-0">
            <div class="card-body p-4 p-md-5">

                <h2 class="mb-2">Add Student</h2>
                <p class="text-muted mb-4">
                    Enter the student's information below.
                </p>

                <?php if (count($errors) > 0): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="add_student.php">
                    <?php include __DIR__ . '/includes/csrf_field.php'; ?>

                    <div class="mb-3">
                        <label for="student_number" class="form-label">
                            Student Number
                        </label>
                        <input
                            type="text"
                            class="form-control"
                            id="student_number"
                            name="student_number"
                            value="<?= htmlspecialchars($studentNumber) ?>"
                            required
                        >
                    </div>

                    <div class="mb-3">
                        <label for="full_name" class="form-label">
                            Full Name
                        </label>
                        <input
                            type="text"
                            class="form-control"
                            id="full_name"
                            name="full_name"
                            value="<?= htmlspecialchars($fullName) ?>"
                            required
                        >
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input
                            type="email"
                            class="form-control"
                            id="email"
                            name="email"
                            value="<?= htmlspecialchars($email) ?>"
                        >
                    </div>

                    <div class="mb-3">
                        <label for="mobile" class="form-label">Mobile</label>
                        <input
                            type="text"
                            class="form-control"
                            id="mobile"
                            name="mobile"
                            value="<?= htmlspecialchars($mobile) ?>"
                        >
                    </div>

                    <fieldset class="mb-4">
                        <legend>Enrollment</legend>

                        <div class="mb-3">
                            <label for="cohort_id" class="form-label">Course</label>
                            <select class="form-select" id="cohort_id" name="cohort_id" required>
                                <option value="">-- Select a Course --</option>
                                <?php while ($course = $courses->fetch(PDO::FETCH_ASSOC)): ?>
                                    <option value="<?= (int) $course['cohort_id'] ?>"
                                        <?= (string) $cohortId === (string) $course['cohort_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($course['programme_name'] . ' (' . $course['cohort_code'] . ')') ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                            <small class="form-text text-muted">Select the active programme and cohort for this student.</small>
                        </div>

                        <div class="mb-3">
                            <label for="course_start_date" class="form-label">Course Start Date</label>
                            <input type="date" class="form-control" id="course_start_date"
                                   name="course_start_date" value="<?= htmlspecialchars($courseStartDate) ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="course_completion_date" class="form-label">Actual Course Completion Date</label>
                            <input type="date" class="form-control" id="course_completion_date"
                                   name="course_completion_date" value="<?= htmlspecialchars($courseCompletionDate) ?>">
                            <small class="form-text text-muted">Leave blank if the student has not completed the course yet.</small>
                        </div>

                        <div class="mb-3">
                            <label for="previous_school" class="form-label">Previous School / Last School</label>
                            <input type="text" class="form-control" id="previous_school" name="previous_school"
                                   maxlength="150" value="<?= htmlspecialchars($previousSchool) ?>">
                        </div>
                    </fieldset>

                    <fieldset class="mb-4">
                        <legend>Guardian / Emergency Contact</legend>
                        <div class="mb-3">
                            <label for="emergency_contact_name" class="form-label">Contact Person Name</label>
                            <input type="text" class="form-control" id="emergency_contact_name" name="emergency_contact_name" maxlength="150" required value="<?= htmlspecialchars($guardianName) ?>">
                        </div>
                        <div class="mb-3">
                            <label for="emergency_contact_relationship" class="form-label">Relationship to Student</label>
                            <input type="text" class="form-control" id="emergency_contact_relationship" name="emergency_contact_relationship" maxlength="60" required value="<?= htmlspecialchars($guardianRelationship) ?>" placeholder="e.g. Parent, Guardian, Spouse">
                        </div>
                        <div class="mb-3">
                            <label for="emergency_contact_phone" class="form-label">Contact Phone</label>
                            <input type="text" class="form-control" id="emergency_contact_phone" name="emergency_contact_phone" maxlength="30" value="<?= htmlspecialchars($guardianPhone) ?>">
                        </div>
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="emergency_phone_unavailable" name="emergency_phone_unavailable" value="1" <?= $guardianPhoneUnavailable ? 'checked' : '' ?>>
                            <label class="form-check-label" for="emergency_phone_unavailable">Guardian phone number unavailable</label>
                        </div>
                    </fieldset>

                    <div class="form-check mb-4">
                        <input
                            type="checkbox"
                            class="form-check-input"
                            id="no_direct_contact"
                            name="no_direct_contact"
                            value="1"
                            <?= $noDirectContact ? 'checked' : '' ?>
                        >
                        <label class="form-check-label" for="no_direct_contact">
                            No direct contact
                        </label>
                    </div>

                    <!-- Week 11: permanent address — three dependent boxes -->
                    <fieldset class="mb-4">
                        <legend>Permanent address *</legend>

                        <div class="mb-3">
                            <label for="dzongkhag_id" class="form-label">
                                Dzongkhag
                            </label>

                            <select
                                class="form-select"
                                id="dzongkhag_id"
                                name="dzongkhag_id"
                                required
                            >
                                <option value="">-- Choose a Dzongkhag --</option>

                                <?php while ($row = $dzongkhags->fetch(PDO::FETCH_ASSOC)): ?>
                                    <?php
                                    $picked = (
                                        (string) $row['dzongkhag_id'] ===
                                        (string) $dzongkhagId
                                    );
                                    ?>
                                    <option
                                        value="<?= (int) $row['dzongkhag_id'] ?>"
                                        <?= $picked ? 'selected' : '' ?>
                                    >
                                        <?= htmlspecialchars($row['dzongkhag_name']) ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="gewog_id" class="form-label">
                                Gewog
                            </label>

                            <select
                                class="form-select"
                                id="gewog_id"
                                name="gewog_id"
                                <?= $gewogs === false ? 'disabled' : '' ?>
                                required
                            >
                                <option value="">-- Choose a Gewog --</option>

                                <?php if ($gewogs !== false): ?>
                                    <?php while ($row = $gewogs->fetch(PDO::FETCH_ASSOC)): ?>
                                        <?php
                                        $picked = (
                                            (string) $row['gewog_id'] ===
                                            (string) $gewogId
                                        );
                                        ?>
                                        <option
                                            value="<?= (int) $row['gewog_id'] ?>"
                                            <?= $picked ? 'selected' : '' ?>
                                        >
                                            <?= htmlspecialchars($row['gewog_name']) ?>
                                        </option>
                                    <?php endwhile; ?>
                                <?php endif; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="village_id" class="form-label">
                                Village
                            </label>

                            <select
                                class="form-select"
                                id="village_id"
                                name="village_id"
                                <?= $villages === false ? 'disabled' : '' ?>
                                required
                            >
                                <option value="">-- Choose a Village --</option>

                                <?php if ($villages !== false): ?>
                                    <?php while ($row = $villages->fetch(PDO::FETCH_ASSOC)): ?>
                                        <?php
                                        $picked = (
                                            (string) $row['village_id'] ===
                                            (string) $villageId
                                        );
                                        ?>
                                        <option
                                            value="<?= (int) $row['village_id'] ?>"
                                            <?= $picked ? 'selected' : '' ?>
                                        >
                                            <?= htmlspecialchars($row['village_name']) ?>
                                        </option>
                                    <?php endwhile; ?>
                                <?php endif; ?>
                            </select>
                        </div>

                        <p id="address_message" class="form-text"></p>
                    </fieldset>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            Save Student
                        </button>

                        <a href="students.php" class="btn btn-outline-secondary">
                            Cancel
                        </a>
                    </div>

                </form>

            </div>
        </div>

    </div>
</div>

<script src="js/address.js"></script>

<?php include __DIR__ . '/includes/footer.php'; ?>
