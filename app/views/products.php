<?php
$pdo = db();
$products = $pdo->query('SELECT * FROM products ORDER BY status DESC, product_name')->fetchAll();
if ($user['role'] === 'Customer') {
    $products = array_values(array_filter($products, fn($p) => $p['status'] === 'Active'));
}
?>
<?php if ($user['role'] === 'Customer'): ?>
<div class="welcome-row"><div><p class="eyebrow">PRODUCT CATALOG</p><h2>Choose your water products</h2><p class="muted">Select the items and quantities you would like delivered.</p></div><span class="soft-pill">1–50 pieces per product</span></div>
<form method="post" action="<?= e(url('products')) ?>" id="order-form" class="panel">
 <?= csrf_field() ?><input type="hidden" name="action" value="create_order">
 <div class="product-grid">
 <?php foreach ($products as $p): ?><article class="product-card"><div class="product-visual">💧</div><div class="product-card-body"><span class="eyebrow"><?= e($p['container_type']) ?></span><h3><?= e($p['product_name']) ?></h3><strong class="price"><?= money($p['price']) ?></strong><?php if ((int)$p['tracks_stock'] === 1): ?><small class="muted">Available stock: <?= (int)$p['stock_qty'] ?></small><?php else: ?><small class="muted">Refill service · no stock limit</small><?php endif; ?><label class="quantity-label">Quantity<input type="number" name="quantity[<?= (int)$p['product_id'] ?>]" min="0" max="50" value="0" data-price="<?= e($p['price']) ?>" data-item-name="<?= e($p['product_name']) ?>"></label></div></article><?php endforeach; ?>
 </div>
 <div class="order-checkout"><div><h3>Delivery details</h3><p class="muted">Your order will be submitted for administrator confirmation.</p></div><div class="checkout-fields"><label>Delivery address<input type="text" name="delivery_address" value="<?= e($user['address']) ?>" maxlength="255" required></label><label>Preferred delivery date<input type="date" name="preferred_date" min="<?= e(date('Y-m-d')) ?>" value="<?= e(date('Y-m-d', strtotime('+1 day'))) ?>" required></label><label class="full-span">Remarks (optional)<input type="text" name="remarks" maxlength="500" placeholder="Landmark or delivery instructions"></label></div><div class="checkout-total"><span>Estimated total</span><strong id="order-total">₱0.00</strong></div><button type="submit" class="btn primary">Submit order →</button></div>
</form>
<?php else: ?>
<div class="welcome-row"><div><p class="eyebrow">CATALOG MANAGEMENT</p><h2>Products & stock</h2><p class="muted">Add products, update prices, and check low-stock items.</p></div></div>
<div class="content-grid two-col align-start">
 <section class="panel"><div class="panel-heading"><div><h3><?= isset($_GET['edit']) ? 'Edit product' : 'Add a product' ?></h3><p>Product name, container type, pricing and stock settings</p></div></div>
 <?php $editProduct = null; if (isset($_GET['edit'])) { $q=$pdo->prepare('SELECT * FROM products WHERE product_id=?'); $q->execute([(int)$_GET['edit']]); $editProduct=$q->fetch(); } ?>
 <form method="post" class="form-grid" action="<?= e(url('products')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="save_product"><input type="hidden" name="product_id" value="<?= (int)($editProduct['product_id'] ?? 0) ?>">
 <label class="full-span">Product name<input name="product_name" value="<?= e($editProduct['product_name'] ?? '') ?>" maxlength="120" required></label>
 <label>Container type<input name="container_type" value="<?= e($editProduct['container_type'] ?? '') ?>" maxlength="80" placeholder="5 Gallon Container" required></label>
 <label>Price (₱)<input type="number" name="price" min="0.01" step="0.01" value="<?= e($editProduct['price'] ?? '') ?>" required></label>
 <label>Stock quantity<input type="number" name="stock_qty" min="0" value="<?= e($editProduct['stock_qty'] ?? 0) ?>" required></label>
 <label>Reorder level<input type="number" name="reorder_level" min="0" value="<?= e($editProduct['reorder_level'] ?? 0) ?>" required></label>
 <label class="check-label"><input type="checkbox" name="tracks_stock" value="1" <?= !empty($editProduct['tracks_stock']) ? 'checked' : '' ?>> Tracks stock</label>
 <label class="check-label"><input type="checkbox" name="is_returnable" value="1" <?= !empty($editProduct['is_returnable']) ? 'checked' : '' ?>> Returnable container</label>
 <div class="full-span form-actions"><button class="btn primary" type="submit"><?= $editProduct ? 'Save changes' : 'Add product' ?></button><?php if ($editProduct): ?><a class="btn outline" href="<?= e(url('products')) ?>">Cancel</a><?php endif; ?></div></form>
 </section>
 <section class="panel"><div class="panel-heading"><div><h3>Stock reminders</h3><p>Items that reached their reorder level</p></div></div><?php $low=array_filter($products,fn($p)=>(int)$p['tracks_stock']===1 && $p['status']==='Active' && (int)$p['stock_qty'] <= (int)$p['reorder_level']); ?><?php if (!$low): ?><div class="empty-state"><span>✓</span><strong>No stock alerts</strong><p>There are no products below their reorder level.</p></div><?php else: ?><div class="alert-list"><?php foreach ($low as $p): ?><div class="alert-row"><span class="alert-dot"></span><div><strong><?= e($p['product_name']) ?></strong><small><?= (int)$p['stock_qty'] ?> remaining / reorder at <?= (int)$p['reorder_level'] ?></small></div></div><?php endforeach; ?></div><?php endif; ?></section>
</div>
<section class="panel"><div class="panel-heading"><div><h3>Product list</h3><p><?= count($products) ?> product records</p></div></div><div class="table-wrap"><table><thead><tr><th>Product</th><th>Container</th><th>Price</th><th>Stock tracking</th><th>Stock</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php foreach ($products as $p): ?><tr><td><strong><?= e($p['product_name']) ?></strong></td><td><?= e($p['container_type']) ?></td><td><?= money($p['price']) ?></td><td><?= (int)$p['tracks_stock'] ? 'Yes' : 'No' ?></td><td><?= (int)$p['tracks_stock'] ? (int)$p['stock_qty'] : '—' ?></td><td><span class="badge <?= e(badge_class($p['status'])) ?>"><?= e($p['status']) ?></span></td><td><div class="inline-actions"><a class="text-link" href="<?= e(url('products',['edit'=>$p['product_id']])) ?>">Edit</a><form method="post" action="<?= e(url('products')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_product"><input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>"><button class="link-button" type="submit"><?= $p['status']==='Active'?'Turn off':'Activate' ?></button></form></div></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php endif; ?>
