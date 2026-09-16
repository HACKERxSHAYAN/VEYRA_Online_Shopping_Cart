<?php
require_once __DIR__ . '/../config/db_connect.php';

// Start session for admin login management

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] == "" || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Handle logout request
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: ../login.php");
    exit();
}


// 1. Total Products Count
$products = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM products");
if ($res) {
    $row = mysqli_fetch_assoc($res);
    $products = $row['total'];
}

// 2. Total Orders Count
$orders = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders");
if ($res) {
    $row = mysqli_fetch_assoc($res);
    $orders = $row['total'];
}

// 3. Customers Count
$customers = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE role='customer'");
if ($res) {
    $row = mysqli_fetch_assoc($res);
    $customers = $row['total'];
}

// 4. Employees Count
$employees = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM employees");
if ($res) {
    $row = mysqli_fetch_assoc($res);
    $employees = $row['total'];
}

// 5. Total Revenue Sales
$sales = 0;
$res = mysqli_query($conn, "SELECT SUM(total_amount) AS total FROM orders WHERE order_status != 'Cancelled' AND order_status != 'Returned'");
if ($res) {
    $row = mysqli_fetch_assoc($res);
    if ($row['total'] != null) {
        $sales = $row['total'];
    }
}

// 6. Today's Revenue Sales
$todaySales = 0;
$res = mysqli_query($conn, "SELECT SUM(total_amount) AS total FROM orders WHERE DATE(order_date)=CURDATE() AND order_status != 'Cancelled' AND order_status != 'Returned'");
if ($res) {
    $row = mysqli_fetch_assoc($res);
    if ($row['total'] != null) {
        $todaySales = $row['total'];
    }
}

// 7. Pending Orders Count
$pending = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders WHERE order_status='Pending'");
if ($res) {
    $row = mysqli_fetch_assoc($res);
    $pending = $row['total'];
}

// 8. Processing Orders Count
$processing = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders WHERE order_status='Processing' OR order_status='Confirmed'");
if ($res) {
    $row = mysqli_fetch_assoc($res);
    $processing = $row['total'];
}

// 9. Dispatched Orders Count
$dispatched = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders WHERE order_status='Dispatched' OR order_status='Shipped'");
if ($res) {
    $row = mysqli_fetch_assoc($res);
    $dispatched = $row['total'];
}

// 10. Delivered Orders Count
$delivered = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders WHERE order_status='Delivered'");
if ($res) {
    $row = mysqli_fetch_assoc($res);
    $delivered = $row['total'];
}

// 11. Cancelled Orders Count
$cancelled = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders WHERE order_status='Cancelled' OR order_status='Returned'");
if ($res) {
    $row = mysqli_fetch_assoc($res);
    $cancelled = $row['total'];
}

// 12. Low Stock Count
$lowStock = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM products WHERE stock <= 5");
if ($res) {
    $row = mysqli_fetch_assoc($res);
    $lowStock = $row['total'];
}

// 13. Pending Return Requests Count
$returnOpen = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM returns WHERE status IN ('Requested','Under Inspection','Refund/Replacement Approved','Pending','Approved')");
if ($res) {
    $row = mysqli_fetch_assoc($res);
    $returnOpen = $row['total'];
}

// 14. Total Feedback Count
$feedbackCount = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM feedback");
if ($res) {
    $row = mysqli_fetch_assoc($res);
    $feedbackCount = $row['total'];
}

// Calculate Average Order Value
$avgOrder = 0;
if ($orders > 0) {
    $avgOrder = $sales / $orders;
}

// 15. Fetch Recent 8 Orders
$recentOrders = array();
$res = mysqli_query($conn, "SELECT o.id, o.order_number, o.total_amount, o.order_status, o.order_date, u.name AS customer_name, u.email AS customer_email FROM orders o LEFT JOIN users u ON u.id=o.user_id ORDER BY o.order_date DESC LIMIT 8");
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $cust = "Guest";
        if ($row['customer_name'] != "") {
            $cust = $row['customer_name'];
        } else if ($row['customer_email'] != "") {
            $cust = $row['customer_email'];
        }
        $row['customer'] = $cust;
        $recentOrders[] = $row;
    }
}

