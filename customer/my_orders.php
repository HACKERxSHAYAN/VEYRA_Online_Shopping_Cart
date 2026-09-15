<?php
require_once __DIR__ . '/../config/db_connect.php';

if (!isset($_SESSION['customer_id']) && (!isset($_SESSION['role']) || $_SESSION['role'] != 'customer')) {
    header('Location: ../login.php');
    exit();
}

$user_id = isset($_SESSION['customer_id']) ? (int)$_SESSION['customer_id'] : (int)$_SESSION['user_id'];
$message = '';
$error = '';

if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header('Location: ../login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    verify_csrf();

    if (isset($_POST['cancel_id'])) {
        $cancel_id = (int)$_POST['cancel_id'];
        mysqli_begin_transaction($conn);
        $ok = true;
        $current = '';
        $order_number = '';

        $stmt = mysqli_prepare($conn, 'SELECT id, order_number, order_status FROM orders WHERE id=? AND user_id=? LIMIT 1 FOR UPDATE');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'ii', $cancel_id, $user_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $order = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);
        } else {
            $order = null;
        }

        if (!$order) {
            $ok = false;
            $error = 'Order not found.';
        } elseif ($order['order_status'] != 'Pending') {
            $ok = false;
            $error = 'An order can only be cancelled before dispatch.';
        } else {
            $current = $order['order_status'];
            $order_number = $order['order_number'];
            $item_result = mysqli_query($conn, "SELECT product_id, quantity FROM order_items WHERE order_id=$cancel_id FOR UPDATE");
            if ($item_result) {
                while ($item = mysqli_fetch_assoc($item_result)) {
                    $pid = (int)$item['product_id'];
                    $qty = (int)$item['quantity'];
                    $stmt = mysqli_prepare($conn, 'UPDATE products SET stock=stock+? WHERE id=?');
                    if (!$stmt) { $ok=false; break; }
                    mysqli_stmt_bind_param($stmt, 'ii', $qty, $pid);
                    if (!mysqli_stmt_execute($stmt)) { $ok=false; }
                    mysqli_stmt_close($stmt);
                    if (!$ok) { break; }
                }
            } else {
                $ok = false;
            }

            if ($ok) {
                $stmt = mysqli_prepare($conn, "UPDATE orders SET order_status='Cancelled' WHERE id=? AND user_id=? AND order_status='Pending'");
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'ii', $cancel_id, $user_id);
                    if (!mysqli_stmt_execute($stmt) || mysqli_stmt_affected_rows($stmt) != 1) { $ok=false; }
                    mysqli_stmt_close($stmt);
                } else { $ok=false; }
            }

            if ($ok) {
                $stmt = mysqli_prepare($conn, "UPDATE payments SET payment_status='Cancelled' WHERE order_id=? AND payment_status NOT IN ('Completed','Cleared','Pay on Delivery')");
                if ($stmt) { mysqli_stmt_bind_param($stmt, 'i', $cancel_id); mysqli_stmt_execute($stmt); mysqli_stmt_close($stmt); }
                mysqli_query($conn, "UPDATE deliveries SET delivery_status='Cancelled' WHERE order_id=$cancel_id");
                add_status_history($conn, $cancel_id, $current, 'Cancelled', 'Customer cancelled the order before dispatch.');
                add_notification($conn, 'customer', $user_id, 'Order cancelled', 'Order #' . $order_number . ' has been cancelled.', 'my_orders.php');
                audit_log($conn, 'order_cancelled', 'order', $cancel_id, 'Customer cancelled order #' . $order_number . '.');
                mysqli_commit($conn);
                $message = 'Order cancelled and stock restored.';
            } else {
                mysqli_rollback($conn);
                if ($error == '') { $error = 'Unable to cancel the order safely.'; }
            }
        }
        if (!$ok) { mysqli_rollback($conn); }
    }

    if (isset($_POST['reorder_id'])) {
        $reorder_id = (int)$_POST['reorder_id'];
        $items = mysqli_query($conn, "SELECT oi.product_id, oi.quantity, p.stock FROM order_items oi JOIN orders o ON o.id=oi.order_id JOIN products p ON p.id=oi.product_id WHERE oi.order_id=$reorder_id AND o.user_id=$user_id");
        if ($items) {
            $cart_id = 0;
            $cart = mysqli_query($conn, "SELECT id FROM cart WHERE user_id=$user_id LIMIT 1");
            if ($cart && mysqli_num_rows($cart)>0) { $cart_id=(int)mysqli_fetch_assoc($cart)['id']; }
            else { mysqli_query($conn, "INSERT INTO cart (user_id) VALUES ($user_id)"); $cart_id=mysqli_insert_id($conn); }
            $added = 0;
            while ($item=mysqli_fetch_assoc($items)) {
                $qty=(int)$item['quantity']; $stock=(int)$item['stock'];
                if ($qty>$stock) { $qty=$stock; }
                if ($qty<=0) { continue; }
                $pid=(int)$item['product_id'];
                $existing= mysqli_query($conn, "SELECT id, quantity FROM cart_items WHERE cart_id=$cart_id AND product_id=$pid LIMIT 1");
                if ($existing && mysqli_num_rows($existing)>0) {
                    $ci=mysqli_fetch_assoc($existing); $new_qty=(int)$ci['quantity']+$qty; if($new_qty>$stock){$new_qty=$stock;}
                    mysqli_query($conn, "UPDATE cart_items SET quantity=$new_qty WHERE id=".(int)$ci['id']);
                } else {
                    mysqli_query($conn, "INSERT INTO cart_items (cart_id, product_id, quantity) VALUES ($cart_id, $pid, $qty)");
                }
                $added++;
            }
            $message = $added>0 ? 'Available items were added to your cart for another purchase.' : 'The products from that order are no longer available.';
        } else { $error='The selected order could not be found.'; }
    }
}

