<?php

require_once 'includes/header.php';

require_login();

refresh_notifications($pdo);

$s = $pdo->prepare(
    'SELECT *
     FROM notifications
     WHERE user_id=?
     ORDER BY created_at DESC'
);

$s->execute([
    current_user_id()
]);

$rows = $s->fetchAll();

if (isset($_GET['read'])) {

    $pdo->prepare(
        'UPDATE notifications
         SET is_read=1
         WHERE user_id=?'
    )->execute([
        current_user_id()
    ]);

    redirect('notifications.php');
}

?>

<div class="d-flex justify-content-between align-items-center mb-3">

    <h3 class="fw-bold">
        Notifications
    </h3>

    <a
        class="btn btn-outline-secondary btn-sm"
        href="notifications.php?read=1"
    >
        Mark all as read
    </a>

</div>

<div class="card p-3">

    <?php if ($rows): ?>

        <?php foreach ($rows as $n): ?>

            <div class="border-bottom py-2">

                <span class="badge <?= $n['is_read'] ? 'bg-secondary' : 'bg-danger' ?>">

                    <?= $n['is_read'] ? 'Read' : 'Pending' ?>

                </span>

                <?= e($n['message']) ?>

                <div class="small-muted">

                    <?= e($n['created_at']) ?>

                </div>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <p class="small-muted mb-0">
            No pending balance notifications.
        </p>

    <?php endif; ?>

</div>

<?php

require_once 'includes/footer.php';

?>