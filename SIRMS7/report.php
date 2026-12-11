
<?php
// report.php — a small SIRMS report, filled in by js/report.js.
require_once __DIR__ . '/includes/require_staff.php';

$pageTitle = 'Report';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <div class="card sirms-card mx-auto" style="max-width: 900px;">
        <div class="card-body p-4">

            <h1>SIRMS Report</h1>

            <p>
                Total students:
                <strong id="total">...</strong>
            </p>

            <h2>Students by Programme</h2>
            <div id="by-programme" class="chart"></div>

            <h2>Corrections by Status</h2>
            <div id="by-status" class="chart"></div>

            <p class="mt-4">
                <button type="button" id="refresh"
                        class="btn btn-success">
                    Refresh
                </button>

                <span id="message" class="hint"></span>
            </p>

        </div>
    </div>
</div>

<script src="js/report.js"></script>

<?php include __DIR__ . '/includes/footer.php'; ?>
