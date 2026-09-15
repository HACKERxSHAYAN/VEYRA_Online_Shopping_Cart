<?php
require_once __DIR__ . '/config/db_connect.php';


$error = "";

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit'])) {
    verify_csrf();

    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);

    // Basic check for empty fields
    if ($name == "" || $email == "" || $password == "") {
        $error = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } else {
        // Check if email already exists
        $safe_email = mysqli_real_escape_string($conn, $email);
        $check_query = "SELECT id FROM users WHERE email = '$safe_email' LIMIT 1";
        $check_result = mysqli_query($conn, $check_query);

        if (mysqli_num_rows($check_result) > 0) {
            $error = "An account with this email already exists.";
        } else {
            // Hash password and insert record
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $safe_name=mysqli_real_escape_string($conn,$name);
            $safe_phone=mysqli_real_escape_string($conn,$phone);
            $safe_address=mysqli_real_escape_string($conn,$address);
            $insert_query = "INSERT INTO users (name, email, password, phone, address, role) VALUES ('$safe_name','$safe_email','$hashed_password','$safe_phone','$safe_address','customer')";

            if (mysqli_query($conn, $insert_query)) {
                header("Location: login.php?registered=1");
                exit();
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" href="favicon.svg" type="image/svg+xml">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>VEYRA — Create Account</title>
    <!-- Bootstrap 5 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <!-- Custom Stylesheet -->
    <link rel="stylesheet" href="assets/css/styles.css">
    <link rel="stylesheet" href="assets/css/finishing-touches.css">
</head>
<body>

    <!-- Main Registration Shell -->
    <main class="login-shell">
        <div class="login-card">
            <div class="login-brand">
                <h1>VEYRA</h1>
                <p class="text-muted">Create your customer account</p>
            </div>

            <!-- Error Display -->
            <?php if ($error != ""): ?>
                <div class="alert alert-danger" role="alert">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <!-- Customer Registration Form -->
            <form method="POST" action="register.php">
            <input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">

                <div class="row g-3">
                    <div class="col-12">
                        <label for="name" class="form-label">Full name</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>

                    <div class="col-12">
                        <label for="email" class="form-label">Email address</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>

                    <div class="col-md-6">
                        <label for="phone" class="form-label">Phone number</label>
                        <input type="text" class="form-control" id="phone" name="phone">
                    </div>

                    <div class="col-md-6">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" minlength="6" required>
                    </div>

                    <div class="col-12">
                        <label for="address" class="form-label">Address</label>
                        <textarea class="form-control" id="address" name="address" rows="2"></textarea>
                    </div>

                    <div class="col-12 d-grid">
                        <button type="submit" name="submit" class="btn btn-primary btn-lg">Create Account</button>
                    </div>
                </div>
            </form>

            <!-- Navigation Links -->
            <div class="text-center mt-4">
                <a href="login.php">Already have an account? Sign in</a> · 
                <a href="index.php">Home</a>
            </div>
        </div>
    </main>

    <!-- External App Script -->
    <script src="assets/js/app.js"></script>
</body>
</html>