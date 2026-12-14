<?php
/** POST action handlers. Every state-changing request is checked for CSRF and role access. */
function handle_action(string $action): void
{
    require_post();
    $user = current_user();

    try {
        if ($action === 'logout') {
            logout_user();
            header('Location: ' . url('login'));
            exit;
        }

        $pdo = db();
        switch ($action) {
            case 'login':
                $mobile = post_string('mobile_number', 11);
                $password = (string)($_POST['password'] ?? '');
                $stmt = $pdo->prepare('SELECT * FROM users WHERE mobile_number = ? LIMIT 1');
                $stmt->execute([$mobile]);
                $found = $stmt->fetch();
                if (!$found || $found['status'] !== 'Active' || !password_verify($password, $found['password_hash'])) {
                    flash('error', 'The mobile number or password is incorrect, or the account is inactive.');
                    redirect('login');
                }
                login_user($found);
                flash('success', 'Welcome back, ' . $found['full_name'] . '!');
                redirect(dashboard_page());

            case 'register':
                $name = post_string('full_name', 120);
                $mobile = post_string('mobile_number', 11);
                $address = post_string('address', 255);
                $password = (string)($_POST['password'] ?? '');
                if ($name === '' || !preg_match('/^09\d{9}$/', $mobile) || $address === '' || strlen($password) < 8) {
                    flash('error', 'Enter your name and address, use an 11-digit mobile number starting with 09, and a password with at least 8 characters.');
                    redirect('register');
                }
                $stmt = $pdo->prepare('SELECT user_id FROM users WHERE mobile_number = ?');
                $stmt->execute([$mobile]);
                if ($stmt->fetch()) {
                    flash('error', 'That mobile number is already registered.');
                    redirect('register');
                }
                $stmt = $pdo->prepare("INSERT INTO users (full_name, mobile_number, password_hash, role, address, status) VALUES (?, ?, ?, 'Customer', ?, 'Active')");
                $stmt->execute([$name, $mobile, password_hash($password, PASSWORD_DEFAULT), $address]);
                $id = (int)$pdo->lastInsertId();
                login_user($pdo->query('SELECT * FROM users WHERE user_id = ' . $id)->fetch());
                flash('success', 'Your customer account has been created.');
                redirect('customer-dashboard');

            case 'profile_update':
                require_role('Customer');
                $name = post_string('full_name', 120);
                $address = post_string('address', 255);
                if ($name === '' || $address === '') {
                    flash('error', 'Name and address are required.');
                    redirect('profile');
                }
                $stmt = $pdo->prepare('UPDATE users SET full_name = ?, address = ? WHERE user_id = ? AND role = \'Customer\'');
                $stmt->execute([$name, $address, $user['user_id']]);
                $_SESSION['user']['full_name'] = $name;
                $_SESSION['user']['address'] = $address;
                flash('success', 'Your profile has been updated.');
                redirect('profile');

            case 'create_order':
                require_role('Customer');
                $orderType = 'Delivery';
                $deliveryAddress = post_string('delivery_address', 255);
                $preferredDate = post_string('preferred_date', 10);
                $remarks = post_string('remarks', 500);
                $quantities = $_POST['quantity'] ?? [];
                if ($deliveryAddress === '' || !safe_date($preferredDate) || $preferredDate < date('Y-m-d')) {
                    flash('error', 'Please enter a delivery address and a valid date that is not in the past.');
                    redirect('products');
                }
                if (!is_array($quantities)) {
                    flash('error', 'Please select at least one product.');
                    redirect('products');
                }
                $items = [];
                $total = 0.0;
                foreach ($quantities as $productId => $qtyValue) {
                    $qty = filter_var($qtyValue, FILTER_VALIDATE_INT);
                    if (!$qty || $qty < 1) continue;
                    if ($qty > 50) {
                        flash('error', 'Each product quantity must be between 1 and 50.');
                        redirect('products');
                    }
                    $stmt = $pdo->prepare("SELECT product_id, product_name, price, tracks_stock, stock_qty FROM products WHERE product_id = ? AND status = 'Active'");
                    $stmt->execute([(int)$productId]);
                    $product = $stmt->fetch();
                    if (!$product) {
                        flash('error', 'One of the selected products is unavailable.');
                        redirect('products');
                    }
                    if ((int)$product['tracks_stock'] === 1 && (int)$product['stock_qty'] < $qty) {
                        flash('error', 'There is not enough stock for ' . $product['product_name'] . '.');
                        redirect('products');
                    }
                    $lineTotal = (float)$product['price'] * $qty;
                    $items[] = ['product' => $product, 'qty' => $qty, 'line_total' => $lineTotal];
                    $total += $lineTotal;
                }
                if (!$items) {
                    flash('error', 'Choose at least one product and enter a quantity.');
                    redirect('products');
                }
                $pdo->beginTransaction();
                $stmt = $pdo->prepare("INSERT INTO orders (customer_id, order_type, delivery_address, preferred_date, status, total_amount, remarks) VALUES (?, ?, ?, ?, 'Pending', ?, ?)");
                $stmt->execute([$user['user_id'], $orderType, $deliveryAddress, $preferredDate, $total, $remarks]);
                $orderId = (int)$pdo->lastInsertId();
                $itemStmt = $pdo->prepare('INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)');
                foreach ($items as $item) {
                    $itemStmt->execute([$orderId, $item['product']['product_id'], $item['qty'], $item['product']['price']]);
                }
                $pdo->commit();
                flash('success', 'Order #' . $orderId . ' has been submitted and is waiting for confirmation.');
                redirect('orders');

            case 'cancel_order':
                require_role('Customer');
                $orderId = (int)($_POST['order_id'] ?? 0);
                $stmt = $pdo->prepare("UPDATE orders SET status = 'Cancelled' WHERE order_id = ? AND customer_id = ? AND status = 'Pending'");
                $stmt->execute([$orderId, $user['user_id']]);
                flash($stmt->rowCount() ? 'success' : 'error', $stmt->rowCount() ? 'The pending order was cancelled.' : 'Only your pending orders can be cancelled.');
                redirect('orders');

            case 'admin_order_decision':
                require_role('Administrator');
                $orderId = (int)($_POST['order_id'] ?? 0);
                $decision = post_string('decision', 20);
                $reason = post_string('reason', 255);
                $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_id = ? AND status = 'Pending' FOR UPDATE");
                $pdo->beginTransaction();
                $stmt->execute([$orderId]);
                $order = $stmt->fetch();
                if (!$order) {
                    $pdo->rollBack();
                    flash('error', 'That order is no longer pending.');
                    redirect('orders');
                }
                if ($decision === 'Confirm') {
                    $lines = $pdo->prepare('SELECT oi.quantity, p.product_id, p.product_name, p.tracks_stock, p.stock_qty FROM order_items oi JOIN products p ON p.product_id = oi.product_id WHERE oi.order_id = ? FOR UPDATE');
                    $lines->execute([$orderId]);
                    foreach ($lines->fetchAll() as $line) {
                        if ((int)$line['tracks_stock'] === 1 && (int)$line['stock_qty'] < (int)$line['quantity']) {
                            $pdo->rollBack();
                            flash('error', 'Cannot confirm because stock is insufficient for ' . $line['product_name'] . '.');
                            redirect('orders');
                        }
                    }
                    $lines->execute([$orderId]);
                    foreach ($lines->fetchAll() as $line) {
                        if ((int)$line['tracks_stock'] === 1) {
                            $upd = $pdo->prepare('UPDATE products SET stock_qty = stock_qty - ? WHERE product_id = ?');
                            $upd->execute([(int)$line['quantity'], (int)$line['product_id']]);
                        }
                    }
                    $upd = $pdo->prepare("UPDATE orders SET status = 'Confirmed' WHERE order_id = ?");
                    $upd->execute([$orderId]);
                    $pdo->commit();
                    flash('success', 'Order #' . $orderId . ' was confirmed.');
                } elseif ($decision === 'Reject' && $reason !== '') {
                    $upd = $pdo->prepare("UPDATE orders SET status = 'Rejected', remarks = CONCAT(COALESCE(remarks, ''), ?) WHERE order_id = ?");
                    $upd->execute([' | Rejection reason: ' . $reason, $orderId]);
                    $pdo->commit();
                    flash('success', 'Order #' . $orderId . ' was rejected.');
                } else {
                    $pdo->rollBack();
                    flash('error', 'Choose Confirm or provide a reason when rejecting an order.');
                }
                redirect('orders');

            case 'create_walkin':
                require_role('Administrator');
                $customerId = (int)($_POST['customer_id'] ?? 0);
                $remarks = post_string('remarks', 500);
                $quantities = $_POST['quantity'] ?? [];
                if (!is_array($quantities)) $quantities = [];
                $items = [];
                $total = 0.0;
                foreach ($quantities as $productId => $qtyValue) {
                    $qty = filter_var($qtyValue, FILTER_VALIDATE_INT);
                    if (!$qty || $qty < 1) continue;
                    if ($qty > 50) { flash('error', 'Each quantity must be between 1 and 50.'); redirect('orders'); }
                    $stmt = $pdo->prepare("SELECT * FROM products WHERE product_id = ? AND status = 'Active'");
                    $stmt->execute([(int)$productId]);
                    $product = $stmt->fetch();
                    if (!$product || ((int)$product['tracks_stock'] === 1 && (int)$product['stock_qty'] < $qty)) {
                        flash('error', 'A selected product is unavailable or has insufficient stock.'); redirect('orders');
                    }
                    $items[] = ['product' => $product, 'qty' => $qty];
                    $total += (float)$product['price'] * $qty;
                }
                if (!$items) { flash('error', 'Select at least one product for the walk-in order.'); redirect('orders'); }
                if ($customerId > 0) {
                    $check = $pdo->prepare("SELECT user_id FROM users WHERE user_id = ? AND role = 'Customer' AND status = 'Active'");
                    $check->execute([$customerId]);
                    if (!$check->fetch()) { flash('error', 'Select a valid active customer or leave it blank.'); redirect('orders'); }
                } else { $customerId = null; }
                $pdo->beginTransaction();
                $stmt = $pdo->prepare("INSERT INTO orders (customer_id, order_type, delivery_address, preferred_date, status, total_amount, remarks) VALUES (?, 'Walk-in', NULL, CURDATE(), 'Completed', ?, ?)");
                $stmt->execute([$customerId, $total, $remarks]);
                $orderId = (int)$pdo->lastInsertId();
                $itemStmt = $pdo->prepare('INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)');
                foreach ($items as $item) {
                    $itemStmt->execute([$orderId, $item['product']['product_id'], $item['qty'], $item['product']['price']]);
                    if ((int)$item['product']['tracks_stock'] === 1) {
                        $upd = $pdo->prepare('UPDATE products SET stock_qty = stock_qty - ? WHERE product_id = ?');
                        $upd->execute([$item['qty'], $item['product']['product_id']]);
                    }
                }
                $pdo->commit();
                flash('success', 'Walk-in order #' . $orderId . ' was saved as Completed.');
                redirect('orders');

            case 'save_product':
                require_role('Administrator');
                $productId = (int)($_POST['product_id'] ?? 0);
                $name = post_string('product_name', 120);
                $containerType = post_string('container_type', 80);
                $price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_FLOAT);
                $tracksStock = isset($_POST['tracks_stock']) ? 1 : 0;
                $stock = filter_var($_POST['stock_qty'] ?? 0, FILTER_VALIDATE_INT);
                $reorder = filter_var($_POST['reorder_level'] ?? 0, FILTER_VALIDATE_INT);
                $returnable = isset($_POST['is_returnable']) ? 1 : 0;
                if ($name === '' || $containerType === '' || $price === false || $price <= 0 || $stock === false || $stock < 0 || $reorder === false || $reorder < 0) {
                    flash('error', 'Enter a product name, container type, positive price, and non-negative stock values.'); redirect('products');
                }
                if ($productId > 0) {
                    $stmt = $pdo->prepare('UPDATE products SET product_name=?, container_type=?, price=?, tracks_stock=?, stock_qty=?, reorder_level=?, is_returnable=? WHERE product_id=?');
                    $stmt->execute([$name, $containerType, $price, $tracksStock, $stock, $reorder, $returnable, $productId]);
                    flash('success', 'Product details were updated.');
                } else {
                    $stmt = $pdo->prepare("INSERT INTO products (product_name, container_type, price, tracks_stock, stock_qty, reorder_level, is_returnable, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'Active')");
                    $stmt->execute([$name, $containerType, $price, $tracksStock, $stock, $reorder, $returnable]);
                    flash('success', 'Product was added.');
                }
                redirect('products');

            case 'toggle_product':
                require_role('Administrator');
                $id = (int)($_POST['product_id'] ?? 0);
                $stmt = $pdo->prepare("UPDATE products SET status = IF(status='Active','Inactive','Active') WHERE product_id = ?");
                $stmt->execute([$id]);
                flash('success', 'Product status was changed.');
                redirect('products');

            case 'create_rider':
                require_role('Administrator');
                $name = post_string('full_name', 120);
                $mobile = post_string('mobile_number', 11);
                $address = post_string('address', 255);
                $password = (string)($_POST['password'] ?? '');
                if ($name === '' || !preg_match('/^09\d{9}$/', $mobile) || strlen($password) < 8) {
                    flash('error', 'Enter the rider name, valid 11-digit mobile number, and password of at least 8 characters.'); redirect('users');
                }
                $stmt = $pdo->prepare('INSERT INTO users (full_name,mobile_number,password_hash,role,address,status) VALUES (?,?,?,\'Delivery Rider\',?,\'Active\')');
                try { $stmt->execute([$name, $mobile, password_hash($password, PASSWORD_DEFAULT), $address]); }
                catch (PDOException $ex) { flash('error', 'That mobile number is already in use.'); redirect('users'); }
                flash('success', 'Delivery rider account was created.');
                redirect('users');

            case 'toggle_user':
                require_role('Administrator');
                $id = (int)($_POST['user_id'] ?? 0);
                if ($id === (int)$user['user_id']) { flash('error', 'You cannot deactivate your own administrator account.'); redirect('users'); }
                $stmt = $pdo->prepare("UPDATE users SET status = IF(status='Active','Inactive','Active') WHERE user_id = ?");
                $stmt->execute([$id]);
                flash('success', 'Account status was changed.');
                redirect('users');

            case 'assign_delivery':
                require_role('Administrator');
                $orderId = (int)($_POST['order_id'] ?? 0);
                $riderId = (int)($_POST['rider_id'] ?? 0);
                $check = $pdo->prepare("SELECT order_id FROM orders WHERE order_id=? AND order_type='Delivery' AND status='Confirmed'");
                $check->execute([$orderId]);
                $order = $check->fetch();
                $rider = $pdo->prepare("SELECT user_id FROM users WHERE user_id=? AND role='Delivery Rider' AND status='Active'");
                $rider->execute([$riderId]);
                if (!$order || !$rider->fetch()) { flash('error', 'Choose a confirmed delivery order and an active rider.'); redirect('deliveries'); }
                $stmt = $pdo->prepare("INSERT INTO deliveries (order_id,rider_id,status,assigned_at) VALUES (?,?,'Assigned',NOW()) ON DUPLICATE KEY UPDATE rider_id=VALUES(rider_id), status='Assigned', assigned_at=NOW(), delivered_at=NULL, remarks=NULL");
                $stmt->execute([$orderId, $riderId]);
                flash('success', 'The delivery was assigned to the rider.');
                redirect('deliveries');

            case 'update_delivery':
                require_role('Delivery Rider');
                $deliveryId = (int)($_POST['delivery_id'] ?? 0);
                $status = post_string('status', 30);
                $reason = post_string('reason', 255);
                if (!in_array($status, ['Out for Delivery', 'Delivered', 'Failed'], true) || ($status === 'Failed' && $reason === '')) {
                    flash('error', 'Choose a valid delivery status and provide a reason for a failed delivery.'); redirect('deliveries');
                }
                $stmt = $pdo->prepare('SELECT delivery_id, order_id FROM deliveries WHERE delivery_id=? AND rider_id=?');
                $stmt->execute([$deliveryId, $user['user_id']]);
                $delivery = $stmt->fetch();
                if (!$delivery) { flash('error', 'That delivery is not assigned to your account.'); redirect('deliveries'); }
                $pdo->beginTransaction();
                if ($status === 'Delivered') {
                    $upd = $pdo->prepare("UPDATE deliveries SET status='Delivered', delivered_at=NOW(), remarks=NULL WHERE delivery_id=?");
                    $upd->execute([$deliveryId]);
                    $pdo->prepare("UPDATE orders SET status='Completed' WHERE order_id=?")->execute([$delivery['order_id']]);
                } elseif ($status === 'Failed') {
                    $upd = $pdo->prepare("UPDATE deliveries SET status='Failed', remarks=? WHERE delivery_id=?");
                    $upd->execute([$reason, $deliveryId]);
                    $pdo->prepare("UPDATE orders SET status='Confirmed' WHERE order_id=?")->execute([$delivery['order_id']]);
                } else {
                    $upd = $pdo->prepare("UPDATE deliveries SET status='Out for Delivery' WHERE delivery_id=?");
                    $upd->execute([$deliveryId]);
                    $pdo->prepare("UPDATE orders SET status='Out for Delivery' WHERE order_id=?")->execute([$delivery['order_id']]);
                }
                $pdo->commit();
                flash('success', 'Delivery status was updated.');
                redirect('deliveries');

            case 'record_container':
                require_role('Administrator', 'Delivery Rider');
                $customerId = (int)($_POST['customer_id'] ?? 0);
                $productId = (int)($_POST['product_id'] ?? 0);
                $borrowed = filter_var($_POST['qty_borrowed'] ?? 0, FILTER_VALIDATE_INT);
                $returned = filter_var($_POST['qty_returned'] ?? 0, FILTER_VALIDATE_INT);
                $orderId = (int)($_POST['order_id'] ?? 0) ?: null;
                if ($customerId < 1 || $productId < 1 || $borrowed === false || $returned === false || $borrowed < 0 || $returned < 0 || ($borrowed + $returned) < 1) {
                    flash('error', 'Choose a customer and product, then enter a positive borrowed or returned quantity.'); redirect('containers');
                }
                $customer = $pdo->prepare("SELECT user_id FROM users WHERE user_id=? AND role='Customer' AND status='Active'");
                $customer->execute([$customerId]);
                $product = $pdo->prepare("SELECT product_id FROM products WHERE product_id=? AND is_returnable=1 AND status='Active'");
                $product->execute([$productId]);
                if (!$customer->fetch() || !$product->fetch()) { flash('error', 'Choose an active customer and a returnable product.'); redirect('containers'); }
                $outstandingQuery = $pdo->prepare('SELECT COALESCE(SUM(qty_borrowed - qty_returned),0) AS outstanding FROM container_logs WHERE customer_id=? AND product_id=?');
                $outstandingQuery->execute([$customerId, $productId]);
                $outstanding = (int)$outstandingQuery->fetch()['outstanding'];
                if ($returned > $outstanding + $borrowed) { flash('error', 'The return quantity cannot be greater than the containers borrowed.'); redirect('containers'); }
                $stmt = $pdo->prepare('INSERT INTO container_logs (customer_id,product_id,order_id,qty_borrowed,qty_returned,recorded_by,logged_at) VALUES (?,?,?,?,?,?,NOW())');
                $stmt->execute([$customerId, $productId, $orderId, $borrowed, $returned, $user['user_id']]);
                flash('success', 'Container transaction was recorded.');
                redirect('containers');

            case 'submit_gcash':
                require_role('Customer');
                $orderId = (int)($_POST['order_id'] ?? 0);
                $amount = filter_var($_POST['amount'] ?? null, FILTER_VALIDATE_FLOAT);
                $reference = post_string('reference_no', 80);
                if ($amount === false || $amount <= 0 || $reference === '') { flash('error', 'Enter a valid amount and GCash reference number.'); redirect('payments'); }
                $order = $pdo->prepare('SELECT order_id,total_amount FROM orders WHERE order_id=? AND customer_id=?');
                $order->execute([$orderId, $user['user_id']]);
                $orderRow = $order->fetch();
                if (!$orderRow) { flash('error', 'Choose one of your own orders.'); redirect('payments'); }
                $duplicate = $pdo->prepare('SELECT payment_id FROM payments WHERE reference_no=?');
                $duplicate->execute([$reference]);
                if ($duplicate->fetch()) { flash('error', 'That GCash reference number has already been used.'); redirect('payments'); }
                $balance = payment_balance($orderId);
                if ($amount > $balance) { flash('error', 'The payment cannot be greater than the current balance of ' . money($balance) . '.'); redirect('payments'); }
                $stmt = $pdo->prepare("INSERT INTO payments (order_id,method,amount,reference_no,status,recorded_by,paid_at) VALUES (?,'GCash',?,?,'For Verification',?,NOW())");
                $stmt->execute([$orderId, $amount, $reference, $user['user_id']]);
                flash('success', 'GCash payment was submitted for administrator verification.');
                redirect('payments');

            case 'record_cash':
                require_role('Administrator', 'Delivery Rider');
                $orderId = (int)($_POST['order_id'] ?? 0);
                $amount = filter_var($_POST['amount'] ?? null, FILTER_VALIDATE_FLOAT);
                if ($amount === false || $amount <= 0) { flash('error', 'Enter a valid cash amount.'); redirect('payments'); }
                $orderQuery = $pdo->prepare('SELECT order_id,customer_id FROM orders WHERE order_id=?');
                $orderQuery->execute([$orderId]);
                $order = $orderQuery->fetch();
                if (!$order) { flash('error', 'Order not found.'); redirect('payments'); }
                if ($user['role'] === 'Delivery Rider') {
                    $delivery = $pdo->prepare("SELECT d.delivery_id FROM deliveries d WHERE d.order_id=? AND d.rider_id=? AND d.status IN ('Assigned','Out for Delivery','Delivered')");
                    $delivery->execute([$orderId, $user['user_id']]);
                    if (!$delivery->fetch()) { flash('error', 'You can only record cash for your assigned deliveries.'); redirect('payments'); }
                }
                $balance = payment_balance($orderId);
                if ($amount > $balance) { flash('error', 'The cash amount cannot be greater than the current balance of ' . money($balance) . '.'); redirect('payments'); }
                $stmt = $pdo->prepare("INSERT INTO payments (order_id,method,amount,reference_no,status,recorded_by,paid_at) VALUES (?,'Cash',?,NULL,'Verified',?,NOW())");
                $stmt->execute([$orderId, $amount, $user['user_id']]);
                flash('success', 'Cash payment was recorded as Verified.');
                redirect('payments');

            case 'verify_payment':
                require_role('Administrator');
                $paymentId = (int)($_POST['payment_id'] ?? 0);
                $decision = post_string('decision', 20);
                $stmt = $pdo->prepare("SELECT payment_id,order_id,amount,status FROM payments WHERE payment_id=? AND status='For Verification'");
                $stmt->execute([$paymentId]);
                $payment = $stmt->fetch();
                if (!$payment) { flash('error', 'Payment is no longer waiting for verification.'); redirect('payments'); }
                if ($decision === 'Verify') {
                    $balance = payment_balance((int)$payment['order_id']);
                    if ((float)$payment['amount'] > $balance) { flash('error', 'This payment is now greater than the remaining order balance.'); redirect('payments'); }
                    $upd = $pdo->prepare("UPDATE payments SET status='Verified', recorded_by=? WHERE payment_id=?");
                    $upd->execute([$user['user_id'], $paymentId]);
                    flash('success', 'Payment was verified.');
                } elseif ($decision === 'Reject') {
                    $upd = $pdo->prepare("UPDATE payments SET status='Rejected', recorded_by=? WHERE payment_id=?");
                    $upd->execute([$user['user_id'], $paymentId]);
                    flash('success', 'Payment was rejected.');
                } else { flash('error', 'Invalid payment decision.'); }
                redirect('payments');

            default:
                http_response_code(400);
                exit('Unknown action.');
        }
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('Nature\'s Flow action error: ' . $exception->getMessage());
        flash('error', 'The request could not be completed. Check the entered information or contact the administrator.');
        $fallback = current_user() ? dashboard_page() : 'login';
        redirect($fallback);
    }
}

/** Verified payments only reduce the customer balance. */
function payment_balance(int $orderId): float
{
    $stmt = db()->prepare("SELECT o.total_amount - COALESCE(SUM(CASE WHEN p.status='Verified' THEN p.amount ELSE 0 END),0) AS balance FROM orders o LEFT JOIN payments p ON p.order_id=o.order_id WHERE o.order_id=? GROUP BY o.order_id,o.total_amount");
    $stmt->execute([$orderId]);
    return max(0.0, (float)($stmt->fetch()['balance'] ?? 0));
}
