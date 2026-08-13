<?php

require_once 'includes/header.php';

$gid = (int)($_GET['group_id'] ?? 0);

$uid = (int)($_GET['user_id'] ?? 0);

require_group_member($pdo, $gid);

if (!is_group_creator($pdo, $gid, current_user_id())) {

    flash(
        'danger',
        'Only creator can remove members.'
    );

    redirect(
        'members.php?group_id=' . $gid
    );
}

if ($uid === current_user_id()) {

    flash(
        'danger',
        'Creator cannot remove themselves.'
    );

    redirect(
        'members.php?group_id=' . $gid
    );
}

if (member_has_pending($pdo, $gid, $uid)) {

    flash(
        'danger',
        'Cannot remove member because pending balances exist. Settle balances first.'
    );

    redirect(
        'members.php?group_id=' . $gid
    );
}

$s = $pdo->prepare(
    'DELETE
     FROM group_members
     WHERE group_id=?
     AND user_id=?'
);

$s->execute([
    $gid,
    $uid
]);

log_tx(
    $pdo,
    $gid,
    current_user_id(),
    'Member Removed',
    'Removed member ID ' . $uid
);

flash(
    'success',
    'Member removed.'
);

redirect(
    'members.php?group_id=' . $gid
);

?>