$order_search = isset($_GET['q']) ? trim($_GET['q']) : '';
$search = '';
if ($order_search != '') {
    $safe = mysqli_real_escape_string($conn, $order_search);
    $search = " AND (o.order_number LIKE '%$safe%' OR o.payment_method LIKE '%$safe%' OR o.order_status LIKE '%$safe%')";
}

$orders = array();
$orders_result = mysqli_query($conn, "SELECT o.id, o.order_number, o.delivery_type, o.total_amount, o.payment_method, o.order_status, o.order_date, p.payment_status FROM orders o LEFT JOIN payments p ON p.order_id=o.id WHERE o.user_id=$user_id $search ORDER BY o.order_date DESC");
if ($orders_result) { while ($row=mysqli_fetch_assoc($orders_result)) { $orders[]=$row; } }

$orderItems=array(); $deliveries=array(); $histories=array();
foreach($orders as $order) {
    $oid=(int)$order['id'];
    $items_result=mysqli_query($conn, "SELECT oi.quantity, oi.price, p.product_name FROM order_items oi JOIN products p ON p.id=oi.product_id WHERE oi.order_id=$oid");
    if($items_result){ while($item=mysqli_fetch_assoc($items_result)){ $orderItems[$oid][]=$item; } }
    $del_result=mysqli_query($conn, "SELECT dispatch_date, delivery_date, delivery_status FROM deliveries WHERE order_id=$oid ORDER BY id DESC LIMIT 1");
    if($del_result && mysqli_num_rows($del_result)>0){ $deliveries[$oid]=mysqli_fetch_assoc($del_result); }
    $hist_result=mysqli_query($conn, "SELECT old_status, new_status, created_at FROM order_status_history WHERE order_id=$oid ORDER BY created_at ASC LIMIT 12");
    if($hist_result){ while($h=mysqli_fetch_assoc($hist_result)){ $histories[$oid][]=$h; } }
}
?>

