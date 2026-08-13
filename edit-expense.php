<?php
require_once 'includes/header.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$errors = [];
$s = $pdo->prepare('SELECT e.*, g.group_name FROM expenses e JOIN groups g ON g.id=e.group_id WHERE e.id=?');
$s->execute([$id]);
$exp = $s->fetch();

if (!$exp) {
    $errors[] = 'Expense not found.';
} elseif (!is_group_member($pdo, $exp['group_id'], current_user_id())) {
    $errors[] = 'You are not allowed to edit this expense.';
}

$form = [
    'expense_name' => $exp['expense_name'] ?? '',
    'expense_date' => $exp['expense_date'] ?? date('Y-m-d'),
    'description' => $exp['description'] ?? ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $exp && !$errors) {
    $form['expense_name'] = trim($_POST['expense_name'] ?? '');
    $form['expense_date'] = $_POST['expense_date'] ?? $exp['expense_date'];
    $form['description'] = trim($_POST['description'] ?? '');

    if ($form['expense_name'] === '') $errors[] = 'Expense name is required.';
    if ($form['expense_date'] === '') $errors[] = 'Expense date is required.';

    if (!$errors) {
        try {
            $s = $pdo->prepare('UPDATE expenses SET expense_name=?, description=?, expense_date=? WHERE id=?');
            $s->execute([$form['expense_name'], $form['description'], $form['expense_date'], $id]);
            log_tx($pdo, $exp['group_id'], current_user_id(), 'Expense Updated', 'Updated expense '.$form['expense_name']);
            flash('success', 'Expense updated.');
            redirect('expenses.php?group_id='.$exp['group_id']);
        } catch (Exception $e) {
            $errors[] = 'Expense could not be updated. Please try again.';
        }
    }
}
?>
<?php if($exp && !$errors) group_workspace_header($pdo,$exp['group_id'],'expenses'); ?>
<div class="card p-4">
    <h3 class="fw-bold">Edit Expense</h3>
    <p class="small-muted">Only basic details can be edited. To change amount or splits, add a new correcting expense.</p>
    <?php if ($errors): ?>
        <div class="alert alert-danger"><strong>Please fix this:</strong><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?=e($err)?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <?php if ($exp && is_group_member($pdo, $exp['group_id'], current_user_id())): ?>
        <form method="post" novalidate>
            <label class="form-label">Expense Name</label>
            <input class="form-control mb-3" name="expense_name" value="<?=e($form['expense_name'])?>" required>
            <label class="form-label">Date</label>
            <input class="form-control mb-3" type="date" name="expense_date" value="<?=e($form['expense_date'])?>" required>
            <label class="form-label">Description</label>
            <textarea class="form-control mb-3" name="description"><?=e($form['description'])?></textarea>
            <button class="btn btn-primary">Update</button>
            <a class="btn btn-outline-secondary" href="expenses.php?group_id=<?=$exp['group_id']?>">Cancel</a>
        </form>
    <?php else: ?>
        <a class="btn btn-outline-secondary" href="dashboard.php">Back to Dashboard</a>
    <?php endif; ?>
</div>
<?php require_once 'includes/footer.php'; ?>
