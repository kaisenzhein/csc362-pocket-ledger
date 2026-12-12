-- CSC362 Personal Expense Tracker. MySQL 8.0.16+ / MariaDB 10.4+.
-- Create/select an empty expense_tracker database before importing this file.
CREATE TABLE IF NOT EXISTS Users (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS Categories (
    category_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    category_name VARCHAR(80) NOT NULL,
    type ENUM('Income', 'Expense') NOT NULL,
    UNIQUE KEY category_owner (category_id, user_id),
    UNIQUE KEY category_name_per_user (user_id, category_name, type),
    CONSTRAINT category_user_fk FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS Payment_Methods (
    payment_method_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    method_name VARCHAR(80) NOT NULL,
    UNIQUE KEY payment_owner (payment_method_id, user_id),
    UNIQUE KEY payment_name_per_user (user_id, method_name),
    CONSTRAINT payment_user_fk FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS Transactions (
    transaction_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    payment_method_id INT UNSIGNED NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    transaction_date DATE NOT NULL,
    description VARCHAR(255) NOT NULL DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY user_date (user_id, transaction_date),
    CONSTRAINT positive_amount CHECK (amount > 0),
    CONSTRAINT transaction_user_fk FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE RESTRICT,
    -- The composite keys also enforce that the linked records belong to this user.
    CONSTRAINT transaction_category_fk FOREIGN KEY (category_id, user_id)
        REFERENCES Categories(category_id, user_id) ON DELETE RESTRICT,
    CONSTRAINT transaction_payment_fk FOREIGN KEY (payment_method_id, user_id)
        REFERENCES Payment_Methods(payment_method_id, user_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
