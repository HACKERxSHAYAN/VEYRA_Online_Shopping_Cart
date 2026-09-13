<?php
// Include the core database connection and session handling script
require_once __DIR__ . '/config/db_connect.php';

// Store error and success messages from query parameters safely
$errorMessage = isset($_GET['error']) ? htmlspecialchars($_GET['error']) : '';
$isRegistered = isset($_GET['registered']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VEYRA - Login</title>
    <!-- Bootstrap 5 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <!-- Custom Stylesheet -->
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="login-page">

    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-premium">
        <div class="container">
            <a class="navbar-brand" href="index.php">VEYRA</a>
        </div>
    </nav>

    <!-- Main Container Shell -->
    <main class="login-shell">
        <div class="login-card">
            <div class="card-body">
                <div class="login-brand">
                    <h1>VEYRA</h1>
                    <p class="text-muted mb-0">A refined shopping experience</p>
                </div>

                <!-- Portal Selection Buttons -->
                <div class="btn-group w-100 mb-4" role="group">
                    <button type="button" class="btn portal-btn active" data-portal="customer">Customer Portal</button>
                    <button type="button" class="btn portal-btn" data-portal="employee">Employee Portal</button>
                    <button type="button" class="btn portal-btn" data-portal="admin">Admin Portal</button>
                </div>

                <!-- Status Messages -->
                <?php if ($isRegistered): ?>
                    <div class="alert alert-success">Account created successfully. You can sign in now.</div>
                <?php endif; ?>

                <?php if (!empty($errorMessage)): ?>
                    <div class="alert alert-danger" role="alert">
                        <?php echo $errorMessage; ?>
                    </div>
                <?php endif; ?>

                <!-- Authentication Form -->
                <form action="login_action.php" method="POST" id="loginForm">
                    <!-- CSRF Protection Field -->
                    <input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                    <!-- Hidden Field to Hold Selected Portal Role -->
                    <input type="hidden" name="login_type" id="login_type" value="customer">

                    <!-- Dynamic Input Field for Username or Email -->
                    <div class="mb-3">
                        <label for="login_input" class="form-label" id="loginLabel">Customer email</label>
                        <input type="email" class="form-control" id="login_input" name="login_input" autocomplete="email" required autofocus>
                    </div>

                    <!-- Password Field -->
                    <div class="mb-4">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>

                    <!-- Submit Button -->
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">Sign In ↗</button>
                    </div>

                    <!-- Footer Links -->
                    <div class="d-flex justify-content-between mt-3 small">
                        <a href="register.php">Create customer account</a>
                        <a href="index.php">Back to home</a>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <!-- Custom Button Styling for Portals -->
    <style>
        .portal-btn {
            background-color: #800020;
            color: #FFFFFF;
            border: 1px solid #800020;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .portal-btn:hover {
            background-color: #5c0017;
            border-color: #5c0017;
            color: #FFFFFF;
        }

        .portal-btn.active {
            background-color: #D4AF37;
            border-color: #D4AF37;
            color: #800020;
            font-weight: 600;
        }

        .portal-btn.active:hover {
            background-color: #b8962e;
            border-color: #b8962e;
            color: #5c0017;
        }
    </style>

    <!-- External Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Portal Switcher Logic -->
    <script>
        $(document).ready(function() {
            function applyPortal(portal) {
                $('.portal-btn').removeClass('active');
                $('.portal-btn[data-portal="' + portal + '"]').addClass('active');
                $('#login_type').val(portal);
                
                const isEmployee = portal === 'employee';
                const labelText = isEmployee ? 'Employee username' : (portal === 'admin' ? 'Admin email' : 'Customer email');
                
                $('#loginLabel').text(labelText);
                $('#login_input')
                    .attr('type', isEmployee ? 'text' : 'email')
                    .attr('autocomplete', isEmployee ? 'username' : 'email')
                    .val('');
                $('#login_input').focus();
            }

            $('.portal-btn').on('click', function() {
                applyPortal($(this).data('portal'));
            });

            // Set default initial state to customer portal
            applyPortal($('#login_type').val() || 'customer');
        });
    </script>
    <script src="assets/js/app.js"></script>
</body>
</html>