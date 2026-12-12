<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__).'/app/bootstrap.php';
require_once __DIR__.'/demo.php';
try { echo seedDemo() ? "Demo account and four transactions added.\n" : "Demo account already exists and was left unchanged.\n"; }
catch (Throwable $ex) { fwrite(STDERR, $ex->getMessage()."\n"); exit(1); }
