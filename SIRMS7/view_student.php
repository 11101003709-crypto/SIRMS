<?php
// view_student.php — one student's profile.
// Staff may view anyone; a student may view ONLY their own profile.
require_once __DIR__ . '/includes/require_login.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/db_functions.php';

$isStudent = strtolower($_SESSION['role'] ?? '') === 'student';
$currentStudentId = (int) ($_SESSION['student_id'] ?? 0);

// ---------- A. Which student? ?number=... or "My profile"
$number = isset($_GET['number']) ? trim($_GET['number']) : '';

if ($number === '' && $currentStudentId > 0) {
    $student = find_student_by_id($pdo, $currentStudentId);
} else {
    $student = find_student($pdo, $number);
}

// ---------- B. Ownership check
if ($student !== false && $isStudent) {
    if ((int) $student['student_id'] !== $currentStudentId) {
        http_response_code(403);
        exit('You can only view your own profile.');
    }
}

if ($student === false) {
    http_response_code(404);
    $notFound = true;
    $enrolment = false;
    $address = false;
} else {
    $notFound = false;

    // Ensure the profile-picture value is loaded even if the helper uses an explicit column list.
    $pictureStmt = $pdo->prepare('SELECT profile_picture FROM students WHERE student_id = :id LIMIT 1');
    $pictureStmt->execute([':id' => (int) $student['student_id']]);
    $pictureRow = $pictureStmt->fetch(PDO::FETCH_ASSOC);
    $student['profile_picture'] = $pictureRow['profile_picture'] ?? null;

    // ---------- C. Profile picture upload / replacement
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_profile_picture'])) {
        // Only a student can upload, and only to their own profile.
        if (!$isStudent || (int) $student['student_id'] !== $currentStudentId) {
            http_response_code(403);
            exit('You are not allowed to change this profile picture.');
        }

        if (
            empty($_POST['profile_picture_token']) ||
            empty($_SESSION['profile_picture_token']) ||
            !hash_equals($_SESSION['profile_picture_token'], (string) $_POST['profile_picture_token'])
        ) {
            http_response_code(400);
            exit('Your form session expired. Please refresh the page and try again.');
        }

        if (!isset($_FILES['profile_picture']) || !is_array($_FILES['profile_picture'])) {
            $pictureError = 'Please choose an image to upload.';
        } else {
            $file = $_FILES['profile_picture'];
            $maxSize = 2 * 1024 * 1024; // 2 MB

            if ($file['error'] !== UPLOAD_ERR_OK) {
                $pictureError = ($file['error'] === UPLOAD_ERR_NO_FILE)
                    ? 'Please choose an image to upload.'
                    : 'The image could not be uploaded. Please try again.';
            } elseif ($file['size'] <= 0 || $file['size'] > $maxSize) {
                $pictureError = 'The image must be larger than 0 bytes and no bigger than 2 MB.';
            } elseif (!is_uploaded_file($file['tmp_name'])) {
                $pictureError = 'Invalid uploaded file.';
            } else {
                $imageInfo = @getimagesize($file['tmp_name']);
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $finfo->file($file['tmp_name']);
                $allowedTypes = [
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/webp' => 'webp'
                ];

                if ($imageInfo === false || !isset($allowedTypes[$mimeType])) {
                    $pictureError = 'Only valid JPG, PNG and WEBP images are allowed.';
                } else {
                    $uploadDirectory = __DIR__ . '/uploads/profile_pictures/';

                    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
                        $pictureError = 'The profile picture folder could not be created. Check folder permissions.';
                    } else {
                        // Prevent PHP files from being executed in the image folder on Apache.
                        $htaccessPath = $uploadDirectory . '.htaccess';
                        if (!file_exists($htaccessPath)) {
                            @file_put_contents($htaccessPath, "Options -Indexes\n<FilesMatch \\\"\\.(php[0-9]?|phtml|phar)$\\\">\nRequire all denied\n</FilesMatch>\n");
                        }

                        $newFileName = bin2hex(random_bytes(20)) . '.' . $allowedTypes[$mimeType];
                        $destination = $uploadDirectory . $newFileName;
                        $relativePath = 'uploads/profile_pictures/' . $newFileName;

                        if (!move_uploaded_file($file['tmp_name'], $destination)) {
                            $pictureError = 'The profile picture could not be saved. Please try again.';
                        } else {
                            try {
                                $updateStmt = $pdo->prepare(
                                    'UPDATE students SET profile_picture = :picture WHERE student_id = :id'
                                );
                                $updateStmt->execute([
                                    ':picture' => $relativePath,
                                    ':id' => (int) $student['student_id']
                                ]);

                                // Remove the previous image only after the new image is saved and recorded.
                                $oldPicture = (string) ($student['profile_picture'] ?? '');
                                if (
                                    $oldPicture !== '' &&
                                    strpos($oldPicture, 'uploads/profile_pictures/') === 0 &&
                                    basename($oldPicture) === substr($oldPicture, strlen('uploads/profile_pictures/'))
                                ) {
                                    $oldPath = __DIR__ . '/' . $oldPicture;
                                    if (is_file($oldPath)) {
                                        @unlink($oldPath);
                                    }
                                }

                                $_SESSION['profile_picture_token'] = bin2hex(random_bytes(32));
                                $redirectUrl = 'view_student.php' . ($number !== '' ? '?number=' . rawurlencode($number) . '&picture=updated' : '?picture=updated');
                                header('Location: ' . $redirectUrl);
                                exit;
                            } catch (PDOException $e) {
                                if (is_file($destination)) {
                                    @unlink($destination);
                                }
                                error_log('SIRMS profile picture update failed: ' . $e->getMessage());
                                $pictureError = 'The profile picture could not be updated. Please try again.';
                            }
                        }
                    }
                }
            }
        }
    }

    // Prepare a CSRF token for the upload form.
    if (empty($_SESSION['profile_picture_token'])) {
        $_SESSION['profile_picture_token'] = bin2hex(random_bytes(32));
    }

    // ---------- D. Permanent address
    $address = false;
    if (!empty($student['village_id'])) {
        $sql = 'SELECT villages.village_name,
                       gewogs.gewog_name,
                       dzongkhags.dzongkhag_name
                FROM villages
                JOIN gewogs ON gewogs.gewog_id = villages.gewog_id
                JOIN dzongkhags ON dzongkhags.dzongkhag_id = gewogs.dzongkhag_id
                WHERE villages.village_id = :id';
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':id', (int) $student['village_id'], PDO::PARAM_INT);
        $stmt->execute();
        $address = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // ---------- E. Latest enrolment and course information
    $sql = 'SELECT e.enrolment_id,
                   e.status,
                   e.start_date,
                   e.completion_date,
                   c.cohort_code,
                   c.intake_year,
                   p.programme_name,
                   p.programme_code
            FROM enrolments e
            LEFT JOIN cohorts c ON c.cohort_id = e.cohort_id
            LEFT JOIN programmes p ON p.programme_id = c.programme_id
            WHERE e.student_id = :student_id
            ORDER BY e.enrolment_id DESC
            LIMIT 1';
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':student_id', (int) $student['student_id'], PDO::PARAM_INT);
    $stmt->execute();
    $enrolment = $stmt->fetch(PDO::FETCH_ASSOC);
}

