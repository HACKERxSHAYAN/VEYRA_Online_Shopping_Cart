<?php
require_once __DIR__ . '/../config/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] == '' || !isset($_SESSION['role']) || $_SESSION['role'] != 'customer') {
    header('Location: ../login.php');
    exit();
}

if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header('Location: ../login.php');
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$error = '';
$cart_id = 0;
$cartItems = array();
$grandTotal = 0;

$cart_stmt = mysqli_prepare($conn, 'SELECT id FROM cart WHERE user_id=? LIMIT 1');
if ($cart_stmt) {
    mysqli_stmt_bind_param($cart_stmt, 'i', $user_id);
    mysqli_stmt_execute($cart_stmt);
    $cart_result = mysqli_stmt_get_result($cart_stmt);
    $cart_row = mysqli_fetch_assoc($cart_result);
    mysqli_stmt_close($cart_stmt);
    if ($cart_row) {
        $cart_id = (int)$cart_row['id'];
    }
}

if ($cart_id <= 0) {
    header('Location: shop.php?error=Your+cart+is+empty.');
    exit();
}

$items_stmt = mysqli_prepare($conn, 'SELECT ci.id, ci.product_id, ci.quantity, p.product_name, p.product_id AS public_product_id, p.price, p.image, p.stock FROM cart_items ci JOIN products p ON p.id=ci.product_id WHERE ci.cart_id=? ORDER BY ci.id');
if ($items_stmt) {
    mysqli_stmt_bind_param($items_stmt, 'i', $cart_id);
    mysqli_stmt_execute($items_stmt);
    $items_result = mysqli_stmt_get_result($items_stmt);
    while ($row = mysqli_fetch_assoc($items_result)) {
        $cartItems[] = $row;
        $grandTotal += ((float)$row['price'] * (int)$row['quantity']);
    }
    mysqli_stmt_close($items_stmt);
}

