<?php
require_once 'includes/header.php';
require_login();

$errors = [];
$form = ['group_name' => '', 'description' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['group_name'] = trim($_POST['group_name'] ?? '');
    $form['description'] = trim($_POST['description'] ?? '');

    if ($form['group_name'] === '') $errors[] = 'Group name is required.';

    if (!$errors) {
        do {
            $code = generate_invite_code();
            $s = $pdo->prepare('SELECT id FROM groups WHERE invite_code=?');
            $s->execute([$code]);
        } while ($s->fetch());

        try {
            $pdo->beginTransaction();
            $s = $pdo->prepare('INSERT INTO groups(group_name,description,created_by,invite_code) VALUES(?,?,?,?)');
            $s->execute([$form['group_name'], $form['description'], current_user_id(), $code]);
            $gid = $pdo->lastInsertId();
            $s = $pdo->prepare('INSERT INTO group_members(group_id,user_id) VALUES(?,?)');
            $s->execute([$gid, current_user_id()]);
            log_tx($pdo, $gid, current_user_id(), 'Group Created', 'Created group '.$form['group_name']);
            $pdo->commit();
            flash('success', 'Group created successfully.');
            redirect('group-details.php?id='.$gid);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Group could not be created. Please try again.';
        }
    }
}
?>
<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card p-4">
            <h3 class="fw-bold">Create Group</h3>
            <?php if ($errors): ?>
                <div class="alert alert-danger"><strong>Please fix this:</strong><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?=e($err)?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>
            <form method="post" novalidate>
                <label class="form-label">Group Name</label>
                <input class="form-control mb-3" name="group_name" value="<?=e($form['group_name'])?>" required>
                <label class="form-label">Description</label>
                <textarea class="form-control mb-3" name="description" rows="4"><?=e($form['description'])?></textarea>
                <button class="btn btn-primary">Create Group</button>
            </form>
        </div>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>
