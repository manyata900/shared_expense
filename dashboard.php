<?php

require_once 'includes/header.php';

require_login();

refresh_notifications($pdo);

$groups = user_groups(
    $pdo,
    current_user_id()
);

$n = $pdo->prepare(
    'SELECT COUNT(*)
     FROM notifications
     WHERE user_id=?'
);

$n->execute([
    current_user_id()
]);

$noti = $n->fetchColumn();

?>

<div class="hero mb-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">

        <div>

            <h1 class="fw-bold mb-1">
                Welcome,
                <?= e($me['name']) ?>
            </h1>

            <p class="mb-0">
                Create groups, split bills, settle balances,
                and export reports.
            </p>

        </div>

        <a
            href="create-group.php"
            class="btn btn-light fw-semibold"
        >
            + Create Group
        </a>

    </div>

</div>

<div class="row g-3 mb-4">

    <div class="col-md-3">

        <div class="card p-3">

            <div class="small-muted">
                Total Groups
            </div>

            <h3>
                <?= count($groups) ?>
            </h3>

        </div>

    </div>

    <div class="col-md-3">

        <div class="card p-3">

            <div class="small-muted">
                Pending Notifications
            </div>

            <h3>
                <?= $noti ?>
            </h3>

        </div>

    </div>

    <div class="col-md-3">

        <div class="card p-3">

            <div class="small-muted">
                Quick Join
            </div>

            <a
                href="join-group.php"
                class="btn btn-outline-primary btn-sm mt-2"
            >
                Join by Code
            </a>

        </div>

    </div>

    <div class="col-md-3">

        <div class="card p-3">

            <div class="small-muted">
                Reports
            </div>

            <div class="mt-2">

                <a
                    href="monthly-report.php"
                    class="btn btn-outline-secondary btn-sm"
                >
                    Monthly
                </a>

                <a
                    href="yearly-report.php"
                    class="btn btn-outline-secondary btn-sm"
                >
                    Yearly
                </a>

            </div>

        </div>

    </div>

</div>

<h4 class="fw-bold mb-3">
    My Groups
</h4>

<div class="row g-3">

    <?php foreach ($groups as $g): ?>

        <div class="col-md-4">

            <div class="card p-3 h-100">

                <h5 class="fw-bold">
                    <?= e($g['group_name']) ?>
                </h5>

                <p class="small-muted">
                    <?= e($g['description'] ?: 'No description') ?>
                </p>

                <p>

                    <span class="badge bg-primary">
                        <?= $g['member_count'] ?> members
                    </span>

                </p>

                <a
                    class="btn btn-primary"
                    href="group-details.php?id=<?= $g['id'] ?>"
                >
                    Open Group
                </a>

            </div>

        </div>

    <?php endforeach; ?>

    <?php if (!$groups): ?>

        <div class="col-12">

            <div class="card p-4 text-center">

                <h5>
                    No groups yet
                </h5>

                <p class="small-muted">
                    Create your first group or join one using
                    an invite code.
                </p>

            </div>

        </div>

    <?php endif; ?>

</div>

<?php

require_once 'includes/footer.php';

?>