// 16. Fetch Top 5 Products by Sales
$topProducts = array();
$res = mysqli_query($conn, "SELECT p.product_name, SUM(oi.quantity) AS qty, SUM(oi.quantity * oi.price) AS revenue FROM order_items oi JOIN products p ON p.id=oi.product_id GROUP BY p.id, p.product_name ORDER BY revenue DESC LIMIT 5");
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $topProducts[] = $row;
    }
}

// 17. Fetch Low Stock Products
$lowProducts = array();
$res = mysqli_query($conn, "SELECT product_name, stock, price FROM products WHERE stock <= 5 ORDER BY stock ASC LIMIT 5");
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $lowProducts[] = $row;
    }
}

// 18. Fetch Newest Registered Customers
$recentCustomers = array();
$res = mysqli_query($conn, "SELECT name, email FROM users WHERE role='customer' ORDER BY id DESC LIMIT 5");
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $recentCustomers[] = $row;
    }
}

$displayName = 'VEYRA Admin';
$followupCount=0;
$res=mysqli_query($conn, "SELECT COUNT(*) AS total FROM follow_up_requests WHERE status='Open'"); if($res){$row=mysqli_fetch_assoc($res);$followupCount=(int)$row['total'];}
$unreadAdmin=0;
$adminNotes=array();
$admin_user_id=(int)$_SESSION['user_id'];
$noteRes=mysqli_query($conn, "SELECT title,message,created_at FROM notifications WHERE user_type='admin' AND user_id=$admin_user_id ORDER BY created_at DESC LIMIT 6");
if($noteRes){while($row=mysqli_fetch_assoc($noteRes)){$adminNotes[]=$row;$unreadAdmin++;}}

?>
<!doctype html>
<html lang="en">
<head>
    <link rel="icon" href="../favicon.svg" type="image/svg+xml">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>VEYRA — Admin Command Center</title>
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <link rel="stylesheet" href="../assets/css/finishing-touches.css">
</head>
<body class="dashboard-body">

