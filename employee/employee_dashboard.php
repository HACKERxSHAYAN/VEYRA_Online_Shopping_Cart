<?php
require_once __DIR__ . '/../config/db_connect.php';

// Start session for login check

// Check if user is logged in as employee
if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] == "" || !isset($_SESSION['role']) || $_SESSION['role'] != 'employee') {
    header("Location: ../login.php");
    exit();
}

// Handle logout action
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: ../login.php");
    exit();
}


$user_id = $_SESSION['user_id'];

// 1. Fetch employee details
$emp_name = isset($_SESSION['username']) ? $_SESSION['username'] : 'Employee';
$emp_username = isset($_SESSION['username']) ? $_SESSION['username'] : '';

$emp_query = "SELECT name, username FROM employees WHERE id = '$user_id' LIMIT 1";
$emp_result = mysqli_query($conn, $emp_query);
if ($emp_result && mysqli_num_rows($emp_result) > 0) {
    $emp_row = mysqli_fetch_assoc($emp_result);
    if ($emp_row['name'] != "") {
        $emp_name = $emp_row['name'];
    }
    if ($emp_row['username'] != "") {
        $emp_username = $emp_row['username'];
    }
}

// 2. Count Pending Orders
$pending = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders WHERE order_status='Pending'");
if ($res) {
    $row = mysqli_fetch_assoc($res);
    $pending = $row['total'];
}

// 3. Count Processing Orders
$processing = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders WHERE order_status='Processing' OR order_status='Confirmed'");
if ($res) {
    $row = mysqli_fetch_assoc($res);
    $processing = $row['total'];
}

// 4. Count Dispatched Orders
$dispatch = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders WHERE order_status='Dispatched' OR order_status='Shipped'");
if ($res) {
    $row = mysqli_fetch_assoc($res);
    $dispatch = $row['total'];
}

// 5. Count Delivered Orders
$delivered = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders WHERE order_status='Delivered'");
if ($res) {
    $row = mysqli_fetch_assoc($res);
    $delivered = $row['total'];
}

// 6. Count Assigned Active Deliveries for this employee
$assigned = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM deliveries WHERE employee_id='$user_id' AND delivery_status != 'Delivered' AND delivery_status != 'Cancelled'");
if ($res) {
    $row = mysqli_fetch_assoc($res);
    $assigned = $row['total'];
}

// 7. Count Delivered by this employee
$deliveredByMe = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM deliveries WHERE employee_id='$user_id' AND delivery_status='Delivered'");
if ($res) {
    $row = mysqli_fetch_assoc($res);
    $deliveredByMe = $row['total'];
}

// 8. Today's Dispatches for this employee
$today = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM deliveries WHERE employee_id='$user_id' AND dispatch_date=CURDATE()");
if ($res) {
    $row = mysqli_fetch_assoc($res);
    $today = $row['total'];
}

// Calculate Completion Percentage
$completion = 0;
$total_deliveries = $assigned + $deliveredByMe;
if ($total_deliveries > 0) {
    $completion = round(($deliveredByMe / $total_deliveries) * 100);
}

// 9. Open follow-up requests relevant to this employee
$followupCount=0;
$res=mysqli_query($conn, "SELECT COUNT(*) AS total FROM follow_up_requests WHERE status='Open' AND (employee_id IS NULL OR employee_id='$user_id')");
if($res){$row=mysqli_fetch_assoc($res);$followupCount=(int)$row['total'];}

// 10. Unread employee notifications
$notificationCount=0;
$res=mysqli_query($conn, "SELECT COUNT(*) AS total FROM notifications WHERE user_type='employee' AND user_id='$user_id' AND is_read=0");
if($res){$row=mysqli_fetch_assoc($res);$notificationCount=(int)$row['total'];}

// 11. Recent order status activity for the operations chart
$statusStats=array();
$status_res=mysqli_query($conn, "SELECT order_status, COUNT(*) AS total FROM orders WHERE order_status IN ('Pending','Processing','Dispatched','Out for Delivery','Delivered') GROUP BY order_status");
if($status_res){while($row=mysqli_fetch_assoc($status_res)){$statusStats[$row['order_status']]=(int)$row['total'];}}

// 12. Fetch Priority Order Queue (Limit 8)

$queue = array();
$queue_sql = "SELECT o.id, o.order_number, o.total_amount, o.order_status, o.order_date, u.name AS customer_name, u.email AS customer_email 
              FROM orders o 
              LEFT JOIN users u ON u.id=o.user_id 
              WHERE o.order_status IN ('Pending','Processing','Confirmed','Dispatched','Shipped') 
              ORDER BY o.order_date ASC LIMIT 8";
