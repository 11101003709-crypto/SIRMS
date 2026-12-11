
<?php
// students.php — Search, Filter, Sort, and Paginated Student Records (Staff only)
require_once __DIR__ . '/includes/require_staff.php';
require_once __DIR__ . '/includes/db.php';

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// 1. Read query parameters
$q         = trim($_GET['q'] ?? '');
$noContact = isset($_GET['nocontact']) && $_GET['nocontact'] === '1';
$sort      = $_GET['sort'] ?? 'number';
$page      = max(1, (int) ($_GET['page'] ?? 1));
$perPage   = 10;

// 2. Whitelisted sort column
$orderBy = ($sort === 'name') ? 'full_name ASC' : 'student_number ASC';

// 3. Build WHERE clauses and bound parameters
$where  = [];
$params = [];

if ($q !== '') {
    $where[]            = '(student_number = :exact OR full_name LIKE :contains)';
    $params[':exact']    = $q;
    $params[':contains'] = '%' . $q . '%';
}

if ($noContact) {
    $where[] = 'no_direct_contact = 1';
}

$whereSql = empty($where) ? '' : 'WHERE ' . implode(' AND ', $where);

// 4. Count total matching students for pagination
$countSql  = "SELECT COUNT(*) FROM students $whereSql";
$countStmt = $pdo->prepare($countSql);

foreach ($params as $key => $val) {
    $countStmt->bindValue($key, $val);
}

$countStmt->execute();
$totalRows  = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));

if ($page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $perPage;

// 5. Fetch current page of students
$sql = "SELECT student_id, student_number, full_name, email, mobile,
               year_of_completion, no_direct_contact, created_at
        FROM students
        $whereSql
        ORDER BY $orderBy
        LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);

foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val);
}

$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();

$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Helper to build safe query strings preserving search/filter/sort/page
function build_students_url(array $overrides = []): string
{
    $query = [
        'q'         => trim($_GET['q'] ?? ''),
        'nocontact' => (isset($_GET['nocontact']) && $_GET['nocontact'] === '1') ? '1' : '',
        'sort'      => $_GET['sort'] ?? 'number',
        'page'      => max(1, (int) ($_GET['page'] ?? 1)),
    ];

    foreach ($overrides as $k => $v) {
        $query[$k] = $v;
    }

    $query = array_filter($query, fn($v) => $v !== '' && $v !== null);

    return 'students.php?' . http_build_query($query);
}

