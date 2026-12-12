<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
date_default_timezone_set('Asia/Bangkok');
$options = getopt('', ['apply', 'project-root:', 'through:', 'csv:']);
$through = $options['through'] ?? '2026-11-24';
$end = DateTimeImmutable::createFromFormat('!Y-m-d', $through);
if (!$end || $end->format('Y-m-d') !== $through || $end > new DateTimeImmutable('today')) {
    fwrite(STDERR, "Choose a valid past or current date with --through=YYYY-MM-DD.\n");
    exit(1);
}
$start = $end->modify('first day of this month')->modify('-7 months');
$prefix = '[Sample 8M v1] ';
$rows = [];
$foodNotes = ['Breakfast on campus', 'Lunch with classmates', 'Dinner after class', 'Groceries', 'Coffee and snacks', 'Weekend meals'];
$transportNotes = ['Bus to campus', 'Train fare', 'Taxi after evening class', 'Travel pass', 'Weekend transport'];
$shoppingNotes = ['Stationery and notebooks', 'Study supplies', 'Clothing', 'Household supplies', 'Books'];
$otherNotes = ['Mobile phone plan', 'Printing and copying', 'Internet contribution'];
$makeAmount = fn(int $cents): string => intdiv($cents, 100).'.'.str_pad((string)($cents % 100), 2, '0', STR_PAD_LEFT);
for ($m = 0; $m < 8; $m++) {
    $date = $start->modify("+$m months");
    $month = $date->format('Y-m');
    $lastDay = $month === $end->format('Y-m') ? (int)$end->format('j') : (int)$date->format('t');
    $monthNumber = (int)$date->format('n');
    $planned = [
        ['Allowance', 'Income', 'Bank transfer', 600000 + ($monthNumber % 4) * 30000, 1, 'Monthly allowance'],
        ['Salary', 'Income', 'Bank transfer', 160000 + ($monthNumber % 5) * 25000, min(8, $lastDay), 'Part-time work payment'],
        ['Salary', 'Income', 'Cash', 65000 + ($monthNumber % 4) * 15000, min(17, $lastDay), 'Weekend tutoring payment'],
    ];
    for ($j = 0; $j < 27; $j++) {
        if ($j < 12) {
            $category = 'Food'; $amount = (8500 + (($monthNumber * 13 + $j * 19) % 190) * 100) + ($j % 4) * 25;
            $note = $foodNotes[$j % count($foodNotes)];
            $method = ['Cash', 'Cash', 'Debit card', 'Bank transfer'][$j % 4];
        } elseif ($j < 19) {
            $category = 'Transportation'; $amount = (3500 + (($monthNumber * 11 + $j * 7) % 160) * 100);
            $note = $transportNotes[($j - 12) % count($transportNotes)];
            $method = ['Cash', 'Debit card', 'Cash'][($j - 12) % 3];
        } elseif ($j < 24) {
            $category = 'Shopping'; $amount = 12000 + (($monthNumber * 37 + $j * 41) % 980) * 100;
            $note = $shoppingNotes[$j - 19];
            $method = ['Debit card', 'Bank transfer', 'Debit card', 'Cash', 'Bank transfer'][$j - 19];
        } else {
            $category = 'Other'; $amount = 10000 + (($monthNumber * 17 + $j * 23) % 700) * 100;
            $note = $otherNotes[$j - 24];
            $method = ['Bank transfer', 'Cash', 'Debit card'][$j - 24];
        }
        $day = min($lastDay, 2 + (int)floor($j * max(0, $lastDay - 2) / 26));
        $planned[] = [$category, 'Expense', $method, $amount, $day, $note];
    }
    foreach ($planned as $i => [$category, $type, $method, $amount, $day, $note]) {
        $rows[] = ['date' => sprintf('%s-%02d', $month, $day), 'type' => $type, 'category' => $category,
            'method' => $method, 'amount' => $makeAmount($amount), 'cents' => $amount,
            'description' => $prefix.$month.' #'.str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT).' '.$note];
    }
}
$totals = [];
foreach ($rows as $r) {
    $month = substr($r['date'], 0, 7);
    $totals[$month] ??= ['count' => 0, 'income' => 0, 'expense' => 0];
    $totals[$month]['count']++;
    $totals[$month][strtolower($r['type'])] += $r['cents'];
    if ($r['date'] > $through || $r['cents'] <= 0) throw new RuntimeException('Invalid sample record generated.');
}
if (count($rows) !== 240 || count($totals) !== 8 || count(array_unique(array_column($rows, 'description'))) !== 240) throw new RuntimeException('Unexpected sample dataset size.');
echo "SAMPLE DATA ONLY — 240 transactions for student@example.com\n";
echo "Month    Records    Money in    Money out    Net amount (THB)\n";
foreach ($totals as $month => $total) {
    if ($total['count'] !== 30) throw new RuntimeException('Each sample month must have 30 records.');
    printf("%s  %7d  %10.2f  %11.2f  %12.2f\n", $month, $total['count'], $total['income'] / 100, $total['expense'] / 100, ($total['income'] - $total['expense']) / 100);
}
if (isset($options['csv'])) {
    $csv = fopen($options['csv'], 'w');
    if (!$csv) throw new RuntimeException('Could not create the sample CSV file.');
    fwrite($csv, "\xEF\xBB\xBF");
    fputcsv($csv, ['Date', 'Type', 'Category', 'Payment method', 'Amount (THB)', 'Description'], ',', '"', '');
    foreach ($rows as $r) fputcsv($csv, [$r['date'], $r['type'], $r['category'], $r['method'], $r['amount'], $r['description']], ',', '"', '');
    fclose($csv);
    echo "Sample CSV written.\n";
}
if (!array_key_exists('apply', $options)) {
    echo "PREVIEW ONLY: no database connection or changes. Add --apply to insert these sample records.\n";
    exit;
}
$root = rtrim($options['project-root'] ?? dirname(__DIR__), '/\\');
if (!is_file($root.'/.pocket-ledger-project')) { fwrite(STDERR, "Full Pocket Ledger installation not found. Use --project-root to select it.\n"); exit(1); }
require $root.'/app/bootstrap.php';
try {
    db()->beginTransaction();
    // Serialize repeated imports for this account and preserve every existing row.
    $uid = (int)query('SELECT user_id FROM Users WHERE email=? FOR UPDATE', ['student@example.com'])->fetchColumn();
    if (!$uid) throw new RuntimeException('Demo account student@example.com was not found. No data was added.');
    $before = array_column(query('SELECT * FROM Transactions WHERE user_id=? ORDER BY transaction_id', [$uid])->fetchAll(), null, 'transaction_id');
    $existing = array_column($before, null, 'description');
    $categoryIds = [];
    foreach (categories($uid) as $category) $categoryIds[$category['category_name'].'|'.$category['type']] = (int)$category['category_id'];
    $methodIds = array_column(methods($uid), 'payment_method_id', 'method_name');
    $inserted = 0; $skipped = 0;
    foreach ($rows as $r) {
        if (isset($existing[$r['description']])) { $skipped++; continue; }
        $key = $r['category'].'|'.$r['type'];
        if (!isset($categoryIds[$key])) {
            query('INSERT INTO Categories(user_id,category_name,type) VALUES(?,?,?)', [$uid, $r['category'], $r['type']]);
            $categoryIds[$key] = (int)db()->lastInsertId();
        }
        if (!isset($methodIds[$r['method']])) {
            query('INSERT INTO Payment_Methods(user_id,method_name) VALUES(?,?)', [$uid, $r['method']]);
            $methodIds[$r['method']] = (int)db()->lastInsertId();
        }
        query('INSERT INTO Transactions(user_id,category_id,payment_method_id,amount,transaction_date,description) VALUES(?,?,?,?,?,?)', [$uid, $categoryIds[$key], $methodIds[$r['method']], $r['amount'], $r['date'], $r['description']]);
        $inserted++;
    }
    $after = array_column(query('SELECT * FROM Transactions WHERE user_id=? ORDER BY transaction_id', [$uid])->fetchAll(), null, 'transaction_id');
    foreach ($before as $id => $original) if (($after[$id] ?? null) !== $original) throw new RuntimeException('Existing transaction changed; rolling back.');
    if (count($after) !== count($before) + $inserted) throw new RuntimeException('Unexpected transaction count; rolling back.');
    $actualDescriptions = array_fill_keys(array_column($after, 'description'), true);
    foreach ($rows as $r) if (!isset($actualDescriptions[$r['description']])) throw new RuntimeException('Missing sample record; rolling back.');
    db()->commit();
    echo "SUCCESS: $inserted sample transactions added; $skipped already present and skipped.\n";
    echo count($before)." existing transactions preserved. Account now has ".count($after)." transactions.\n";
    echo "Sample date range: ".$start->format('Y-m-d')." through ".$end->format('Y-m-d').".\n";
    echo "Choose April through November 2026 in Transactions or Reports to explore this dataset.\n";
} catch (Throwable $ex) {
    try { if (db()->inTransaction()) db()->rollBack(); } catch (Throwable $ignored) {}
    fwrite(STDERR, 'FAILED: '.$ex->getMessage()."\n");
    exit(1);
}
