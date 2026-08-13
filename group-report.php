<?php

require_once 'includes/header.php';

require_login();

require_once 'includes/report_data.php';

$gid = (int)($_GET['group_id'] ?? 0);

require_group_member($pdo, $gid);

$g = group_workspace_header(
    $pdo,
    $gid,
    'reports'
);

$expenses = report_expenses(
    $pdo,
    'e.group_id=?',
    [$gid]
);

$settlements = report_settlements(
    $pdo,
    's.group_id=?',
    [$gid]
);

?>

<div class="card p-4">

    <div class="d-flex justify-content-between align-items-center mb-3">

        <h3 class="fw-bold mb-0">
            Group Report
        </h3>

        <div>

            <a
                class="btn btn-outline-success btn-sm"
                href="export-excel.php?type=group&group_id=<?= $gid ?>"
            >
                Excel
            </a>

        </div>

    </div>

    <?= render_report_html(
        $expenses,
        $settlements,
        'Group Expense Report'
    ) ?>

</div>

<?php

require_once 'includes/footer.php';

?>