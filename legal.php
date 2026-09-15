<?php
require_once __DIR__ . '/config/db_connect.php';

// Get legal document type from URL parameter or default to privacy
$type = "privacy";
if (isset($_GET['type']) && $_GET['type'] != "") {
    $type = $_GET['type'];
}

// Set title based on selected type using simple if-else logic
$title = "Privacy & Security";
if ($type == "terms") {
    $title = "Terms of Service";
} else if ($type == "shipping") {
    $title = "Shipping & Returns";
}
?>
<!doctype html>
<html lang="en">
<head>
    <link rel="icon" href="favicon.svg" type="image/svg+xml">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>VEYRA — <?php echo htmlspecialchars($title); ?></title>
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/styles.css">
    <link rel="stylesheet" href="assets/css/finishing-touches.css">
</head>
<body>

    <!-- Navigation Bar -->
    <nav class="navbar navbar-premium">
        <div class="container">
            <a class="navbar-brand" href="index.php">VEYRA</a>
            <div class="d-flex gap-2">
                <a class="nav-link" href="index.php">Home</a>
                <a class="nav-link" href="about.php">About</a>
                <a class="nav-link" href="contact.php">Contact</a>
                <a class="btn btn-primary btn-sm" href="login.php">Account</a>
            </div>
        </div>
    </nav>

    <!-- Main Content Area -->
    <main class="container section-padding">
        <div class="card p-4 p-lg-5">
            <span class="badge badge-veyra-secondary align-self-start">VEYRA POLICY</span>
            <h1 class="mt-3"><?php echo htmlspecialchars($title); ?></h1>

            <?php if ($type == "terms"): ?>

                <h3>Responsible use</h3>
                <p class="text-muted">Use the store lawfully, provide accurate account information and do not attempt to interfere with the service or other users.</p>

                <h3>Orders</h3>
                <p class="text-muted">Orders are subject to product availability, confirmation and the delivery information provided at checkout.</p>

                <h3>Account</h3>
                <p class="text-muted">Keep your credentials private. VEYRA may restrict accounts involved in abuse or unauthorized activity.</p>

            <?php elseif ($type == "shipping"): ?>

                <h3>Order processing</h3>
                <p class="text-muted">Orders move through the VEYRA operations workflow from pending to processing, dispatch and delivery.</p>

                <h3>Returns</h3>
                <p class="text-muted">Return requests can be submitted through the customer portal. Requests are reviewed according to the order and reason supplied.</p>

                <h3>Delivery updates</h3>
                <p class="text-muted">Employees update dispatch and delivery status so customers can follow progress.</p>

            <?php else: ?>

                <h3>What we collect</h3>
                <p class="text-muted">VEYRA stores account, order, cart and feedback information required to operate the shopping system.</p>

                <h3>How it is used</h3>
                <p class="text-muted">Information is used to authenticate users, process orders, manage deliveries, provide customer support and maintain the service.</p>

                <h3>Security</h3>
                <p class="text-muted">Production deployments should use HTTPS, secure environment configuration, protected database credentials and debug mode disabled.</p>

            <?php endif; ?>

            <hr>
            <p class="text-muted small mb-0">Last updated: August 24, 2026.</p>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer-premium">
        <div class="container">
            <div class="footer-bottom">© 2026 VEYRA.</div>
        </div>
    </footer>

    <script src="assets/js/app.js"></script>
</body>
</html>