# Pocket Ledger — CSC362

Personal Expense Tracker Management System built with **PHP, HTML, CSS, Bootstrap and MySQL/MariaDB**. This is the CSC362 PHP project, separate from the CSC350 Next.js expense tracker.

## Features

- Account registration, sign-in, profile management and account deletion.
- CRUD for transactions, categories and payment methods.
- Monthly income, expenses and net balance in Thai baht.
- Monthly reports filtered by payment method, with money in, money out and net totals.
- Category breakdown, six-month trend, CSV export and printing.
- Optional 240 synthetic transactions across April–November 2026.

The database has exactly four tables: **Users, Categories, Payment_Methods, Transactions**. Each user owns their records. Prepared statements, foreign keys, CSRF protection and password hashing protect the application. Redis holds temporary online login sessions; it does not add a fifth MySQL table. Reports calculate monthly income minus expenses, not a cumulative bank balance.

## Run locally

1. Start MySQL/MariaDB in XAMPP.
2. Create an empty database and import `database/schema.sql`.
3. Copy `config/database.example.php` to `config/database.php` and enter your local database connection settings.
4. From this folder, run:

```powershell
C:\xampp\php\php.exe -S 127.0.0.1:8080 -t public
```

Open <http://127.0.0.1:8080> and register. Local development uses normal PHP file sessions. Keep the complete project folder together and serve **only `public/`**.

## Publish on Vercel

See [deployment instructions](docs/DEPLOYMENT.md). `Dockerfile.vercel` packages PHP and the required MySQL/Redis extensions. `Caddyfile` serves only the public directory. All database passwords belong in private hosting environment variables.

## Database and presentation

- [SQL schema](database/schema.sql)
- [SQL examples](database/examples.sql)
- [ERD for printing](docs/erd.svg)
- [Database design](docs/DATABASE-DESIGN.md)
- [Presentation outline](docs/PRESENTATION.md)
- [Synthetic sample CSV](database/sample-eight-months.csv)

The ERD is kept with the documentation and is not displayed inside the website.

## Optional demonstration data

After importing the schema:

```powershell
C:\xampp\php\php.exe scripts\seed-demo.php
C:\xampp\php\php.exe scripts\seed-eight-months.php --apply
```

This creates the sample account `student@example.com` with password `Student@362`, four starter transactions in the current month, and 240 marked sample transactions dated April–November 2026. Repeating the sample import skips existing marked records. Existing transactions are preserved. To preview without touching the database, omit `--apply`.

This account is shared demonstration data. Use fictional records for a public classroom demo. A regular registered account starts empty.

## Checks

```powershell
C:\xampp\php\php.exe tests\validation.php
C:\xampp\php\php.exe tests\payment-filters.php
C:\xampp\php\php.exe tests\environment.php
```

After connecting to a test database with the schema, run `tests/database.php` and `tests/payment-reports.php`. They roll back their temporary database records. See [verification notes](docs/VERIFICATION.md) for what has actually been checked for this publishing copy.
