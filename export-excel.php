<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
require_once 'includes/report_data.php';
require_login();

$type = $_GET['type'] ?? 'monthly';
$expenses = [];
$settlements = [];
$memberRows = [];

if ($type === 'group') {
    $gid = (int)($_GET['group_id'] ?? 0);
    require_group_member($pdo, $gid);
    $expenses = report_expenses($pdo, 'e.group_id=?', [$gid]);
    $settlements = report_settlements($pdo, 's.group_id=?', [$gid]);
} elseif ($type === 'yearly') {
    $year = (int)($_GET['year'] ?? date('Y'));
    $gid = (int)($_GET['group_id'] ?? 0);
    if ($gid) {
        require_group_member($pdo, $gid);
        $expenses = report_expenses($pdo, 'e.group_id=? AND YEAR(e.expense_date)=?', [$gid, $year]);
        $settlements = report_settlements($pdo, 's.group_id=? AND YEAR(s.settlement_date)=?', [$gid, $year]);
    } else {
        $expenses = report_expenses($pdo, 'e.group_id IN (SELECT group_id FROM group_members WHERE user_id=?) AND YEAR(e.expense_date)=?', [current_user_id(), $year]);
        $settlements = report_settlements($pdo, 's.group_id IN (SELECT group_id FROM group_members WHERE user_id=?) AND YEAR(s.settlement_date)=?', [current_user_id(), $year]);
    }
} elseif ($type === 'settlement') {
    $gid = (int)($_GET['group_id'] ?? 0);
    if ($gid) {
        require_group_member($pdo, $gid);
        $settlements = report_settlements($pdo, 's.group_id=?', [$gid]);
    } else {
        $settlements = report_settlements($pdo, 's.group_id IN (SELECT group_id FROM group_members WHERE user_id=?)', [current_user_id()]);
    }
} elseif ($type === 'member') {
    $gid = (int)($_GET['group_id'] ?? 0);
    require_group_member($pdo, $gid);
    $memberRows = group_balances($pdo, $gid);
} else {
    $month = $_GET['month'] ?? date('Y-m');
    $start = $month . '-01';
    $end = date('Y-m-d', strtotime($start . ' +1 month'));
    $gid = (int)($_GET['group_id'] ?? 0);
    if ($gid) {
        require_group_member($pdo, $gid);
        $expenses = report_expenses($pdo, 'e.group_id=? AND e.expense_date>=? AND e.expense_date<?', [$gid, $start, $end]);
        $settlements = report_settlements($pdo, 's.group_id=? AND s.settlement_date>=? AND s.settlement_date<?', [$gid, $start, $end]);
    } else {
        $expenses = report_expenses($pdo, 'e.group_id IN (SELECT group_id FROM group_members WHERE user_id=?) AND e.expense_date>=? AND e.expense_date<?', [current_user_id(), $start, $end]);
        $settlements = report_settlements($pdo, 's.group_id IN (SELECT group_id FROM group_members WHERE user_id=?) AND s.settlement_date>=? AND s.settlement_date<?', [current_user_id(), $start, $end]);
    }
}

if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require __DIR__ . '/vendor/autoload.php';
    $spreadsheet = new PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    if ($type === 'member') {
        $sheet->setTitle('Member Report');
        $sheet->fromArray(['Member', 'Total Payable', 'Total Receivable', 'Net Balance'], null, 'A1');
        $r = 2;
        foreach ($memberRows as $b) {
            $sheet->fromArray([$b['name'], $b['payable'], $b['receivable'], $b['net']], null, 'A' . $r++);
        }
    } elseif ($type === 'settlement') {
        $sheet->setTitle('Settlements');
        $sheet->fromArray(['Date', 'Group', 'Payer', 'Receiver', 'Method', 'Amount'], null, 'A1');
        $r = 2;
        foreach ($settlements as $s) {
            $sheet->fromArray([$s['settlement_date'], $s['group_name'], $s['payer_name'], $s['receiver_name'], $s['payment_method'], $s['amount']], null, 'A' . $r++);
        }
    } else {
        $sheet->setTitle('Expenses');
        $sheet->fromArray(['Date', 'Group', 'Expense', 'Category', 'Payer', 'Amount'], null, 'A1');
        $r = 2;
        foreach ($expenses as $e) {
            $sheet->fromArray([$e['expense_date'], $e['group_name'], $e['expense_name'], $e['category_name'], $e['payer_name'], $e['amount']], null, 'A' . $r++);
        }
        $spreadsheet->createSheet();
        $spreadsheet->setActiveSheetIndex(1);
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Settlements');
        $sheet->fromArray(['Date', 'Group', 'Payer', 'Receiver', 'Method', 'Amount'], null, 'A1');
        $r = 2;
        foreach ($settlements as $s) {
            $sheet->fromArray([$s['settlement_date'], $s['group_name'], $s['payer_name'], $s['receiver_name'], $s['payment_method'], $s['amount']], null, 'A' . $r++);
        }
    }

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="expense-report.xlsx"');
    $writer = new PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}

header('Content-Type:text/csv');
header('Content-Disposition: attachment;filename="expense-report.csv"');
$out = fopen('php://output', 'w');

if ($type === 'member') {
    fputcsv($out, ['Member-wise Expense Report']);
    fputcsv($out, ['Member', 'Total Payable', 'Total Receivable', 'Net Balance']);
    foreach ($memberRows as $b) fputcsv($out, [$b['name'], $b['payable'], $b['receivable'], $b['net']]);
} elseif ($type === 'settlement') {
    fputcsv($out, ['Settlement Report']);
    fputcsv($out, ['Date', 'Group', 'Payer', 'Receiver', 'Method', 'Amount']);
    foreach ($settlements as $s) fputcsv($out, [$s['settlement_date'], $s['group_name'], $s['payer_name'], $s['receiver_name'], $s['payment_method'], $s['amount']]);
} else {
    fputcsv($out, ['Expenses']);
    fputcsv($out, ['Date', 'Group', 'Expense', 'Category', 'Payer', 'Amount']);
    foreach ($expenses as $e) fputcsv($out, [$e['expense_date'], $e['group_name'], $e['expense_name'], $e['category_name'], $e['payer_name'], $e['amount']]);
    fputcsv($out, []);
    fputcsv($out, ['Settlements']);
    fputcsv($out, ['Date', 'Group', 'Payer', 'Receiver', 'Method', 'Amount']);
    foreach ($settlements as $s) fputcsv($out, [$s['settlement_date'], $s['group_name'], $s['payer_name'], $s['receiver_name'], $s['payment_method'], $s['amount']]);
}

fclose($out);
?>
