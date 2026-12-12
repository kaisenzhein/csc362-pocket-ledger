<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
// Optional project-root argument reuses an installed connection without copying credentials.
require rtrim($argv[1] ?? dirname(__DIR__), '/\\').'/app/bootstrap.php';
require dirname(__DIR__).'/app/reports.php';
$passed = 0;
function checkReport(bool $ok, string $label): void {
    global $passed;
    if (!$ok) throw new RuntimeException($label);
    $passed++;
    echo "PASS $label\n";
}
try {
    db()->beginTransaction();
    $token = bin2hex(random_bytes(8));
    $users = [];
    foreach (['A', 'B'] as $label) {
        query('INSERT INTO Users(name,email,password_hash) VALUES(?,?,?)', ['Payment report test '.$label, 'payment-'.$token.$label.'@example.invalid', password_hash('TestOnly@362', PASSWORD_DEFAULT)]);
        $users[] = (int)db()->lastInsertId();
        defaultsFor(end($users));
    }
    [$a, $b] = $users;
    $categories = array_column(categories($a), 'category_id', 'category_name');
    $payments = array_column(methods($a), 'payment_method_id', 'method_name');
    $otherCategories = array_column(categories($b), 'category_id', 'category_name');
    $otherPayments = array_column(methods($b), 'payment_method_id', 'method_name');
    $insert = fn($uid, $category, $method, $amount, $date) => query('INSERT INTO Transactions(user_id,category_id,payment_method_id,amount,transaction_date,description) VALUES(?,?,?,?,?,?)', [$uid, $category, $method, $amount, $date, 'Payment report test']);
    $insert($a, $categories['Salary'], $payments['Cash'], '100.10', '2026-11-01');
    $insert($a, $categories['Food'], $payments['Cash'], '20.05', '2026-11-30');
    $insert($a, $categories['Salary'], $payments['Bank transfer'], '200.20', '2026-11-15');
    $insert($a, $categories['Food'], $payments['Bank transfer'], '30.15', '2026-11-16');
    $insert($a, $categories['Food'], $payments['Cash'], '7.25', '2026-10-31');
    $insert($a, $categories['Salary'], $payments['Bank transfer'], '90.00', '2026-10-10');
    $insert($a, $categories['Salary'], $payments['Cash'], '99.00', '2026-12-01');
    $insert($b, $otherCategories['Salary'], $otherPayments['Cash'], '9000.00', '2026-11-01');
    $f = ['month' => '2026-11', 'start' => '2026-11-01', 'end' => '2026-11-30', 'type' => '', 'search' => '', 'payment_method_id' => 0];
    $all = summary($a, $f);
    checkReport($all === ['income' => 30030, 'expense' => 5020, 'balance' => 25010, 'count' => 4], 'All-method totals exclude other months and accounts');
    $grouped = array_column(paymentMethodReport($a, $f), null, 'method_name');
    checkReport(count($grouped) === 3, 'Every owned method appears, including unused methods');
    checkReport($grouped['Cash']['income'] === 10010 && $grouped['Cash']['expense'] === 2005 && $grouped['Cash']['balance'] === 8005, 'Cash money in/out uses exact cents');
    checkReport($grouped['Bank transfer']['income'] === 20020 && $grouped['Bank transfer']['expense'] === 3015, 'Bank transfer totals remain separate');
    checkReport($grouped['Debit card']['count'] === 0 && $grouped['Debit card']['income'] === 0 && $grouped['Debit card']['expense'] === 0, 'Unused method has zero totals');
    checkReport(array_sum(array_column($grouped, 'income')) === $all['income'] && array_sum(array_column($grouped, 'expense')) === $all['expense'], 'Method table reconciles with summary cards');
    $cash = array_replace($f, ['payment_method_id' => (int)$payments['Cash']]);
    checkReport(summary($a, $cash) === ['income' => 10010, 'expense' => 2005, 'balance' => 8005, 'count' => 2], 'Selected-method summary is filtered');
    checkReport(count(paymentMethodReport($a, $cash)) === 1, 'Method table respects selection');
    $expenses = categoryReport($a, $cash);
    checkReport(count($expenses) === 1 && cents($expenses[0]['total']) === 2005, 'Category chart excludes other payment methods');
    $months = monthlyReport($a, '2026-11', (int)$payments['Cash']);
    checkReport(count($months) === 6 && $months[0]['income'] === 0 && $months[0]['expense'] === 0, 'Six-month chart keeps inactive months');
    checkReport($months[4]['income'] === 0 && $months[4]['expense'] === 725 && $months[5]['income'] === 10010 && $months[5]['expense'] === 2005, 'Six-month figures filter payment method and date range');
    $exportRows = transactionRows($a, $cash);
    checkReport(count($exportRows) === 2 && count(array_filter($exportRows, fn($r) => $r['method_name'] !== 'Cash')) === 0, 'CSV source contains only selected-method records');
    checkReport(count(transactionRows($a, array_replace($cash, ['type' => 'Expense', 'search' => 'Food']))) === 1, 'Payment filter combines with type and search');
    $foreign = array_replace($f, ['payment_method_id' => (int)$otherPayments['Cash']]);
    checkReport(paymentMethodReport($a, $foreign) === [] && transactionRows($a, $foreign) === [] && summary($a, $foreign)['count'] === 0, 'Another account method cannot expose records');
    $empty = array_replace($cash, ['start' => '2026-09-01', 'end' => '2026-09-30']);
    checkReport(summary($a, $empty) === ['income' => 0, 'expense' => 0, 'balance' => 0, 'count' => 0] && categoryReport($a, $empty) === [], 'Empty month returns zero totals without errors');
    checkReport(paymentMethodReport($a, $empty)[0]['count'] === 0, 'Empty-month method row remains visible');
    db()->rollBack();
    echo "$passed payment report checks passed. Temporary records rolled back.\n";
} catch (Throwable $ex) {
    try { if (db()->inTransaction()) db()->rollBack(); } catch (Throwable $ignored) {}
    fwrite(STDERR, 'FAILED: '.$ex->getMessage()."\n");
    exit(1);
}
