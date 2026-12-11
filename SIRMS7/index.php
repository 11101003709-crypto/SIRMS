<?php
// index.php — SIRMS Home Page

require_once __DIR__ . '/includes/require_login.php';
require_once __DIR__ . '/includes/db.php';

$pageTitle = 'Dashboard';

$role = strtolower(trim($_SESSION['role'] ?? ''));

// Dashboard statistics
$totalStudents = 0;
$awaitingReview = 0;
$activeAccounts = 0;

if ($role === 'admin') {
    try {
        // Total registered students
        $stmt = $pdo->query("SELECT COUNT(*) FROM students");
        $totalStudents = (int) $stmt->fetchColumn();

        // Submitted correction requests awaiting review
        $stmt = $pdo->query(
            "SELECT COUNT(*) FROM profile_revisions WHERE status = 'Submitted'"
        );
        $awaitingReview = (int) $stmt->fetchColumn();

        // Active user accounts
        $stmt = $pdo->query(
            "SELECT COUNT(*) FROM users WHERE is_active = 1"
        );
        $activeAccounts = (int) $stmt->fetchColumn();

    } catch (PDOException $e) {
        error_log("Dashboard statistics error: " . $e->getMessage());
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="main-content dashboard-main-content">

    <!-- Welcome Section: displayed for Admin, Registration and Student -->
    <section class="dashboard-hero">
        <div class="dashboard-hero-content">
            <span class="dashboard-eyebrow">
                <?php
                if ($role === 'admin') {
                    echo 'SIRMS ADMINISTRATION';
                } elseif ($role === 'registration') {
                    echo 'SIRMS REGISTRATION';
                } else {
                    echo 'STUDENT PORTAL';
                }
                ?>
            </span>

            <h1>
                Welcome,
                <?= htmlspecialchars($_SESSION['username'] ?? ucfirst($role)) ?>!
            </h1>

            <p>
                <?php if ($role === 'admin'): ?>
                    Manage student information, registration activities
                    and system accounts from your dashboard.
                <?php elseif ($role === 'registration'): ?>
                    Manage student registrations, view student records
                    and review submitted correction requests.
                <?php else: ?>
                    View your student profile, request profile corrections
                    and keep your information up to date.
                <?php endif; ?>
            </p>
        </div>

        <div class="dashboard-hero-decoration" aria-hidden="true">
            <div class="hero-circle"></div>
        </div>
    </section>

    <?php if ($role === 'admin'): ?>

        <!-- Dashboard Statistics -->
        <section class="dashboard-statistics">

            <div class="dashboard-section-heading">
                <div>
                    <h3>Overview</h3>
                    <p>Summary of your SIRMS records</p>
                </div>
            </div>

            <div class="row g-3">

                <!-- Total Students -->
                <div class="col-md-4">
                    <div class="dashboard-stat-card">
                        <div class="stat-top">
                            <span class="stat-label">Total Students</span>
                            <span class="stat-mark">01</span>
                        </div>
                        <div class="stat-number"><?= $totalStudents ?></div>
                        <p>Registered student records</p>
                    </div>
                </div>

                <!-- Awaiting Review -->
                <div class="col-md-4">
                    <div class="dashboard-stat-card">
                        <div class="stat-top">
                            <span class="stat-label">Awaiting Review</span>
                            <span class="stat-mark">02</span>
                        </div>
                        <div class="stat-number"><?= $awaitingReview ?></div>
                        <p>Submitted correction requests</p>
                    </div>
                </div>

                <!-- Active Accounts -->
                <div class="col-md-4">
                    <div class="dashboard-stat-card">
                        <div class="stat-top">
                            <span class="stat-label">Active Accounts</span>
                            <span class="stat-mark">03</span>
                        </div>
                        <div class="stat-number"><?= $activeAccounts ?></div>
                        <p>Currently active user accounts</p>
                    </div>
                </div>

            </div>
        </section>

    <?php endif; ?>

    <!-- Dashboard Services -->
    <section class="dashboard-services">

        <div class="dashboard-section-heading">
            <div>
                <h3>
                    <?= ($role === 'student') ? 'Student Services' : 'Staff Services' ?>
                </h3>
                <p>Select a service to continue</p>
            </div>
        </div>

        <?php if ($role === 'admin' || $role === 'registration'): ?>

            <div class="row g-4 dashboard-home-actions">

                <!-- Student List -->
                <div class="col-md-6">
                    <a href="students.php" class="action-card">
                        <span class="action-number">01</span>
                        <div class="action-card-content">
                            <h4>Student List</h4>
                            <p>View and search student records.</p>
                        </div>
                        <span class="action-arrow" aria-hidden="true">&rarr;</span>
                    </a>
                </div>

            
                <!-- Programme and Cohort Setup -->
                <div class="col-md-6">
                    <a href="programmes.php" class="action-card">
                        <span class="action-number">04</span>
                        <div class="action-card-content">
                            <h4>Programmes & Cohorts</h4>
                            <p>Manage programme and intake cohort records.</p>
                        </div>
                        <span class="action-arrow" aria-hidden="true">&rarr;</span>
                    </a>
                </div>

                <!-- Add Student -->
                <div class="col-md-6">
                    <a href="add_student.php" class="action-card">
                        <span class="action-number">02</span>
                        <div class="action-card-content">
                            <h4>Add Student</h4>
                            <p>Register a new student record.</p>
                        </div>
                        <span class="action-arrow" aria-hidden="true">&rarr;</span>
                    </a>
                </div>

                <!-- Review Correction Requests -->
                <div class="col-md-6">
                    <a href="review_correction.php" class="action-card">
                        <span class="action-number">03</span>
                        <div class="action-card-content">
                            <h4>Review Correction Requests</h4>
                            <p>Review submitted student profile corrections.</p>
                        </div>
                        <span class="action-arrow" aria-hidden="true">&rarr;</span>
                    </a>
                </div>

                <?php if ($role === 'admin'): ?>

                    <!-- Create Account: Admin Only -->
                    <div class="col-md-6">
                        <a href="create_account.php" class="action-card">
                            <span class="action-number">04</span>
                            <div class="action-card-content">
                                <h4>Create Account</h4>
                                <p>Create and manage user accounts.</p>
                            </div>
                            <span class="action-arrow" aria-hidden="true">&rarr;</span>
                        </a>
                    </div>

                <?php endif; ?>

            </div>

        <?php elseif ($role === 'student'): ?>

            <div class="row g-4 dashboard-home-actions">

                <!-- My Profile -->
                <div class="col-md-6">
                    <a href="view_student.php" class="action-card">
                        <span class="action-number">01</span>
                        <div class="action-card-content">
                            <h4>My Profile</h4>
                            <p>View your student profile.</p>
                        </div>
                        <span class="action-arrow" aria-hidden="true">&rarr;</span>
                    </a>
                </div>

                <!-- Request a Correction -->
                <div class="col-md-6">
                    <a href="request_correction.php" class="action-card">
                        <span class="action-number">02</span>
                        <div class="action-card-content">
                            <h4>Request a Correction</h4>
                            <p>Request changes to your profile.</p>
                        </div>
                        <span class="action-arrow" aria-hidden="true">&rarr;</span>
                    </a>
                </div>

                <!-- My Corrections -->
                <div class="col-md-6">
                    <a href="my_corrections.php" class="action-card">
                        <span class="action-number">03</span>
                        <div class="action-card-content">
                            <h4>My Corrections</h4>
                            <p>View your correction requests.</p>
                        </div>
                        <span class="action-arrow" aria-hidden="true">&rarr;</span>
                    </a>
                </div>

            </div>

        <?php endif; ?>

    </section>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