<div class="dashboard-app">

    <!-- Sidebar Navigation -->
    <aside class="dash-sidebar">
        <div class="dash-brand">
            <div class="dash-brand-mark">V</div>
            <div>
                <strong>VEYRA</strong>
                <small>ADMIN COMMAND CENTER</small>
            </div>
        </div>

        <div class="dash-profile">
            <div class="d-flex align-items-center gap-3">
                <div class="dash-avatar">VA</div>
                <div>
                    <b><?php echo htmlspecialchars($displayName); ?></b>
                    <div class="dash-online mt-1">Online · Super Admin</div>
                </div>
            </div>
        </div>

        <div class="dash-section-label">Overview</div>
        <nav class="dash-nav">
            <a class="active" href="admin_dashboard.php"><span><i class="dash-icon">⌂</i>Command Center</span><span class="count">LIVE</span></a>
            <a href="view_records.php"><span><i class="dash-icon">◈</i>Analytics & Records</span></a>
            <a href="manage_orders.php"><span><i class="dash-icon">▣</i>Orders</span><span class="count"><?php echo $pending; ?></span></a>
        </nav>

        <div class="dash-section-label">Commerce</div>
        <nav class="dash-nav">
            <a href="manage_products.php"><span><i class="dash-icon">◇</i>Products</span><span class="count"><?php echo $lowStock; ?></span></a>
            <a href="view_customers.php"><span><i class="dash-icon">◎</i>Customers</span></a>
            <a href="manage_employees.php"><span><i class="dash-icon">♙</i>Employees</span></a>
            <a href="view_records.php"><span><i class="dash-icon">▤</i>Payments & Records</span></a>
        </nav>

        <div class="dash-section-label">Experience</div>
        <nav class="dash-nav">
            <a href="manage_faq.php"><span><i class="dash-icon">?</i>FAQ Management</span></a>
            <a href="../faq.php"><span><i class="dash-icon">?</i>FAQ Center</span></a>
            <a href="../contact.php"><span><i class="dash-icon">✉</i>Contact Inbox</span></a>
            <a href="../index.php"><span><i class="dash-icon">↗</i>View Storefront</span></a>
        </nav>

        <div class="dash-section-label">Account</div>
        <nav class="dash-nav">
            <a href="admin_dashboard.php?logout=1"><span><i class="dash-icon">↪</i>Sign Out</span></a>
        </nav>
    </aside>

    <!-- Main Command Center View -->
    <main class="dash-main">
        <header class="dash-topbar">
            <button class="dash-top-btn dash-menu-btn" type="button">☰</button>
            <div class="dash-search">
                <span class="search-symbol">⌕</span>
                <input class="form-control" type="search" placeholder="Search orders, customers, products…">
            </div>
            <div class="dash-top-actions">
                <button class="dash-top-btn" data-action="command" title="Command palette">⌘</button>
                <button class="dash-top-btn" data-action="refresh" title="Refresh">↻</button>
                <button class="dash-top-btn" data-action="theme" title="Soft mode">◐</button>
                <div class="dash-user-chip">
                    <div class="mini-avatar">VA</div>
                    <span>Admin</span>
                </div>
            </div>
        </header>

        <section class="dash-page-head">
            <div>
                <div class="dash-breadcrumb">Veyra / Control Center</div>
                <h1>Good evening, Admin.</h1>
                <p>Your complete commerce cockpit — revenue, orders, people, inventory and operations at a glance.</p>
            </div>
            <div class="dash-actions">
                <a href="manage_products.php" class="btn btn-primary">＋ Add Product</a>
                <a href="manage_orders.php" class="btn btn-outline-secondary">View Orders</a>
            </div>
        </section>

        <!-- KPI Metrics Grid -->
        <div class="kpi-grid">
            <div class="dash-kpi">
                <div class="kpi-top"><span class="kpi-label">Total Revenue</span><span class="kpi-icon">₨</span></div>
                <div class="kpi-number">₨ <?php echo number_format($sales, 0); ?></div>
                <div class="kpi-foot"><span class="trend-up">↑ <?php echo number_format($todaySales, 0); ?></span> today</div>
            </div>

            <div class="dash-kpi">
                <div class="kpi-top"><span class="kpi-label">Orders</span><span class="kpi-icon">▣</span></div>
                <div class="kpi-number count-up" data-value="<?php echo $orders; ?>">0</div>
                <div class="kpi-foot"><span class="trend-up"><?php echo $pending; ?></span> pending attention</div>
            </div>

            <div class="dash-kpi">
                <div class="kpi-top"><span class="kpi-label">Customers</span><span class="kpi-icon">◎</span></div>
                <div class="kpi-number count-up" data-value="<?php echo $customers; ?>">0</div>
                <div class="kpi-foot">Average order ₨ <?php echo number_format($avgOrder, 0); ?></div>
            </div>

            <div class="dash-kpi">
                <div class="kpi-top"><span class="kpi-label">Inventory Risk</span><span class="kpi-icon">!</span></div>
                <div class="kpi-number"><?php echo $lowStock; ?></div>
                <div class="kpi-foot"><span class="trend-down">Low stock</span> products</div>
            </div>
        </div>

        <!-- Health & Status Grid -->
        <div class="dash-grid">
            <section class="dash-panel">
                <div class="dash-panel-head">
                    <div>
                        <h3>Order Health</h3>
                        <small>Current operational mix</small>
                    </div>
                    <a href="manage_orders.php" class="btn btn-sm btn-outline-secondary">Open</a>
                </div>
                <div class="dash-panel-body">
                    <div class="status-list">
                        <?php 
                            $status_array = array(
                                array("Pending", $pending, "status-pending"),
                                array("Processing", $processing, "status-processing"),
                                array("Dispatched", $dispatched, "status-processing"),
                                array("Delivered", $delivered, "status-success"),
                                array("Cancelled", $cancelled, "status-danger")
                            );

                            foreach ($status_array as $st) {
                                $pct = 0;
                                if ($orders > 0) {
                                    $pct = ($st[1] / $orders) * 100;
                                    if ($pct > 100) { $pct = 100; }
                                }
                        ?>
                                <div class="status-row">
                                    <div class="status-meta"><span class="status-dot"></span><?php echo $st[0]; ?></div>
                                    <div class="progress-track"><div class="progress-fill" style="width:<?php echo $pct; ?>%"></div></div>
                                    <b><?php echo number_format($st[1]); ?></b>
                                </div>
                        <?php } ?>
                    </div>
                    <hr class="border-secondary opacity-25">
                    <div class="d-flex justify-content-between small">
                        <span class="text-muted">Returns awaiting review</span>
                        <b class="text-warning"><?php echo $returnOpen; ?></b>
                    </div>
                    <div class="d-flex justify-content-between small mt-2">
                        <span class="text-muted">Feedback received</span>
                        <b><?php echo $feedbackCount; ?></b>
                    </div>
                </div>
            </section>
        </div>

        <section class="dash-panel mt-4">
            <div class="dash-panel-head"><div><h3>Operations Follow-Up</h3><small>Open operational requests and admin alerts</small></div><a href="manage_orders.php" class="btn btn-sm btn-outline-secondary">Open Orders</a></div>
            <div class="dash-panel-body"><div class="row g-3"><div class="col-md-4"><div class="kpi-card"><div class="kpi-value"><?php echo $followupCount; ?></div><small class="text-muted">Open follow-ups</small></div></div><div class="col-md-4"><div class="kpi-card"><div class="kpi-value"><?php echo $unreadAdmin; ?></div><small class="text-muted">Recent admin alerts</small></div></div><div class="col-md-4"><div class="kpi-card"><div class="kpi-value"><?php echo $returnOpen; ?></div><small class="text-muted">Returns awaiting review</small></div></div></div></div>
        </section>

        <!-- Recent Orders & Top Products Grid -->
        <div class="dash-grid-3">
            <section class="dash-panel">
                <div class="dash-panel-head">
                    <div>
                        <h3>Recent Orders</h3>
                        <small>Latest commerce activity</small>
                    </div>
                    <a href="manage_orders.php" class="btn btn-sm btn-outline-secondary">All orders</a>
                </div>
                <div class="dash-panel-body p-0">
                    <div class="table-responsive border-0 shadow-none">
                        <table id="ordersTable" class="data-table">
                            <thead>
                                <tr>
                                    <th>Order</th>
                                    <th>Customer</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($recentOrders) == 0): ?>
                                    <tr><td colspan="5" class="text-center text-muted py-5">No orders yet.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($recentOrders as $o): ?>
                                        <?php 
                                            $st_val = $o['order_status'];
                                            $cls = "status-pending";
                                            if ($st_val == "Delivered") {
                                                $cls = "status-success";
                                            } else if ($st_val == "Cancelled") {
                                                $cls = "status-danger";
                                            } else if ($st_val == "Processing" || $st_val == "Dispatched" || $st_val == "Shipped") {
                                                $cls = "status-processing";
                                            }

                                            $ord_num = $o['id'];
                                            if ($o['order_number'] != "") {
                                                $ord_num = $o['order_number'];
                                            }
                                        ?>
                                        <tr>
                                            <td><b>#<?php echo htmlspecialchars($ord_num); ?></b></td>
                                            <td><?php echo htmlspecialchars($o['customer']); ?></td>
                                            <td>₨<?php echo number_format($o['total_amount'], 0); ?></td>
                                            <td><span class="status-pill <?php echo $cls; ?>"><?php echo htmlspecialchars($st_val); ?></span></td>
                                            <td><?php echo date('d M', strtotime($o['order_date'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <section class="dash-panel">
                <div class="dash-panel-head">
                    <div>
                        <h3>Top Products</h3>
                        <small>By generated revenue</small>
                    </div>
                    <a href="manage_products.php" class="btn btn-sm btn-outline-secondary">Catalog</a>
                </div>
                <div class="dash-panel-body">
                    <div class="activity-list">
                        <?php if (count($topProducts) == 0): ?>
                            <div class="empty-state"><div class="empty-icon">◇</div>No sales data yet.</div>
                        <?php else: ?>
                            <?php foreach ($topProducts as $p): ?>
                                <div class="activity-item">
                                    <div class="activity-icon">✦</div>
                                    <div>
                                        <div class="activity-title"><?php echo htmlspecialchars($p['product_name']); ?></div>
                                        <div class="activity-sub"><?php echo number_format($p['qty']); ?> units sold</div>
                                    </div>
                                    <div class="activity-time">₨<?php echo number_format($p['revenue'], 0); ?></div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <section class="dash-panel">
                <div class="dash-panel-head">
                    <div>
                        <h3>Quick Launch</h3>
                        <small>High-frequency controls</small>
                    </div>
                </div>
                <div class="dash-panel-body">
                    <div class="quick-grid">
                        <a class="quick-action" href="manage_products.php"><span class="qa-icon">＋</span><span><b>Products</b><small>Add / edit stock</small></span></a>
                        <a class="quick-action" href="manage_orders.php"><span class="qa-icon">▣</span><span><b>Orders</b><small>Process queue</small></span></a>
                        <a class="quick-action" href="manage_employees.php"><span class="qa-icon">♙</span><span><b>Team</b><small>Manage employees</small></span></a>
                        <a class="quick-action" href="view_customers.php"><span class="qa-icon">◎</span><span><b>Customers</b><small>Open directory</small></span></a>
                        <a class="quick-action" href="view_records.php"><span class="qa-icon">▤</span><span><b>Records</b><small>Payments & logs</small></span></a>
                        <a class="quick-action" href="../contact.php"><span class="qa-icon">✉</span><span><b>Inbox</b><small>Customer contact</small></span></a>
                    </div>
                </div>
            </section>
        </div>

        <div class="dash-grid">
            <section class="dash-panel">
                <div class="dash-panel-head">
                    <div>
                        <h3>Inventory Radar</h3>
                        <small>Products that need attention now</small>
                    </div>
                    <a href="manage_products.php" class="btn btn-sm btn-outline-secondary">Manage</a>
                </div>
                <div class="dash-panel-body">
                    <div class="activity-list">
                        <?php if (count($lowProducts) == 0): ?>
                            <div class="empty-state"><div class="empty-icon">✓</div>Inventory is healthy.</div>
                        <?php else: ?>
                            <?php foreach ($lowProducts as $p): ?>
                                <div class="activity-item">
                                    <div class="activity-icon">!</div>
                                    <div>
                                        <div class="activity-title"><?php echo htmlspecialchars($p['product_name']); ?></div>
                                        <div class="activity-sub">Price ₨<?php echo number_format($p['price'], 0); ?></div>
                                    </div>
                                    <div class="activity-time text-warning"><?php echo $p['stock']; ?> left</div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <section class="dash-panel">
                <div class="dash-panel-head">
                    <div>
                        <h3>Newest Customers</h3>
                        <small>Recently registered buyers</small>
                    </div>
                    <a href="view_customers.php" class="btn btn-sm btn-outline-secondary">Directory</a>
                </div>
                <div class="dash-panel-body">
                    <div class="activity-list">
                        <?php if (count($recentCustomers) == 0): ?>
                            <div class="empty-state">No customer accounts yet.</div>
                        <?php else: ?>
                            <?php foreach ($recentCustomers as $c): ?>
                                <div class="activity-item">
                                    <div class="activity-icon">◎</div>
                                    <div>
                                        <div class="activity-title"><?php echo htmlspecialchars($c['name'] != "" ? $c['name'] : 'Customer'); ?></div>
                                        <div class="activity-sub"><?php echo htmlspecialchars($c['email']); ?></div>
                                    </div>
                                    <div class="activity-time">NEW</div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
        </div>

        <footer class="dash-footer">
            <span>VEYRA Admin Command Center · <?php echo date('Y'); ?> · Secure operations interface</span>
            <span>Private & Secured Control Interface</span>
        </footer>
    </main>

</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/dashboard.js"></script>
<script src="../assets/js/app.js"></script>
</body>
</html>