<?php
$pdo = db();
$orders = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE customer_id=?');
$orders->execute([$user['user_id']]);
$orderCount = (int)$orders->fetchColumn();
$pending = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE customer_id=? AND status IN ('Pending','Confirmed','Out for Delivery')");
$pending->execute([$user['user_id']]);
$pendingCount = (int)$pending->fetchColumn();
$balanceStmt = $pdo->prepare("SELECT COALESCE(SUM(o.total_amount - COALESCE(p.paid,0)),0) FROM orders o LEFT JOIN (SELECT order_id,SUM(amount) paid FROM payments WHERE status='Verified' GROUP BY order_id) p ON p.order_id=o.order_id WHERE o.customer_id=?");
$balanceStmt->execute([$user['user_id']]);
$balance = (float)$balanceStmt->fetchColumn();
$recent = $pdo->prepare('SELECT order_id,order_type,status,total_amount,created_at FROM orders WHERE customer_id=? ORDER BY created_at DESC LIMIT 5');
$recent->execute([$user['user_id']]);
?>
<div class="welcome-row"><div><p class="eyebrow">CUSTOMER PORTAL</p><h2>Hello, <?= e(explode(' ', $user['full_name'])[0]) ?>!</h2><p class="muted">Here is a quick look at your water orders and account.</p></div><a class="btn primary" href="<?= e(url('products')) ?>">＋ Place an order</a></div>
<div class="stats-grid three">
  <div class="stat-card"><div class="stat-icon blue">☷</div><div><span>Total orders</span><strong><?= $orderCount ?></strong><small>All time</small></div></div>
  <div class="stat-card"><div class="stat-icon amber">◷</div><div><span>Active orders</span><strong><?= $pendingCount ?></strong><small>Waiting or on the way</small></div></div>
  <div class="stat-card"><div class="stat-icon green">₱</div><div><span>Unpaid balance</span><strong><?= money($balance) ?></strong><small>Based on verified payments</small></div></div>
</div>
<div class="content-grid two-col">
  <section class="panel"><div class="panel-heading"><div><h3>Recent orders</h3><p>Your latest order activity</p></div><a class="text-link" href="<?= e(url('orders')) ?>">View all →</a></div>
    <?php if (!$recent->rowCount()): ?><div class="empty-state"><span>☷</span><strong>No orders yet</strong><p>Your orders will appear here after you place one.</p></div><?php else: ?>
    <div class="table-wrap"><table><thead><tr><th>Order</th><th>Date</th><th>Status</th><th>Total</th></tr></thead><tbody>
    <?php foreach ($recent as $row): ?><tr><td>#<?= (int)$row['order_id'] ?></td><td><?= e(date('M d, Y', strtotime($row['created_at']))) ?></td><td><span class="badge <?= e(badge_class($row['status'])) ?>"><?= e($row['status']) ?></span></td><td><?= money($row['total_amount']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
  </section>
  <section class="panel accent-panel"><p class="eyebrow">QUICK REMINDER</p><h3>Keep your containers on track.</h3><p>Check the containers you have borrowed and return them during your next delivery.</p><a class="btn outline" href="<?= e(url('containers')) ?>">View my containers →</a><div class="water-art">◌</div></section>
</div>
