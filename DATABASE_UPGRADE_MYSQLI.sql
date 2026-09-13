-- VEYRA database upgrade for an EXISTING online_shopping database.
-- Run once in phpMyAdmin. The application also creates missing enhancement tables automatically.
USE online_shopping;

CREATE TABLE IF NOT EXISTS wishlist (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uq_wishlist_user (user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS wishlist_items (id INT AUTO_INCREMENT PRIMARY KEY, wishlist_id INT NOT NULL, product_id INT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uq_wishlist_product (wishlist_id, product_id), KEY idx_wishlist_product (product_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS order_status_history (id INT AUTO_INCREMENT PRIMARY KEY, order_id INT NOT NULL, old_status VARCHAR(50) DEFAULT NULL, new_status VARCHAR(50) NOT NULL, actor_type VARCHAR(20) NOT NULL, actor_id INT DEFAULT NULL, note VARCHAR(255) DEFAULT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, KEY idx_history_order (order_id), KEY idx_history_created (created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS notifications (id INT AUTO_INCREMENT PRIMARY KEY, user_type VARCHAR(20) NOT NULL, user_id INT NOT NULL, title VARCHAR(150) NOT NULL, message VARCHAR(500) NOT NULL, link VARCHAR(255) DEFAULT NULL, is_read TINYINT(1) NOT NULL DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, KEY idx_notifications_user (user_type,user_id,is_read), KEY idx_notifications_created (created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS follow_up_requests (id INT AUTO_INCREMENT PRIMARY KEY, order_id INT DEFAULT NULL, customer_id INT DEFAULT NULL, employee_id INT DEFAULT NULL, request_type VARCHAR(50) NOT NULL, priority VARCHAR(20) NOT NULL DEFAULT 'Normal', title VARCHAR(150) NOT NULL, details VARCHAR(500) DEFAULT NULL, status VARCHAR(30) NOT NULL DEFAULT 'Open', due_date DATE DEFAULT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, KEY idx_followup_employee (employee_id,status), KEY idx_followup_order (order_id), KEY idx_followup_status (status)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add these keys only if your existing database does not already have them.
-- Check phpMyAdmin -> Structure first to avoid duplicate-key errors.
-- ALTER TABLE products ADD UNIQUE KEY uq_products_product_id (product_id);
-- ALTER TABLE orders ADD UNIQUE KEY uq_orders_order_number (order_number);
-- ALTER TABLE users ADD UNIQUE KEY uq_users_email (email);
-- ALTER TABLE employees ADD UNIQUE KEY uq_employees_username (username);