$pageTitle = "Student Records - SIRMS";
require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-11">

        <?php if (isset($_GET['added']) && $_GET['added'] === '1'): ?>
            <div class="alert alert-success alert-dismissible fade show shadow-sm mb-4" role="alert">
                <i class="fa-solid fa-circle-check me-2"></i>
                Student record saved successfully.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="card sirms-card mb-5">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="d-flex align-items-center gap-3">
                    <h5 class="card-title mb-0 fs-6 fw-bold">
                        <i class="fa-solid fa-table-list me-2" style="color: #f9a8d4;"></i>
                        Students
                    </h5>

                    <span class="badge bg-light text-dark rounded-pill px-3 py-2">
                        <?= $totalRows ?> Matching
                    </span>
                </div>

                <a href="add_student.php" class="btn btn-outline-white btn-sm rounded-pill px-3">
                    <i class="fa-solid fa-user-plus me-1"></i>
                    Add Student
                </a>
            </div>

            <div class="card-body p-4">

                <!-- Search, Filter & Sort Controls -->
                <form action="students.php" method="get" class="inner-panel mb-4">
                    <div class="row g-3 align-items-end">

                        <div class="col-md-5">
                            <label for="q" class="form-label fw-bold small">
                                Search (Number or Name)
                            </label>

                            <input type="text" class="form-control" id="q" name="q"
                                   placeholder="e.g. T001 or Tandin"
                                   value="<?= e($q) ?>">
                        </div>

                        <div class="col-md-3">
                            <label for="sort" class="form-label fw-bold small">
                                Sort By
                            </label>

                            <select class="form-select" id="sort" name="sort">
                                <option value="number" <?= $sort === 'number' ? 'selected' : '' ?>>
                                    Student Number
                                </option>

                                <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>
                                    Full Name
                                </option>
                            </select>
                        </div>

                        <div class="col-md-2">
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox"
                                       id="nocontact" name="nocontact" value="1"
                                       <?= $noContact ? 'checked' : '' ?>>

                                <label class="form-check-label small fw-semibold" for="nocontact">
                                    No direct contact
                                </label>
                            </div>
                        </div>

                        <div class="col-md-2 d-flex gap-2">
                            <button type="submit" class="btn btn-sirms w-100">
                                Apply
                            </button>

                            <?php if ($q !== '' || $noContact || $sort !== 'number'): ?>
                                <a href="students.php" class="btn btn-outline-secondary">
                                    Reset
                                </a>
                            <?php endif; ?>
                        </div>

                    </div>
                </form>

                <?php if (empty($students)): ?>

                    <div class="p-4 text-center text-muted">
                        <i class="fa-solid fa-inbox fa-2x mb-2 d-block"></i>
                        No student records match your criteria.
                    </div>

                <?php else: ?>

                    <div class="table-responsive bg-white rounded-3 shadow-sm">
                        <table class="table table-hover align-middle mb-0">

                            <thead class="table-light">
                                <tr>
                                    <th>
                                        <a href="<?= e(build_students_url(['sort' => 'number', 'page' => 1])) ?>"
                                           class="text-decoration-none text-dark">
                                            Student # <?= $sort === 'number' ? '▲' : '' ?>
                                        </a>
                                    </th>

                                    <th>
                                        <a href="<?= e(build_students_url(['sort' => 'name', 'page' => 1])) ?>"
                                           class="text-decoration-none text-dark">
                                            Full Name <?= $sort === 'name' ? '▲' : '' ?>
                                        </a>
                                    </th>

                                    <th>Email</th>
                                    <th>Mobile</th>
                                    <th>Year of Completion</th>
                                    <th>Contact Status</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php foreach ($students as $row): ?>
                                    <tr>
                                        <td>
                                            <a href="view_student.php?number=<?= urlencode($row['student_number']) ?>"
                                               class="fw-bold text-decoration-none">
                                                <?= e($row['student_number']) ?>
                                            </a>
                                        </td>

                                        <td class="fw-semibold">
                                            <a href="view_student.php?number=<?= urlencode($row['student_number']) ?>"
                                               class="text-decoration-none text-dark">
                                                <?= e($row['full_name']) ?>
                                            </a>
                                        </td>

                                        <td>
                                            <?= !empty($row['email'])
                                                ? e($row['email'])
                                                : '<span class="text-muted small">N/A</span>' ?>
                                        </td>

                                        <td>
                                            <?= !empty($row['mobile'])
                                                ? e($row['mobile'])
                                                : '<span class="text-muted small">N/A</span>' ?>
                                        </td>

                                        <td>
                                            <?= !empty($row['year_of_completion'])
                                                ? e($row['year_of_completion'])
                                                : '<span class="text-muted small">N/A</span>' ?>
                                        </td>

                                        <td>
                                            <?php if ((int) $row['no_direct_contact'] === 1): ?>
                                                <span class="badge bg-warning text-dark">
                                                    No direct contact
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-success">
                                                    Available
                                                </span>
                                            <?php endif; ?>
                                        </td>

                                        <td class="text-end">
                                            <a href="view_student.php?number=<?= urlencode($row['student_number']) ?>"
                                               class="btn btn-sm btn-outline-primary">
                                                View
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>

                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                        <div class="d-flex justify-content-between align-items-center mt-4">

                            <span class="small text-muted">
                                Page <?= $page ?> of <?= $totalPages ?>
                            </span>

                            <div class="d-flex gap-2">
                                <?php if ($page > 1): ?>
                                    <a href="<?= e(build_students_url(['page' => $page - 1])) ?>"
                                       class="btn btn-sm btn-outline-secondary">
                                        &laquo; Prev
                                    </a>
                                <?php endif; ?>

                                <?php if ($page < $totalPages): ?>
                                    <a href="<?= e(build_students_url(['page' => $page + 1])) ?>"
                                       class="btn btn-sm btn-outline-secondary">
                                        Next &raquo;
                                    </a>
                                <?php endif; ?>
                            </div>

                        </div>
                    <?php endif; ?>

                <?php endif; ?>

            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
