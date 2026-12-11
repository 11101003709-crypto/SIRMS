<?php
// login.php — SIRMS login page
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/db.php';

// ---------- A. Already logged in?
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// ---------- B. Prepare the form
$username = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/includes/csrf_check.php';

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // ---------- C. Find the account
    $sql = 'SELECT * FROM users
            WHERE username = :username AND is_active = 1';

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':username', $username);
    $stmt->execute();

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // ---------- D. Check the password
    $passwordOk = false;

    if ($user !== false) {
        $passwordOk = password_verify($password, $user['password_hash']);
    }

    // ---------- E. Login if correct
    if ($passwordOk) {
        session_regenerate_id(true);

        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['student_id'] = $user['student_id'];
        $_SESSION['must_change_password'] = (int)($user['must_change_password'] ?? 0);

        if ($_SESSION['must_change_password']) {
            header('Location: change_password.php');
        } else {
            header('Location: index.php');
        }
        exit;
    } else {
        $error = 'Username or password is incorrect.';
    }
}

$pageTitle = 'Login';
include __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-7 col-lg-5">
        <div class="card shadow-sm border-0 login-card">
            <div class="card-body p-4 p-md-5">

                <h2 class="text-center mb-2">SIRMS</h2>
                

                <?php if (isset($_GET['timeout'])): ?>
                    <div class="alert alert-warning">
                        Your session expired. Please log in again.
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['disabled'])): ?><div class="alert alert-warning">This account is inactive. Contact Registration.</div><?php endif; ?>
                <?php if (isset($_GET['logout'])): ?>
                    <div class="alert alert-success">
                        You have logged out.
                    </div>
                <?php endif; ?>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="login.php">
                    <?php include __DIR__ . '/includes/csrf_field.php'; ?>

                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input
                            type="text"
                            class="form-control"
                            id="username"
                            name="username"
                            value="<?= htmlspecialchars($username) ?>"
                            required
                        >
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label">Password</label>
                        <input
                            type="password"
                            class="form-control"
                            id="password"
                            name="password"
                            required
                        >
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        Log in
                    </button>
                </form>

            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>