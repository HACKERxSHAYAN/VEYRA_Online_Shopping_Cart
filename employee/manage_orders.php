<?php
require_once __DIR__ . '/../config/db_connect.php';

if (!isset($_SESSION['employee_id']) && (!isset($_SESSION['role']) || $_SESSION['role'] != 'employee')) {
    header('Location: ../login.php');
    exit();
}

$employee_id = isset($_SESSION['employee_id']) ? (int)$_SESSION['employee_id'] : (int)$_SESSION['user_id'];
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
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    $order_id = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;

    if ($action == 'claim' && $order_id > 0) {
        $check = mysqli_query($conn, "SELECT o.id, o.order_number, o.order_status, d.employee_id, d.delivery_status
                                      FROM orders o
                                      LEFT JOIN deliveries d ON d.order_id=o.id
                                      WHERE o.id=$order_id LIMIT 1");
        if ($check && mysqli_num_rows($check) > 0) {
            $order = mysqli_fetch_assoc($check);
            if ($order['order_status'] == 'Pending' || $order['order_status'] == 'Confirmed') {
                if (empty($order['employee_id'])) {
                    $stmt = mysqli_prepare($conn, "UPDATE deliveries SET employee_id=?, delivery_status='Assigned' WHERE order_id=? AND (employee_id IS NULL OR employee_id=0)");
                    if ($stmt) {
                        mysqli_stmt_bind_param($stmt, 'ii', $employee_id, $order_id);
                        $claimed = mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) == 1;
                        mysqli_stmt_close($stmt);
                    } else {
                        $claimed = false;
                    }
                    if ($claimed) {
                        $message = 'Order claimed and assigned to you.';
                        $customer_result = mysqli_query($conn, "SELECT user_id, order_number FROM orders WHERE id=$order_id LIMIT 1");
                        if ($customer_result && mysqli_num_rows($customer_result) > 0) {
                            $customer = mysqli_fetch_assoc($customer_result);
                            add_notification($conn, 'customer', (int)$customer['user_id'], 'Order assigned', 'Order #' . $customer['order_number'] . ' has been assigned to an employee and is being prepared.', 'my_orders.php');
                            add_notification($conn, 'employee', $employee_id, 'Order claimed', 'Order #' . $customer['order_number'] . ' is now assigned to you.', 'manage_orders.php');
                            audit_log($conn, 'order_claimed', 'order', $order_id, 'Employee claimed order #' . $customer['order_number'] . '.');
                        }
                    } else {
                        $error = 'This order was already claimed by another employee. Refresh the queue.';
                    }
                } else {
                    $error = 'This order is already assigned to an employee.';
                }
            } else {
                $error = 'Only pending or confirmed orders can be claimed.';
            }
        } else {
            $error = 'Order not found.';
        }
    }

    if (($action == 'process' || $action == 'dispatch' || $action == 'out_for_delivery' || $action == 'deliver') && $order_id > 0) {
        $check_sql = "SELECT o.id, o.order_number, o.order_status, o.payment_method, p.payment_status, d.employee_id, d.delivery_status
                      FROM orders o
                      LEFT JOIN payments p ON p.order_id=o.id
                      LEFT JOIN deliveries d ON d.order_id=o.id
                      WHERE o.id=$order_id LIMIT 1";
        $check = mysqli_query($conn, $check_sql);
        if ($check && mysqli_num_rows($check) > 0) {
            $order = mysqli_fetch_assoc($check);
            $current = $order['order_status'];
            $new_status = $current;
            $delivery_status = $order['delivery_status'];

            if ((int)$order['employee_id'] !== $employee_id) {
                $error = 'You must claim this order before changing its operational status.';
            } elseif ($action == 'process' && ($current == 'Pending' || $current == 'Confirmed')) {
                $new_status = 'Processing';
                $delivery_status = 'Processing';
            } elseif ($action == 'dispatch' && $current == 'Processing') {
                $payment_ok = false;
                if ($order['payment_method'] == 'VPP / Cash on Delivery' || $order['payment_status'] == 'Cleared' || $order['payment_status'] == 'Completed') {
                    $payment_ok = true;
                }
                if (!$payment_ok) {
                    $error = 'This order cannot be dispatched until its payment is cleared, unless it is VPP / Cash on Delivery.';
                } else {
                    $new_status = 'Dispatched';
                    $delivery_status = 'Dispatched';
                }
            } elseif ($action == 'out_for_delivery' && $current == 'Dispatched') {
                $new_status = 'Out for Delivery';
                $delivery_status = 'Out for Delivery';
            } elseif ($action == 'deliver' && $current == 'Out for Delivery') {
                $new_status = 'Delivered';
                $delivery_status = 'Delivered';
            } elseif ($error == '') {
                $error = 'That status transition is not available for this order.';
            }

            if ($error == '' && $new_status != $current) {
                mysqli_begin_transaction($conn);
                $ok = true;

                $stmt = mysqli_prepare($conn, 'UPDATE orders SET order_status=? WHERE id=? AND order_status=?');
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'sis', $new_status, $order_id, $current);
                    if (!mysqli_stmt_execute($stmt) || mysqli_stmt_affected_rows($stmt) != 1) {
                        $ok = false;
                    }
                    mysqli_stmt_close($stmt);
                } else {
                    $ok = false;
                }

                if ($ok) {
                    $stmt = mysqli_prepare($conn, 'UPDATE deliveries SET employee_id=?, dispatch_date=IF(?="Dispatched" AND dispatch_date IS NULL, CURDATE(), dispatch_date), delivery_date=IF(?="Delivered", CURDATE(), delivery_date), delivery_status=? WHERE order_id=? AND employee_id=?');
                    if ($stmt) {
                        mysqli_stmt_bind_param($stmt, 'isssii', $employee_id, $new_status, $new_status, $delivery_status, $order_id, $employee_id);
                        if (!mysqli_stmt_execute($stmt) || mysqli_stmt_affected_rows($stmt) < 1) {
                            $ok = false;
                        }
                        mysqli_stmt_close($stmt);
                    } else {
                        $ok = false;
                    }
                }

                if ($ok) {
                    add_status_history($conn, $order_id, $current, $new_status, 'Employee updated the order.');
                    $customer_query = mysqli_query($conn, "SELECT user_id, order_number FROM orders WHERE id=$order_id LIMIT 1");
                    if ($customer_query && mysqli_num_rows($customer_query) > 0) {
                        $customer = mysqli_fetch_assoc($customer_query);
                        $notice = 'Order #' . $customer['order_number'] . ' is now ' . $new_status . '.';
                        add_notification($conn, 'customer', (int)$customer['user_id'], 'Order update', $notice, 'my_orders.php');
                        if ($new_status == 'Dispatched') {
                            add_notification($conn, 'employee', $employee_id, 'Dispatch confirmed', 'Order #' . $customer['order_number'] . ' has been dispatched.', 'manage_orders.php');
                        } elseif ($new_status == 'Delivered') {
                            add_notification($conn, 'employee', $employee_id, 'Delivery completed', 'Order #' . $customer['order_number'] . ' has been delivered.', 'manage_orders.php');
                        }
                        audit_log($conn, 'order_status_updated', 'order', $order_id, 'Order #' . $customer['order_number'] . ' changed from ' . $current . ' to ' . $new_status . '.');
                    }
                    mysqli_commit($conn);
                    $message = 'Order updated successfully.';
                } else {
                    mysqli_rollback($conn);
                    $error = 'The order update could not be completed safely.';
                }
            }
        } else {
            $error = 'Order not found.';
        }
    }

    if ($action == 'close_followup') {
        $follow_id = isset($_POST['follow_id']) ? (int)$_POST['follow_id'] : 0;
        if ($follow_id > 0) {
            $stmt = mysqli_prepare($conn, "UPDATE follow_up_requests SET status='Closed', employee_id=? WHERE id=? AND status='Open' AND (employee_id IS NULL OR employee_id=?)");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'iii', $employee_id, $follow_id, $employee_id);
                if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) == 1) {
                    $message = 'Follow-up request closed.';
                } else {
                    $error = 'This follow-up request is no longer available.';
                }
                mysqli_stmt_close($stmt);
            }
        }
    }
}

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$status = isset($_GET['status']) ? trim($_GET['status']) : '';
$view = isset($_GET['view']) ? trim($_GET['view']) : '';
$activeNav = 'queue';
if($status=='Dispatched'){$activeNav='dispatch';} else if($status=='Out for Delivery'){$activeNav='delivery';} else if($status=='Delivered'){$activeNav='delivered';} else if($view=='followups'){$activeNav='followups';}
$search_sql = '';
if ($q != '') {
    $safe_q = mysqli_real_escape_string($conn, $q);
    $search_sql .= " AND (o.order_number LIKE '%$safe_q%' OR u.name LIKE '%$safe_q%' OR u.email LIKE '%$safe_q%')";
}
if ($status != '') {
    $safe_status = mysqli_real_escape_string($conn, $status);
    $search_sql .= " AND o.order_status='$safe_status'";
}

