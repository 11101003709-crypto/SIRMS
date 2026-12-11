<?php
// my_corrections.php — show the logged-in student's corrections
require_once __DIR__ . '/includes/require_login.php';
require_once __DIR__ . '/includes/db.php';

// ---------- A. Students only
if ($_SESSION['role'] !== 'Student' || $_SESSION['student_id'] === null) {
    http_response_code(403);
    exit('Access denied. Only students can view their corrections.');
}

// ---------- B. Get this student's revisions
$sql = 'SELECT revision_id, full_name, email, mobile,
               no_direct_contact, status, return_reason, created_at
        FROM profile_revisions
        WHERE student_id = :sid
        ORDER BY created_at DESC, revision_id DESC';

$stmt = $pdo->prepare($sql);
$stmt->bindValue(':sid', $_SESSION['student_id'], PDO::PARAM_INT);
$stmt->execute();

$revisions = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'My Corrections';
include __DIR__ . '/includes/header.php';
?>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">

        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h2 class="mb-1">My Corrections</h2>
                <p class="text-muted mb-0">
                    View the status of your profile correction requests.
                </p>
            </div>

            <a href="request_correction.php" class="btn btn-primary">
                Request a Correction
            </a>
        </div>

        <?php if (isset($_GET['saved'])): ?>
            <div class="alert alert-success">
                Your correction draft has been saved.
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['submitted'])): ?>
            <div class="alert alert-success">
                Your correction has been submitted.
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['deleted'])): ?>
            <div class="alert alert-success">
                Draft deleted.
            </div>
        <?php endif; ?>

        <?php if (count($revisions) > 0): ?>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Request ID</th>
                            <th>Name</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($revisions as $revision): ?>
                            <tr>
                                <td>
                                    <?= (int) $revision['revision_id'] ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($revision['full_name']) ?>
                                </td>

                                <td>
                                    <span class="badge text-bg-secondary">
                                        <?= htmlspecialchars($revision['status']) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= htmlspecialchars($revision['created_at']) ?>
                                </td>

                                <td>
                                    <?php if (
                                        $revision['status'] === 'Draft'
                                        || $revision['status'] === 'Returned'
                                    ): ?>

                                        <a href="request_correction.php"
                                           class="btn btn-sm btn-outline-primary">
                                            Edit
                                        </a>

                                    <?php endif; ?>

                                    <?php if ($revision['status'] === 'Draft'): ?>

                                        <form method="POST"
                                              action="submit_correction.php"
                                              class="d-inline">
                                            <?php include __DIR__ . '/includes/csrf_field.php'; ?>

                                            <input
                                                type="hidden"
                                                name="revision_id"
                                                value="<?= (int) $revision['revision_id'] ?>"
                                            >

                                            <button type="submit"
                                                    class="btn btn-sm btn-primary">
                                                Submit
                                            </button>
                                        </form>

                                        <form method="POST"
                                              action="delete_draft.php"
                                              class="d-inline"
                                              onsubmit="return confirm('Delete this draft?');">
                                            <?php include __DIR__ . '/includes/csrf_field.php'; ?>

                                            <input
                                                type="hidden"
                                                name="revision_id"
                                                value="<?= (int) $revision['revision_id'] ?>"
                                            >

                                            <button type="submit"
                                                    class="btn btn-sm btn-outline-danger">
                                                Delete Draft
                                            </button>
                                        </form>

                                    <?php endif; ?>
                                </td>
                            </tr>

                            <?php if ($revision['return_reason'] !== null
                                && $revision['return_reason'] !== ''): ?>
                                <tr>
                                    <td colspan="5">
                                        <strong>Return reason:</strong>
                                        <?= htmlspecialchars($revision['return_reason']) ?>
                                    </td>
                                </tr>
                            <?php endif; ?>

                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <div class="alert alert-info mb-0">
                You have not made any correction requests yet.
            </div>

        <?php endif; ?>

    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>