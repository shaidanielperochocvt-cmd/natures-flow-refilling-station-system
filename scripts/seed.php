<?php
/** Run once from the project root using: php scripts/seed.php */
require_once __DIR__ . '/../app/bootstrap.php';
$pdo = db();

$accounts = [
    ['Nature Flow Admin', '09170000001', 'Admin@123', 'Administrator', 'Pasong Buaya, Imus City'],
    ['Sample Delivery Rider', '09170000002', 'Rider@123', 'Delivery Rider', 'Pasong Buaya, Imus City'],
    ['Sample Customer', '09170000003', 'Customer@123', 'Customer', 'Pasong Buaya, Imus City'],
];
$accountStmt = $pdo->prepare('INSERT IGNORE INTO users (full_name,mobile_number,password_hash,role,address,status) VALUES (?,?,?,?,?,\'Active\')');
foreach ($accounts as $account) {
    $accountStmt->execute([$account[0], $account[1], password_hash($account[2], PASSWORD_DEFAULT), $account[3], $account[4]]);
}

$products = [
    ['Purified Water Refill', '5 Gallon Container', 35.00, 0, 0, 0, 1],
    ['Mineral Water Refill', '5 Gallon Container', 45.00, 0, 0, 0, 1],
    ['Slim Container', '5 Gallon Container', 180.00, 1, 24, 5, 1],
    ['Round Container', '5 Gallon Container', 200.00, 1, 18, 5, 1],
    ['Faucet', 'Accessory', 55.00, 1, 30, 5, 0],
];
$productStmt = $pdo->prepare("INSERT INTO products (product_name,container_type,price,tracks_stock,stock_qty,reorder_level,is_returnable,status) SELECT ?,?,?,?,?,?,?, 'Active' WHERE NOT EXISTS (SELECT 1 FROM products WHERE product_name = ?)");
foreach ($products as $product) {
    $productStmt->execute([...$product, $product[0]]);
}

echo "Seed complete. Sample sign-in accounts:\n";
echo "Administrator: 09170000001 / Admin@123\n";
echo "Delivery Rider: 09170000002 / Rider@123\n";
echo "Customer:      09170000003 / Customer@123\n";
