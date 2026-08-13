<?php
require_once 'includes/header.php';
require_login();

$code = trim($_GET['code'] ?? $_POST['code'] ?? '');
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['code'])) {
    if ($code === '') {
        $errors[] = 'Invite code is required.';
    } else {
        $s = $pdo->prepare('SELECT * FROM groups WHERE invite_code=? LIMIT 1');
        $s->execute([$code]);
        $g = $s->fetch();

        if (!$g) {
            $errors[] = 'Invalid invite code.';
        } elseif (is_group_member($pdo, $g['id'], current_user_id())) {
            flash('info', 'You are already a member.');
            redirect('group-details.php?id='.$g['id']);
        } else {
            $s = $pdo->prepare('INSERT INTO group_members(group_id,user_id) VALUES(?,?)');
            $s->execute([$g['id'], current_user_id()]);
            log_tx($pdo, $g['id'], current_user_id(), 'Member Joined', $me['name'].' joined using invite link.');
            flash('success', 'Joined group successfully.');
            redirect('group-details.php?id='.$g['id']);
        }
    }
}
?>
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card p-4">
            <h3 class="fw-bold">Join Group</h3>
            <p class="small-muted">Paste the invite code or open an invite link.</p>
            <?php if ($errors): ?>
                <div class="alert alert-danger"><strong>Please fix this:</strong><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?=e($err)?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>
            <form method="post" novalidate>
                <label class="form-label">Invite Code</label>
                <input class="form-control mb-3" name="code" value="<?=e($code)?>" required>
                <button class="btn btn-primary">Join Group</button>
            </form>
        </div>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>
