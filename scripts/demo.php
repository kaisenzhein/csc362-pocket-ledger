<?php
declare(strict_types=1);

function seedDemo(): bool
{
    if (query('SELECT user_id FROM Users WHERE email = ?', ['student@example.com'])->fetchColumn()) return false;
    db()->beginTransaction();
    try {
        query('INSERT INTO Users (name, email, password_hash) VALUES (?, ?, ?)', ['Demo Student', 'student@example.com', password_hash('Student@362', PASSWORD_DEFAULT)]);
        $uid = (int)db()->lastInsertId();
        defaultsFor($uid);
        $cats = array_column(categories($uid), 'category_id', 'category_name');
        $payments = array_column(methods($uid), 'payment_method_id', 'method_name');
        $month = date('Y-m');
        foreach ([['Allowance','Bank transfer','5000.00','01','Monthly allowance'],['Food','Cash','500.00','05','Meals on campus'],['Transportation','Cash','300.00','10','Travel to class'],['Shopping','Debit card','700.00','12','Study supplies']] as $r) {
            query('INSERT INTO Transactions (user_id,category_id,payment_method_id,amount,transaction_date,description) VALUES (?,?,?,?,?,?)', [$uid,$cats[$r[0]],$payments[$r[1]],$r[2],$month.'-'.$r[3],$r[4]]);
        }
        db()->commit();
        return true;
    } catch (Throwable $ex) { if(db()->inTransaction()) db()->rollBack(); throw $ex; }
}

function importSchema(PDO $pdo, string $path): void
{
    $sql = preg_replace('/^\s*--.*$/m', '', file_get_contents($path));
    foreach(explode(';', $sql) as $statement) {
        if (trim($statement) !== '') $pdo->exec($statement);
    }
}
