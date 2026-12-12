<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/app/bootstrap.php';
require dirname(__DIR__).'/app/reports.php';
$passed=0;
function expect(bool $ok,string $label): void { global $passed; if(!$ok) throw new RuntimeException($label); $passed++; echo "PASS $label\n"; }
function rejected(callable $fn, string $label): void {
    try { $fn(); } catch(PDOException $ex) { expect($ex->getCode()==='23000' || in_array($ex->errorInfo[1]??0,[3819,4025],true),$label); return; }
    throw new RuntimeException('Constraint failed: '.$label);
}
try {
    $tables=query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    expect(count($tables)===4,'Exactly four tables');
    echo 'Database engine: '.query('SELECT VERSION()')->fetchColumn()."\n";
    db()->beginTransaction();
    $token=bin2hex(random_bytes(8));
    query('INSERT INTO Users(name,email,password_hash) VALUES(?,?,?)',['Temporary test A','test-a-'.$token.'@example.invalid',password_hash('TestOnly@362',PASSWORD_DEFAULT)]);
    $a=(int)db()->lastInsertId(); defaultsFor($a);
    query('INSERT INTO Users(name,email,password_hash) VALUES(?,?,?)',['Temporary test B','test-b-'.$token.'@example.invalid',password_hash('TestOnly@362',PASSWORD_DEFAULT)]);
    $b=(int)db()->lastInsertId(); defaultsFor($b);
    $ca=array_column(categories($a),'category_id','category_name');
    $cb=array_column(categories($b),'category_id','category_name');
    $pa=methods($a)[0]['payment_method_id']; $pb=methods($b)[0]['payment_method_id'];
    $insert=fn($uid,$cid,$pid,$amount)=>query('INSERT INTO Transactions(user_id,category_id,payment_method_id,amount,transaction_date,description) VALUES(?,?,?,?,?,?)',[$uid,$cid,$pid,$amount,'2026-11-17','Test record']);
    $insert($a,$ca['Allowance'],$pa,'5000.00');
    $insert($a,$ca['Food'],$pa,'500.00'); $transactionId=(int)db()->lastInsertId();
    $insert($a,$ca['Transportation'],$pa,'300.00');
    $insert($a,$ca['Shopping'],$pa,'700.00');
    $f=['month'=>'2026-11','start'=>'2026-11-01','end'=>'2026-11-30','type'=>'','search'=>''];
    $s=summary($a,$f);
    expect($s===['income'=>500000,'expense'=>150000,'balance'=>350000,'count'=>4],'Demo monthly totals');
    expect(summary($b,$f)['count']===0,'Account B cannot read account A report');
    expect(count(categoryReport($a,$f))===3,'Category grouping');
    expect(count(monthlyReport($a,'2026-11'))===6,'Six months include inactive months');
    expect(count(transactionRows($a,array_merge($f,['type'=>'Income'])))===1,'Income filter');
    expect(count(transactionRows($a,array_merge($f,['search'=>'Food'])))===1,'Literal category search');
    rejected(fn()=>$insert($a,$cb['Food'],$pa,'10.00'),'Cross-account category rejected');
    rejected(fn()=>$insert($a,$ca['Food'],$pb,'10.00'),'Cross-account payment method rejected');
    rejected(fn()=>$insert($a,$ca['Food'],$pa,'0.00'),'Zero amount rejected by database');
    rejected(fn()=>query('DELETE FROM Categories WHERE category_id=? AND user_id=?',[$ca['Food'],$a]),'Used category deletion rejected');
    rejected(fn()=>query('DELETE FROM Payment_Methods WHERE payment_method_id=? AND user_id=?',[$pa,$a]),'Used payment method deletion rejected');
    query('UPDATE Transactions SET amount=? WHERE transaction_id=? AND user_id=?',['620.00',$transactionId,$a]);
    expect(summary($a,$f)['balance']===338000,'Transaction update changes report');
    query('DELETE FROM Transactions WHERE transaction_id=? AND user_id=?',[$transactionId,$a]);
    expect(summary($a,$f)['balance']===400000,'Transaction deletion changes report');
    query('UPDATE Users SET name=? WHERE user_id=?',['Renamed test user',$a]);
    expect(query('SELECT name FROM Users WHERE user_id=?',[$a])->fetchColumn()==='Renamed test user','User profile update');
    query('DELETE FROM Transactions WHERE user_id=?',[$a]);
    query('DELETE FROM Categories WHERE user_id=?',[$a]);
    query('DELETE FROM Payment_Methods WHERE user_id=?',[$a]);
    query('DELETE FROM Users WHERE user_id=?',[$a]);
    expect(!query('SELECT user_id FROM Users WHERE user_id=?',[$a])->fetchColumn(),'Delete account children then parent');
    db()->rollBack();
    echo "$passed database checks passed. Temporary records rolled back.\n";
} catch(Throwable $ex) {
    try { if(db()->inTransaction()) db()->rollBack(); } catch(Throwable $ignored) {}
    fwrite(STDERR,'FAILED: '.$ex->getMessage()."\n"); exit(1);
}
