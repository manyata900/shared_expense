<?php
require_once 'includes/header.php';
$gid = (int)($_GET['group_id'] ?? $_POST['group_id'] ?? 0);
require_group_member($pdo, $gid);

$errors = [];
$email = '';

if (!is_group_creator($pdo, $gid, current_user_id())) {
    $errors[] = 'Only group creator can manually add members.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$errors) {
    $email = trim($_POST['email'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid registered email address.';
    } else {
        $s = $pdo->prepare('SELECT * FROM users WHERE email=? LIMIT 1');
        $s->execute([$email]);
        $u = $s->fetch();

        if (!$u) {
            $errors[] = 'No registered user found with that email.';
        } elseif (is_group_member($pdo, $gid, $u['id'])) {
            $errors[] = 'User is already in this group.';
        } else {
            $s = $pdo->prepare('INSERT INTO group_members(group_id,user_id) VALUES(?,?)');
            $s->execute([$gid, $u['id']]);
            log_tx($pdo, $gid, current_user_id(), 'Member Added', 'Added '.$u['name'].' to group.');
            flash('success', 'Member added.');
            redirect('members.php?group_id='.$gid);
        }
    }
}
?>
<?php group_workspace_header($pdo,$gid,'members'); ?>
<div class="card p-4">
    <h3 class="fw-bold">Add Registered Member</h3>
    <?php if ($errors): ?>
        <div class="alert alert-danger"><strong>Please fix this:</strong><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?=e($err)?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <form method="post" class="row g-2" novalidate>
        <input type="hidden" name="group_id" value="<?=$gid?>">
        <div class="col-md-8">
            <input class="form-control" type="email" name="email" value="<?=e($email)?>" placeholder="member@email.com" required>
        </div>
        <div class="col-md-4">
            <button class="btn btn-primary w-100" <?=$errors && !is_group_creator($pdo, $gid, current_user_id()) ? 'disabled' : ''?>>Add Member</button>
        </div>
    </form>
    <a class="btn btn-outline-secondary mt-3" href="members.php?group_id=<?=$gid?>">Back to Members</a>
</div>
<?php require_once 'includes/footer.php'; ?>