if (count($cartItems) == 0) {
    header('Location: shop.php?error=Your+cart+is+empty.');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
       verify_csrf();

    $delivery_type = isset($_POST['delivery_type']) ? trim($_POST['delivery_type']) : '';
    $payment_method = isset($_POST['payment_method']) ? trim($_POST['payment_method']) : '';
    $allowed_delivery = array('Standard', 'Express');
    $allowed_payment = array('Credit Card', 'Cheque', 'VPP / Cash on Delivery');

    if (!in_array($delivery_type, $allowed_delivery, true) || !in_array($payment_method, $allowed_payment, true)) {
        $error = 'Please select a valid delivery type and payment method.';
    } else {
        mysqli_begin_transaction($conn);
        $ok = true;
        $error = '';
        $order_id = 0;
        $order_number = '';
        $fresh_items = array();
        $fresh_total = 0;

        /* Lock cart products while checking stock so two checkouts cannot oversell the same item. */
        $verify_stmt = mysqli_prepare($conn, 'SELECT ci.product_id, ci.quantity, p.product_name, p.product_id AS public_product_id, p.price, p.stock FROM cart_items ci JOIN products p ON p.id=ci.product_id WHERE ci.cart_id=? FOR UPDATE');
        if ($verify_stmt) {
            mysqli_stmt_bind_param($verify_stmt, 'i', $cart_id);
            mysqli_stmt_execute($verify_stmt);
            $verify_result = mysqli_stmt_get_result($verify_stmt);
            while ($item = mysqli_fetch_assoc($verify_result)) {
                if ((int)$item['quantity'] <= 0 || (int)$item['stock'] < (int)$item['quantity']) {
                    $ok = false;
                    $error = 'Insufficient stock for ' . $item['product_name'] . '. Please update your cart.';
                    break;
                }
                $fresh_items[] = $item;
                $fresh_total += ((float)$item['price'] * (int)$item['quantity']);
            }
            mysqli_stmt_close($verify_stmt);
        } else {
            $ok = false;
            $error = 'Unable to verify the cart.';
        }

        if ($ok && count($fresh_items) == 0) {
            $ok = false;
            $error = 'Your cart is empty.';
        }

        if ($ok) {
            $order_number = generate_order_number($conn, $delivery_type, $fresh_items[0]['public_product_id']);
            if ($order_number == '') {
                $ok = false;
                $error = 'Unable to generate a unique order number. Please try again.';
            }
        }

        $order_status = 'Pending';
        if ($ok) {
            $stmt = mysqli_prepare($conn, 'INSERT INTO orders (order_number, user_id, delivery_type, total_amount, payment_method, order_status) VALUES (?, ?, ?, ?, ?, ?)');
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'sisdss', $order_number, $user_id, $delivery_type, $fresh_total, $payment_method, $order_status);
                if (!mysqli_stmt_execute($stmt)) {
                    $ok = false;
                    $error = 'Unable to create the order.';
                } else {
                    $order_id = mysqli_insert_id($conn);
                }
                mysqli_stmt_close($stmt);
            } else {
                $ok = false;
                $error = 'Unable to create the order.';
            }
        }

        if ($ok) {
            $item_stmt = mysqli_prepare($conn, 'INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)');
            $stock_stmt = mysqli_prepare($conn, 'UPDATE products SET stock=stock-? WHERE id=? AND stock>=?');

            if (!$item_stmt || !$stock_stmt) {
                $ok = false;
                $error = 'Unable to prepare order processing.';
            } else {
                foreach ($fresh_items as $item) {
                    $pid = (int)$item['product_id'];
                    $qty = (int)$item['quantity'];
                    $price = (float)$item['price'];

                    mysqli_stmt_bind_param($item_stmt, 'iiid', $order_id, $pid, $qty, $price);
                    if (!mysqli_stmt_execute($item_stmt)) {
                        $ok = false;
                        $error = 'Unable to save an order item.';
                        break;
                    }

                    mysqli_stmt_bind_param($stock_stmt, 'iii', $qty, $pid, $qty);
                    if (!mysqli_stmt_execute($stock_stmt) || mysqli_stmt_affected_rows($stock_stmt) != 1) {
                        $ok = false;
                        $error = 'Stock changed while placing the order. Please try again.';
                        break;
                    }
                }
                mysqli_stmt_close($item_stmt);
                mysqli_stmt_close($stock_stmt);
            }
        }

        if ($ok) {
            $payment_status = 'Pending Clearance';
            $details = 'Payment requires clearance before dispatch.';
            if ($payment_method == 'VPP / Cash on Delivery') {
                $payment_status = 'Pay on Delivery';
                $details = 'Cash is collected at delivery.';
            } elseif ($payment_method == 'Credit Card') {
                $details = 'Card workflow recorded; external gateway settlement is required for a live transaction.';
            } elseif ($payment_method == 'Cheque') {
                $details = 'Cheque recorded and awaiting clearance.';
            }

            $stmt = mysqli_prepare($conn, 'INSERT INTO payments (order_id, payment_method, payment_status, payment_date, details) VALUES (?, ?, ?, CURDATE(), ?)');
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'isss', $order_id, $payment_method, $payment_status, $details);
                if (!mysqli_stmt_execute($stmt)) {
                    $ok = false;
                    $error = 'Unable to save payment information.';
                }
                mysqli_stmt_close($stmt);
            } else {
                $ok = false;
                $error = 'Unable to save payment information.';
            }
        }

        if ($ok) {
            $delivery_status = 'Pending Dispatch';
            $stmt = mysqli_prepare($conn, 'INSERT INTO deliveries (order_id, employee_id, dispatch_date, delivery_date, delivery_status) VALUES (?, NULL, NULL, NULL, ?)');
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'is', $order_id, $delivery_status);
                if (!mysqli_stmt_execute($stmt)) {
                    $ok = false;
                    $error = 'Unable to create the delivery record.';
                }
                mysqli_stmt_close($stmt);
            } else {
                $ok = false;
                $error = 'Unable to create the delivery record.';
            }
        }

        if ($ok) {
            $stmt = mysqli_prepare($conn, 'DELETE FROM cart_items WHERE cart_id=?');
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'i', $cart_id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }

            $stmt = mysqli_prepare($conn, 'DELETE FROM cart WHERE id=? AND user_id=?');
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'ii', $cart_id, $user_id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }

            add_status_history($conn, $order_id, '', 'Pending', 'Order placed by customer.');
            add_notification($conn, 'customer', $user_id, 'Order placed', 'Order #' . $order_number . ' was placed successfully.', 'my_orders.php');

            $admin_result = mysqli_query($conn, "SELECT id FROM users WHERE role='admin'");
            if ($admin_result) {
                while ($admin_row = mysqli_fetch_assoc($admin_result)) {
                    add_notification($conn, 'admin', (int)$admin_row['id'], 'New order received', 'Order #' . $order_number . ' is waiting for processing.', 'manage_orders.php');
                }
            }

            $follow_stmt = mysqli_prepare($conn, "INSERT INTO follow_up_requests (order_id, customer_id, request_type, priority, title, details, status) VALUES (?, ?, 'ORDER', 'Normal', 'New order requires processing', ?, 'Open')");
            if ($follow_stmt) {
                $details = 'Order #' . $order_number . ' is ready for the operations queue.';
                mysqli_stmt_bind_param($follow_stmt, 'iis', $order_id, $user_id, $details);
                mysqli_stmt_execute($follow_stmt);
                mysqli_stmt_close($follow_stmt);
            }

            audit_log($conn, 'order_created', 'order', $order_id, 'Order #' . $order_number . ' created.');
            mysqli_commit($conn);
            header('Location: customer_dashboard.php?order_success=' . urlencode($order_number));
            exit();
        }

        mysqli_rollback($conn);
    }
}
?>