$orders = array();
$order_sql = "SELECT o.id, o.order_number, o.total_amount, o.payment_method, o.order_status, o.order_date,
                     u.name AS customer_name, u.email AS customer_email, d.employee_id, d.delivery_status,
                     p.payment_status
              FROM orders o
              JOIN users u ON u.id=o.user_id
              LEFT JOIN deliveries d ON d.order_id=o.id
              LEFT JOIN payments p ON p.order_id=o.id
              WHERE 1=1 $search_sql
              ORDER BY o.order_date ASC LIMIT 100";
$order_result = mysqli_query($conn, $order_sql);
if ($order_result) {
    while ($row = mysqli_fetch_assoc($order_result)) {
        $orders[] = $row;
    }
}

$followups = array();
$follow_sql = "SELECT f.id, f.order_id, f.request_type, f.priority, f.title, f.details, f.status, f.due_date, o.order_number, u.name AS customer_name
               FROM follow_up_requests f
               LEFT JOIN orders o ON o.id=f.order_id
               LEFT JOIN users u ON u.id=f.customer_id
               WHERE f.status='Open' AND (f.employee_id IS NULL OR f.employee_id=$employee_id)
               ORDER BY CASE f.priority WHEN 'Critical' THEN 1 WHEN 'High' THEN 2 ELSE 3 END, f.created_at ASC LIMIT 20";
