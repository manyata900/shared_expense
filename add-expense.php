<?php
require_once 'includes/header.php';
$gid = (int)($_GET['group_id'] ?? $_POST['group_id'] ?? 0);
require_group_member($pdo, $gid);

$members = group_members($pdo, $gid);
$cats = $pdo->query('SELECT * FROM categories ORDER BY category_name')->fetchAll();
$validMemberIds = array_map('intval', array_column($members, 'id'));

// Initialize form values (Defaults all members as checked on fresh load)
$form = [
    'expense_name' => '',
    'category_id' => $cats[0]['id'] ?? 0,
    'payer_id' => current_user_id(),
    'amount' => '',
    'description' => '',
    'expense_date' => date('Y-m-d'),
    'participants' => $validMemberIds, // Default to all members checked
    'split_method' => 'equal',
    'shares' => []
];
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['expense_name'] = trim($_POST['expense_name'] ?? '');
    $form['category_id'] = (int)($_POST['category_id'] ?? 0);
    $form['payer_id'] = (int)($_POST['payer_id'] ?? 0);
    $form['amount'] = trim($_POST['amount'] ?? '');
    $form['description'] = trim($_POST['description'] ?? '');
    $form['expense_date'] = $_POST['expense_date'] ?? date('Y-m-d');
    // Keep user's submitted participants selection upon postback
    $form['participants'] = array_values(array_intersect(array_map('intval', $_POST['participants'] ?? []), $validMemberIds));
    $form['split_method'] = ($_POST['split_method'] ?? 'equal') === 'custom' ? 'custom' : 'equal';
    $form['shares'] = $_POST['shares'] ?? [];

    $amount = round((float)$form['amount'], 2);

    if ($form['expense_name'] === '') $errors[] = 'Expense name is required.';
    if ($amount <= 0) $errors[] = 'Amount must be greater than zero.';
    if (!in_array($form['payer_id'], $validMemberIds, true)) $errors[] = 'Please select a valid payer from this group.';
    if (count($form['participants']) === 0) $errors[] = 'Please select at least one participating member.';
    if ($form['category_id'] <= 0) $errors[] = 'Please select a category.';

    $splitAmounts = [];
    if (!$errors) {
        if ($form['split_method'] === 'equal') {
            $base = floor(($amount / count($form['participants'])) * 100) / 100;
            $total = 0;
            foreach ($form['participants'] as $uid) {
                $splitAmounts[$uid] = $base;
                $total += $base;
            }
            $diff = round($amount - $total, 2);
            $splitAmounts[$form['participants'][0]] = round($splitAmounts[$form['participants'][0]] + $diff, 2);
        } else {
            $sum = 0;
            foreach ($form['participants'] as $uid) {
                $share = round((float)($form['shares'][$uid] ?? 0), 2);
                if ($share <= 0) {
                    $errors[] = 'Custom share must be greater than zero for every selected member.';
                    break;
                }
                $splitAmounts[$uid] = $share;
                $sum += $share;
            }
            if (!$errors && abs(round($sum - $amount, 2)) > 0.01) {
                $errors[] = 'Custom split total must equal the total expense amount. Current custom total is Rs.' . number_format($sum, 2) . ' but expense amount is Rs.' . number_format($amount, 2) . '.';
            }
        }
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('INSERT INTO expenses(group_id, payer_id, category_id, expense_name, amount, description, expense_date) VALUES(?,?,?,?,?,?,?)');
            $stmt->execute([$gid, $form['payer_id'], $form['category_id'], $form['expense_name'], $amount, $form['description'], $form['expense_date']]);
            $expenseId = $pdo->lastInsertId();

            $splitStmt = $pdo->prepare('INSERT INTO expense_splits(expense_id, user_id, share_amount, settled_amount, balance_amount, paid_status) VALUES(?,?,?,?,?,?)');
            foreach ($splitAmounts as $uid => $share) {
                // If the payer is also a participant, their own share is already paid.
                $settled = ((int)$uid === (int)$form['payer_id']) ? $share : 0;
                $balance = ((int)$uid === (int)$form['payer_id']) ? 0 : $share;
                $status = $balance <= 0.009 ? 'Paid' : 'Pending';
                $splitStmt->execute([$expenseId, $uid, $share, $settled, $balance, $status]);
            }

            log_tx($pdo, $gid, current_user_id(), 'Expense Created', 'Added expense ' . $form['expense_name'] . ' amount ' . money($amount));
            $pdo->commit();
            refresh_notifications($pdo);
            flash('success', 'Expense saved successfully. Equal/custom split records were created.');
            redirect('expenses.php?group_id=' . $gid);
        } catch (Exception $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Expense could not be saved. Please check the form and try again.';
        }
    }
}
?>
<?php group_workspace_header($pdo, $gid, 'expenses'); ?>
<div class="card p-4">
    <h3 class="fw-bold">Add Expense</h3>
    <p class="small-muted">Choose Equal Split for automatic calculation, or Custom Split to manually enter each member's share.</p>

    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <strong>Please fix this:</strong>
            <ul class="mb-0">
                <?php foreach ($errors as $err): ?><li><?=e($err)?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" id="expenseForm" novalidate>
        <input type="hidden" name="group_id" value="<?=$gid?>">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Expense Name</label>
                <input class="form-control" name="expense_name" value="<?=e($form['expense_name'])?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Amount</label>
                <input class="form-control" id="expenseAmount" type="number" step="0.01" min="0.01" name="amount" value="<?=e($form['amount'])?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Date</label>
                <input class="form-control" type="date" name="expense_date" value="<?=e($form['expense_date'])?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Category</label>
                <select class="form-select" name="category_id" required>
                    <?php foreach ($cats as $c): ?>
                        <option value="<?=$c['id']?>" <?=$form['category_id']==$c['id']?'selected':''?>><?=e($c['category_name'])?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Payer</label>
                <select class="form-select" name="payer_id" required>
                    <?php foreach ($members as $m): ?>
                        <option value="<?=$m['id']?>" <?=$form['payer_id']==$m['id']?'selected':''?>><?=e($m['name'])?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label">Description</label>
                <textarea class="form-control" name="description"><?=e($form['description'])?></textarea>
            </div>
        </div>

        <hr>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="fw-bold mb-0">
                Participating Members
                <span class="badge bg-primary" id="memberCount"><?= count($form['participants']) ?></span>
            </h5>
            <div class="small-muted">Custom Total: <span id="customTotal">Rs.0.00</span></div>
        </div>
        <div class="row g-2 mt-1">
            <?php foreach ($members as $m): $checked = in_array((int)$m['id'], $form['participants'], true); ?>
                <div class="col-md-4">
                    <div class="select-card">
                        <label class="d-block">
                            <input class="form-check-input member-check" type="checkbox" name="participants[]" value="<?=$m['id']?>" <?=$checked ? 'checked' : ''?>>
                            <?=e($m['name'])?>
                        </label>
                        <div class="custom-share mt-2" style="display:none">
                            <input class="form-control form-control-sm custom-share-input" type="number" step="0.01" min="0" name="shares[<?=$m['id']?>]" value="<?=e($form['shares'][$m['id']] ?? '')?>" placeholder="Custom share">
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <hr>
        <label class="me-3"><input type="radio" name="split_method" value="equal" <?=$form['split_method']==='equal'?'checked':''?>> Equal Split</label>
        <label><input type="radio" name="split_method" value="custom" <?=$form['split_method']==='custom'?'checked':''?>> Custom Split</label>
        <div class="sticky-actions">
            <button class="btn btn-primary">Save Expense</button>
            <a href="expenses.php?group_id=<?=$gid?>" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </form>
</div>
<?php require_once 'includes/footer.php'; ?>