<!doctype html>
<html lang="en">
<head>
    <link rel="icon" href="../favicon.svg" type="image/svg+xml">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>VEYRA — Checkout</title>
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <link rel="stylesheet" href="../assets/css/finishing-touches.css">
</head>
<body>

    <!-- Navigation Bar -->
    <nav class="navbar navbar-premium">
        <div class="container">
            <a class="navbar-brand" href="customer_dashboard.php">VEYRA</a>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <a class="nav-link" href="customer_dashboard.php">Dashboard</a>
                <a class="nav-link" href="shop.php">Shop</a>
                <a class="nav-link" href="cart.php">Cart</a>
                <a class="nav-link" href="my_orders.php">Orders</a>
                <a href="customer_dashboard.php?logout=1" class="btn btn-outline-light btn-sm">Logout</a>
            </div>
        </div>
    </nav>

    <!-- Main Content Area -->
    <main class="container section-padding">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <span class="badge badge-veyra-secondary">CHECKOUT</span>
                <h1 class="mt-2">Complete your order.</h1>
            </div>
            <a href="cart.php" class="btn btn-outline-secondary">Back to Cart</a>
        </div>

        <?php if ($error != ""): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Order Summary Column -->
            <div class="col-lg-7">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Order Summary</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Price</th>
                                        <th>Qty</th>
                                        <th>Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($cartItems as $item): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($item['product_name']); ?></strong>
                                                <div class="small text-muted">ID: <?php echo htmlspecialchars($item['public_product_id']); ?></div>
                                            </td>
                                            <td>PKR <?php echo number_format($item['price'], 2); ?></td>
                                            <td><?php echo $item['quantity']; ?></td>
                                            <td>PKR <?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card p-4">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Current cart total</span>
                        <strong class="product-price">PKR <?php echo number_format($grandTotal, 2); ?></strong>
                    </div>
                    <div class="small text-muted mt-2">Stock and database prices are checked when you place the order.</div>
                </div>
            </div>

            <!-- Payment and Delivery Column -->
            <div class="col-lg-5">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Payment & Delivery</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="checkout.php">
            <input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                            <div class="mb-3">
                                <label for="delivery_type" class="form-label">Delivery Type</label>
                                <select class="form-select" id="delivery_type" name="delivery_type" required>
                                    <option value="">Select Delivery Type</option>
                                    <option value="Standard">Standard</option>
                                    <option value="Express">Express</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="payment_method" class="form-label">Payment Method</label>
                                <select class="form-select" id="payment_method" name="payment_method" required>
                                    <option value="">Select Payment Method</option>
                                    <option value="Credit Card">Credit Card</option>
                                    <option value="Cheque">Cheque</option>
                                    <option value="VPP / Cash on Delivery">VPP / Cash on Delivery</option>
                                </select>
                            </div>

                            <div class="glass-toolbar mb-3">
                                <div class="d-flex justify-content-between">
                                    <span>Grand Total</span>
                                    <strong class="product-price">PKR <?php echo number_format($grandTotal, 2); ?></strong>
                                </div>
                                <div class="small text-muted mt-2">Credit Card and Cheque orders remain pending payment clearance; VPP is settled at delivery.</div>
                            </div>

                            <button type="submit" class="btn btn-primary btn-lg w-100">Place Order Securely</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/app.js"></script>
</body>
</html>