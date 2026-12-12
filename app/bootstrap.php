<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Bangkok');
require_once __DIR__.'/environment.php';

function db(bool $withDatabase = true): PDO
{
    static $connection;
    if ($withDatabase && $connection instanceof PDO) return $connection;
    $c = databaseConfiguration();
    $dsn = 'mysql:host=' . $c['host'] . ';port=' . (int)$c['port'] . ';charset=utf8mb4';
    if ($withDatabase) $dsn .= ';dbname=' . $c['database'];
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 10,
    ];
    $temporaryCa = null;
    try {
        if ($c['ssl_required'] || $c['ssl_ca'] !== '' || $c['ssl_ca_base64'] !== '') {
            $ca = $c['ssl_ca'];
            if ($c['ssl_ca_base64'] !== '') {
                $pem = base64_decode($c['ssl_ca_base64'], true);
                if ($pem === false || !openssl_x509_read($pem)) throw new RuntimeException('Invalid database CA certificate.');
                $temporaryCa = tempnam(sys_get_temp_dir(), 'ledger-ca-');
                if ($temporaryCa === false || file_put_contents($temporaryCa, $pem) === false) throw new RuntimeException('Could not load the database CA certificate.');
                chmod($temporaryCa, 0600);
                $ca = $temporaryCa;
            }
            if ($ca === '') $ca = '/etc/ssl/certs/ca-certificates.crt';
            if (!is_file($ca)) throw new RuntimeException('Set DB_SSL_CA or DB_SSL_CA_BASE64 to a trusted CA certificate.');
            $options[PDO::MYSQL_ATTR_SSL_CA] = $ca;
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
        }
        $pdo = new PDO($dsn, $c['username'], $c['password'], $options);
        if ($c['ssl_required']) {
            $cipher = $pdo->query("SHOW SESSION STATUS LIKE 'Ssl_cipher'")->fetch();
            if (empty($cipher['Value'])) throw new RuntimeException('An encrypted database connection is required online.');
        }
    } finally {
        if (is_string($temporaryCa) && is_file($temporaryCa)) unlink($temporaryCa);
    }
    $pdo->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
    if ($withDatabase) $connection = $pdo;
    return $pdo;
}

function query(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function e(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function input(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}
function url(string $page, array $params = []): string { return 'index.php?' . http_build_query(['page' => $page] + $params); }
function go(string $page, array $params = []): never { header('Location: ' . url($page, $params), true, 303); exit; }
function csrf(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}
function checkCsrf(): void
{
    if (!isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], input('csrf'))) {
        throw new InvalidArgumentException('Your form expired. Please reload the page and try again.');
    }
}
function currentUser(): ?array
{
    if (empty($_SESSION['user_id'])) return null;
    $user = query('SELECT user_id, name, email, password_hash FROM Users WHERE user_id = ?', [$_SESSION['user_id']])->fetch();
    return $user ?: null;
}
function flash(string $message): void { $_SESSION['flash'] = $message; }
function requiredText(string $key, int $max, string $label): string
{
    $value = input($key);
    if ($value === '' || preg_match_all('/./us', $value) > $max) throw new InvalidArgumentException("$label is required and must be at most $max characters.");
    return $value;
}
function validPassword(string $password): void
{
    if (strlen($password) < 8 || strlen($password) > 72) throw new InvalidArgumentException('Use a password between 8 and 72 bytes (ordinary English characters count as one byte).');
}
function validDate(string $date): bool
{
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    return $parsed && $parsed->format('Y-m-d') === $date && $date >= '1000-01-01' && $date <= '9999-12-31';
}
function monthRange(string $month): array
{
    if (!preg_match('/^[1-9][0-9]{3}-(0[1-9]|1[0-2])$/', $month)) throw new InvalidArgumentException('Choose a valid month.');
    $start = $month . '-01';
    return [$start, (new DateTimeImmutable($start))->format('Y-m-t')];
}
function cents(string|int $decimal): int
{
    $negative = str_starts_with((string)$decimal, '-');
    $parts = explode('.', ltrim((string)$decimal, '-'));
    return ((int)$parts[0] * 100 + (int)str_pad($parts[1] ?? '', 2, '0')) * ($negative ? -1 : 1);
}
function money(int $cents): string
{
    $prefix = $cents < 0 ? '-฿' : '฿';
    $value = abs($cents);
    return $prefix . number_format(intdiv($value, 100)) . '.' . str_pad((string)($value % 100), 2, '0', STR_PAD_LEFT);
}
function amountInput(string $value): string
{
    if (!preg_match('/^(0|[1-9][0-9]{0,9})(\.[0-9]{1,2})?$/', $value) || cents($value) <= 0) {
        throw new InvalidArgumentException('Amount must be between 0.01 and 9,999,999,999.99, with at most two decimal places.');
    }
    return $value;
}
function defaultsFor(int $userId): void
{
    foreach ([['Allowance', 'Income'], ['Salary', 'Income'], ['Food', 'Expense'], ['Transportation', 'Expense'], ['Shopping', 'Expense'], ['Other', 'Expense']] as $c) {
        query('INSERT INTO Categories (user_id, category_name, type) VALUES (?, ?, ?)', [$userId, ...$c]);
    }
    foreach (['Cash', 'Bank transfer', 'Debit card'] as $name) query('INSERT INTO Payment_Methods (user_id, method_name) VALUES (?, ?)', [$userId, $name]);
}
function categories(int $uid): array { return query('SELECT * FROM Categories WHERE user_id = ? ORDER BY type, category_name', [$uid])->fetchAll(); }
function methods(int $uid): array { return query('SELECT * FROM Payment_Methods WHERE user_id = ? ORDER BY method_name', [$uid])->fetchAll(); }
function owned(string $table, string $key, int $id, int $uid, bool $lock = false): array
{
    // Table/key names are fixed by the application, never supplied by a form.
    $record = query("SELECT * FROM $table WHERE $key = ? AND user_id = ?" . ($lock ? ' FOR UPDATE' : ''), [$id, $uid])->fetch();
    if (!$record) throw new InvalidArgumentException('That record was not found in your account.');
    return $record;
}
