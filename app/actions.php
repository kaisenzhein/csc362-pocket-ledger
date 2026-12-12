<?php
declare(strict_types=1);

function handleAction(?array $user): void
{
    checkCsrf();
    $action = input('action');
    if ($action === 'login') {
        $record = query('SELECT * FROM Users WHERE email = ?', [strtolower(input('email'))])->fetch();
        if (!$record || !password_verify(input('password'), $record['password_hash'])) throw new InvalidArgumentException('Email or password is incorrect.');
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$record['user_id'];
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        go('dashboard');
    }
    if ($action === 'register') {
        $name = requiredText('name', 100, 'Name');
        $email = strtolower(requiredText('email', 190, 'Email'));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Enter a valid email address.');
        validPassword(input('password'));
        db()->beginTransaction();
        query('INSERT INTO Users (name, email, password_hash) VALUES (?, ?, ?)', [$name, $email, password_hash(input('password'), PASSWORD_DEFAULT)]);
        $uid = (int)db()->lastInsertId();
        defaultsFor($uid);
        db()->commit();
        session_regenerate_id(true);
        $_SESSION['user_id'] = $uid;
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        flash('Your account is ready. Add your first transaction.');
        go('dashboard');
    }
    if (!$user) go('login');
    $uid = (int)$user['user_id'];
    if ($action === 'logout') {
        $_SESSION = [];
        session_regenerate_id(true);
        go('login');
    }
    if ($action === 'save_transaction') {
        $amount = amountInput(input('amount'));
        $date = input('transaction_date');
        if (!validDate($date)) throw new InvalidArgumentException('Enter a valid transaction date.');
        $description = input('description');
        if (preg_match_all('/./us', $description) > 255) throw new InvalidArgumentException('Description must be at most 255 characters.');
        $categoryId = (int)input('category_id');
        $methodId = (int)input('payment_method_id');
        $id = (int)input('transaction_id');
        db()->beginTransaction();
        owned('Categories', 'category_id', $categoryId, $uid, true);
        owned('Payment_Methods', 'payment_method_id', $methodId, $uid, true);
        if ($id) {
            owned('Transactions', 'transaction_id', $id, $uid, true);
            query('UPDATE Transactions SET category_id=?, payment_method_id=?, amount=?, transaction_date=?, description=? WHERE transaction_id=? AND user_id=?', [$categoryId, $methodId, $amount, $date, $description, $id, $uid]);
        } else {
            query('INSERT INTO Transactions (category_id,payment_method_id,amount,transaction_date,description,user_id) VALUES (?,?,?,?,?,?)', [$categoryId, $methodId, $amount, $date, $description, $uid]);
        }
        db()->commit();
        flash($id ? 'Transaction updated.' : 'Transaction added.');
        go('transactions', ['month' => substr($date, 0, 7)]);
    }
    if ($action === 'delete_transaction') {
        $id = (int)input('transaction_id');
        owned('Transactions', 'transaction_id', $id, $uid);
        query('DELETE FROM Transactions WHERE transaction_id = ? AND user_id = ?', [$id, $uid]);
        flash('Transaction deleted.');
        go('transactions', ['month' => input('month', date('Y-m'))]);
    }
    if (in_array($action, ['save_category', 'delete_category', 'save_method', 'delete_method'], true)) {
        $isCategory = str_ends_with($action, 'category');
        $table = $isCategory ? 'Categories' : 'Payment_Methods';
        $key = $isCategory ? 'category_id' : 'payment_method_id';
        $nameKey = $isCategory ? 'category_name' : 'method_name';
        $page = $isCategory ? 'categories' : 'methods';
        $id = (int)input($key);
        db()->beginTransaction();
        $existing = $id ? owned($table, $key, $id, $uid, true) : null;
        $used = $id ? (int)query("SELECT COUNT(*) FROM Transactions WHERE $key = ? AND user_id = ?", [$id, $uid])->fetchColumn() : 0;
        if (str_starts_with($action, 'delete_')) {
            if (!$existing) throw new InvalidArgumentException('Record not found.');
            if ($used) throw new InvalidArgumentException('This item is used by transactions. Reassign or delete those transactions first.');
            query("DELETE FROM $table WHERE $key = ? AND user_id = ?", [$id, $uid]);
            flash('Item deleted.');
        } else {
            $name = requiredText($nameKey, 80, 'Name');
            if ($isCategory) {
                $type = input('type');
                if (!in_array($type, ['Income', 'Expense'], true)) throw new InvalidArgumentException('Choose Income or Expense.');
                if ($used && $existing['type'] !== $type) throw new InvalidArgumentException('The type cannot change while this category is used by transactions.');
                if ($id) query('UPDATE Categories SET category_name=?, type=? WHERE category_id=? AND user_id=?', [$name, $type, $id, $uid]);
                else query('INSERT INTO Categories (category_name,type,user_id) VALUES (?,?,?)', [$name, $type, $uid]);
            } else {
                if ($id) query('UPDATE Payment_Methods SET method_name=? WHERE payment_method_id=? AND user_id=?', [$name, $id, $uid]);
                else query('INSERT INTO Payment_Methods (method_name,user_id) VALUES (?,?)', [$name, $uid]);
            }
            flash($id ? 'Item updated.' : 'Item added.');
        }
        db()->commit();
        go($page);
    }
    if ($action === 'save_account') {
        $name = requiredText('name', 100, 'Name');
        $email = strtolower(requiredText('email', 190, 'Email'));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Enter a valid email address.');
        if (!password_verify(input('current_password'), $user['password_hash'])) throw new InvalidArgumentException('Your current password is incorrect.');
        $hash = $user['password_hash'];
        if (input('new_password') !== '') { validPassword(input('new_password')); $hash = password_hash(input('new_password'), PASSWORD_DEFAULT); }
        query('UPDATE Users SET name=?, email=?, password_hash=? WHERE user_id=?', [$name, $email, $hash, $uid]);
        session_regenerate_id(true);
        flash('Account updated.');
        go('account');
    }
    if ($action === 'delete_account') {
        if (input('confirmation') !== 'DELETE' || !password_verify(input('current_password'), $user['password_hash'])) throw new InvalidArgumentException('Enter your current password and type DELETE to remove your account.');
        db()->beginTransaction();
        query('SELECT user_id FROM Users WHERE user_id=? FOR UPDATE', [$uid]);
        query('DELETE FROM Transactions WHERE user_id=?', [$uid]);
        query('DELETE FROM Categories WHERE user_id=?', [$uid]);
        query('DELETE FROM Payment_Methods WHERE user_id=?', [$uid]);
        query('DELETE FROM Users WHERE user_id=?', [$uid]);
        db()->commit();
        $_SESSION = [];
        session_regenerate_id(true);
        flash('Your account and its records have been deleted.');
        go('login');
    }
    throw new InvalidArgumentException('Unknown form action.');
}
