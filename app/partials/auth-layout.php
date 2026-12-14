<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($config['app_name']) ?></title>
  <link rel="stylesheet" href="assets/app.css">
</head>
<body class="auth-body">
  <main class="auth-shell">
    <section class="auth-brand">
      <div class="brand-mark">NF</div>
      <p class="eyebrow">NATURE'S FLOW</p>
      <h1>Fresh water.<br>Better service.</h1>
      <p class="muted-light">A simple online way to order water, follow deliveries, and keep track of containers and payments.</p>
      <div class="auth-decoration"><span></span><span></span><span></span></div>
    </section>
    <section class="auth-panel">
      <?php if ($error = flash('error')): ?><div class="alert danger"><?= e($error) ?></div><?php endif; ?>
      <?php if ($success = flash('success')): ?><div class="alert success"><?= e($success) ?></div><?php endif; ?>
      <?php require $view; ?>
      <p class="small muted auth-foot">Nature's Flow Water Refilling Station · Pasong Buaya, Imus City</p>
    </section>
  </main>
</body>
</html>
