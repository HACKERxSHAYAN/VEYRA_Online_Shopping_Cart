<?php
require_once __DIR__ . '/../config/db_connect.php';

// Start session for admin check

// Verify admin status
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


$message = "";
$error = "";

// Delete employee through POST only
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_id'])) {
    verify_csrf();
    $delete_id = (int)$_POST['delete_id'];
    $stmt = mysqli_prepare($conn, 'DELETE FROM employees WHERE id=? LIMIT 1');
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $delete_id);
        if (mysqli_stmt_execute($stmt)) { $message='Employee deleted successfully.'; } else { $error='Something went wrong while deleting.'; }
        mysqli_stmt_close($stmt);
    }
}

// Add new employee
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['name']) && !isset($_POST['delete_id'])) {
        verify_csrf();
$name = trim($_POST['name']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);

    if ($name == "" || $username == "" || $password == "") {
        $error = "Please fill in all required fields.";
    } else {
        $safe_name=mysqli_real_escape_string($conn,$name);
        $safe_username=mysqli_real_escape_string($conn,$username);
        $safe_phone=mysqli_real_escape_string($conn,$phone);
        $safe_address=mysqli_real_escape_string($conn,$address);
        $check=mysqli_query($conn, "SELECT id FROM employees WHERE username='$safe_username' LIMIT 1");
        if($check && mysqli_num_rows($check)>0){
            $error='That employee username is already in use.';
        }else{
            $hashed_password=password_hash($password,PASSWORD_DEFAULT);
            $insert_query = "INSERT INTO employees (name, username, password, phone, address) VALUES ('$safe_name','$safe_username','$hashed_password','$safe_phone','$safe_address')";
            if (mysqli_query($conn, $insert_query)) { $message='Employee added successfully.'; } else { $error='Database error. Please try again.'; }
        }
    }
}

// Fetch all employees
$employees = array();
$emp_query = "SELECT id, name, username, phone, address FROM employees ORDER BY id DESC";
$emp_result = mysqli_query($conn, $emp_query);

if ($emp_result) {
    while ($row = mysqli_fetch_assoc($emp_result)) {
        $employees[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" href="../favicon.svg" type="image/svg+xml">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VEYRA - Manage Employees</title>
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
            <a href="manage_employees.php?logout=1" class="btn btn-outline-light btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container section-padding">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 style="font-family: 'Playfair Display', Georgia, serif; color: #800020;">Manage Employees</h2>
        <div>
            <a href="admin_dashboard.php" class="btn btn-secondary me-2">Back to Dashboard</a>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#employeeModal">
                + Add New Employee
            </button>
        </div>
    </div>

    <?php if ($message != ""): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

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
                            <th>ID</th>
                            <th>Name</th>
                            <th>Username</th>
                            <th>Phone</th>
                            <th>Address</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($employees) == 0): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">No employees found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($employees as $emp): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($emp['id']); ?></td>
                                    <td><?php echo htmlspecialchars($emp['name']); ?></td>
                                    <td><?php echo htmlspecialchars($emp['username']); ?></td>
                                    <td><?php echo htmlspecialchars($emp['phone'] != "" ? $emp['phone'] : 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($emp['address'] != "" ? $emp['address'] : 'N/A'); ?></td>
                                    <td>
                                        <form method="POST" class="d-inline"><input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>"><input type="hidden" name="delete_id" value="<?php echo $emp['id']; ?>"><button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this employee?')">Delete</button></form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Employee Modal -->
<div class="modal fade" id="employeeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Employee</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="manage_employees.php" method="POST">
            <input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>

                    <div class="mb-3">
                        <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="username" name="username" required>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="password" name="password" required>
                    </div>

                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone</label>
                        <input type="text" class="form-control" id="phone" name="phone">
                    </div>

                    <div class="mb-3">
                        <label for="address" class="form-label">Address</label>
                        <input type="text" class="form-control" id="address" name="address">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Employee</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/app.js"></script>
</body>
</html>