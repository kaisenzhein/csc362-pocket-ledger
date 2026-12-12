-- Run in phpMyAdmin / MySQL Workbench after selecting the project database.
-- Use your own user ID if you are not demonstrating student@example.com.
SET @uid = (SELECT user_id FROM Users WHERE email='student@example.com');
SET @start_date = DATE_FORMAT(CURRENT_DATE, '%Y-%m-01');
SET @end_date = LAST_DAY(@start_date);

-- READ: readable history using JOIN (and explicit account ownership).
SELECT t.transaction_id, t.transaction_date, c.category_name, c.type,
       p.method_name, t.amount, t.description
FROM Transactions t
JOIN Categories c ON c.category_id=t.category_id AND c.user_id=t.user_id
JOIN Payment_Methods p ON p.payment_method_id=t.payment_method_id AND p.user_id=t.user_id
WHERE t.user_id=@uid
ORDER BY t.transaction_date DESC, t.transaction_id DESC;

-- REPORT: category totals for the selected month.
SELECT c.category_name, COUNT(*) AS transaction_count, SUM(t.amount) AS total_expense
FROM Transactions t
JOIN Categories c ON c.category_id=t.category_id AND c.user_id=t.user_id
WHERE t.user_id=@uid AND c.type='Expense'
  AND t.transaction_date BETWEEN @start_date AND @end_date
GROUP BY c.category_id, c.category_name
ORDER BY total_expense DESC;

-- REPORT: income, expenses, and monthly net balance.
SELECT
  COALESCE(SUM(CASE WHEN c.type='Income' THEN t.amount ELSE 0 END),0) AS total_income,
  COALESCE(SUM(CASE WHEN c.type='Expense' THEN t.amount ELSE 0 END),0) AS total_expenses,
  COALESCE(SUM(CASE WHEN c.type='Income' THEN t.amount ELSE -t.amount END),0) AS monthly_balance
FROM Transactions t
JOIN Categories c ON c.category_id=t.category_id AND c.user_id=t.user_id
WHERE t.user_id=@uid AND t.transaction_date BETWEEN @start_date AND @end_date;

-- CRUD demonstration. ROLLBACK at the end leaves stored records unchanged.
-- Run this entire block in one database connection.
START TRANSACTION;
SET @category = (SELECT category_id FROM Categories WHERE user_id=@uid AND category_name='Food' AND type='Expense');
SET @payment = (SELECT payment_method_id FROM Payment_Methods WHERE user_id=@uid AND method_name='Cash');
INSERT INTO Transactions (user_id,category_id,payment_method_id,amount,transaction_date,description)
VALUES (@uid,@category,@payment,100.00,CURRENT_DATE,'Class demonstration');
SET @new_id = LAST_INSERT_ID();
SELECT * FROM Transactions WHERE transaction_id=@new_id AND user_id=@uid;
UPDATE Transactions SET amount=120.00 WHERE transaction_id=@new_id AND user_id=@uid;
DELETE FROM Transactions WHERE transaction_id=@new_id AND user_id=@uid;
ROLLBACK;
