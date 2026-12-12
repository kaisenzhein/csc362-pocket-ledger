# CSC362 presentation support

**Personal Expense Tracker Management System** · Suggested length: 5–7 minutes. This is a speaking outline, not a PowerPoint file.

## 1. Introduction — 40 seconds

Good morning, teacher and everyone. Today I will present my project, the Personal Expense Tracker Management System. It helps users record daily income and expenses, organize their transactions, and view monthly reports. Instead of keeping separate notes, users can save and find their records in one database.

## 2. Objectives — 30 seconds

Our objectives are to record income and expenses, group transactions by category and payment method, calculate monthly totals, and demonstrate how a relational database supports a working application.

## 3. Technology — 40 seconds

The interface uses HTML, CSS, and Bootstrap. PHP receives the forms, validates the data, and sends prepared SQL queries to the database. In this local setup, Apache and MariaDB run through XAMPP. MariaDB is MySQL-compatible; it is not Oracle MySQL Server. If the course requires Oracle MySQL, the application can be configured to use it.

The flow is: browser → PHP → database → PHP → browser. The user does not need to write SQL to add an expense.

## 4. Database and ERD — 90 seconds

Show the printed ERD from `public/assets/erd.svg`.

There are exactly four tables. Users stores account details and password hashes. Categories stores names and whether a category is Income or Expense. Payment_Methods stores methods such as Cash and Bank transfer. Transactions stores the amount, date, description, and links to the other tables.

A primary key uniquely identifies each record. A foreign key connects a record to a row in another table. One user can have many transactions, but each transaction belongs to one user. One category or payment method can also be used by many transactions.

We added user ownership to categories and payment methods so each account can manage its own lists. Composite foreign keys check that these records belong to the same user as the transaction.

## 5. Demonstration — 2 minutes

1. Sign in to the demo account and select the month when it was created.
2. Show income **฿5,000**, expenses **฿1,500**, and monthly net balance **฿3,500**.
3. Add a Food expense of **฿100**, paid by Cash, dated within that selected month. Expenses become **฿1,600** and balance **฿3,400**.
4. Edit the expense to **฿120**. Expenses become **฿1,620** and balance **฿3,380**.
5. Open Reports and show Food’s changed share. Explain that GROUP BY and SUM calculate totals.
   Show the payment-method table: Money in is income, Money out is expenses, and Net amount is their difference. Choose Cash and click Apply filters to show only cash totals, charts, and exports; select All payment methods to compare methods again.
6. Try deleting the Food category. The app refuses because transactions still refer to it. Explain referential integrity.
7. Delete only the test expense. Expenses return to **฿1,500** and balance to **฿3,500**.

## 6. SQL and data integrity — 60 seconds

INSERT adds records. SELECT reads them. UPDATE edits them. DELETE removes them. JOIN connects transactions to readable category and payment names. GROUP BY and SUM create report totals.

We use DECIMAL for money, rather than storing approximate floating-point amounts. Amounts must be positive, and the category determines whether they are income or expense. Passwords are hashed. Prepared statements separate SQL instructions from form values. Important changes involving several rows are wrapped in a database transaction so they succeed or fail together.

## 7. Conclusion — 20 seconds

This project shows how database design and a simple web interface work together. It demonstrates related tables, data validation, CRUD operations, and aggregate reports. Future improvements could include budgets, recurring transactions, and multiple currencies. Thank you for listening.

## Likely teacher questions

| Question | Short answer |
|---|---|
| Why four tables? | Each table represents one entity: user, category, payment method, or transaction. |
| Why use foreign keys? | They prevent references to missing or unrelated records. |
| Why not store category names in Transactions? | A separate table avoids repeated names and update inconsistencies. |
| Why is type only in Categories? | All transactions in that category share its Income/Expense classification; duplicating it could create contradictions. |
| What happens if a used category is deleted? | The app and database reject it. Transactions must first be reassigned or deleted. |
| Is balance stored? | No. It is calculated for the chosen month as total income minus total expenses. |
| Can one user see another user’s transactions? | Application queries filter by signed-in user, and ownership foreign keys reject cross-account references. |
| What is a database transaction? | A group of SQL statements committed together or rolled back together. This is different from a financial record in our Transactions table. |
| Why DECIMAL? | It stores fixed decimal money amounts; PHP uses integer cents for arithmetic and formatting. |
| Is this MySQL or MariaDB? | This XAMPP setup uses MariaDB. The schema also targets supported MySQL versions, but separate testing is needed to claim verification on both. |

## Before presenting

Start Apache and MySQL, sign in, choose the correct month, and check the original four demo records. Use the demo account for practice. Keep your name, student ID, teacher’s exact requirements, and group members ready for your title slide. Do not present this project as a bank-connected financial product; its data is manually entered.
