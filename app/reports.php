<?php
declare(strict_types=1);

function filters(): array
{
    $month = input('month', date('Y-m'));
    [$start, $end] = monthRange($month);
    $type = input('type');
    if (!in_array($type, ['', 'Income', 'Expense'], true)) throw new InvalidArgumentException('Invalid transaction type.');
    $search = input('q');
    if (strlen($search) > 255) throw new InvalidArgumentException('Search is too long.');
    $method = input('payment_method_id');
    if ($method !== '' && (!preg_match('/^[1-9][0-9]{0,9}$/', $method) || (int)$method > 4294967295)) {
        throw new InvalidArgumentException('Choose a valid payment method.');
    }
    return compact('month', 'start', 'end', 'type', 'search') + ['payment_method_id' => $method === '' ? 0 : (int)$method];
}
function transactionRows(int $uid, array $f, ?int $limit = null): array
{
    $sql = 'SELECT t.*, c.category_name, c.type, p.method_name FROM Transactions t
        JOIN Categories c ON c.category_id=t.category_id AND c.user_id=t.user_id
        JOIN Payment_Methods p ON p.payment_method_id=t.payment_method_id AND p.user_id=t.user_id
        WHERE t.user_id=? AND t.transaction_date BETWEEN ? AND ?';
    $params = [$uid, $f['start'], $f['end']];
    if (!empty($f['payment_method_id'])) { $sql .= ' AND t.payment_method_id=?'; $params[] = $f['payment_method_id']; }
    if ($f['type'] !== '') { $sql .= ' AND c.type=?'; $params[] = $f['type']; }
    if ($f['search'] !== '') {
        // LOCATE treats %, _ and quotes literally (unlike LIKE).
        $sql .= ' AND (LOCATE(?,t.description)>0 OR LOCATE(?,c.category_name)>0 OR LOCATE(?,p.method_name)>0)';
        array_push($params, $f['search'], $f['search'], $f['search']);
    }
    $sql .= ' ORDER BY t.transaction_date DESC, t.transaction_id DESC';
    if ($limit !== null) $sql .= ' LIMIT ' . (int)$limit;
    return query($sql, $params)->fetchAll();
}
function summary(int $uid, array $f): array
{
    $sql = "SELECT COALESCE(SUM(CASE WHEN c.type='Income' THEN t.amount ELSE 0 END),0) income,
        COALESCE(SUM(CASE WHEN c.type='Expense' THEN t.amount ELSE 0 END),0) expense, COUNT(*) count
        FROM Transactions t JOIN Categories c ON c.category_id=t.category_id AND c.user_id=t.user_id
        WHERE t.user_id=? AND t.transaction_date BETWEEN ? AND ?";
    $params = [$uid, $f['start'], $f['end']];
    if (!empty($f['payment_method_id'])) { $sql .= ' AND t.payment_method_id=?'; $params[] = $f['payment_method_id']; }
    $row = query($sql, $params)->fetch();
    return ['income' => cents($row['income']), 'expense' => cents($row['expense']), 'balance' => cents($row['income']) - cents($row['expense']), 'count' => (int)$row['count']];
}
function categoryReport(int $uid, array $f): array
{
    $sql = "SELECT c.category_name, COUNT(*) count, SUM(t.amount) total
        FROM Transactions t JOIN Categories c ON c.category_id=t.category_id AND c.user_id=t.user_id
        WHERE t.user_id=? AND c.type='Expense' AND t.transaction_date BETWEEN ? AND ?";
    $params = [$uid, $f['start'], $f['end']];
    if (!empty($f['payment_method_id'])) { $sql .= ' AND t.payment_method_id=?'; $params[] = $f['payment_method_id']; }
    return query($sql . ' GROUP BY c.category_id, c.category_name ORDER BY total DESC, c.category_name', $params)->fetchAll();
}
function monthlyReport(int $uid, string $month, int $paymentMethodId = 0): array
{
    $endMonth = new DateTimeImmutable($month . '-01');
    $start = $endMonth->modify('-5 months');
    $sql = "SELECT DATE_FORMAT(t.transaction_date, '%Y-%m') month,
        SUM(CASE WHEN c.type='Income' THEN t.amount ELSE 0 END) income,
        SUM(CASE WHEN c.type='Expense' THEN t.amount ELSE 0 END) expense
        FROM Transactions t JOIN Categories c ON c.category_id=t.category_id AND c.user_id=t.user_id
        WHERE t.user_id=? AND t.transaction_date BETWEEN ? AND ?";
    $params = [$uid, $start->format('Y-m-d'), $endMonth->format('Y-m-t')];
    if ($paymentMethodId > 0) { $sql .= ' AND t.payment_method_id=?'; $params[] = $paymentMethodId; }
    $rows = query($sql . " GROUP BY DATE_FORMAT(t.transaction_date, '%Y-%m') ORDER BY month", $params)->fetchAll();
    $indexed = array_column($rows, null, 'month'); $result = [];
    for ($i = 0; $i < 6; $i++) {
        $key = $start->modify("+$i months")->format('Y-m');
        $result[] = ['month' => $key, 'income' => cents($indexed[$key]['income'] ?? '0'), 'expense' => cents($indexed[$key]['expense'] ?? '0')];
    }
    return $result;
}
function paymentMethodReport(int $uid, array $f): array
{
    $sql = "SELECT p.payment_method_id, p.method_name, COUNT(t.transaction_id) count,
        COALESCE(SUM(CASE WHEN c.type='Income' THEN t.amount ELSE 0 END),0) income,
        COALESCE(SUM(CASE WHEN c.type='Expense' THEN t.amount ELSE 0 END),0) expense
        FROM Payment_Methods p
        LEFT JOIN Transactions t ON t.payment_method_id=p.payment_method_id AND t.user_id=p.user_id
            AND t.transaction_date BETWEEN ? AND ?
        LEFT JOIN Categories c ON c.category_id=t.category_id AND c.user_id=t.user_id
        WHERE p.user_id=?";
    $params = [$f['start'], $f['end'], $uid];
    if (!empty($f['payment_method_id'])) { $sql .= ' AND p.payment_method_id=?'; $params[] = $f['payment_method_id']; }
    $rows = query($sql . ' GROUP BY p.payment_method_id, p.method_name ORDER BY p.method_name', $params)->fetchAll();
    return array_map(function (array $row): array {
        $row['income'] = cents($row['income']);
        $row['expense'] = cents($row['expense']);
        $row['balance'] = $row['income'] - $row['expense'];
        $row['count'] = (int)$row['count'];
        return $row;
    }, $rows);
}
function exportCsv(int $uid, array $f): never
{
    $rows = transactionRows($uid, $f);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="transactions-' . $f['month'] . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Date', 'Type', 'Category', 'Payment method', 'Amount (THB)', 'Description'], ',', '"', '');
    foreach ($rows as $r) {
        $cells = [$r['transaction_date'], $r['type'], $r['category_name'], $r['method_name'], $r['amount'], $r['description']];
        // Stop spreadsheet programs from interpreting user-entered text as formulas.
        $cells = array_map(fn($v) => preg_match('/^[\s]*[=+@-]/u', (string)$v) ? "'" . $v : $v, $cells);
        fputcsv($out, $cells, ',', '"', '');
    }
    fclose($out); exit;
}
