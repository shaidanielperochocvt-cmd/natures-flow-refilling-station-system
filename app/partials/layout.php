<?php
$navItems = match (current_user()['role']) {
    'Administrator' => [
        ['admin-dashboard', 'Overview', '⌂'], ['users', 'User accounts', '♙'], ['products', 'Products & stock', '▦'],
        ['orders', 'Orders', '☷'], ['deliveries', 'Deliveries', '➜'], ['payments', 'Payments', '₱'],
        ['containers', 'Containers', '◉'], ['reports', 'Reports', '▤'],
    ],
    'Delivery Rider' => [
        ['rider-dashboard', 'Overview', '⌂'], ['deliveries', 'My deliveries', '➜'],
        ['containers', 'Container records', '◉'], ['payments', 'Cash payments', '₱'],
    ],
    default => [
        ['customer-dashboard', 'Overview', '⌂'], ['products', 'Order water', '▦'], ['orders', 'My orders', '☷'],
        ['payments', 'Payments & receipts', '₱'], ['containers', 'My containers', '◉'], ['profile', 'My profile', '♙'],
    ],
};
$user = current_user();
$pageTitles = [
  'admin-dashboard'=>'Overview','customer-dashboard'=>'Overview','rider-dashboard'=>'Overview',
  'users'=>'User accounts','products'=>'Products & stock','orders'=>'Orders','deliveries'=>'Deliveries',
  'payments'=>'Payments','receipt'=>'Payment receipt','containers'=>'Container records','reports'=>'Reports','profile'=>'My profile'
];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(($pageTitles[$page] ?? 'Dashboard') . ' | ' . $config['app_name']) ?></title>
  <link rel="stylesheet" href="assets/app.css">
</head>
<body>
<div class="app-shell">
  <aside class="sidebar" id="sidebar">
    <a class="brand" href="<?= e(url(dashboard_page())) ?>"><span class="brand-mark small-mark">NF</span><span><strong>Nature's Flow</strong><small>Water Refilling Station</small></span></a>
    <div class="sidebar-label">WORKSPACE</div>
    <nav class="side-nav">
      <?php foreach ($navItems as [$target, $label, $symbol]): ?>
        <a class="nav-link <?= $page === $target ? 'active' : '' ?>" href="<?= e(url($target)) ?>"><span class="nav-symbol"><?= e($symbol) ?></span><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-bottom">
      <div class="user-chip"><div class="avatar"><?= e(strtoupper(substr($user['full_name'], 0, 1))) ?></div><div><strong><?= e($user['full_name']) ?></strong><small><?= e($user['role']) ?></small></div></div>
      <form method="post" action="<?= e(url('dashboard')) ?>" class="logout-form"><?= csrf_field() ?><input type="hidden" name="action" value="logout"><button class="logout-button" type="submit">↪ Sign out</button></form>
    </div>
  </aside>
  <main class="main-area">
    <header class="topbar"><button class="mobile-menu" onclick="document.getElementById('sidebar').classList.toggle('open')" aria-label="Toggle menu">☰</button><div><p class="eyebrow">NATURE'S FLOW / <?= e(strtoupper($user['role'])) ?></p><h1><?= e($pageTitles[$page] ?? 'Dashboard') ?></h1></div><div class="topbar-user"><span class="online-dot"></span><?= e($user['full_name']) ?></div></header>
    <section class="page-content">
      <?php if ($error = flash('error')): ?><div class="alert danger"><?= e($error) ?></div><?php endif; ?>
      <?php if ($success = flash('success')): ?><div class="alert success"><?= e($success) ?></div><?php endif; ?>
      <?php require $view; ?>
    </section>
    <footer class="footer">© <?= date('Y') ?> Nature's Flow · Order and Delivery Management System</footer>
  </main>
</div>
<script src="assets/app.js"></script>
</body>
</html>
