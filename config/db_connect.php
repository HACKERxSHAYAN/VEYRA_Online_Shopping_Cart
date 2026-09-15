<?php
/*
    VEYRA shared database/session file.
    Simple procedural PHP + MySQLi only.
*/

// FIX: Simple session start prevents cookie drops on localhost form submissions
if (session_status() == PHP_SESSION_NONE) {
    session_name('VEYRA_SESSION');
    session_set_cookie_params(array(
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] != 'off'),
        'httponly' => true,
        'samesite' => 'Lax'
    ));
    session_start();
}

$host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'online_shopping';

$conn = mysqli_connect($host, $db_user, $db_pass, $db_name);

if (!$conn) {
    error_log('VEYRA database connection error: ' . mysqli_connect_error());
    die('Unable to connect to the VEYRA database. Start MySQL in XAMPP and try again.');
}

mysqli_set_charset($conn, 'utf8mb4');

/* Create small enhancement tables when an older VEYRA database is already installed. */
$upgrade_queries = array(
    "INSERT INTO categories (category_name) SELECT 'Arts & Crafts' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE category_name='Arts & Crafts')",
    "INSERT INTO categories (category_name) SELECT 'Greeting Cards' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE category_name='Greeting Cards')",
    "INSERT INTO categories (category_name) SELECT 'Gift Articles' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE category_name='Gift Articles')",
    "INSERT INTO categories (category_name) SELECT 'Stationery' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE category_name='Stationery')",
    "INSERT INTO categories (category_name) SELECT 'Hand Bags' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE category_name='Hand Bags')",
    "INSERT INTO categories (category_name) SELECT 'Wallets' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE category_name='Wallets')",
    "INSERT INTO categories (category_name) SELECT 'Beauty Products' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE category_name='Beauty Products')",
    "INSERT INTO categories (category_name) SELECT 'Dolls & Toys' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE category_name='Dolls & Toys')",
    "INSERT INTO categories (category_name) SELECT 'Technology' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE category_name='Technology')",
    "CREATE TABLE IF NOT EXISTS return_status_history (id INT AUTO_INCREMENT PRIMARY KEY, return_id INT NOT NULL, old_status VARCHAR(50) DEFAULT NULL, new_status VARCHAR(50) NOT NULL, actor_type VARCHAR(20) NOT NULL, actor_id INT DEFAULT NULL, note VARCHAR(255) DEFAULT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, KEY idx_return_history_return (return_id), KEY idx_return_history_created (created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS wishlist (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uq_wishlist_user (user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS wishlist_items (id INT AUTO_INCREMENT PRIMARY KEY, wishlist_id INT NOT NULL, product_id INT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uq_wishlist_product (wishlist_id, product_id), KEY idx_wishlist_product (product_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS order_status_history (id INT AUTO_INCREMENT PRIMARY KEY, order_id INT NOT NULL, old_status VARCHAR(50) DEFAULT NULL, new_status VARCHAR(50) NOT NULL, actor_type VARCHAR(20) NOT NULL, actor_id INT DEFAULT NULL, note VARCHAR(255) DEFAULT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, KEY idx_history_order (order_id), KEY idx_history_created (created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS notifications (id INT AUTO_INCREMENT PRIMARY KEY, user_type VARCHAR(20) NOT NULL, user_id INT NOT NULL, title VARCHAR(150) NOT NULL, message VARCHAR(500) NOT NULL, link VARCHAR(255) DEFAULT NULL, is_read TINYINT(1) DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, KEY idx_notifications_user (user_type, user_id, is_read), KEY idx_notifications_created (created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS follow_up_requests (id INT AUTO_INCREMENT PRIMARY KEY, order_id INT DEFAULT NULL, customer_id INT DEFAULT NULL, employee_id INT DEFAULT NULL, request_type VARCHAR(50) NOT NULL, priority VARCHAR(20) DEFAULT 'Normal', title VARCHAR(150) NOT NULL, details VARCHAR(500) DEFAULT NULL, status VARCHAR(30) DEFAULT 'Open', due_date DATE DEFAULT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, KEY idx_followup_employee (employee_id, status), KEY idx_followup_order (order_id), KEY idx_followup_status (status)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

foreach ($upgrade_queries as $upgrade_sql) {
    @mysqli_query($conn, $upgrade_sql);
}

function csrf_token()
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function verify_csrf()
{
    $token = isset($_POST['_csrf']) ? $_POST['_csrf'] : '';
    $session_token = isset($_SESSION['_csrf']) ? $_SESSION['_csrf'] : '';

    if ($token == '' || $session_token == '' || !hash_equals($session_token, $token)) {
        http_response_code(419);
        echo '<!doctype html><html lang="en"><head>
    <link rel="icon" href="../favicon.svg" type="image/svg+xml"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>VEYRA — Security Check</title><link rel="stylesheet" href="assets/css/styles.css">
    <link rel="stylesheet" href="../assets/css/finishing-touches.css"></head><body class="login-page"><main class="login-shell"><div class="login-card"><div class="card-body text-center"><h1>Security Check</h1><p class="text-muted">This form has expired or was opened in another session. Please return and try again.</p><a class="btn btn-primary" href="login.php">Return to Login</a></div></div></main></body></html>';
        exit();
    }
}

function require_role($role)
{
    if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] == '' || !isset($_SESSION['role']) || $_SESSION['role'] != $role) {
        header('Location: ../login.php');
        exit();
    }
}

