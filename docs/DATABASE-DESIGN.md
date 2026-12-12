# Database design

Open `public/assets/erd.svg` for the printable ERD. The diagram is kept separate from the website for the hard-copy presentation.

```mermaid
erDiagram
    Users ||--o{ Categories : owns
    Users ||--o{ Payment_Methods : owns
    Users ||--o{ Transactions : records
    Categories ||--o{ Transactions : classifies
    Payment_Methods ||--o{ Transactions : pays
    Users {
        INT user_id PK
        VARCHAR name
        VARCHAR email UK
        VARCHAR password_hash
        TIMESTAMP created_at
    }
    Categories {
        INT category_id PK
        INT user_id FK
        VARCHAR category_name
        ENUM type
    }
    Payment_Methods {
        INT payment_method_id PK
        INT user_id FK
        VARCHAR method_name
    }
    Transactions {
        INT transaction_id PK
        INT user_id FK
        INT category_id FK
        INT payment_method_id FK
        DECIMAL amount
        DATE transaction_date
        VARCHAR description
        TIMESTAMP created_at
    }
```

## Data dictionary

| Table | Field | Type | Rule |
|---|---|---|---|
| Users | user_id | INT UNSIGNED | Auto-increment primary key |
| Users | name | VARCHAR(100) | Required; app rejects blank values |
| Users | email | VARCHAR(190) | Required, unique; validated by PHP |
| Users | password_hash | VARCHAR(255) | PHP password_hash output; never a plain password |
| Users | created_at | TIMESTAMP | Automatically set |
| Categories | category_id | INT UNSIGNED | Auto-increment primary key |
| Categories | user_id | INT UNSIGNED | Owner; foreign key to Users |
| Categories | category_name | VARCHAR(80) | Required; unique with owner and type |
| Categories | type | ENUM | Income or Expense |
| Payment_Methods | payment_method_id | INT UNSIGNED | Auto-increment primary key |
| Payment_Methods | user_id | INT UNSIGNED | Owner; foreign key to Users |
| Payment_Methods | method_name | VARCHAR(80) | Required; unique per owner |
| Transactions | transaction_id | INT UNSIGNED | Auto-increment primary key |
| Transactions | user_id | INT UNSIGNED | Owner; foreign key to Users |
| Transactions | category_id | INT UNSIGNED | Composite foreign key with user_id to Categories |
| Transactions | payment_method_id | INT UNSIGNED | Composite foreign key with user_id to Payment_Methods |
| Transactions | amount | DECIMAL(12,2) | Positive; from 0.01 to 9,999,999,999.99 |
| Transactions | transaction_date | DATE | Required valid date, checked by PHP |
| Transactions | description | VARCHAR(255) | Optional; empty string by default |
| Transactions | created_at | TIMESTAMP | Automatically set |

All tables use InnoDB and utf8mb4. All foreign keys use RESTRICT on deletion. Unique `(category_id,user_id)` and `(payment_method_id,user_id)` keys support the composite ownership references.

## Normalization and design decisions

Each field holds one value, and each entity has a primary key. User, category, and payment names are stored in their own tables; transactions reference their IDs. Income/Expense type belongs to Categories and is not copied to every transaction. Monthly totals and balances are computed with aggregate queries, so no stored total can become stale after an edit.

The transaction owner is stored explicitly as a partition and access-control key, although it is also implied by its owned category/payment method. Composite foreign keys enforce consistency. This is a deliberate practical redundancy for ownership checks; avoid claiming every ownership dependency is strictly in third normal form. The core entities and descriptive attributes are separated to avoid repeated names and update anomalies.

Names can be renamed even when used; history then shows the updated label. A used category’s Income/Expense type cannot be changed through the app because that would reclassify historical transactions. That immutability rule is implemented in PHP using a transaction and row lock, not a database trigger. A database administrator can still change table data directly.

The `(user_id,transaction_date)` index supports a user’s date-range queries. Foreign key and unique indexes support relationship checks. Reports use JOIN, SUM, CASE, and GROUP BY. Six-month reports include explicit zero rows for inactive months.

## Integrity and access controls

- Prepared statements for user values; fixed, allowlisted table/column names.
- Server-side ownership checks on each write and user filtering on reads.
- Composite foreign keys reject cross-account category/payment references.
- CHECK enforces positive transaction amounts; PHP rejects excess decimal places.
- HTML escaping and CSRF tokens protect forms.
- Sessions use HttpOnly cookies, SameSite=Lax, and regenerated IDs after login.
- Passwords are hashed with PHP’s password functions.
- Account creation and deletion use database transactions. Account deletion removes children before the User row, then commits the group of changes.
- The automatic XAMPP installer creates a database account restricted to the project’s four-table data operations.

This is a local school demonstration. It does not include email verification, password recovery, production monitoring, or rate-limited sign-in.
