<?php
require_once __DIR__ . '/../config/db_connect.php';

// Start session for admin check

// Verify admin user status
if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] == "" || $_SESSION['role'] != 'admin') {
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


$error = "";

// Fetch all customers
$customers = array();
$cust_query = "SELECT name, email, phone, address FROM users WHERE role = 'customer' ORDER BY id DESC";
$cust_result = mysqli_query($conn, $cust_query);

if ($cust_result) {
    while ($row = mysqli_fetch_assoc($cust_result)) {
        $customers[] = $row;
    }
} else {
    $error = "Error loading customers.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" href="../favicon.svg" type="image/svg+xml">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VEYRA - Customer Details</title>
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <link rel="stylesheet" href="../assets/css/finishing-touches.css">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-premium">
    <div class="container">
        <a class="navbar-brand" href="admin_dashboard.php">VEYRA</a>
        <div class="ms-auto">
            <a href="view_customers.php?logout=1" class="btn btn-outline-light btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container section-padding">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 style="font-family: 'Playfair Display', Georgia, serif; color: #800020;">Customer Details</h2>
        <a href="admin_dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
    </div>

    <?php if ($error != ""): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($customers) == 0): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">No customers found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($customers as $cust): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($cust['name']); ?></td>
                                    <td><?php echo htmlspecialchars($cust['email']); ?></td>
                                    <td><?php echo htmlspecialchars($cust['phone'] != "" ? $cust['phone'] : 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($cust['address'] != "" ? $cust['address'] : 'N/A'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/app.js"></script>
</body>
</html>