<?php
function icon(string $name): string {
    $paths = [
        'dashboard'=>'<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'transactions'=>'<path d="M4 7h16m-4-4 4 4-4 4M20 17H4m4-4-4 4 4 4"/>',
        'categories'=>'<path d="M3 4h8l10 10-7 7L3 10Z"/><circle cx="7.5" cy="8" r="1"/>',
        'methods'=>'<rect x="2" y="5" width="20" height="14" rx="3"/><path d="M2 10h20M6 15h4"/>',
        'reports'=>'<path d="M4 3v18h18M9 16v-5m5 5V7m5 9V4"/>',
        'project'=>'<path d="M4 4h6a3 3 0 0 1 3 3v14a4 4 0 0 0-4-2H4Zm18 0h-6a3 3 0 0 0-3 3v14a4 4 0 0 1 4-2h5Z"/>',
        'account'=>'<circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>',
    ];
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($paths[$name] ?? $paths['methods']).'</svg>';
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?> · Pocket Ledger</title><link rel="stylesheet" href="assets/vendor/bootstrap.min.css"><link rel="stylesheet" href="assets/app.css?v=20261212"><?php if ($page === 'transactions'): ?><link rel="stylesheet" href="assets/transactions.css?v=20261213"><?php endif; ?><script src="assets/app.js?v=20261212" defer></script></head>
<body class="<?= $user ? 'app-body' : 'auth-body' ?>"><a class="skip-link" href="#main">Skip to content</a>
<?php if ($user): ?>
<aside class="sidebar no-print"><a class="brand" href="<?= e(url('dashboard')) ?>"><span class="brand-mark">p.</span><span>Pocket Ledger<small>PERSONAL EXPENSE TRACKER</small></span></a>
<div class="nav-caption">YOUR WORKSPACE</div><nav aria-label="Main navigation">
<?php foreach (['dashboard'=>'Overview','transactions'=>'Transactions','categories'=>'Categories','methods'=>'Payment methods','reports'=>'Reports'] as $key=>$label): ?>
<a class="nav-link <?= $page===$key || ($key==='transactions' && $page==='transaction') ? 'active' : '' ?>" href="<?= e(url($key)) ?>"><?= icon($key) ?><span><?= e($label) ?></span></a>
<?php endforeach; ?><div class="nav-caption mt-4">CSC362 PROJECT</div>
<a class="nav-link <?= $page==='project'?'active':'' ?>" href="<?= e(url('project')) ?>"><?= icon('project') ?><span>Project guide</span></a></nav>
<div class="sidebar-bottom"><div class="local-badge"><span></span> Personal ledger · THB</div><a class="profile" href="<?= e(url('account')) ?>"><span class="avatar"><?= e(strtoupper(substr($user['name'],0,1))) ?></span><span><?= e($user['name']) ?><small>Manage account</small></span></a><form method="post" action="<?= e(url('dashboard')) ?>"><?= csrf() ?><input type="hidden" name="action" value="logout"><button class="logout">Sign out ↗</button></form></div></aside>
<div class="workspace"><header class="topbar no-print"><span>Personal finance <span class="muted">/</span> <strong><?= e($title) ?></strong></span><span class="course-badge">CSC362 <span>DBMS PROJECT</span></span></header>
<?php else: ?><div class="auth-wrap"><a class="brand" href="index.php"><span class="brand-mark">p.</span><span>Pocket Ledger<small>PERSONAL EXPENSE TRACKER</small></span></a><?php endif; ?>
<main id="main" class="<?= $user?'main-content':'auth-main' ?>">
<?php if (!empty($_SESSION['flash'])): ?><div class="alert alert-success" role="status"><?= e($_SESSION['flash']) ?></div><?php unset($_SESSION['flash']); endif; ?>
<?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
