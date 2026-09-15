<?php
require_once __DIR__ . '/../config/db_connect.php';

// Start session for customer login management

// Redirect to login page if user is not logged in or not a customer
if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] == "" || $_SESSION['role'] != 'customer') {
    header("Location: ../login.php");
    exit();
}


$user_id = (int)$_SESSION['user_id'];
$message = "";
$error = "";

// Handle profile update form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
$name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);

    if ($name == "") {
        $error = "Name is required.";
    } else {
        $stmt = mysqli_prepare($conn, 'UPDATE users SET name=?, phone=?, address=? WHERE id=?');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'sssi', $name, $phone, $address, $user_id);
            $updated = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        } else {
            $updated = false;
        }
        if ($updated) {
            $message = "Profile updated successfully.";
        } else {
            $error = "Could not update profile.";
        }
    }
}

// Fetch current user details
$user_name = "";
$user_email = "";
$user_phone = "";
$user_address = "";

$user_stmt = mysqli_prepare($conn, 'SELECT name, email, phone, address FROM users WHERE id=? LIMIT 1');
if ($user_stmt) {
    mysqli_stmt_bind_param($user_stmt, 'i', $user_id);
    mysqli_stmt_execute($user_stmt);
    $user_result = mysqli_stmt_get_result($user_stmt);
    mysqli_stmt_close($user_stmt);
} else {
    $user_result = false;
}

if ($user_result && mysqli_num_rows($user_result) > 0) {
    $user_data = mysqli_fetch_assoc($user_result);
    $user_name = $user_data['name'];
    $user_email = $user_data['email'];
    $user_phone = $user_data['phone'];
    $user_address = $user_data['address'];
}
?>
<!doctype html>
<html lang="en">
<head>
    <link rel="icon" href="../favicon.svg" type="image/svg+xml">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>VEYRA — Profile</title>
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
            <div class="d-flex gap-2">
                <a class="btn btn-outline-light btn-sm" href="cart.php">Cart</a>
                <a class="btn btn-primary btn-sm" href="customer_dashboard.php?logout=1">Logout</a>
            </div>
        </div>
    </nav>

    <!-- Main Profile Container -->
    <div class="container section-padding">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-body p-4 p-md-5">
                        <span class="badge badge-veyra-secondary">ACCOUNT</span>
                        <h1 class="mt-2">Your Profile</h1>
                        <p class="text-muted">Keep your delivery and contact information up to date.</p>

                        <?php if ($message != ""): ?>
                            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
                        <?php endif; ?>

                        <?php if ($error != ""): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>

                        <form method="POST" action="profile.php" class="row g-3">
            <input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                            <div class="col-md-6">
                                <label class="form-label">Full name</label>
                                <input class="form-control" name="name" value="<?php echo htmlspecialchars($user_name); ?>" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input class="form-control" value="<?php echo htmlspecialchars($user_email); ?>" disabled>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Phone</label>
                                <input class="form-control" name="phone" value="<?php echo htmlspecialchars($user_phone); ?>">
                            </div>

                            <div class="col-12">
                                <label class="form-label">Delivery address</label>
                                <textarea class="form-control" name="address" rows="4"><?php echo htmlspecialchars($user_address); ?></textarea>
                            </div>

                            <div class="col-12 d-flex gap-2">
                                <button type="submit" class="btn btn-primary">Save Changes</button>
                                <a class="btn btn-outline-secondary" href="customer_dashboard.php">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- External App Script -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/app.js"></script>
</body>
</html>