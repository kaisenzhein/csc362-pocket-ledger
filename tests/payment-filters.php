<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/app/bootstrap.php';
require dirname(__DIR__).'/app/reports.php';
$passed = 0;
foreach (['' => 0, '1' => 1, '4294967295' => 4294967295] as $input => $expected) {
    $_GET = ['month' => '2026-11', 'payment_method_id' => (string)$input];
    if (filters()['payment_method_id'] !== $expected) throw new RuntimeException('Payment filter parsing failed.');
    $passed++;
}
foreach (['0', '-1', '1.5', '1e2', '1 OR 1=1', '4294967296', '999999999999999999999', 'abc'] as $input) {
    $_GET = ['payment_method_id' => $input];
    try { filters(); throw new RuntimeException('Invalid payment filter accepted.'); }
    catch (InvalidArgumentException $ex) { $passed++; }
}
$_GET = ['month' => '2026-11', 'type' => 'Expense', 'q' => 'Food', 'payment_method_id' => '2'];
$f = filters();
if ($f['type'] !== 'Expense' || $f['search'] !== 'Food' || $f['payment_method_id'] !== 2) throw new RuntimeException('Combined filters were lost.');
$passed++;
echo "$passed payment filter checks passed.\n";
