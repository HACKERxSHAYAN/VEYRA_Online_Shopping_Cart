<?php
require_once __DIR__ . '/../config/db_connect.php';

// Start session for employee check

// Verify employee login status
if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] == "" || !isset($_SESSION['role']) || $_SESSION['role'] != 'employee') {
    header("Location: ../login.php");
    exit();
}


$message = "";
$error = "";
$eid = (int)$_SESSION['user_id'];

// Handle password change request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
$current = isset($_POST['current_password']) ? $_POST['current_password'] : '';
    $new = isset($_POST['new_password']) ? $_POST['new_password'] : '';
    $confirm = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

    if (strlen($new) < 6 || $new != $confirm) {
        $error = "Use a new password of at least 6 characters and confirm it correctly.";
    } else {
        // Fetch current stored password
        $stmt = mysqli_prepare($conn, 'SELECT password FROM employees WHERE id=? LIMIT 1');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $eid);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            mysqli_stmt_close($stmt);
        } else {
            $res = false;
        }

        if ($res && mysqli_num_rows($res) > 0) {
            $row = mysqli_fetch_assoc($res);
            $db_password = $row['password'];

            // Simple password check (plain text or password_verify)
            $is_valid = false;
            if ($current == $db_password || password_verify($current, $db_password)) {
                $is_valid = true;
            }

            if (!$is_valid) {
                $error = "Current password is incorrect.";
            } else {
                // Update with new password hash
                $new_hash = password_hash($new, PASSWORD_DEFAULT);
                $update_stmt = mysqli_prepare($conn, 'UPDATE employees SET password=? WHERE id=?');
                if ($update_stmt) {
                    mysqli_stmt_bind_param($update_stmt, 'si', $new_hash, $eid);
                    $updated = mysqli_stmt_execute($update_stmt);
                    mysqli_stmt_close($update_stmt);
                } else {
                    $updated = false;
                }

                if ($updated) {
                    $message = "Password changed successfully.";
                } else {
                    $error = "Unable to change your password.";
                }
            }
        } else {
            $error = "Employee record not found.";
        }
    }
}

// Fetch employee information for display
$emp_name = "Employee";
$emp_username = "";

$info_stmt = mysqli_prepare($conn, 'SELECT name, username FROM employees WHERE id=? LIMIT 1');
if ($info_stmt) {
    mysqli_stmt_bind_param($info_stmt, 'i', $eid);
    mysqli_stmt_execute($info_stmt);
    $info_res = mysqli_stmt_get_result($info_stmt);
    mysqli_stmt_close($info_stmt);
} else {
    $info_res = false;
}

if ($info_res && mysqli_num_rows($info_res) > 0) {
    $info_row = mysqli_fetch_assoc($info_res);
    if ($info_row['name'] != "") {
        $emp_name = $info_row['name'];
    }
    $emp_username = $info_row['username'];
}
?>
<!doctype html>
<html lang="en">
<head>
    <link rel="icon" href="../favicon.svg" type="image/svg+xml">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>VEYRA — Employee Security</title>
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <link rel="stylesheet" href="../assets/css/finishing-touches.css">
</head>
<body>

    <!-- Navigation Bar -->
    <nav class="navbar navbar-premium">
        <div class="container">
            <a class="navbar-brand" href="employee_dashboard.php">VEYRA</a>
            <div class="d-flex gap-2">
                <a class="btn btn-outline-light btn-sm" href="manage_orders.php">Orders</a>
                <a class="btn btn-outline-light btn-sm" href="employee_dashboard.php?logout=1">Logout</a>
            </div>
        </div>
    </nav>

    <!-- Main Content Container -->
    <main class="container section-padding">
        <div class="row justify-content-center">
            <div class="col-lg-7">
                <div class="card p-4 p-lg-5">
                    <span class="badge badge-veyra-secondary mb-3">EMPLOYEE SECURITY</span>
                    <h1>Account security</h1>
                    <p class="text-muted"><?php echo htmlspecialchars($emp_name); ?> · <?php echo htmlspecialchars($emp_username); ?></p>

                    <?php if ($message != ""): ?>
                        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
                    <?php endif; ?>

                    <?php if ($error != ""): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>

                    <form method="POST" action="profile.php">
            <input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                        <div class="mb-3">
                            <label class="form-label">Current password</label>
                            <input class="form-control" type="password" name="current_password" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">New password</label>
                            <input class="form-control" type="password" name="new_password" minlength="6" required>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Confirm new password</label>
                            <input class="form-control" type="password" name="confirm_password" minlength="6" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Change Password</button>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <script src="../assets/js/app.js"></script>
</body>
</html>