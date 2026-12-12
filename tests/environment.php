<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/app/environment.php';
$checks = 0;
function checkEnvironment(bool $ok, string $label): void {
    global $checks;
    if (!$ok) throw new RuntimeException($label);
    $checks++;
}
function rejectsEnvironment(callable $fn): bool {
    try { $fn(); } catch (RuntimeException $e) { return true; }
    return false;
}
// This script runs in its own process. No network connections or database writes.
foreach (['APP_ENV','VERCEL','DB_HOST','DB_NAME','DB_USER','DB_PASSWORD','DB_PORT','DB_SSL_REQUIRED','DB_SSL_CA','DB_SSL_CA_BASE64','SESSION_REDIS_HOST','SESSION_REDIS_PORT','SESSION_REDIS_USER','SESSION_REDIS_PASSWORD','SESSION_REDIS_TLS','SESSION_PREFIX'] as $name) putenv($name);
putenv('APP_ENV=production');
checkEnvironment(rejectsEnvironment(fn() => databaseConfiguration()), 'Online mode must not fall back to local credentials');
putenv('DB_HOST=mysql.example.invalid');
checkEnvironment(rejectsEnvironment(fn() => databaseConfiguration()), 'Incomplete database settings rejected');
putenv('DB_NAME=expense_tracker'); putenv('DB_USER=test'); putenv('DB_PASSWORD=not-a-real-password');
checkEnvironment(databaseConfiguration()['ssl_required'] === true, 'Online database TLS enforced');
putenv('DB_SSL_REQUIRED=0');
checkEnvironment(databaseConfiguration()['ssl_required'] === true, 'Online database TLS cannot be disabled');
putenv('DB_HOST=localhost;dbname=other');
checkEnvironment(rejectsEnvironment(fn() => databaseConfiguration()), 'DSN injection rejected');
putenv('DB_HOST=mysql.example.invalid'); putenv('DB_PORT=65536');
checkEnvironment(rejectsEnvironment(fn() => databaseConfiguration()), 'Invalid port rejected');
putenv('DB_PORT=3306'); putenv('DB_NAME=wrong;name');
checkEnvironment(rejectsEnvironment(fn() => databaseConfiguration()), 'Invalid database name rejected');
putenv('DB_NAME=expense_tracker');
checkEnvironment(rejectsEnvironment(fn() => startLedgerSession()), 'Online sessions require shared storage');
putenv('SESSION_REDIS_HOST=redis.example.invalid');
checkEnvironment(rejectsEnvironment(fn() => redisSessionPath()), 'Online Redis needs authentication');
putenv('SESSION_REDIS_USER=default'); putenv('SESSION_REDIS_PASSWORD=a&b#c:d@e'); putenv('SESSION_REDIS_TLS=0');
$url = parse_url(redisSessionPath()); parse_str($url['query'], $params);
checkEnvironment($url['scheme'] === 'tls', 'Online Redis TLS cannot be disabled');
checkEnvironment($params['auth'] === ['default','a&b#c:d@e'], 'Special characters in credentials round-trip safely');
checkEnvironment($params['stream']['verify_peer'] === '1' && $params['stream']['verify_peer_name'] === '1', 'Redis server certificate verification enabled');
putenv('APP_ENV=local');
checkEnvironment(databaseConfiguration()['ssl_required'] === false, 'Local MySQL remains supported');
putenv('VERCEL=1');
checkEnvironment(onlineMode(), 'Vercel always uses online safeguards');
echo "$checks environment checks passed.\n";
