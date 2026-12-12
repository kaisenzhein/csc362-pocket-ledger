<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/bootstrap.php';
$passed=0;
function verify(bool $ok,string $label): void { global $passed; if(!$ok) throw new RuntimeException($label); $passed++; echo "PASS $label\n"; }
verify(cents('5000.00')-cents('500.00')-cents('300.00')-cents('700.00')===350000,'Presentation balance is exactly 3500.00');
verify(cents('0.1')===10 && cents('0.01')===1,'Fractional amounts use exact cents');
verify(money(-123456)==='-฿1,234.56','Negative balance formatting');
verify(validDate('2024-02-29') && !validDate('2026-02-29'),'Leap year validation');
verify(!validDate('2026-13-01') && !validDate('2026-11-31'),'Impossible dates rejected');
verify(monthRange('2026-02')===['2026-02-01','2026-02-28'],'Correct month boundaries');
verify(amountInput('9999999999.99')==='9999999999.99','Largest supported amount accepted');
foreach(['0','-10','1.001','1e3','10000000000','1,000','NaN',''] as $bad) {
    try { amountInput($bad); throw new RuntimeException('Invalid amount accepted: '.$bad); }
    catch(InvalidArgumentException $ex) { verify(true,'Rejected amount '.json_encode($bad)); }
}
foreach(['2026-00','2026-13','2026-1','not-a-month'] as $bad) {
    try { monthRange($bad); throw new RuntimeException('Invalid month accepted'); }
    catch(InvalidArgumentException $ex) { verify(true,'Rejected month '.$bad); }
}
verify(e('<script>')==='&lt;script&gt;','HTML output escaping');
echo "$passed checks passed.\n";
