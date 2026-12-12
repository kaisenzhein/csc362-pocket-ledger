<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/app/bootstrap.php';
require_once __DIR__ . '/demo.php';
try {
    importSchema(db(), dirname(__DIR__).'/database/schema.sql');
    echo "Four database tables are ready.\n";
    if (in_array('--demo', $argv, true)) {
        echo seedDemo() ? "Demo records added for " . date('F Y') . ".\n" : "Demo account already exists; its records were left unchanged.\n";
        echo "Demo login: student@example.com / Student@362\n";
    }
    echo "Setup complete.\n";
} catch (Throwable $ex) { fwrite(STDERR, "Setup failed: " . $ex->getMessage() . "\n"); exit(1); }
