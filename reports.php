<?php

require_once 'includes/header.php';

$gid = (int)($_GET['group_id'] ?? 0);

require_group_member($pdo, $gid);

$g = group_workspace_header($pdo, $gid, 'reports');

if (!$g) {
    require_once 'includes/footer.php';
    exit;
}

?>

<div class="row g-3">

    <div class="col-md-6 col-lg-4">
        <div class="report-card">

            <h5>Monthly Report</h5>

            <p>
                Filter expenses and settlements by month.
            </p>

            <a
                class="btn btn-outline-primary btn-sm"
                href="monthly-report.php?group_id=<?= $gid ?>"
            >
                Open
            </a>
        </div>
    </div>

    <div class="col-md-6 col-lg-4">
        <div class="report-card">

            <h5>Yearly Report</h5>

            <p>
                Review yearly group activity.
            </p>

            <a
                class="btn btn-outline-primary btn-sm"
                href="yearly-report.php?group_id=<?= $gid ?>"
            >
                Open
            </a>
        </div>
    </div>

    <div class="col-md-6 col-lg-4">
        <div class="report-card">

            <h5>Group Expense Report</h5>

            <p>
                Full expense and settlement summary.
            </p>

            <a
                class="btn btn-outline-primary btn-sm"
                href="group-report.php?group_id=<?= $gid ?>"
            >
                Open
            </a>
        </div>
    </div>

    <div class="col-md-6 col-lg-4">
        <div class="report-card">

            <h5>Export</h5>

            <p>
                Download group reports as  Excel.
            </p>

            <a
                class="btn btn-outline-success btn-sm"
                href="export-excel.php?type=group&group_id=<?= $gid ?>"
            >
                Excel
            </a>
        </div>
    </div>

</div>

<?php

require_once 'includes/footer.php';

?>