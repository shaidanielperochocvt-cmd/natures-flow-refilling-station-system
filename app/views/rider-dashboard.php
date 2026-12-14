<?php
$pdo = db();
$stmt = $pdo->prepare("SELECT COUNT(*) FROM deliveries WHERE rider_id=? AND status IN ('Assigned','Out for Delivery')");
$stmt->execute([$user['user_id']]);
$activeCount = (int)$stmt->fetchColumn();
$stmt = $pdo->prepare("SELECT COUNT(*) FROM deliveries WHERE rider_id=? AND status='Delivered' AND DATE(delivered_at)=CURDATE()");
$stmt->execute([$user['user_id']]);
$deliveredToday = (int)$stmt->fetchColumn();
$stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM payments WHERE recorded_by=? AND method='Cash' AND DATE(paid_at)=CURDATE() AND status='Verified'");
$stmt->execute([$user['user_id']]);
$cashToday = (float)$stmt->fetchColumn();
$stmt = $pdo->prepare("SELECT d.delivery_id,d.status,o.order_id,o.delivery_address,o.total_amount,u.full_name AS customer_name,u.mobile_number FROM deliveries d JOIN orders o ON o.order_id=d.order_id LEFT JOIN users u ON u.user_id=o.customer_id WHERE d.rider_id=? AND d.status IN ('Assigned','Out for Delivery') ORDER BY d.assigned_at");
$stmt->execute([$user['user_id']]);
$activeDeliveries = $stmt->fetchAll();
?>
<div class="welcome-row"><div><p class="eyebrow">RIDER WORKSPACE</p><h2>Good day, <?= e(explode(' ', $user['full_name'])[0]) ?>.</h2><p class="muted">Here are the deliveries assigned to you.</p></div><a class="btn primary" href="<?= e(url('deliveries')) ?>">Open delivery list →</a></div>
<div class="stats-grid three">
  <div class="stat-card"><div class="stat-icon blue">➜</div><div><span>Active deliveries</span><strong><?= $activeCount ?></strong><small>Assigned or on the way</small></div></div>
  <div class="stat-card"><div class="stat-icon green">✓</div><div><span>Delivered today</span><strong><?= $deliveredToday ?></strong><small>Completed deliveries</small></div></div>
  <div class="stat-card"><div class="stat-icon amber">₱</div><div><span>Cash collected today</span><strong><?= money($cashToday) ?></strong><small>Verified cash records</small></div></div>
</div>
<section class="panel"><div class="panel-heading"><div><h3>My active deliveries</h3><p>Customer details and order amount</p></div><a class="text-link" href="<?= e(url('deliveries')) ?>">View all →</a></div>
<?php if (!$activeDeliveries): ?><div class="empty-state"><span>✓</span><strong>All caught up</strong><p>You do not have active deliveries right now.</p></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Order</th><th>Customer</th><th>Delivery address</th><th>Amount</th><th>Status</th></tr></thead><tbody>
<?php foreach ($activeDeliveries as $d): ?><tr><td>#<?= (int)$d['order_id'] ?></td><td><?= e($d['customer_name'] ?? 'Walk-in') ?><small class="table-sub"><?= e($d['mobile_number'] ?? '') ?></small></td><td><?= e($d['delivery_address']) ?></td><td><?= money($d['total_amount']) ?></td><td><span class="badge <?= e(badge_class($d['status'])) ?>"><?= e($d['status']) ?></span></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></section>
