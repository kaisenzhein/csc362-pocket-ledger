<?php
require_once __DIR__.'/components.php';
$uid = (int)$user['user_id'];
$paymentMethodId = $f['payment_method_id'] ?? 0;
$selectedMethod = $paymentMethodId ? owned('Payment_Methods', 'payment_method_id', $paymentMethodId, $uid) : null;
$methodLabel = $selectedMethod['method_name'] ?? 'All payment methods';
$paymentMethods = methods($uid);
$s = summary($uid, $f);
$breakdown = categoryReport($uid, $f);
$months = monthlyReport($uid, $f['month'], $paymentMethodId);
$methodTotals = paymentMethodReport($uid, $f);
pageHeading('LOOK A LITTLE CLOSER', 'Monthly report', 'See how much comes in and goes out through each payment method.');
?>
<section class="panel no-print">
    <form class="report-filters" method="get">
        <input type="hidden" name="page" value="reports">
        <div><label class="form-label" for="month">Reporting month</label><input class="form-control" id="month" name="month" type="month" min="1000-01" max="9999-12" value="<?= e($f['month']) ?>" required></div>
        <div><label class="form-label" for="payment_method_id">Payment method</label><select class="form-select" id="payment_method_id" name="payment_method_id">
            <option value="">All payment methods</option>
            <?php foreach ($paymentMethods as $method): ?>
                <option value="<?= (int)$method['payment_method_id'] ?>" <?= $paymentMethodId === (int)$method['payment_method_id'] ? 'selected' : '' ?>><?= e($method['method_name']) ?></option>
            <?php endforeach; ?>
        </select></div>
        <button class="btn btn-primary">Apply filters</button>
        <a class="btn btn-light" href="<?= e(url('reports', ['month' => $f['month']])) ?>">Reset</a>
    </form>
</section>
<div class="section-strip"><div><h2><?= e(date('F Y', strtotime($f['start']))) ?> · <?= e($methodLabel) ?></h2><p class="small muted mb-0 mt-2">Totals, charts, and exports use the selected payment method.</p></div></div>
<?php statCards($s); ?>
<?php if ($s['count'] === 0): ?><p class="alert alert-info">No transactions match this month and payment method. Try another month or select All payment methods.</p><?php endif; ?>
<section class="panel">
    <div class="panel-heading"><div><h2>Money in and out by payment method</h2><p><?= e(date('F Y', strtotime($f['start']))) ?> · <?= e($methodLabel) ?></p></div></div>
    <?php if ($methodTotals): ?>
    <div class="table-responsive"><table class="table ledger-table payment-totals">
        <thead><tr><th>Payment method</th><th class="text-end">Money in</th><th class="text-end">Money out</th><th class="text-end">Net amount</th><th class="text-end">Transactions</th></tr></thead>
        <tbody><?php foreach ($methodTotals as $method): ?><tr>
            <td><strong><?= e($method['method_name']) ?></strong></td>
            <td class="text-end text-income"><?= money($method['income']) ?></td>
            <td class="text-end"><?= money($method['expense']) ?></td>
            <td class="text-end fw-bold"><?= money($method['balance']) ?></td>
            <td class="text-end"><?= $method['count'] ?></td>
        </tr><?php endforeach; ?></tbody>
        <tfoot><tr><td><strong>Total</strong></td><td class="text-end text-income"><?= money($s['income']) ?></td><td class="text-end"><?= money($s['expense']) ?></td><td class="text-end"><?= money($s['balance']) ?></td><td class="text-end"><?= $s['count'] ?></td></tr></tfoot>
    </table></div>
    <?php else: ?><p class="muted">Add a payment method to start tracking money in and out.</p><?php endif; ?>
    <p class="small muted mb-0 mt-3">Money in is income. Money out is expenses. Net amount is money in minus money out for this month; it does not include an opening balance.</p>
</section>
<div class="overview-grid"><section class="panel"><div class="panel-heading"><div><h2>Expense breakdown</h2><p>By category · <?= e($f['month']) ?> · <?= e($methodLabel) ?></p></div></div><?php if ($breakdown): spendingBars($breakdown, $s['expense']); else: ?><p class="muted">No expenses for the selected month and payment method.</p><?php endif; ?></section>
<section class="panel"><div class="panel-heading"><div><h2>Six-month view</h2><p><?= e($methodLabel) ?> · Including months with no activity</p></div></div><div class="chart-legend"><span><i class="income-dot"></i>Income</span><span><i class="expense-dot"></i>Expenses</span></div><div class="month-chart" role="img" aria-label="Income and expense comparison for six months. Exact values are in the table below."><?php $max = max(1, ...array_column($months, 'income'), ...array_column($months, 'expense')); foreach ($months as $m): ?><div class="month-column"><div class="bar-pair"><span class="chart-bar income-bar" style="height:<?= round($m['income'] / $max * 100, 2) ?>%"></span><span class="chart-bar expense-bar" style="height:<?= round($m['expense'] / $max * 100, 2) ?>%"></span></div><small><?= e(date('M', strtotime($m['month'].'-01'))) ?></small></div><?php endforeach; ?></div></section></div>
<section class="panel"><div class="panel-heading"><h2>Monthly totals</h2><div class="row-actions no-print"><a class="btn btn-light" href="<?= e(url('export', ['month' => $f['month'], 'payment_method_id' => $paymentMethodId ?: ''])) ?>">Export month CSV</a><button class="btn btn-primary" id="print-report" type="button">Print report</button></div></div><div class="table-responsive"><table class="table ledger-table"><thead><tr><th>Month</th><th class="text-end">Income</th><th class="text-end">Expenses</th><th class="text-end">Net balance</th></tr></thead><tbody><?php foreach ($months as $m): ?><tr><td><?= e(date('F Y', strtotime($m['month'].'-01'))) ?></td><td class="text-end text-income"><?= money($m['income']) ?></td><td class="text-end"><?= money($m['expense']) ?></td><td class="text-end fw-bold"><?= money($m['income'] - $m['expense']) ?></td></tr><?php endforeach; ?></tbody></table></div><p class="small muted mb-0">Balances are monthly net amounts for <?= e($methodLabel) ?>. They do not include carryover from earlier months.</p></section>
