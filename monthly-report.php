<?php

require_once 'includes/header.php';

require_login();

require_once 'includes/report_data.php';

$gid = (int)($_GET['group_id'] ?? 0);

if ($gid) {

    require_group_member($pdo, $gid);

    $g = group_workspace_header(
        $pdo,
        $gid,
        'reports'
    );
}

$month = $_GET['month'] ?? date('Y-m');

$start = $month . '-01';

$end = date(
    'Y-m-d',
    strtotime($start . ' +1 month')
);

if ($gid) {

    $expenses = report_expenses(
        $pdo,
        'e.group_id=? AND e.expense_date>=? AND e.expense_date<?',
        [$gid, $start, $end]
    );

    $settlements = report_settlements(
        $pdo,
        's.group_id=? AND s.settlement_date>=? AND s.settlement_date<?',
        [$gid, $start, $end]
    );

} else {

    $expenses = report_expenses(
        $pdo,
        'e.group_id IN (
            SELECT group_id
            FROM group_members
            WHERE user_id=?
        )
        AND e.expense_date>=?
        AND e.expense_date<?',
        [
            current_user_id(),
            $start,
            $end
        ]
    );

    $settlements = report_settlements(
        $pdo,
        's.group_id IN (
            SELECT group_id
            FROM group_members
            WHERE user_id=?
        )
        AND s.settlement_date>=?
        AND s.settlement_date<?',
        [
            current_user_id(),
            $start,
            $end
        ]
    );

}

$extra = $gid
    ? '&group_id=' . $gid
    : '';

?>

<div class="card p-4">

    <div class="d-flex justify-content-between align-items-center mb-3">

        <h3 class="fw-bold mb-0">
            Monthly Report
        </h3>

        <div>

            <a
                class="btn btn-outline-success btn-sm"
                href="export-excel.php?type=monthly&month=<?= $month ?><?= $extra ?>"
            >
                Excel
            </a>

        </div>

    </div>

    <form class="row g-2 mb-3">

        <input
            type="hidden"
            name="group_id"
            value="<?= $gid ?>"
        >

        <div class="col-md-4">

            <input
                class="form-control"
                type="month"
                name="month"
                value="<?= e($month) ?>"
            >

        </div>

        <div class="col-md-2">

            <button class="btn btn-primary">
                Filter
            </button>

        </div>

    </form>

    <?= render_report_html(
        $expenses,
        $settlements,
        'Monthly Report - ' . e($month)
    ) ?>

</div>

<?php

require_once 'includes/footer.php';

?>