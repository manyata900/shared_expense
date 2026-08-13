<?php

require_once 'includes/header.php';

$gid = (int)($_GET['id'] ?? 0);

require_group_member($pdo, $gid);

refresh_notifications($pdo);

$g = group_workspace_header($pdo, $gid, 'overview');

if (!$g) {
    require_once 'includes/footer.php';
    exit;
}

$members  = group_members($pdo, $gid);
$balances = group_balances($pdo, $gid);
$owes     = who_owes_whom($pdo, $gid);

$link = BASE_URL . '/join-group.php?code=' . $g['invite_code'];

$s = $pdo->prepare(
    'SELECT COUNT(*) FROM expenses WHERE group_id=?'
);
$s->execute([$gid]);
$expenseCount = (int)$s->fetchColumn();

$s = $pdo->prepare(
    'SELECT COALESCE(SUM(amount),0)
     FROM expenses
     WHERE group_id=?'
);
$s->execute([$gid]);
$totalExpense = (float)$s->fetchColumn();

$outstanding = array_sum(
    array_map(
        fn($b) => (float)$b['payable'],
        $balances
    )
);

$pendingSettlements = count($owes);

$recent = group_expense_list(
    $pdo,
    $gid,
    '',
    0
);

$recent = array_slice($recent, 0, 5);

?>

<div class="row g-3 mb-4">

    <div class="col-md-3">
        <div class="stat-card">

            <div>
                <div class="small-muted">
                    Total Members
                </div>

                <h3><?= count($members) ?></h3>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="stat-card">

            <div>
                <div class="small-muted">
                    Total Expenses
                </div>

                <h3><?= money($totalExpense) ?></h3>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="stat-card">

            <div>
                <div class="small-muted">
                    Outstanding Balance
                </div>

                <h3><?= money($outstanding) ?></h3>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="stat-card">

            <div>
                <div class="small-muted">
                    Pending Settlements
                </div>

                <h3><?= $pendingSettlements ?></h3>
            </div>
        </div>
    </div>

</div>

<div class="row g-3 mb-4">

    <div class="col-lg-8">

        <div class="card p-3 h-100">

            <div class="d-flex justify-content-between align-items-center mb-2">

                <h5 class="fw-bold mb-0">
                    Recent Expenses
                </h5>

                <a
                    class="btn btn-sm btn-outline-primary"
                    href="expenses.php?group_id=<?= $gid ?>"
                >
                    View All
                </a>

            </div>

            <?php if ($recent): ?>

                <div class="list-group list-group-flush">

                    <?php foreach ($recent as $r): ?>

                        <div class="list-group-item px-0 d-flex justify-content-between align-items-center">

                            <div>

                                <div class="fw-semibold">
                                    <?= e($r['expense_name']) ?>
                                </div>

                                <div class="small-muted">
                                    <?= e($r['category_name']) ?>
                                    • Paid by <?= e($r['payer_name']) ?>
                                    • <?= e($r['expense_date']) ?>
                                </div>

                            </div>

                            <div class="fw-bold">
                                <?= money($r['amount']) ?>
                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <p class="small-muted mb-0">
                    No expenses yet. Add the first group expense.
                </p>

            <?php endif; ?>

        </div>

    </div>

    <div class="col-lg-4">

        <div class="card p-3 h-100">

            <h5 class="fw-bold">
                Invite Link
            </h5>

            <p class="small-muted">
                Share this link with registered users so they can join this group.
            </p>

            <div
                id="invite"
                class="copy-box"
            >
                <?= e($link) ?>
            </div>

            <button
                class="btn btn-outline-primary btn-sm mt-2"
                onclick="copyText('invite')"
            >
                Copy Link
            </button>

        </div>

    </div>

</div>

<div class="row g-3 mb-4">

    <div class="col-lg-6">

        <div class="card p-3 h-100">

            <h5 class="fw-bold">
                Outstanding Balance Summary
            </h5>

            <div class="table-responsive">

                <table class="table">

                    <tr>
                        <th>User</th>
                        <th>Receivable</th>
                        <th>Payable</th>
                        <th>Net</th>
                    </tr>

                    <?php foreach ($balances as $b): ?>

                        <tr>

                            <td><?= e($b['name']) ?></td>

                            <td class="amount-pos">
                                <?= money($b['receivable']) ?>
                            </td>

                            <td class="amount-neg">
                                <?= money($b['payable']) ?>
                            </td>

                            <td class="<?= ($b['net'] >= 0 ? 'amount-pos' : 'amount-neg') ?>">
                                <?= money($b['net']) ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </table>

            </div>

        </div>

    </div>

    <div class="col-lg-6">

        <div class="card p-3 h-100">

            <h5 class="fw-bold">
                Who Owes Whom Summary
            </h5>

            <?php if ($owes): ?>

                <div class="list-group list-group-flush">

                    <?php foreach (array_slice($owes, 0, 6) as $o): ?>

                        <div class="list-group-item px-0 d-flex justify-content-between">

                            <span>
                                <?= e($o['debtor']) ?>
                                owes
                                <?= e($o['creditor']) ?>
                            </span>

                            <strong class="amount-neg">
                                <?= money($o['amount']) ?>
                            </strong>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <p class="small-muted mb-0">
                    No pending balances. Everyone is settled.
                </p>

            <?php endif; ?>

        </div>

    </div>

</div>

<div class="row g-3">

    <div class="col-md-3">

        <a
            class="quick-card"
            href="members.php?group_id=<?= $gid ?>"
        >

            <strong>Members</strong>

            <small>
                Manage group members
            </small>
        </a>

    </div>

    <div class="col-md-3">

        <a
            class="quick-card"
            href="expenses.php?group_id=<?= $gid ?>"
        >

            <strong>Expenses</strong>

            <small>
                View and edit expenses
            </small>
        </a>

    </div>

    <div class="col-md-3">

        <a
            class="quick-card"
            href="reports.php?group_id=<?= $gid ?>"
        >

            <strong>Reports</strong>

            <small>
                Excel exports
            </small>
        </a>

    </div>

    <div class="col-md-3">

        <a
            class="quick-card"
            href="transaction-history.php?group_id=<?= $gid ?>"
        >

            <strong>History</strong>

            <small>
                Complete activity log
            </small>
        </a>

    </div>

</div>

<?php

require_once 'includes/footer.php';

?>