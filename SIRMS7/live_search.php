
<?php
// live_search.php — Week 11 live student search.
require_once __DIR__ . '/includes/require_staff.php';

$pageTitle = 'Live Search';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <div class="card sirms-card mx-auto" style="max-width: 900px;">
        <div class="card-body p-4">

            <h2 class="mb-4">Live Student Search</h2>

            <label for="q" class="form-label">
                Type a student number or part of a name
            </label>

            <input
                type="search"
                id="q"
                class="form-control"
                autocomplete="off"
                placeholder="Search students..."
            >

            <p id="message" class="text-muted mt-3">
                Start typing to search.
            </p>

            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Student Number</th>
                            <th>Full Name</th>
                        </tr>
                    </thead>
                    <tbody id="results"></tbody>
                </table>
            </div>

        </div>
    </div>
</div>

<script src="js/live_search.js"></script>

<?php include __DIR__ . '/includes/footer.php'; ?>
