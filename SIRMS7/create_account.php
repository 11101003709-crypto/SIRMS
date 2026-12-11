<?php
// create_account.php — Admin creates login accounts
require_once __DIR__ . '/includes/require_admin.php';
require_once __DIR__ . '/includes/db.php';

// ---------- A. Prepare the form
$username = '';
$role = 'Student';
$studentNumber = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/includes/csrf_check.php';

    // ---------- B. Get the submitted values
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'Student';
    $studentNumber = trim($_POST['student_number'] ?? '');

    $studentId = null;
    $usernameError = '';
    $passwordError = '';
    $roleError = '';
    $numberError = '';

    // ---------- C. Validate the username
    if ($role === 'Student') {
        $username = $studentNumber;
    }

    if (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $username)) {
        $usernameError = 'Username must be 3–50 letters, numbers or underscores.';
    }

    // ---------- D. Validate the password
    if (strlen($password) < 8) {
        $passwordError = 'Password must be at least 8 characters.';
    }

    // ---------- E. Validate the role and student number
    $allowedRoles = ['Student', 'Registration', 'Admin'];

    if (!in_array($role, $allowedRoles, true)) {
        $roleError = 'Please select a valid role.';
    }

    if ($role === 'Student') {
        if ($studentNumber === '') {
            $numberError = 'Student number is required.';
        } else {
            $sql = 'SELECT student_id FROM students
                    WHERE student_number = :number';

            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':number', $studentNumber);
            $stmt->execute();

            $student = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($student === false) {
                $numberError = 'No student was found with that number.';
            } else {
                $studentId = $student['student_id'];
            }
        }
    }

    // ---------- F. No errors? Save with a HASH, never the password
    $noErrors = (
        $usernameError === ''
        && $passwordError === ''
        && $roleError === ''
        && $numberError === ''
    );

    if ($noErrors) {
        $sql = 'INSERT INTO users
                (username, password_hash, role, student_id)
                VALUES (:username, :hash, :role, :sid)';

        $stmt = $pdo->prepare($sql);

        $stmt->bindValue(':username', $username);
        $stmt->bindValue(
            ':hash',
            password_hash($password, PASSWORD_DEFAULT)
        );
        $stmt->bindValue(':role', $role);
        $stmt->bindValue(':sid', $studentId);

        try {
            $stmt->execute();

            header('Location: create_account.php?created=1');
            exit;

        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $usernameError = 'That username is already taken.';
            } else {
                throw $e;
            }
        }
    }

    if ($usernameError !== '') {
        $errors[] = $usernameError;
    }

    if ($passwordError !== '') {
        $errors[] = $passwordError;
    }

    if ($roleError !== '') {
        $errors[] = $roleError;
    }

    if ($numberError !== '') {
        $errors[] = $numberError;
    }
}

$pageTitle = 'Create Account';
include __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-7">

        <div class="card shadow-sm border-0">
            <div class="card-body p-4 p-md-5">

                <h2 class="mb-2">Create Account</h2>

                <p class="text-muted mb-4">
                    Create a login account for a student or staff member.
                </p>

                <?php if (isset($_GET['created'])): ?>
                    <div class="alert alert-success">
                        Account created successfully.
                    </div>
                <?php endif; ?>

                <?php if (count($errors) > 0): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="create_account.php">
                    <?php include __DIR__ . '/includes/csrf_field.php'; ?>

                    <div class="mb-3">
                        <label for="role" class="form-label">Account Role</label>

                        <select
                            name="role"
                            id="role"
                            class="form-select"
                            required
                            onchange="toggleStudentNumber()"
                        >
                            <option value="Student"
                                <?= $role === 'Student' ? 'selected' : '' ?>>
                                Student
                            </option>

                            <option value="Registration"
                                <?= $role === 'Registration' ? 'selected' : '' ?>>
                                Registration
                            </option>

                            <option value="Admin"
                                <?= $role === 'Admin' ? 'selected' : '' ?>>
                                Admin
                            </option>
                        </select>
                    </div>

                    <div class="mb-3" id="studentNumberField">
                        <label for="student_number" class="form-label">
                            Student Number
                        </label>

                        <input
                            type="text"
                            name="student_number"
                            id="student_number"
                            class="form-control"
                            value="<?= htmlspecialchars($studentNumber) ?>"
                            placeholder="Enter the student's number"
                        >

                        <div class="form-text">
                            The student number will also be used as the username.
                        </div>
                    </div>

                    <div class="mb-3" id="usernameField">
                        <label for="username" class="form-label">
                            Username
                        </label>

                        <input
                            type="text"
                            name="username"
                            id="username"
                            class="form-control"
                            value="<?= htmlspecialchars($username) ?>"
                            placeholder="Enter username"
                        >
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label">
                            Password
                        </label>

                        <input
                            type="password"
                            name="password"
                            id="password"
                            class="form-control"
                            required
                        >

                        <div class="form-text">
                            Password must contain at least 8 characters.
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        Create Account
                    </button>

                    <a href="index.php" class="btn btn-outline-secondary">
                        Cancel
                    </a>

                </form>

            </div>
        </div>

    </div>
</div>

<script>
function toggleStudentNumber() {
    const role = document.getElementById('role').value;
    const studentField = document.getElementById('studentNumberField');
    const usernameField = document.getElementById('usernameField');
    const studentNumber = document.getElementById('student_number');

    if (role === 'Student') {
        studentField.style.display = 'block';
        usernameField.style.display = 'none';
        studentNumber.required = true;
    } else {
        studentField.style.display = 'none';
        usernameField.style.display = 'block';
        studentNumber.required = false;
    }
}

toggleStudentNumber();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>