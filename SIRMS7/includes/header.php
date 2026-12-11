
<?php
// includes/header.php — shared page header and navigation.
// Each page sets $pageTitle before including this file.

require_once __DIR__ . '/session.php';

$currentPage = basename($_SERVER['PHP_SELF']);
$pageTitle = $pageTitle ?? 'SIRMS';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($pageTitle) ?> | SIRMS</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Custom stylesheet -->
    <link href="css/style.css?v=21" rel="stylesheet">
</head>

<body>

<!-- Navigation Bar -->
<nav class="navbar navbar-expand-lg navbar-dark sirms-navbar">
    <div class="container">

        <!-- SIRMS Logo and Full Form -->
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2"
           href="index.php">

            <!-- Graduation Cap Logo -->
            <svg xmlns="http://www.w3.org/2000/svg"
                 width="36"
                 height="36"
                 viewBox="0 0 24 24"
                 fill="currentColor"
                 aria-hidden="true">

                <path d="M12 3 1 8.5 12 14l9-4.5V16h2V8.5L12 3zm-7 9.2V17c0 2 3.1 4 7 4s7-2 7-4v-4.8l-7 3.5-7-3.5z"/>

            </svg>

            <span class="d-flex flex-column">
                <strong style="font-size: 21px; line-height: 1.2;">
                    SIRMS
                </strong>

                <small style="font-size: 9px; font-weight: normal; line-height: 1.3;">
                    Student Information and Registration<br>
                    Management System
                </small>
            </span>

        </a>

        <!-- Mobile Menu Button -->
        <button class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#sirmsNavbar"
                aria-controls="sirmsNavbar"
                aria-expanded="false"
                aria-label="Toggle navigation">

            <span class="navbar-toggler-icon"></span>

        </button>

        <!-- Navigation Links -->
        <div class="collapse navbar-collapse" id="sirmsNavbar">

            <ul class="navbar-nav me-auto mb-2 mb-lg-0">

                <?php if (isset($_SESSION['user_id'])): ?>

                    <!-- Home -->
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            Home
                        </a>
                    </li>

                    <?php if ($_SESSION['role'] === 'Student'): ?>

                        <!-- Student Navigation -->

                        <li class="nav-item">
                            <a class="nav-link" href="view_student.php">
                                My Profile
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="request_correction.php">
                                Request a Correction
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="my_corrections.php">
                                My Corrections
                            </a>
                        </li>

                    <?php else: ?>

                        <!-- Staff Navigation -->

                        <li class="nav-item">
                            <a class="nav-link" href="students.php">
                                Students
                            </a>
                        </li>


                        <li class="nav-item">
                            <a class="nav-link" href="programmes.php">
                                Programmes & Cohorts
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="add_student.php">
                                Add Student
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="review_correction.php">
                                Review Corrections
                            </a>
                        </li>

                        <!-- Week 11: Live Search -->
                        <li class="nav-item">
                            <a class="nav-link" href="live_search.php">
                                Live Search
                            </a>
                        </li>

                        <!-- Week 11: Report -->
                        <li class="nav-item">
                            <a class="nav-link" href="report.php">
                                Report
                            </a>
                        </li>

                        <?php if ($_SESSION['role'] === 'Faculty'): ?>
                            <li class="nav-item"><a class="nav-link" href="faculty_roster.php">Assigned Cohorts</a></li>
                        <?php endif; ?>

                        <?php if (in_array($_SESSION['role'], ['Management', 'Registration Supervisor'], true)): ?>
                            <li class="nav-item"><a class="nav-link" href="completion_report.php">Completion Report</a></li>
                        <?php endif; ?>

                        <!-- Admin Only -->
                        <?php if (in_array($_SESSION['role'], ['Admin', 'System Administrator'], true)): ?>

                            <li class="nav-item">
                                <a class="nav-link" href="create_account.php">
                                    Create Account
                                </a>
                            </li>

                        <?php endif; ?>

                    <?php endif; ?>

                <?php endif; ?>

            </ul>

            <!-- Logged-in User Information -->
            <?php if (isset($_SESSION['user_id'])): ?>

                <div class="d-flex align-items-center gap-3 text-white">

                    <span>
                        Logged in as
                        <strong>
                            <?= htmlspecialchars($_SESSION['username']) ?>
                        </strong>
                        (<?= htmlspecialchars($_SESSION['role']) ?>)
                    </span>

                    <!-- Logout -->
                    <form action="logout.php"
                          method="post"
                          class="m-0">

                        <?php include __DIR__ . '/csrf_field.php'; ?>

                        <button type="submit"
                                class="btn btn-outline-light btn-sm">
                            Log Out
                        </button>

                    </form>

                </div>

            <?php endif; ?>

        </div>
    </div>
</nav>

<!-- Main Page Content -->
<main class="container py-4">
