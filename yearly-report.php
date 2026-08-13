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

$year = (int)($_GET['year'] ?? date('Y'));

if ($gid) {

    $expenses = report_expenses(
        $pdo,
        'e.group_id=? AND YEAR(e.expense_date)=?',
        [
            $gid,
            $year
        ]
    );

    $settlements = report_settlements(
        $pdo,
        's.group_id=? AND YEAR(s.settlement_date)=?',
        [
            $gid,
            $year
        ]
    );

} else {

    $expenses = report_expenses(
        $pdo,
        'e.group_id IN (
            SELECT group_id
            FROM group_members
            WHERE user_id=?
        )
        AND YEAR(e.expense_date)=?',
        [
            current_user_id(),
            $year
        ]
    );

    $settlements = report_settlements(
        $pdo,
        's.group_id IN (
            SELECT group_id
            FROM group_members
            WHERE user_id=?
        )
        AND YEAR(s.settlement_date)=?',
        [
            current_user_id(),
            $year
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
            Yearly Report
        </h3>

        <div>

            <a
                class="btn btn-outline-success btn-sm"
                href="export-excel.php?type=yearly&year=<?= $year ?><?= $extra ?>"
            >
                Excel
            </a>

        </div>

    </div>

    <form
        class="row g-2 mb-3"
        method="get"
    >

        <input
            type="hidden"
            name="group_id"
            value="<?= $gid ?>"
        >

        <div class="col-md-4">

            <input
                class="form-control"
                type="number"
                name="year"
                value="<?= e($year) ?>"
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
        'Yearly Report - ' . e($year)
    ) ?>

</div>

<?php

require_once 'includes/footer.php';

?>