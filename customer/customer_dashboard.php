<?php
require_once __DIR__ . '/../config/db_connect.php';

    // Start session for customer login management
    
    // Redirect to login page if user is not logged in or not a customer
    if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] == "" || $_SESSION['role'] != 'customer') {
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

    // 1. Fetch user information
    $user_name = "Customer";
    $user_email = isset($_SESSION['username']) ? $_SESSION['username'] : "";
    $user_phone = "";
    $user_address = "";

    $user_query = "SELECT name, email, phone, address FROM users WHERE id = '$user_id' LIMIT 1";
    $user_result = mysqli_query($conn, $user_query);
    if ($user_result && mysqli_num_rows($user_result) > 0) {
        $user_data = mysqli_fetch_assoc($user_result);
        if ($user_data['name'] != "") {
            $user_name = $user_data['name'];
        }
        $user_email = $user_data['email'];
        $user_phone = $user_data['phone'];
        $user_address = $user_data['address'];
    }

    // 2. Fetch total order count
    $orders_count = 0;
    $order_count_query = "SELECT COUNT(*) AS total FROM orders WHERE user_id = '$user_id'";
    $order_count_result = mysqli_query($conn, $order_count_query);
    if ($order_count_result) {
        $row = mysqli_fetch_assoc($order_count_result);
        $orders_count = $row['total'];
    }

    // 3. Fetch lifetime spend
    $lifetime_spend = 0;
    $spend_query = "SELECT SUM(total_amount) AS total FROM orders WHERE user_id = '$user_id' AND order_status != 'Cancelled' AND order_status != 'Returned'";
    $spend_result = mysqli_query($conn, $spend_query);
    if ($spend_result) {
        $row = mysqli_fetch_assoc($spend_result);
        if ($row['total'] != null) {
            $lifetime_spend = $row['total'];
        }
    }

    // 4. Fetch total items in cart
    $cart_items_count = 0;
    $cart_items_query = "SELECT SUM(ci.quantity) AS total FROM cart c JOIN cart_items ci ON ci.cart_id = c.id WHERE c.user_id = '$user_id'";
    $cart_items_result = mysqli_query($conn, $cart_items_query);
    if ($cart_items_result) {
        $row = mysqli_fetch_assoc($cart_items_result);
        if ($row['total'] != null) {
            $cart_items_count = $row['total'];
        }
    }

    // 5. Fetch cart total amount
    $cart_total = 0;
    $cart_total_query = "SELECT SUM(ci.quantity * p.price) AS total FROM cart c JOIN cart_items ci ON ci.cart_id = c.id JOIN products p ON p.id = ci.product_id WHERE c.user_id = '$user_id'";
    $cart_total_result = mysqli_query($conn, $cart_total_query);
    if ($cart_total_result) {
        $row = mysqli_fetch_assoc($cart_total_result);
        if ($row['total'] != null) {
            $cart_total = $row['total'];
        }
    }

    // 6. Fetch active orders count
    $active_orders_count = 0;
    $active_query = "SELECT COUNT(*) AS total FROM orders WHERE user_id = '$user_id' AND order_status != 'Delivered' AND order_status != 'Cancelled' AND order_status != 'Returned'";
    $active_result = mysqli_query($conn, $active_query);
    if ($active_result) {
        $row = mysqli_fetch_assoc($active_result);
        $active_orders_count = $row['total'];
    }

    // 7. Fetch delivered orders count
    $delivered_orders_count = 0;
    $delivered_query = "SELECT COUNT(*) AS total FROM orders WHERE user_id = '$user_id' AND order_status = 'Delivered'";
    $delivered_result = mysqli_query($conn, $delivered_query);
    if ($delivered_result) {
        $row = mysqli_fetch_assoc($delivered_result);
        $delivered_orders_count = $row['total'];
    }

    // 8. Wishlist and notification counts
    $wishlist_count = 0;
    $wish_count_result = mysqli_query($conn, "SELECT COUNT(wi.id) AS total FROM wishlist w JOIN wishlist_items wi ON wi.wishlist_id=w.id WHERE w.user_id='$user_id'");
    if($wish_count_result){$row=mysqli_fetch_assoc($wish_count_result);$wishlist_count=(int)$row['total'];}
    $notification_count = 0;
    $notification_rows = array();
    $note_result = mysqli_query($conn, "SELECT id,title,message,link,is_read,created_at FROM notifications WHERE user_type='customer' AND user_id='$user_id' ORDER BY created_at DESC LIMIT 6");
    if($note_result){while($row=mysqli_fetch_assoc($note_result)){$notification_rows[]=$row;if((int)$row['id']>0 && (int)$row['is_read']==0){$notification_count++;}}}

    // 9. Fetch recent 5 orders
    $recent_orders = array();
    $recent_query = "SELECT id, order_number, total_amount, order_status, order_date FROM orders WHERE user_id = '$user_id' ORDER BY order_date DESC LIMIT 5";
    $recent_result = mysqli_query($conn, $recent_query);
    if ($recent_result) {
        while ($row = mysqli_fetch_assoc($recent_result)) {
            $recent_orders[] = $row;
        }
    }

    // 10. Fetch recommendations
    $recommendations = array();
    $rec_query = "SELECT id, product_name, price, image, stock FROM products ORDER BY id DESC LIMIT 4";
    $rec_result = mysqli_query($conn, $rec_query);
    if ($rec_result) {
        while ($row = mysqli_fetch_assoc($rec_result)) {
            $recommendations[] = $row;
        }
    }

    // 11. Fetch categories
    $categories = array();
    $cat_query = "SELECT id, category_name FROM categories ORDER BY CASE WHEN category_name='Technology' THEN 0 ELSE 1 END, category_name ASC LIMIT 9";
    $cat_result = mysqli_query($conn, $cat_query);
    if ($cat_result) {
        while ($row = mysqli_fetch_assoc($cat_result)) {
            $categories[] = $row;
        }
    }

// Extract display name
$display_name = $user_name;
?>
<!doctype html>
<html lang="en">
<head>
    <link rel="icon" href="../favicon.svg" type="image/svg+xml">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>VEYRA — Customer Lounge</title>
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
                <small>PRIVATE CUSTOMER LOUNGE</small>
            </div>
        </div>

        <div class="dash-profile">
            <div class="d-flex align-items-center gap-3">
                <div class="dash-avatar"><?php echo strtoupper(substr($display_name, 0, 2)); ?></div>
                <div>
                    <b><?php echo htmlspecialchars($display_name); ?></b>
                    <div class="dash-online mt-1">Account active</div>
                </div>
            </div>
        </div>

        <div class="dash-section-label">Shop</div>
        <nav class="dash-nav">
            <a class="active" href="customer_dashboard.php">
                <span><i class="dash-icon">⌂</i>My Lounge</span>
                <span class="count">LIVE</span>
            </a>
            <a href="shop.php">
                <span><i class="dash-icon">⌕</i>Discover Store</span>
            </a>
            <a href="wishlist.php">
                <span><i class="dash-icon">♡</i>Wishlist</span>
                <span class="count"><?php echo $wishlist_count; ?></span>
            </a>
            <a href="cart.php">
                <span><i class="dash-icon">□</i>My Cart</span>
                <span class="count"><?php echo $cart_items_count; ?></span>
            </a>
        </nav>

        <div class="dash-section-label">My Journey</div>
        <nav class="dash-nav">
            <a href="my_orders.php">
                <span><i class="dash-icon">▣</i>Orders</span>
                <span class="count"><?php echo $active_orders_count; ?></span>
            </a>
            <a href="profile.php">
                <span><i class="dash-icon">◎</i>Profile & Security</span>
            </a>
            <a href="feedback_return.php">
                <span><i class="dash-icon">✦</i>Feedback & Returns</span>
            </a>
        </nav>

        <div class="dash-section-label">Veyra</div>
        <nav class="dash-nav">
            <a href="../about.php"><span><i class="dash-icon">V</i>Our Story</span></a>
            <a href="../contact.php"><span><i class="dash-icon">✉</i>Concierge</span></a>
            <a href="../index.php"><span><i class="dash-icon">↗</i>Public Storefront</span></a>
            <a href="customer_dashboard.php?logout=1"><span><i class="dash-icon">↪</i>Sign Out</span></a>
        </nav>
    </aside>

    <!-- Main Content Area -->
    <main class="dash-main">
        <header class="dash-topbar">
            <button class="dash-top-btn dash-menu-btn">☰</button>
            <div class="dash-search">
                <span class="search-symbol">⌕</span>
                <input class="form-control" type="search" placeholder="Search your orders and activity…">
            </div>
            <div class="dash-top-actions">
                <button class="dash-top-btn" data-action="command">⌘</button>
                <button class="dash-top-btn" data-action="refresh">↻</button>
                <button class="dash-top-btn" data-action="theme">◐</button>
                <a class="dash-top-btn position-relative" href="cart.php" title="Cart">
                    □<span class="notification-dot"></span>
                </a>
                <div class="dash-user-chip">
                    <div class="mini-avatar"><?php echo strtoupper(substr($display_name, 0, 2)); ?></div>
                    <span><?php echo htmlspecialchars($display_name); ?></span>
                </div>
            </div>
        </header>

        <section class="dash-page-head">
            <div>
                <div class="dash-breadcrumb">Veyra / My Lounge</div>
                <h1>Welcome back, <?php echo htmlspecialchars($display_name); ?>.</h1>
                <p>Your private space to discover pieces, manage orders, save favourites and stay close to VEYRA.</p>
            </div>
            <div class="dash-actions">
                <a href="shop.php" class="btn btn-primary">Explore Collection ↗</a>
                <a href="cart.php" class="btn btn-outline-secondary">View Cart · <?php echo $cart_items_count; ?></a>
            </div>
        </section>

        <!-- KPI Metrics Grid -->
        <div class="kpi-grid">
            <div class="dash-kpi">
                <div class="kpi-top">
                    <span class="kpi-label">Orders</span>
                    <span class="kpi-icon">▣</span>
                </div>
                <div class="kpi-number count-up" data-value="<?php echo $orders_count; ?>">0</div>
                <div class="kpi-foot"><span class="trend-up"><?php echo $delivered_orders_count; ?></span> delivered</div>
            </div>

            <div class="dash-kpi">
                <div class="kpi-top">
                    <span class="kpi-label">Lifetime Spend</span>
                    <span class="kpi-icon">₨</span>
                </div>
                <div class="kpi-number">₨<?php echo number_format($lifetime_spend, 0); ?></div>
                <div class="kpi-foot">Across <?php echo number_format($orders_count); ?> orders</div>
            </div>

            <div class="dash-kpi">
                <div class="kpi-top">
                    <span class="kpi-label">Cart</span>
                    <span class="kpi-icon">□</span>
                </div>
                <div class="kpi-number"><?php echo $cart_items_count; ?></div>
                <div class="kpi-foot">₨<?php echo number_format($cart_total, 0); ?> ready for checkout</div>
            </div>

            <div class="dash-kpi">
                <div class="kpi-top">
                    <span class="kpi-label">Saved</span>
                    <span class="kpi-icon">♡</span>
                </div>
                <div class="kpi-number"><?php echo $wishlist_count; ?></div>
                <div class="kpi-foot">Wishlist favourites</div>
            </div>
        </div>

        <div class="dash-grid">
            <!-- Latest Orders Panel -->
            <section class="dash-panel">
                <div class="dash-panel-head">
                    <div>
                        <h3>Your Latest Orders</h3>
                        <small>Track the journey of every purchase</small>
                    </div>
                    <a href="my_orders.php" class="btn btn-sm btn-outline-secondary">All orders</a>
                </div>
                <div class="dash-panel-body p-0">
                    <div class="table-responsive border-0 shadow-none">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Order</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($recent_orders) == 0): ?>
                                    <tr>
                                        <td colspan="5">
                                            <div class="empty-state">
                                                <div class="empty-icon">▣</div>
                                                Your first order is waiting to be discovered.
                                            </div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($recent_orders as $o): ?>
                                        <?php 
                                            $status = $o['order_status'];
                                            $cls = "status-pending";
                                            if ($status == "Delivered") {
                                                $cls = "status-success";
                                            } else if ($status == "Cancelled") {
                                                $cls = "status-danger";
                                            } else if ($status == "Processing" || $status == "Shipped") {
                                                $cls = "status-processing";
                                            }
                                            
                                            $order_num = $o['id'];
                                            if ($o['order_number'] != "") {
                                                $order_num = $o['order_number'];
                                            }
                                        ?>
                                        <tr>
                                            <td><b>#<?php echo htmlspecialchars($order_num); ?></b></td>
                                            <td>₨<?php echo number_format($o['total_amount'], 0); ?></td>
                                            <td><span class="status-pill <?php echo $cls; ?>"><?php echo htmlspecialchars($status); ?></span></td>
                                            <td><?php echo date('d M Y', strtotime($o['order_date'])); ?></td>
                                            <td><a href="my_orders.php" class="btn btn-sm btn-outline-secondary">Track</a></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- Quick Action Grid -->
            <section class="dash-panel">
                <div class="dash-panel-head">
                    <div>
                        <h3>Your Shortcuts</h3>
                        <small>Everything important, one tap away</small>
                    </div>
                </div>
                <div class="dash-panel-body">
                    <div class="quick-grid">
                        <a class="quick-action" href="shop.php">
                            <span class="qa-icon">⌕</span>
                            <span><b>Shop</b><small>Discover products</small></span>
                        </a>
                        <a class="quick-action" href="wishlist.php">
                            <span class="qa-icon">♡</span>
                            <span><b>Wishlist</b><small><?php echo $wishlist_count; ?> saved</small></span>
                        </a>
                        <a class="quick-action" href="cart.php">
                            <span class="qa-icon">□</span>
                            <span><b>Cart</b><small><?php echo $cart_items_count; ?> items</small></span>
                        </a>
                        <a class="quick-action" href="profile.php">
                            <span class="qa-icon">◎</span>
                            <span><b>Profile</b><small>Personal details</small></span>
                        </a>
                        <a class="quick-action" href="feedback_return.php">
                            <span class="qa-icon">✦</span>
                            <span><b>Support</b><small>Returns & feedback</small></span>
                        </a>
                        <a class="quick-action" href="../contact.php">
                            <span class="qa-icon">✉</span>
                            <span><b>Concierge</b><small>Talk to VEYRA</small></span>
                        </a>
                    </div>
                </div>
            </section>
        </div>

        <div class="dash-grid">
            <!-- Product Recommendations -->
            <section class="dash-panel">
                <div class="dash-panel-head">
                    <div>
                        <h3>Recommended For You</h3>
                        <small>Fresh picks from the VEYRA catalog</small>
                    </div>
                    <a href="shop.php" class="btn btn-sm btn-outline-secondary">See all</a>
                </div>
                <div class="dash-panel-body">
                    <div class="row g-3">
                        <?php if (count($recommendations) == 0): ?>
                            <div class="empty-state">Products will appear here as the catalog grows.</div>
                        <?php else: ?>
                            <?php foreach ($recommendations as $p): ?>
                                <div class="col-6 col-lg-3">
                                    <div class="card h-100" style="background:rgba(255,255,255,.035)!important">
                                        <div style="height:125px;background:linear-gradient(135deg,#1b0b14,#14131a);display:grid;place-items:center;overflow:hidden">
                                            <img src="<?php echo htmlspecialchars($p['image']); ?>" alt="<?php echo htmlspecialchars($p['product_name']); ?>" loading="lazy" style="width:100%;height:100%;object-fit:cover" onerror="this.style.display='none'">
                                            <span style="font-size:2rem;color:var(--gold2)">✦</span>
                                        </div>
                                        <div class="card-body p-3">
                                            <div class="small fw-bold"><?php echo htmlspecialchars($p['product_name']); ?></div>
                                            <div class="product-price mt-1 mb-2">₨<?php echo number_format($p['price'], 0); ?></div>
                                            <a class="btn btn-sm btn-primary w-100" href="product.php?id=<?php echo $p['id']; ?>">View</a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <!-- Notification Center -->
            <section class="dash-panel mt-4">
                <div class="dash-panel-head"><div><h3>Notification Center</h3><small><?php echo $notification_count; ?> unread alert(s)</small></div><a href="my_orders.php" class="btn btn-sm btn-outline-secondary">Order Activity</a></div>
                <div class="dash-panel-body"><div class="activity-list">
                    <?php if(count($notification_rows)==0): ?><div class="text-muted">No notifications yet.</div><?php else: foreach($notification_rows as $n): ?><div class="activity-item"><div class="activity-icon">🔔</div><div><div class="activity-title"><?php echo htmlspecialchars($n['title']); ?></div><div class="activity-sub"><?php echo htmlspecialchars($n['message']); ?> · <?php echo htmlspecialchars($n['created_at']); ?></div></div></div><?php endforeach; endif; ?>
                </div></div>
            </section>

            <!-- Shopping Pulse Panel -->
            <section class="dash-panel">
                <div class="dash-panel-head">
                    <div>
                        <h3>Shopping Pulse</h3>
                        <small>Your account at a glance</small>
                    </div>
                </div>
                <div class="dash-panel-body">
                    <div class="hero-metric">
                        <div class="label">Active order journey</div>
                        <div class="big"><?php echo $active_orders_count; ?></div>
                        <div class="text-white-50 small mt-2">orders currently moving through the VEYRA experience</div>
                    </div>
                    <div class="d-flex justify-content-between mt-4 small">
                        <span class="text-muted">Profile completeness</span>
                        <b class="trend-up">READY</b>
                    </div>
                    <div class="progress-track mt-2" style="max-width:none">
                        <div class="progress-fill" style="width:100%"></div>
                    </div>
                    <div class="d-flex justify-content-between mt-4 small">
                        <span class="text-muted">Cart value</span>
                        <b>₨<?php echo number_format($cart_total, 0); ?></b>
                    </div>
                </div>
            </section>
        </div>

        <?php if (count($categories) > 0): ?>
            <section class="dash-panel mt-3">
                <div class="dash-panel-head">
                    <div>
                        <h3>Explore by Category</h3>
                        <small>Jump straight into what you love</small>
                    </div>
                </div>
                <div class="dash-panel-body">
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($categories as $cat): ?>
                            <a href="shop.php?category=<?php echo urlencode($cat['id']); ?>" class="btn btn-outline-secondary">
                                <?php echo htmlspecialchars($cat['category_name']); ?> ↗
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <footer class="dash-footer">
            <span>VEYRA Customer Lounge · <?php echo date('Y'); ?> · Designed for effortless shopping</span>
            <span>Private · Personal · Premium</span>
        </footer>
    </main>

</div>

<!-- Command Palette Container -->
<div class="command-palette">
    <div class="command-box">
        <input id="commandSearch" type="search" placeholder="Type a command…">
        <div class="command-list">
            <a class="command-item" href="shop.php"><span>⌕ Discover the collection</span><small>Shop</small></a>
            <a class="command-item" href="wishlist.php"><span>♡ Open wishlist</span><small>Saved</small></a>
            <a class="command-item" href="cart.php"><span>□ Open shopping cart</span><small>Checkout</small></a>
            <a class="command-item" href="my_orders.php"><span>▣ Track my orders</span><small>Journey</small></a>
            <a class="command-item" href="profile.php"><span>◎ Manage profile</span><small>Account</small></a>
            <a class="command-item" href="feedback_return.php"><span>✦ Open support</span><small>Concierge</small></a>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/dashboard.js"></script>
<script src="../assets/js/app.js"></script>
</body>
</html>