$queue_res = mysqli_query($conn, $queue_sql);
if ($queue_res) {
    while ($row = mysqli_fetch_assoc($queue_res)) {
        $cust = "Customer";
        if ($row['customer_name'] != "") {
            $cust = $row['customer_name'];
        } else if ($row['customer_email'] != "") {
            $cust = $row['customer_email'];
        }
        $row['customer'] = $cust;
        $queue[] = $row;
    }
}

// 10. Fetch Delivery Board for this employee (Limit 7)
$deliveries = array();
$del_sql = "SELECT d.id, d.order_id, d.dispatch_date, d.delivery_date, d.delivery_status, o.order_number, u.name AS customer_name, u.email AS customer_email 
            FROM deliveries d 
            JOIN orders o ON o.id=d.order_id 
            LEFT JOIN users u ON u.id=o.user_id 
            WHERE d.employee_id='$user_id' 
            ORDER BY d.id DESC LIMIT 7";
$del_res = mysqli_query($conn, $del_sql);
if ($del_res) {
    while ($row = mysqli_fetch_assoc($del_res)) {
        $cust = "Customer";
        if ($row['customer_name'] != "") {
            $cust = $row['customer_name'];
        } else if ($row['customer_email'] != "") {
            $cust = $row['customer_email'];
        }
        $row['customer'] = $cust;
        $deliveries[] = $row;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <link rel="icon" href="../favicon.svg" type="image/svg+xml">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>VEYRA — Operations Command</title>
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
                <small>OPERATIONS COMMAND</small>
            </div>
        </div>

        <div class="dash-profile">
            <div class="d-flex align-items-center gap-3">
                <div class="dash-avatar">OP</div>
                <div>
                    <b><?php echo htmlspecialchars($emp_name); ?></b>
                    <div class="dash-online mt-1">Online · Operations</div>
                </div>
            </div>
        </div>

        <div class="dash-section-label">Workspace</div>
        <nav class="dash-nav">
            <a class="active" href="employee_dashboard.php">
                <span><i class="dash-icon">⌂</i>Operations Hub</span>
                <span class="count">LIVE</span>
            </a>
            <a href="manage_orders.php">
                <span><i class="dash-icon">▣</i>Order Queue</span>
                <span class="count"><?php echo $pending; ?></span>
            </a>
        </nav>

        <div class="dash-section-label">Delivery Control</div>
        <nav class="dash-nav">
            <a href="manage_orders.php"><span><i class="dash-icon">➤</i>Dispatch Center</span><span class="count"><?php echo $dispatch; ?></span></a>
            <a href="manage_orders.php"><span><i class="dash-icon">◉</i>Delivery Updates</span><span class="count"><?php echo $assigned; ?></span></a>
            <a href="manage_orders.php"><span><i class="dash-icon">▤</i>Operational Records</span></a>
        </nav>

        <div class="dash-section-label">Shortcuts</div>
        <nav class="dash-nav">
            <a href="profile.php"><span><i class="dash-icon">◎</i>Security</span></a>
            <a href="../index.php"><span><i class="dash-icon">↗</i>Storefront</span></a>
            <a href="employee_dashboard.php?logout=1"><span><i class="dash-icon">↪</i>Sign Out</span></a>
        </nav>
    </aside>

    <!-- Main Content Area -->
    <main class="dash-main">
        <header class="dash-topbar">
            <button class="dash-top-btn dash-menu-btn">☰</button>
            <div class="dash-search">
                <span class="search-symbol">⌕</span>
                <input class="form-control" type="search" placeholder="Search the operational queue…">
            </div>
            <div class="dash-top-actions">
                <button class="dash-top-btn" data-action="command">⌘</button>
                <button class="dash-top-btn" data-action="refresh">↻</button>
                <button class="dash-top-btn" data-action="theme">◐</button>
                <div class="dash-user-chip">
                    <div class="mini-avatar">OP</div>
                    <span><?php echo htmlspecialchars($emp_username); ?></span>
                </div>
            </div>
        </header>

        <section class="dash-page-head">
            <div>
                <div class="dash-breadcrumb">Veyra / Operations</div>
                <h1>Operations cockpit.</h1>
                <p>Everything your shift needs to receive, prepare, dispatch and close customer orders.</p>
            </div>
            <div class="dash-actions">
                <a href="manage_orders.php" class="btn btn-primary">Open Dispatch Queue</a>
            </div>
        </section>

        <!-- KPI Grid -->
        <div class="kpi-grid">
            <div class="dash-kpi">
                <div class="kpi-top"><span class="kpi-label">Needs Attention</span><span class="kpi-icon">!</span></div>
                <div class="kpi-number count-up" data-value="<?php echo $pending; ?>">0</div>
                <div class="kpi-foot"><span class="trend-down">Pending</span> orders</div>
            </div>

            <div class="dash-kpi">
                <div class="kpi-top"><span class="kpi-label">Processing</span><span class="kpi-icon">◌</span></div>
                <div class="kpi-number"><?php echo $processing; ?></div>
                <div class="kpi-foot">Orders in preparation</div>
            </div>

            <div class="dash-kpi">
                <div class="kpi-top"><span class="kpi-label">My Deliveries</span><span class="kpi-icon">➤</span></div>
                <div class="kpi-number"><?php echo $assigned; ?></div>
                <div class="kpi-foot">Active assignments</div>
            </div>

            <div class="dash-kpi">
                <div class="kpi-top"><span class="kpi-label">Completion</span><span class="kpi-icon">✓</span></div>
                <div class="kpi-number"><?php echo $completion; ?>%</div>
                <div class="kpi-foot"><span class="trend-up"><?php echo $deliveredByMe; ?></span> completed assignments</div>
            </div>
        </div>

        <div class="dash-grid">
            <!-- Shift Performance Panel -->
            <section class="dash-panel">
                <div class="dash-panel-head">
                    <div>
                        <h3>Shift Performance</h3>
                        <small>Operational throughput snapshot</small>
                    </div>
                    <span class="status-pill status-success">ON DUTY</span>
                </div>
                <div class="dash-panel-body">
                    <div class="hero-metric mb-3">
                        <div class="label">Today’s dispatch activity</div>
                        <div class="big"><?php echo $today; ?></div>
                        <div class="text-white-50 small mt-2">Dispatch records created today</div>
                    </div>

                    <div class="status-list">
                        <div class="status-row">
                            <div class="status-meta"><span class="status-dot"></span>Pending queue</div>
                            <div class="progress-track"><div class="progress-fill" style="width:<?php echo ($pending * 10 > 100 ? 100 : $pending * 10); ?>%"></div></div>
                            <b><?php echo $pending; ?></b>
                        </div>
                        <div class="status-row">
                            <div class="status-meta"><span class="status-dot"></span>Processing</div>
                            <div class="progress-track"><div class="progress-fill" style="width:<?php echo ($processing * 10 > 100 ? 100 : $processing * 10); ?>%"></div></div>
                            <b><?php echo $processing; ?></b>
                        </div>
                        <div class="status-row">
                            <div class="status-meta"><span class="status-dot"></span>Dispatched</div>
                            <div class="progress-track"><div class="progress-fill" style="width:<?php echo ($dispatch * 10 > 100 ? 100 : $dispatch * 10); ?>%"></div></div>
                            <b><?php echo $dispatch; ?></b>
                        </div>
                        <div class="status-row">
                            <div class="status-meta"><span class="status-dot"></span>Delivered</div>
                            <div class="progress-track"><div class="progress-fill" style="width:<?php echo ($delivered * 10 > 100 ? 100 : $delivered * 10); ?>%"></div></div>
                            <b><?php echo $delivered; ?></b>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Fast Actions Panel -->
            <section class="dash-panel">
                <div class="dash-panel-head">
                    <div>
                        <h3>Fast Actions</h3>
                        <small>Zero-friction shift controls</small>
                    </div>
                </div>
                <div class="dash-panel-body">
                    <div class="quick-grid">
                        <a class="quick-action" href="manage_orders.php"><span class="qa-icon">▣</span><span><b>Order Queue</b><small>Review incoming</small></span></a>
                        <a class="quick-action" href="manage_orders.php"><span class="qa-icon">➤</span><span><b>Dispatch</b><small>Ship orders</small></span></a>
                        <a class="quick-action" href="manage_orders.php"><span class="qa-icon">◉</span><span><b>Delivery</b><small>Update status</small></span></a>
                        <a class="quick-action" href="../index.php"><span class="qa-icon">↗</span><span><b>Storefront</b><small>Open public site</small></span></a>
                    </div>
                    <div class="alert alert-info mt-3 mb-0"><b>Shift note:</b> Process oldest pending orders first to protect SLA.</div>
                </div>
            </section>
        </div>

        <div class="dash-grid">
            <!-- Priority Queue Panel -->
            <section class="dash-panel">
                <div class="dash-panel-head">
                    <div>
                        <h3>Priority Queue</h3>
                        <small>Oldest active orders first</small>
                    </div>
                    <a href="manage_orders.php" class="btn btn-sm btn-outline-secondary">Manage</a>
                </div>
                <div class="dash-panel-body p-0">
                    <div class="table-responsive border-0 shadow-none">
                        <table id="opsTable" class="data-table">
                            <thead>
                                <tr>
                                    <th>Order</th>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Placed</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($queue) == 0): ?>
                                    <tr><td colspan="6" class="text-center py-5 text-muted">No active orders in the queue.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($queue as $o): ?>
                                        <?php 
                                            $st_val = $o['order_status'];
                                            $cls = "status-pending";
                                            if ($st_val == "Processing") {
                                                $cls = "status-processing";
                                            } else if ($st_val == "Dispatched" || $st_val == "Shipped") {
                                                $cls = "status-success";
                                            }

                                            $ord_num = $o['id'];
                                            if ($o['order_number'] != "") {
                                                $ord_num = $o['order_number'];
                                            }
                                        ?>
                                        <tr>
                                            <td><b>#<?php echo htmlspecialchars($ord_num); ?></b></td>
                                            <td><?php echo htmlspecialchars($o['customer']); ?></td>
                                            <td>PKR <?php echo number_format($o['total_amount'], 0); ?></td>
                                            <td><span class="status-pill <?php echo $cls; ?>"><?php echo htmlspecialchars($st_val); ?></span></td>
                                            <td><?php echo date('d M · H:i', strtotime($o['order_date'])); ?></td>
                                            <td><a class="btn btn-sm btn-outline-secondary" href="manage_orders.php">Process</a></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- Follow-Up & Status Analytics -->
            <section class="dash-panel mt-4">
                <div class="dash-panel-head"><div><h3>Operations Pulse</h3><small>Live workload and follow-up signals</small></div><a href="manage_orders.php" class="btn btn-sm btn-outline-secondary">Open Queue</a></div>
                <div class="dash-panel-body"><div class="row g-3">
                    <div class="col-sm-4"><div class="kpi-card"><div class="kpi-value"><?php echo $followupCount; ?></div><small class="text-muted">Open follow-ups</small></div></div>
                    <div class="col-sm-4"><div class="kpi-card"><div class="kpi-value"><?php echo $notificationCount; ?></div><small class="text-muted">Unread alerts</small></div></div>
                    <div class="col-sm-4"><div class="kpi-card"><div class="kpi-value"><?php echo $completion; ?>%</div><small class="text-muted">Delivery completion</small></div></div>
                    <div class="col-12"><div class="small text-muted mb-2">Order status load</div>
                        <?php $chartTotal=0; foreach($statusStats as $sv){$chartTotal += $sv;} ?>
                        <?php foreach(array('Pending','Processing','Dispatched','Out for Delivery','Delivered') as $st): $sv=isset($statusStats[$st])?$statusStats[$st]:0; $pct=$chartTotal>0?round(($sv/$chartTotal)*100):0; ?>
                            <div class="mb-2"><div class="d-flex justify-content-between small"><span><?php echo htmlspecialchars($st); ?></span><span><?php echo $sv; ?></span></div><div class="progress" style="height:7px"><div class="progress-bar" role="progressbar" style="width:<?php echo $pct; ?>%"></div></div></div>
                        <?php endforeach; ?>
                    </div>
                </div></div>
            </section>

            <!-- Delivery Board Panel -->
            <section class="dash-panel">
                <div class="dash-panel-head">
                    <div>
                        <h3>My Delivery Board</h3>
                        <small>Your recent assignments</small>
                    </div>
                    <a href="manage_orders.php" class="btn btn-sm btn-outline-secondary">Open</a>
                </div>
                <div class="dash-panel-body">
                    <div class="activity-list">
                        <?php if (count($deliveries) == 0): ?>
                            <div class="empty-state"><div class="empty-icon">➤</div>No delivery assignments yet.</div>
                        <?php else: ?>
                            <?php foreach ($deliveries as $d): ?>
                                <?php 
                                    $del_st = $d['delivery_status'];
                                    $cls = "status-processing";
                                    if ($del_st == "Delivered") {
                                        $cls = "status-success";
                                    } else if ($del_st == "Cancelled") {
                                        $cls = "status-danger";
                                    }

                                    $ord_num = $d['order_id'];
                                    if ($d['order_number'] != "") {
                                        $ord_num = $d['order_number'];
                                    }
                                ?>
                                <div class="activity-item">
                                    <div class="activity-icon">➤</div>
                                    <div>
                                        <div class="activity-title">#<?php echo htmlspecialchars($ord_num); ?> · <?php echo htmlspecialchars($d['customer']); ?></div>
                                        <div class="activity-sub">Dispatch: <?php echo htmlspecialchars($d['dispatch_date'] != "" ? $d['dispatch_date'] : 'Not set'); ?></div>
                                    </div>
                                    <div class="activity-time">
                                        <span class="status-pill <?php echo $cls; ?>"><?php echo htmlspecialchars($del_st != "" ? $del_st : 'Pending'); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
        </div>

        <footer class="dash-footer">
            <span>VEYRA Operations Command · <?php echo date('Y'); ?> · Shift-ready workspace</span>
            <span>Keep the queue moving.</span>
        </footer>
    </main>

</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/dashboard.js"></script>
<script src="../assets/js/app.js"></script>
</body>
</html>