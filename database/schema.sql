-- Nature's Flow Water Refilling Station
-- Seven-table schema based on the student's System Analysis and Design SRS.
CREATE DATABASE IF NOT EXISTS natures_flow CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE natures_flow;

CREATE TABLE IF NOT EXISTS users (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    mobile_number CHAR(11) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('Customer','Delivery Rider','Administrator') NOT NULL DEFAULT 'Customer',
    address VARCHAR(255) NULL,
    status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_users_role_status (role, status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
    product_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_name VARCHAR(120) NOT NULL,
    container_type VARCHAR(80) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    tracks_stock TINYINT(1) NOT NULL DEFAULT 0,
    stock_qty INT NOT NULL DEFAULT 0,
    reorder_level INT NOT NULL DEFAULT 0,
    is_returnable TINYINT(1) NOT NULL DEFAULT 0,
    status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHECK (price > 0),
    CHECK (stock_qty >= 0),
    CHECK (reorder_level >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
    order_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NULL,
    order_type ENUM('Delivery','Walk-in') NOT NULL DEFAULT 'Delivery',
    delivery_address VARCHAR(255) NULL,
    preferred_date DATE NULL,
    status ENUM('Pending','Confirmed','Out for Delivery','Completed','Cancelled','Rejected') NOT NULL DEFAULT 'Pending',
    total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    remarks VARCHAR(500) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_orders_customer_status (customer_id, status),
    INDEX idx_orders_created (created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
    order_item_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products(product_id),
    CHECK (quantity BETWEEN 1 AND 50),
    CHECK (unit_price > 0),
    INDEX idx_order_items_order (order_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS deliveries (
    delivery_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL UNIQUE,
    rider_id INT UNSIGNED NOT NULL,
    status ENUM('Assigned','Out for Delivery','Delivered','Failed') NOT NULL DEFAULT 'Assigned',
    assigned_at DATETIME NULL,
    delivered_at DATETIME NULL,
    remarks VARCHAR(255) NULL,
    CONSTRAINT fk_deliveries_order FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    CONSTRAINT fk_deliveries_rider FOREIGN KEY (rider_id) REFERENCES users(user_id),
    INDEX idx_deliveries_rider_status (rider_id, status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payments (
    payment_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    method ENUM('Cash','GCash') NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    reference_no VARCHAR(80) NULL UNIQUE,
    status ENUM('For Verification','Verified','Rejected') NOT NULL DEFAULT 'For Verification',
    recorded_by INT UNSIGNED NULL,
    paid_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_payments_order FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    CONSTRAINT fk_payments_recorder FOREIGN KEY (recorded_by) REFERENCES users(user_id) ON DELETE SET NULL,
    CHECK (amount > 0),
    INDEX idx_payments_order_status (order_id, status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS container_logs (
    log_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    order_id INT UNSIGNED NULL,
    qty_borrowed INT NOT NULL DEFAULT 0,
    qty_returned INT NOT NULL DEFAULT 0,
    recorded_by INT UNSIGNED NOT NULL,
    logged_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_container_customer FOREIGN KEY (customer_id) REFERENCES users(user_id),
    CONSTRAINT fk_container_product FOREIGN KEY (product_id) REFERENCES products(product_id),
    CONSTRAINT fk_container_order FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE SET NULL,
    CONSTRAINT fk_container_recorder FOREIGN KEY (recorded_by) REFERENCES users(user_id),
    CHECK (qty_borrowed >= 0),
    CHECK (qty_returned >= 0),
    INDEX idx_container_customer_product (customer_id, product_id)
) ENGINE=InnoDB;
