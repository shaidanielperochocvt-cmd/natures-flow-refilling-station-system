<?php
$pdo = db();
$productsCount = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE status='Active'")->fetchColumn();
$pendingOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status='Pending'")->fetchColumn();
$activeDeliveries = (int)$pdo->query("SELECT COUNT(*) FROM deliveries WHERE status IN ('Assigned','Out for Delivery')")->fetchColumn();
$todaySales = (float)$pdo->query("SELECT COALESCE(SUM(p.amount),0) FROM payments p WHERE p.status='Verified' AND DATE(p.paid_at)=CURDATE()")->fetchColumn();
$lowStock = $pdo->query("SELECT product_name,stock_qty,reorder_level FROM products WHERE tracks_stock=1 AND status='Active' AND stock_qty <= reorder_level ORDER BY stock_qty")->fetchAll();
$latestOrders = $pdo->query("SELECT o.order_id,o.order_type,o.status,o.total_amount,o.created_at,u.full_name FROM orders o LEFT JOIN users u ON u.user_id=o.customer_id ORDER BY o.created_at DESC LIMIT 6")->fetchAll();
$unverified = (int)$pdo->query("SELECT COUNT(*) FROM payments WHERE status='For Verification'")->fetchColumn();
?>
<div class="welcome-row"><div><p class="eyebrow">ADMINISTRATOR WORKSPACE</p><h2>Station overview</h2><p class="muted">Manage orders, deliveries, payments, stock, and customer containers.</p></div><a class="btn primary" href="<?= e(url('reports')) ?>">View reports ↗</a></div>
<div class="stats-grid four">
 <div class="stat-card"><div class="stat-icon blue">☷</div><div><span>Pending orders</span><strong><?= $pendingOrders ?></strong><small>Need your decision</small></div></div>
 <div class="stat-card"><div class="stat-icon green">₱</div><div><span>Verified payments today</span><strong><?= money($todaySales) ?></strong><small>Cash and GCash</small></div></div>
 <div class="stat-card"><div class="stat-icon amber">➜</div><div><span>Active deliveries</span><strong><?= $activeDeliveries ?></strong><small>Assigned or on the way</small></div></div>
 <div class="stat-card"><div class="stat-icon violet">▦</div><div><span>Active products</span><strong><?= $productsCount ?></strong><small><?= $unverified ?> GCash for verification</small></div></div>
</div>
<div class="content-grid two-col">
 <section class="panel"><div class="panel-heading"><div><h3>Latest orders</h3><p>Newest orders recorded in the system</p></div><a class="text-link" href="<?= e(url('orders')) ?>">Manage orders →</a></div>
 <?php if (!$latestOrders): ?><div class="empty-state"><span>☷</span><strong>No orders have been recorded.</strong></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Order</th><th>Customer</th><th>Type</th><th>Status</th><th>Total</th></tr></thead><tbody><?php foreach ($latestOrders as $o): ?><tr><td>#<?= (int)$o['order_id'] ?></td><td><?= e($o['full_name'] ?? 'Walk-in customer') ?></td><td><?= e($o['order_type']) ?></td><td><span class="badge <?= e(badge_class($o['status'])) ?>"><?= e($o['status']) ?></span></td><td><?= money($o['total_amount']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
 </section>
 <section class="panel"><div class="panel-heading"><div><h3>Stock alerts</h3><p>Products at or below reorder level</p></div><a class="text-link" href="<?= e(url('products')) ?>">Manage stock →</a></div>
 <?php if (!$lowStock): ?><div class="empty-state"><span>✓</span><strong>Stock levels look good</strong><p>No products currently need reordering.</p></div><?php else: ?><div class="alert-list"><?php foreach ($lowStock as $item): ?><div class="alert-row"><span class="alert-dot"></span><div><strong><?= e($item['product_name']) ?></strong><small><?= (int)$item['stock_qty'] ?> in stock · reorder at <?= (int)$item['reorder_level'] ?></small></div><span class="badge danger">Low stock</span></div><?php endforeach; ?></div><?php endif; ?>
 </section>
</div>