$follow_result = mysqli_query($conn, $follow_sql);
if ($follow_result) {
    while ($row = mysqli_fetch_assoc($follow_result)) {
        $followups[] = $row;
    }
}

$notifications = array();
$note_result = mysqli_query($conn, "SELECT id, title, message, link, is_read, created_at FROM notifications WHERE user_type='employee' AND user_id=$employee_id ORDER BY created_at DESC LIMIT 8");
if ($note_result) {
    while ($row = mysqli_fetch_assoc($note_result)) {
        $notifications[] = $row;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <link rel="icon" href="../favicon.svg" type="image/svg+xml">
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>VEYRA — Employee Operations</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="../assets/css/styles.css">
    <link rel="stylesheet" href="../assets/css/finishing-touches.css">
</head>
<body class="dashboard-body">
<div class="dashboard-app">
<aside class="dash-sidebar">
    <div class="dash-brand"><div class="dash-brand-mark">V</div><div><strong>VEYRA</strong><small>EMPLOYEE OPERATIONS</small></div></div>
    <div class="dash-profile"><div class="d-flex align-items-center gap-3"><div class="dash-avatar">VE</div><div><b><?php echo htmlspecialchars(isset($_SESSION['username']) ? $_SESSION['username'] : 'Employee'); ?></b><div class="dash-online mt-1">Online · Operations</div></div></div></div>
    <div class="dash-section-label">Operations</div>
    <nav class="dash-nav">
        <a href="employee_dashboard.php"><span><i class="dash-icon">⌂</i>Command Center</span></a>
        <a class="<?php echo $activeNav=='queue'?'active':''; ?> veyra-glow-link" href="manage_orders.php"><span><i class="dash-icon">▣</i>Order Queue</span><span class="count"><?php echo count($orders); ?></span></a>
        <a class="<?php echo $activeNav=='dispatch'?'active':''; ?> veyra-glow-link" href="manage_orders.php?status=Dispatched"><span><i class="dash-icon">➤</i>Dispatch Center</span></a>
        <a class="<?php echo $activeNav=='delivery'?'active':''; ?> veyra-glow-link" href="manage_orders.php?status=Out+for+Delivery"><span><i class="dash-icon">➜</i>Delivery Updates</span></a>
        <a class="<?php echo $activeNav=='delivered'?'active':''; ?> veyra-glow-link" href="manage_orders.php?status=Delivered"><span><i class="dash-icon">✓</i>Delivered</span></a>
    </nav>
    <div class="dash-section-label">Follow-up</div>
    <nav class="dash-nav">
        <a class="<?php echo $activeNav=='followups'?'active':''; ?> veyra-glow-link" href="manage_orders.php?view=followups"><span><i class="dash-icon">!</i>Follow-Up Requests</span><span class="count"><?php echo count($followups); ?></span></a>
        <a href="profile.php"><span><i class="dash-icon">⚙</i>Profile & Security</span></a>
        <a href="employee_dashboard.php?logout=1"><span><i class="dash-icon">↪</i>Sign Out</span></a>
    </nav>
</aside>
<main class="dash-main">
<header class="dash-topbar"><div><button class="dash-menu-btn d-lg-none">☰</button></div><div class="d-flex gap-2 align-items-center"><span class="small text-muted">Operational workspace</span></div></header>
<section class="dash-content">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div><span class="badge badge-veyra-secondary">ORDER OPERATIONS</span><h1 class="mt-2">Employee Order Queue</h1><p class="text-muted mb-0">Process, dispatch and deliver orders without administrative privileges.</p></div>
        <a href="employee_dashboard.php" class="btn btn-outline-secondary">Back to Command Center</a>
    </div>
    <?php if ($message != ''): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
    <?php if ($error != ''): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

    <div class="card p-3 mb-4">
        <form method="GET" action="manage_orders.php" class="row g-2 align-items-end">
            <div class="col-lg-6"><label class="form-label">Search order/customer</label><input class="form-control" name="q" value="<?php echo htmlspecialchars($q); ?>" placeholder="Order number, name or email"></div>
            <div class="col-md-4 col-lg-3"><label class="form-label">Status</label><select class="form-select" name="status"><option value="">All statuses</option><option value="Confirmed" <?php echo $status=='Confirmed'?'selected':''; ?>>Confirmed</option><option value="Pending" <?php echo $status=='Pending'?'selected':''; ?>>Pending</option><option value="Processing" <?php echo $status=='Processing'?'selected':''; ?>>Processing</option><option value="Dispatched" <?php echo $status=='Dispatched'?'selected':''; ?>>Dispatched</option><option value="Out for Delivery" <?php echo $status=='Out for Delivery'?'selected':''; ?>>Out for Delivery</option><option value="Delivered" <?php echo $status=='Delivered'?'selected':''; ?>>Delivered</option></select></div>
            <div class="col-md-4 col-lg-3 d-flex gap-2"><button class="btn btn-primary flex-grow-1">Filter</button><a class="btn btn-outline-secondary" href="manage_orders.php">Reset</a></div>
        </form>
    </div>

    <div class="card p-0 overflow-hidden">
        <div class="card-header d-flex justify-content-between align-items-center"><h5 class="mb-0">Operational queue</h5><span class="small text-muted">Maximum 100 records</span></div>
        <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Order</th><th>Customer</th><th>Payment</th><th>Status</th><th>Delivery</th><th>Assignment</th><th>Action</th></tr></thead><tbody>
        <?php if (count($orders)==0): ?><tr><td colspan="7" class="text-center text-muted py-5">No operational orders found.</td></tr><?php else: foreach($orders as $o): ?>
            <tr>
                <td><strong>#<?php echo htmlspecialchars($o['order_number']); ?></strong><div class="small text-muted"><?php echo htmlspecialchars($o['order_date']); ?></div></td>
                <td><?php echo htmlspecialchars($o['customer_name']); ?><div class="small text-muted"><?php echo htmlspecialchars($o['customer_email']); ?></div></td>
                <td><?php echo htmlspecialchars($o['payment_method']); ?><div class="small text-muted"><?php echo htmlspecialchars($o['payment_status'] ?: 'Not recorded'); ?></div></td>
                <td><span class="badge badge-veyra-secondary"><?php echo htmlspecialchars($o['order_status']); ?></span></td>
                <td><?php echo htmlspecialchars($o['delivery_status'] ?: 'Pending Dispatch'); ?></td>
                <td><?php echo ((int)$o['employee_id'] === $employee_id) ? '<span class="text-success">Assigned to me</span>' : (($o['employee_id']) ? 'Another employee' : 'Unassigned'); ?></td>
                <td><div class="action-stack">
                    <?php if (!$o['employee_id'] || (int)$o['employee_id'] === $employee_id): ?>
                        <?php if (!$o['employee_id']): ?><form method="POST">
            <input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
<input type="hidden" name="action" value="claim"><input type="hidden" name="order_id" value="<?php echo $o['id']; ?>"><button class="btn btn-sm btn-outline-secondary">Claim</button></form><?php endif; ?>
                        <?php if ($o['order_status']=='Pending' || $o['order_status']=='Confirmed'): ?><form method="POST">
            <input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
<input type="hidden" name="action" value="process"><input type="hidden" name="order_id" value="<?php echo $o['id']; ?>"><button class="btn btn-sm btn-primary">Process</button></form><?php endif; ?>
                        <?php if ($o['order_status']=='Processing' || $o['order_status']=='Pending' || $o['order_status']=='Confirmed'): ?><form method="POST">
            <input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
<input type="hidden" name="action" value="dispatch"><input type="hidden" name="order_id" value="<?php echo $o['id']; ?>"><button class="btn btn-sm btn-outline-primary">Dispatch</button></form><?php endif; ?>
                        <?php if ($o['order_status']=='Dispatched' || $o['order_status']=='Shipped'): ?><form method="POST">
            <input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
<input type="hidden" name="action" value="out_for_delivery"><input type="hidden" name="order_id" value="<?php echo $o['id']; ?>"><button class="btn btn-sm btn-outline-primary">Out for Delivery</button></form><?php endif; ?>
                        <?php if ($o['order_status']=='Out for Delivery' || $o['order_status']=='Dispatched' || $o['order_status']=='Shipped'): ?><form method="POST">
            <input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
<input type="hidden" name="action" value="deliver"><input type="hidden" name="order_id" value="<?php echo $o['id']; ?>"><button class="btn btn-sm btn-outline-success">Delivered</button></form><?php endif; ?>
                    <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; endif; ?></tbody></table></div>
    </div>

    <div class="row g-4 mt-2">
        <div class="col-lg-7"><div class="card h-100"><div class="card-header"><h5 class="mb-0">Follow-Up Requests</h5></div><div class="card-body"><div class="activity-list">
            <?php if(count($followups)==0): ?><div class="text-muted">No open follow-up requests.</div><?php else: foreach($followups as $f): ?><div class="activity-item"><div class="activity-icon">!</div><div><div class="activity-title"><?php echo htmlspecialchars($f['title']); ?></div><div class="activity-sub"><?php echo htmlspecialchars($f['order_number'] ? '#'.$f['order_number'].' · ' : ''); echo htmlspecialchars($f['details']); ?></div></div><div><form method="POST">
            <input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
<input type="hidden" name="action" value="close_followup"><input type="hidden" name="follow_id" value="<?php echo $f['id']; ?>"><button class="btn btn-sm btn-outline-secondary">Close</button></form></div></div><?php endforeach; endif; ?>
        </div></div></div></div>
        <div class="col-lg-5"><div class="card h-100"><div class="card-header"><h5 class="mb-0">My Notifications</h5></div><div class="card-body"><div class="activity-list">
            <?php if(count($notifications)==0): ?><div class="text-muted">No new notifications.</div><?php else: foreach($notifications as $n): ?><div class="activity-item"><div class="activity-icon">🔔</div><div><div class="activity-title"><?php echo htmlspecialchars($n['title']); ?></div><div class="activity-sub"><?php echo htmlspecialchars($n['message']); ?></div></div></div><?php endforeach; endif; ?>
        </div></div></div></div>
    </div>
</section>
<footer class="dash-footer"><span>VEYRA Employee Operations · <?php echo date('Y'); ?></span><span>Process accurately. Deliver on time.</span></footer>
</main></div>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script><script src="../assets/js/dashboard.js"></script><script src="../assets/js/app.js"></script>
</body></html>
