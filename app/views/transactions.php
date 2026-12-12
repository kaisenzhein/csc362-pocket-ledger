<?php
require_once __DIR__.'/components.php';
$uid = (int)$user['user_id'];
$paymentMethodId = $f['payment_method_id'] ?? 0;
if ($paymentMethodId) owned('Payment_Methods', 'payment_method_id', $paymentMethodId, $uid);
$paymentMethods = methods($uid);
$rows = transactionRows($uid, $f);
$totals = ['income' => 0, 'expense' => 0, 'balance' => 0];
foreach ($rows as $row) {
    $totals[strtolower($row['type'])] += cents($row['amount']);
}
$totals['balance'] = $totals['income'] - $totals['expense'];
pageHeading('YOUR LEDGER', 'Transactions', 'Every income and expense, neatly in one place.', true);
?>
<section class="panel">
    <form method="get" class="filter-grid transactions-filters no-print">
        <input type="hidden" name="page" value="transactions">
        <div><label for="month" class="form-label">Month</label><input class="form-control" id="month" name="month" type="month" min="1000-01" max="9999-12" value="<?= e($f['month']) ?>" required></div>
        <div><label for="type" class="form-label">Type</label><select class="form-select" id="type" name="type"><option value="">All transactions</option><?php foreach (['Income', 'Expense'] as $type): ?><option <?= $f['type'] === $type ? 'selected' : '' ?>><?= $type ?></option><?php endforeach; ?></select></div>
        <div><label for="payment_method_id" class="form-label">Payment method</label><select class="form-select" id="payment_method_id" name="payment_method_id"><option value="">All payment methods</option><?php foreach ($paymentMethods as $method): ?><option value="<?= (int)$method['payment_method_id'] ?>" <?= $paymentMethodId === (int)$method['payment_method_id'] ? 'selected' : '' ?>><?= e($method['method_name']) ?></option><?php endforeach; ?></select></div>
        <div><label for="q" class="form-label">Search</label><input id="q" name="q" class="form-control" value="<?= e($f['search']) ?>" placeholder="Category or description" maxlength="255"></div>
        <button class="btn btn-primary">Filter</button><a class="btn btn-light" href="<?= e(url('transactions')) ?>">Reset</a>
    </form>
    <p class="small muted mt-4 mb-3">Totals for the transactions shown below.</p>
    <?php statCards($totals); ?>
    <div class="panel-heading mt-4"><h2><?= count($rows) ?> <?= count($rows) === 1 ? 'transaction' : 'transactions' ?></h2><a class="text-link" href="<?= e(url('export', ['month' => $f['month'], 'type' => $f['type'], 'payment_method_id' => $paymentMethodId ?: '', 'q' => $f['search']])) ?>">Download CSV ↓</a></div>
    <?php transactionTable($rows, true, $f['month']); ?>
</section>
