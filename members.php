<?php

require_once 'includes/header.php';

$gid = (int)($_GET['group_id'] ?? $_POST['group_id'] ?? 0);

require_group_member($pdo, $gid);

$g = group_workspace_header(
    $pdo,
    $gid,
    'members'
);

if (!$g) {
    require_once 'includes/footer.php';
    exit;
}

$members = group_members($pdo, $gid);

$isOwner = is_group_creator(
    $pdo,
    $gid,
    current_user_id()
);

$link = BASE_URL . '/join-group.php?code=' . $g['invite_code'];

?>

<div class="row g-3">

    <div class="col-lg-8">

        <div class="card p-3">

            <div class="d-flex justify-content-between align-items-center mb-3">

                <div>

                    <h4 class="fw-bold mb-0">
                        Members
                    </h4>

                    <p class="small-muted mb-0">
                        <?= count($members) ?> people in this group
                    </p>

                </div>

                <?php if ($isOwner): ?>

                    <a
                        class="btn btn-primary"
                        href="add-member.php?group_id=<?= $gid ?>"
                    >
                        + Add Member
                    </a>

                <?php endif; ?>

            </div>

            <div class="table-responsive">

                <table class="table align-middle">

                    <tr>

                        <th>Member</th>

                        <th>Email</th>

                        <th>Role</th>

                        <th>Joined</th>

                        <th></th>

                    </tr>

                    <?php foreach ($members as $m): ?>

                        <?php

                        $owner = ((int)$m['id'] === (int)$g['created_by']);

                        ?>

                        <tr>

                            <td>

                                <span class="avatar">
                                    <?= strtoupper(substr($m['name'], 0, 1)) ?>
                                </span>

                                <?= e($m['name']) ?>

                            </td>

                            <td>
                                <?= e($m['email']) ?>
                            </td>

                            <td>

                                <span class="badge <?= $owner ? 'bg-primary' : 'bg-secondary' ?>">

                                    <?= $owner ? 'Owner' : 'Member' ?>

                                </span>

                            </td>

                            <td>

                                <?= e(date('M d, Y', strtotime($m['joined_at']))) ?>

                            </td>

                            <td>

                                <?php if (
                                    $isOwner &&
                                    !$owner &&
                                    (int)$m['id'] !== current_user_id()
                                ): ?>

                                    <a
                                        class="btn btn-sm btn-outline-danger"
                                        href="remove-member.php?group_id=<?= $gid ?>&user_id=<?= $m['id'] ?>"
                                        onclick="return confirm('Remove this member? Pending balances must be cleared first.')"
                                    >
                                        Remove
                                    </a>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </table>

            </div>

        </div>

    </div>

    <div class="col-lg-4">

        <div class="card p-3 mb-3">

            <h5 class="fw-bold">
                Invite Link
            </h5>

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

        <div class="card p-3">

            <h5 class="fw-bold">
                Add Member
            </h5>

            <p class="small-muted">
                Owner can add a registered user by email,
                or members can join using the invite link.
            </p>

            <a
                class="btn btn-primary <?= $isOwner ? '' : 'disabled' ?>"
                href="add-member.php?group_id=<?= $gid ?>"
            >
                Add Registered Member
            </a>

        </div>

    </div>

</div>

<?php

require_once 'includes/footer.php';

?>