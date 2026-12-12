<?php
declare(strict_types=1);

function setting(string $name, string $default = ''): string
{
    $value = getenv($name);
    return $value === false ? $default : $value;
}

function onlineMode(): bool
{
    return setting('APP_ENV') === 'production' || setting('VERCEL') === '1';
}

function connectionHost(string $host): string
{
    if (!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9.-]*$/D', $host)) {
        throw new RuntimeException('Use a database hostname without a URL scheme or port.');
    }
    return $host;
}

function connectionPort(string $port): int
{
    if (!ctype_digit($port) || (int)$port < 1 || (int)$port > 65535) {
        throw new RuntimeException('The connection port must be between 1 and 65535.');
    }
    return (int)$port;
}

function databaseConfiguration(): array
{
    if (getenv('DB_HOST') !== false) {
        foreach (['DB_NAME', 'DB_USER', 'DB_PASSWORD'] as $name) {
            if (getenv($name) === false) throw new RuntimeException("Missing database setting: $name.");
        }
        $c = [
            'host' => setting('DB_HOST'), 'port' => setting('DB_PORT', '3306'),
            'database' => setting('DB_NAME'), 'username' => setting('DB_USER'),
            'password' => setting('DB_PASSWORD'),
            'ssl_ca' => setting('DB_SSL_CA'),
            'ssl_ca_base64' => setting('DB_SSL_CA_BASE64'),
            'ssl_required' => onlineMode() || setting('DB_SSL_REQUIRED') === '1',
        ];
    } else {
        if (onlineMode()) throw new RuntimeException('Configure the DB_HOST, DB_NAME, DB_USER and DB_PASSWORD environment variables.');
        $path = dirname(__DIR__).'/config/database.php';
        if (!is_file($path)) throw new RuntimeException('Database configuration is missing. See README.md.');
        $c = require $path;
        $c += ['ssl_required' => false, 'ssl_ca' => '', 'ssl_ca_base64' => ''];
    }
    $c['host'] = connectionHost((string)$c['host']);
    $c['port'] = connectionPort((string)$c['port']);
    if (!preg_match('/^[a-zA-Z0-9_]+$/D', $c['database'])) throw new RuntimeException('Invalid database name.');
    if ($c['username'] === '') throw new RuntimeException('Database username is missing.');
    return $c;
}

function redisSessionPath(): string
{
    $host = connectionHost(setting('SESSION_REDIS_HOST'));
    $port = connectionPort(setting('SESSION_REDIS_PORT', '6379'));
    $tls = onlineMode() || setting('SESSION_REDIS_TLS', '1') === '1';
    $password = setting('SESSION_REDIS_PASSWORD');
    if (onlineMode() && $password === '') throw new RuntimeException('A Redis password is required online.');
    $params = ['timeout' => 3, 'read_timeout' => 3, 'prefix' => setting('SESSION_PREFIX', 'pocket_ledger:')];
    if ($tls) $params['stream'] = ['verify_peer' => true, 'verify_peer_name' => true];
    if ($password !== '') {
        $username = setting('SESSION_REDIS_USER');
        $params['auth'] = $username === '' ? $password : [$username, $password];
    }
    return ($tls ? 'tls' : 'tcp').'://'.$host.':'.$port.'?'.http_build_query($params, '', '&', PHP_QUERY_RFC3986);
}

function startLedgerSession(): void
{
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', '3600');
    if (setting('SESSION_REDIS_HOST') !== '') {
        if (!extension_loaded('redis')) throw new RuntimeException('The PHP Redis extension is required.');
        ini_set('session.save_handler', 'redis');
        ini_set('session.save_path', redisSessionPath());
        ini_set('redis.session.locking_enabled', '1');
        ini_set('redis.session.lock_expire', '60');
        ini_set('redis.session.lock_retries', '100');
        ini_set('redis.session.lock_wait_time', '20000');
    } elseif (onlineMode()) {
        throw new RuntimeException('Configure shared Redis session storage before publishing.');
    }
    session_name('expense_tracker');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => onlineMode() || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'samesite' => 'Lax', 'path' => '/',
    ]);
    // Session errors can contain the Redis connection path. Log only a generic
    // message here; do not expose connection secrets to a response or log.
    set_error_handler(static function (): never { throw new RuntimeException('Shared session storage is unavailable.'); });
    try {
        if (!session_start()) throw new RuntimeException('Shared session storage is unavailable.');
    } finally {
        restore_error_handler();
    }
}