function audit_log($conn, $action, $entity_type, $entity_id = null, $details = '')
{
    $actor_type = isset($_SESSION['role']) ? $_SESSION['role'] : 'guest';
    $actor_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

    $stmt = mysqli_prepare($conn, 'INSERT INTO audit_logs (actor_type, actor_id, action, entity_type, entity_id, details) VALUES (?, ?, ?, ?, ?, ?)');
    if ($stmt) {
        $entity_id_text = ($entity_id === null) ? null : (string)$entity_id;
        mysqli_stmt_bind_param($stmt, 'sissss', $actor_type, $actor_id, $action, $entity_type, $entity_id_text, $details);
        @mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

function add_notification($conn, $user_type, $user_id, $title, $message, $link = '')
{
    $stmt = mysqli_prepare($conn, 'INSERT INTO notifications (user_type, user_id, title, message, link) VALUES (?, ?, ?, ?, ?)');
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'sisss', $user_type, $user_id, $title, $message, $link);
        @mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

function add_status_history($conn, $order_id, $old_status, $new_status, $note = '')
{
    $actor_type = isset($_SESSION['role']) ? $_SESSION['role'] : 'system';
    $actor_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

    $stmt = mysqli_prepare($conn, 'INSERT INTO order_status_history (order_id, old_status, new_status, actor_type, actor_id, note) VALUES (?, ?, ?, ?, ?, ?)');
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'isssis', $order_id, $old_status, $new_status, $actor_type, $actor_id, $note);
        @mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

function generate_order_number($conn, $delivery_type, $product_id_7)
{
    $delivery_prefix = '9';
    if ($delivery_type == 'Standard') {
        $delivery_prefix = '1';
    } elseif ($delivery_type == 'Express') {
        $delivery_prefix = '2';
    }

    $digits = preg_replace('/[^0-9]/', '', $product_id_7);
    $digits = substr($digits, -7);
    $digits = str_pad($digits, 7, '0', STR_PAD_LEFT);

    for ($i = 0; $i < 20; $i++) {
        $sequence = str_pad((string)random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
        $order_number = $delivery_prefix . $digits . $sequence;
        $safe = mysqli_real_escape_string($conn, $order_number);
        $check = mysqli_query($conn, "SELECT id FROM orders WHERE order_number='$safe' LIMIT 1");
        if ($check && mysqli_num_rows($check) == 0) {
            return $order_number;
        }
    }
    return '';
}
function add_return_status_history($conn, $return_id, $old_status, $new_status, $note = '')
{
    $actor_type = isset($_SESSION['role']) ? $_SESSION['role'] : 'system';
    $actor_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
    $stmt = mysqli_prepare($conn, 'INSERT INTO return_status_history (return_id, old_status, new_status, actor_type, actor_id, note) VALUES (?, ?, ?, ?, ?, ?)');
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'isssis', $return_id, $old_status, $new_status, $actor_type, $actor_id, $note);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}
?>