$pageTitle = 'Student Profile';
include __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4 p-md-5">
                <?php if ($notFound): ?>
                    <h2>Student not found</h2>
                    <p class="text-muted">No student record was found.</p>
                    <?php if (!$isStudent): ?>
                        <a href="students.php" class="btn btn-primary">Back to Student List</a>
                    <?php endif; ?>
                <?php else: ?>
                    <?php
                    $picturePath = (string) ($student['profile_picture'] ?? '');
                    $pictureExists = $picturePath !== ''
                        && strpos($picturePath, 'uploads/profile_pictures/') === 0
                        && is_file(__DIR__ . '/' . $picturePath);
                    ?>

                    <div class="text-center mb-4">
                        <?php if ($pictureExists): ?>
                            <img
                                src="<?= htmlspecialchars($picturePath, ENT_QUOTES, 'UTF-8') ?>?v=<?= (int) filemtime(__DIR__ . '/' . $picturePath) ?>"
                                alt="Student profile picture"
                                class="sirms-profile-picture mb-3"
                            >
                        <?php else: ?>
                            <div class="sirms-profile-picture-placeholder mb-3" aria-label="No profile picture">
                                <?= htmlspecialchars(strtoupper(substr(trim($student['full_name']), 0, 1)), ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        <?php endif; ?>

                        <h2 class="mb-1"><?= htmlspecialchars($student['full_name']) ?></h2>
                        <p class="text-muted mb-0">Student Profile</p>

                        <?php if ($isStudent): ?>
                            <form method="POST" enctype="multipart/form-data" class="mt-3">
                                <input
                                    type="hidden"
                                    name="profile_picture_token"
                                    value="<?= htmlspecialchars($_SESSION['profile_picture_token'], ENT_QUOTES, 'UTF-8') ?>"
                                >
                                <div class="mb-2">
                                    <input
                                        type="file"
                                        name="profile_picture"
                                        id="profile_picture"
                                        class="form-control"
                                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                        required
                                    >
                                </div>
                                <button type="submit" name="upload_profile_picture" value="1" class="btn btn-primary">
                                    <?= $pictureExists ? 'Change Profile Picture' : 'Upload Profile Picture' ?>
                                </button>
                                <div class="form-text">JPG, PNG or WEBP. Maximum file size: 2 MB.</div>
                            </form>
                            <?php if (!empty($pictureError)): ?>
                                <div class="alert alert-danger mt-3 mb-0" role="alert">
                                    <?= htmlspecialchars($pictureError, ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            <?php endif; ?>
                            <?php if (isset($_GET['picture']) && $_GET['picture'] === 'updated'): ?>
                                <div class="alert alert-success mt-3 mb-0" role="status">
                                    Your profile picture has been updated.
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>

                    <h5 class="mb-3">Student Information</h5>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <tr>
                                <th>Student Number</th>
                                <td><?= htmlspecialchars($student['student_number']) ?></td>
                            </tr>
                            <tr>
                                <th>Full Name</th>
                                <td><?= htmlspecialchars($student['full_name']) ?></td>
                            </tr>
                            <tr>
                                <th>Email</th>
                                <td><?= htmlspecialchars($student['email'] ?? '') ?: 'Not provided' ?></td>
                            </tr>
                            <tr>
                                <th>Mobile</th>
                                <td><?= htmlspecialchars($student['mobile'] ?? '') ?: 'Not provided' ?></td>
                            </tr>
                            <tr>
                                <th>Guardian / Emergency Contact</th>
                                <td><?= htmlspecialchars($student['emergency_contact_name'] ?? '') ?: 'Not recorded' ?></td>
                            </tr>
                            <tr>
                                <th>Relationship</th>
                                <td><?= htmlspecialchars($student['emergency_contact_relationship'] ?? '') ?: 'Not recorded' ?></td>
                            </tr>
                            <tr>
                                <th>Guardian Phone</th>
                                <td><?= htmlspecialchars($student['emergency_contact_phone'] ?? '') ?: ((int) ($student['emergency_phone_unavailable'] ?? 0) === 1 ? 'Unavailable' : 'Not recorded') ?></td>
                            </tr>
                            <tr>
                                <th>No Direct Contact</th>
                                <td><?= (int) ($student['no_direct_contact'] ?? 0) === 1 ? 'Yes' : 'No' ?></td>
                            </tr>
                            <tr>
                                <th>Permanent Address</th>
                                <td>
                                    <?php if ($address !== false): ?>
                                        <?= htmlspecialchars($address['village_name']) ?>,
                                        <?= htmlspecialchars($address['gewog_name']) ?>,
                                        <?= htmlspecialchars($address['dzongkhag_name']) ?>
                                    <?php else: ?>
                                        Not recorded yet.
                                    <?php endif; ?>
                                </td>
                            </tr>
                        </table>
                    </div>

                    <h5 class="mb-3 mt-4">Enrollment</h5>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <tr>
                                <th>Course</th>
                                <td>
                                    <?php if ($enrolment !== false): ?>
                                        <?= htmlspecialchars($enrolment['programme_name'] ?? '') ?: 'Not recorded' ?>
                                        <?php if (!empty($enrolment['programme_code'])): ?>
                                            (<?= htmlspecialchars($enrolment['programme_code']) ?>)
                                        <?php endif; ?>
                                    <?php else: ?>
                                        Not enrolled yet.
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <th>Course Start Date</th>
                                <td><?= $enrolment !== false && !empty($enrolment['start_date']) ? htmlspecialchars($enrolment['start_date']) : 'Not recorded' ?></td>
                            </tr>
                            <tr>
                                <th>Actual Course Completion Date</th>
                                <td><?= $enrolment !== false && !empty($enrolment['completion_date']) ? htmlspecialchars($enrolment['completion_date']) : 'Not completed / Not recorded' ?></td>
                            </tr>
                            <tr>
                                <th>Previous School / Last School</th>
                                <td><?= htmlspecialchars($student['previous_school'] ?? '') ?: 'Not provided' ?></td>
                            </tr>
                            <?php if ($enrolment !== false): ?>
                                <tr>
                                    <th>Enrollment Status</th>
                                    <td><?= htmlspecialchars($enrolment['status'] ?? '') ?: 'Not recorded' ?></td>
                                </tr>
                                <tr>
                                    <th>Cohort</th>
                                    <td><?= htmlspecialchars($enrolment['cohort_code'] ?? '') ?: 'Not recorded' ?></td>
                                </tr>
                            <?php endif; ?>
                        </table>
                    </div>

                    <?php if ($isStudent): ?>
                        <div class="d-flex flex-wrap gap-2 mt-4">
                            <a href="request_correction.php" class="btn btn-primary">Request a Correction</a>
                            <a href="my_corrections.php" class="btn btn-outline-primary">My Corrections</a>
                        </div>
                    <?php else: ?>
                        <a href="students.php" class="btn btn-outline-secondary mt-3">Back to Student List</a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
.sirms-profile-picture {
    width: 90px;
    height: 90px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #456F58;
}

.sirms-profile-picture-placeholder {
    width: 90px;
    height: 90px;
    margin-left: auto;
    margin-right: auto;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #E6EEE2;
    color: #294C3C;
    border: 2px solid #456F58;
    font-size: 2rem;
    font-weight: 600;
}
}
</style>

<?php include __DIR__ . '/includes/footer.php'; ?>
