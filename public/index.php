<?php
declare(strict_types=1);
ob_start();
require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/actions.php';
require dirname(__DIR__) . '/app/reports.php';
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; script-src 'self'; img-src 'self' data:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
header('Cache-Control: no-store');
$page = input('page', 'dashboard');
$allowed = ['login', 'register', 'dashboard', 'transactions', 'transaction', 'categories', 'methods', 'reports', 'account', 'project', 'export'];
if (!in_array($page, $allowed, true)) { http_response_code(404); $page = 'missing'; }
$error = null; $fatal = false; $user = null;
try {
    startLedgerSession();
    $user = currentUser();
    // Verify configuration before rendering the login screen.
    db();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') handleAction($user);
} catch (InvalidArgumentException $ex) {
    if (db()->inTransaction()) db()->rollBack();
    $error = $ex->getMessage(); http_response_code(422);
} catch (PDOException $ex) {
    try { if (db()->inTransaction()) db()->rollBack(); } catch (Throwable $ignored) {}
    error_log($ex->getMessage());
    if (($ex->errorInfo[1] ?? 0) === 1062) { $error = 'That email or item name already exists. Please choose another.'; http_response_code(422); }
    elseif (($ex->errorInfo[1] ?? 0) === 1451) { $error = 'This item is still used by another record.'; http_response_code(422); }
    else { $fatal = true; $error = 'The service is temporarily unavailable. Please try again shortly.'; http_response_code(503); }
} catch (Throwable $ex) {
    error_log($ex->getMessage()); $fatal = true;
    $error = 'The service is temporarily unavailable. Please try again shortly.'; http_response_code(503);
}
if (!$fatal && !$user && !in_array($page, ['login', 'register'], true)) go('login');
if (!$fatal && $user && in_array($page, ['login', 'register'], true)) go('dashboard');
try {
    $f = filters();
} catch (InvalidArgumentException $ex) {
    $error = $ex->getMessage(); http_response_code(422);
    [$start, $end] = monthRange(date('Y-m'));
    $f = ['month' => date('Y-m'), 'start' => $start, 'end' => $end, 'type' => '', 'search' => ''];
}
if ($page === 'export' && $user && !$fatal && !$error) exportCsv((int)$user['user_id'], $f);
$titles = ['dashboard'=>'Overview', 'transactions'=>'Transactions', 'transaction'=>'Transaction', 'categories'=>'Categories', 'methods'=>'Payment methods', 'reports'=>'Reports', 'account'=>'My account', 'project'=>'Project guide', 'login'=>'Welcome back', 'register'=>'Create your account'];
$title = $titles[$page] ?? 'Page not found';
require dirname(__DIR__) . '/app/views/header.php';
if (!$fatal) {
    try {
        $view = in_array($page, ['login','register'], true) ? 'auth' : (in_array($page, ['categories','methods'], true) ? 'catalog' : $page);
        if (in_array($view, ['auth','dashboard','transactions','transaction','catalog','reports','account','project'], true)) require dirname(__DIR__) . '/app/views/' . $view . '.php';
        else echo '<div class="panel">Page not found. <a href="index.php">Return to overview</a></div>';
    } catch (InvalidArgumentException $ex) { http_response_code(404); echo '<div class="alert alert-warning">' . e($ex->getMessage()) . '</div>'; }
    catch (Throwable $ex) { error_log($ex->getMessage()); http_response_code(500); echo '<div class="alert alert-danger">This page could not be loaded. Please check the database setup and try again.</div>'; }
}
require dirname(__DIR__) . '/app/views/footer.php';
