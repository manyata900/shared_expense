<?php
require_once 'includes/header.php';
$gid = (int)($_GET['group_id'] ?? $_POST['group_id'] ?? 0);
require_group_member($pdo, $gid);
$g=group_workspace_header($pdo,$gid,'settlements');
if(!$g){ require_once 'includes/footer.php'; exit; }

$errors = [];
$pairs = who_owes_whom($pdo, $gid);
$history = settlement_history($pdo,$gid);
$form = [
    'payer_id' => $pairs[0]['debtor_id'] ?? 0,
    'receiver_id' => $pairs[0]['creditor_id'] ?? 0,
    'amount' => isset($pairs[0]) ? number_format($pairs[0]['amount'], 2, '.', '') : '',
    'payment_method' => 'Cash'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['payer_id'] = (int)($_POST['payer_id'] ?? 0);
    $form['receiver_id'] = (int)($_POST['receiver_id'] ?? 0);
    $form['amount'] = trim($_POST['amount'] ?? '');
    $form['payment_method'] = trim($_POST['payment_method'] ?? 'Cash');
    $amount = round((float)$form['amount'], 2);

    if ($form['payer_id'] <= 0 || $form['receiver_id'] <= 0) $errors[] = 'Please select a valid pending balance.';
    if ($form['payer_id'] === $form['receiver_id']) $errors[] = 'Payer and receiver cannot be the same person.';
    if ($amount <= 0) $errors[] = 'Settlement amount must be greater than zero.';
    if ($form['payment_method'] === '') $errors[] = 'Payment method is required.';

    if (!$errors) {
        $s = $pdo->prepare('SELECT es.id, es.balance_amount FROM expense_splits es JOIN expenses e ON e.id=es.expense_id WHERE e.group_id=? AND es.user_id=? AND e.payer_id=? AND es.balance_amount>0.009 ORDER BY e.expense_date, es.id');
        $s->execute([$gid, $form['payer_id'], $form['receiver_id']]);
        $splits = $s->fetchAll();

        if (!$splits) {
            $errors[] = 'No pending split found for this debtor and creditor.';
        } else {
            $totalPending = array_sum(array_map(fn($sp) => (float)$sp['balance_amount'], $splits));
            if ($amount > round($totalPending, 2) + 0.009) {
                $errors[] = 'Settlement amount cannot be more than pending balance '.money($totalPending).'.';
            }
        }

        if (!$errors) {
            try {
                $pdo->beginTransaction();
                $ins = $pdo->prepare('INSERT INTO settlements(group_id,payer_id,receiver_id,amount,payment_method,settlement_date) VALUES(?,?,?,?,?,NOW())');
                $ins->execute([$gid, $form['payer_id'], $form['receiver_id'], $amount, $form['payment_method']]);
                $sid = $pdo->lastInsertId();
                $remaining = $amount;

                foreach ($splits as $sp) {
                    if ($remaining <= 0) break;
                    $apply = min($remaining, (float)$sp['balance_amount']);
                    $newBal = round($sp['balance_amount'] - $apply, 2);
                    $status = $newBal <= 0.009 ? 'Paid' : 'Partial';
                    $u = $pdo->prepare('UPDATE expense_splits SET settled_amount=settled_amount+?, balance_amount=?, paid_status=? WHERE id=?');
                    $u->execute([$apply, $newBal, $status, $sp['id']]);
                    $it = $pdo->prepare('INSERT INTO settlement_items(settlement_id,split_id,amount_applied) VALUES(?,?,?)');
                    $it->execute([$sid, $sp['id'], $apply]);
                    $remaining = round($remaining - $apply, 2);
                }

                log_tx($pdo, $gid, current_user_id(), 'Settlement Recorded', 'Recorded settlement of '.money($amount));
                $pdo->commit();
                refresh_notifications($pdo);
                flash('success', 'Settlement recorded and expense splits updated.');
                redirect('settlements.php?group_id='.$gid);
            } catch (Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $errors[] = 'Settlement could not be recorded. Please try again.';
            }
        }
    }
}
?>
<div class="row g-3">
    <div class="col-lg-5">
        <div class="card p-4 h-100">
            <h4 class="fw-bold">Settlement Form</h4>
            <p class="small-muted">Select a pending balance and confirm the payment. The system will update linked expense splits and settlement_items.</p>
            <?php if ($errors): ?>
                <div class="alert alert-danger"><strong>Please fix this:</strong><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?=e($err)?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>
            <?php if ($pairs): ?>
                <form method="post" novalidate>
                    <input type="hidden" name="group_id" value="<?=$gid?>">
                    <div class="mb-3"><label class="form-label">Pending Balance</label><select class="form-select" id="pairSelect" onchange="const o=this.options[this.selectedIndex];payer_id.value=o.dataset.payer;receiver_id.value=o.dataset.receiver;amount.value=o.dataset.amount;">
                        <?php foreach ($pairs as $p): ?><option data-payer="<?=$p['debtor_id']?>" data-receiver="<?=$p['creditor_id']?>" data-amount="<?=number_format($p['amount'],2,'.','')?>" <?=((int)$form['payer_id']===(int)$p['debtor_id'] && (int)$form['receiver_id']===(int)$p['creditor_id'])?'selected':''?>><?=e($p['debtor'])?> pays <?=e($p['creditor'])?> - <?=money($p['amount'])?></option><?php endforeach; ?>
                    </select></div>
                    <input type="hidden" name="payer_id" id="payer_id" value="<?=e($form['payer_id'])?>"><input type="hidden" name="receiver_id" id="receiver_id" value="<?=e($form['receiver_id'])?>">
                    <div class="mb-3"><label class="form-label">Amount</label><input class="form-control" id="amount" name="amount" type="number" step="0.01" value="<?=e($form['amount'])?>"></div>
                    <div class="mb-3"><label class="form-label">Payment Method</label><input class="form-control" name="payment_method" value="<?=e($form['payment_method'])?>"></div>
                    <button class="btn btn-success w-100">Confirm Settlement</button>
                </form>
            <?php else: ?><p class="small-muted mb-0">No pending balances to settle.</p><?php endif; ?>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card p-4 mb-3"><h4 class="fw-bold">Pending Settlements</h4><?php if($pairs): ?><div class="table-responsive"><table class="table"><tr><th>Debtor</th><th>Creditor</th><th>Pending</th></tr><?php foreach($pairs as $p): ?><tr><td><?=e($p['debtor'])?></td><td><?=e($p['creditor'])?></td><td class="amount-neg"><?=money($p['amount'])?></td></tr><?php endforeach; ?></table></div><?php else: ?><p class="small-muted mb-0">Everyone is settled.</p><?php endif; ?></div>
        <div class="card p-4"><h4 class="fw-bold">Settlement History</h4><div class="table-responsive"><table class="table"><tr><th>Date</th><th>Payer</th><th>Receiver</th><th>Method</th><th>Amount</th></tr><?php foreach($history as $h): ?><tr><td><?=e($h['settlement_date'])?></td><td><?=e($h['payer_name'])?></td><td><?=e($h['receiver_name'])?></td><td><?=e($h['payment_method'])?></td><td><?=money($h['amount'])?></td></tr><?php endforeach; if(!$history): ?><tr><td colspan="5" class="text-center small-muted py-3">No settlements yet.</td></tr><?php endif; ?></table></div></div>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>