<!doctype html>
<html lang="en">
<head>
    <link rel="icon" href="../favicon.svg" type="image/svg+xml">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>VEYRA — My Orders</title>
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
                <a class="nav-link active" href="my_orders.php">Orders</a>
                <a class="btn btn-outline-light btn-sm" href="customer_dashboard.php?logout=1">Logout</a>
            </div>
        </div>
    </nav>

    <!-- Main Section Container -->
    <main class="container section-padding">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <span class="badge badge-veyra-secondary">PURCHASE JOURNEY</span>
                <h1 class="mt-2">My Orders</h1>
            </div>
            <a href="customer_dashboard.php" class="btn btn-outline-secondary">Back to Dashboard</a>
        </div>

        <?php if ($message != ""): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <?php if ($error != ""): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (count($orders) == 0): ?>
            <div class="alert alert-info text-center">You have not placed any orders yet.</div>
        <?php else: ?>
            <?php foreach ($orders as $order): ?>
                <?php 
                    $oid = $order['id'];
                    $status = $order['order_status'];

                    // Calculate progress stage with basic if-else
                    $stage = 1; // Pending
                    if ($status == "Processing" || $status == "Confirmed") {
                        $stage = 2;
                    } else if ($status == "Dispatched" || $status == "Shipped") {
                        $stage = 3;
                    } else if ($status == "Delivered") {
                        $stage = 4;
                    } else if ($status == "Cancelled") {
                        $stage = 0;
                    }

                    $delivery = isset($deliveries[$oid]) ? $deliveries[$oid] : null;
                ?>
                <section class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <strong>Order #<?php echo htmlspecialchars($order['order_number']); ?></strong>
                            <div class="small text-muted"><?php echo htmlspecialchars($order['order_date']); ?></div>
                        </div>
                        <div>
                            <span class="badge badge-veyra-<?php echo ($status == 'Cancelled' ? 'danger' : ($stage >= 4 ? 'primary' : 'secondary')); ?> me-2">
                                <?php echo htmlspecialchars($status); ?>
                            </span>
                            <?php if ($status == 'Pending'): ?>
                                <form method="POST" action="my_orders.php" class="d-inline" onsubmit="return confirm('Cancel this pending order?')">
            <input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                                    <input type="hidden" name="cancel_id" value="<?php echo $oid; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Cancel</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-4"><strong>Payment:</strong> <?php echo htmlspecialchars($order['payment_method']); ?></div>
                            <div class="col-md-4"><strong>Delivery:</strong> <?php echo htmlspecialchars($order['delivery_type']); ?></div>
                            <div class="col-md-4"><strong>Total:</strong> PKR <?php echo number_format($order['total_amount'], 2); ?></div>
                        </div>

                        <?php if ($status != 'Cancelled' && $stage > 0): ?>
                            <div class="glass-toolbar mb-4">
                                <div class="d-flex justify-content-between small text-muted mb-2">
                                    <span>Order Placed</span>
                                    <span>Processing</span>
                                    <span>Dispatched</span>
                                    <span>Delivered</span>
                                </div>
                                <div class="progress-track" style="max-width:none">
                                    <div class="progress-fill" style="width:<?php echo ($stage / 4) * 100; ?>%"></div>
                                </div>
                                <div class="row g-2 text-center mt-3 small">
                                    <div class="col-3"><b>✓</b><div>Placed</div></div>
                                    <div class="col-3"><span><?php echo $stage >= 2 ? '✓' : '•'; ?></span><div>Processing</div></div>
                                    <div class="col-3"><span><?php echo $stage >= 3 ? '✓' : '•'; ?></span><div>Dispatch</div></div>
                                    <div class="col-3"><span><?php echo $stage >= 4 ? '✓' : '•'; ?></span><div>Delivered</div></div>
                                </div>

                                <?php if ($delivery != null): ?>
                                    <div class="small text-muted mt-3">
                                        Dispatch: <?php echo htmlspecialchars($delivery['dispatch_date'] != "" ? $delivery['dispatch_date'] : 'Pending'); ?> · 
                                        Delivery: <?php echo htmlspecialchars($delivery['delivery_date'] != "" ? $delivery['delivery_date'] : 'Pending'); ?> · 
                                        Status: <?php echo htmlspecialchars($delivery['delivery_status'] != "" ? $delivery['delivery_status'] : 'Pending'); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <?php if (isset($histories[$oid]) && count($histories[$oid]) > 0): ?>
                                <div class="glass-toolbar mb-4">
                                    <div class="small text-muted mb-2"><strong>Status History</strong></div>
                                    <div class="activity-list">
                                        <?php foreach ($histories[$oid] as $history): ?>
                                            <div class="activity-item">
                                                <div class="activity-icon">✓</div>
                                                <div><div class="activity-title"><?php echo htmlspecialchars($history['new_status']); ?></div><div class="activity-sub"><?php echo htmlspecialchars($history['created_at']); ?><?php echo $history['old_status'] != '' ? ' · from ' . htmlspecialchars($history['old_status']) : ''; ?></div></div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>

                        <!-- Order Items Table -->
                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Qty</th>
                                        <th>Price</th>
                                        <th>Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (isset($orderItems[$oid])): ?>
                                        <?php foreach ($orderItems[$oid] as $item): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                                                <td><?php echo $item['quantity']; ?></td>
                                                <td>PKR <?php echo number_format($item['price'], 2); ?></td>
                                                <td>PKR <?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Action Buttons -->
                        <div class="d-flex gap-2 mt-3">
                            <form method="POST" action="my_orders.php">
            <input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                                <input type="hidden" name="reorder_id" value="<?php echo $oid; ?>">
                                <button type="submit" class="btn btn-outline-secondary">Buy Again</button>
                            </form>
                            <a class="btn btn-outline-secondary" href="feedback_return.php?order=<?php echo $oid; ?>">Return / Feedback</a>
                        </div>
                    </div>
                </section>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>

    <!-- App Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/app.js"></script>
</body>
</html>