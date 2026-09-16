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
    <link rel="icon" href="favicon.svg" type="image/svg+xml">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VEYRA - Login</title>
    <!-- Bootstrap 5 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <!-- Custom Stylesheet -->
    <link rel="stylesheet" href="assets/css/styles.css">
    <link rel="stylesheet" href="assets/css/finishing-touches.css">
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
                        <div class="password-wrap">
                            <input type="password" class="form-control" id="password" name="password" autocomplete="current-password" required>
                            <button type="button" class="password-toggle" id="passwordToggle" data-password-toggle="password" aria-label="Show password" aria-pressed="false" title="Show password">
                                <svg class="password-eye password-eye-show" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M2.5 12s3.4-5.5 9.5-5.5 9.5 5.5 9.5 5.5-3.4 5.5-9.5 5.5S2.5 12 2.5 12Z" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="2.7" fill="none" stroke="currentColor" stroke-width="1.8"/></svg>
                                <svg class="password-eye password-eye-hide" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M3 3l18 18M10.6 6.7A10.9 10.9 0 0 1 12 6.5c6.1 0 9.5 5.5 9.5 5.5a17 17 0 0 1-3.6 3.9M6.2 6.2C3.9 7.7 2.5 12 2.5 12s3.4 5.5 9.5 5.5c1.2 0 2.3-.2 3.3-.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </button>
                        </div>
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
    <script>
        (function () {
            var btn = document.getElementById('passwordToggle');
            var input = document.getElementById('password');
            if (!btn || !input) return;
            btn.dataset.passwordToggleReady = '1';
            btn.addEventListener('click', function () {
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.classList.toggle('is-visible', show);
                btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                btn.setAttribute('aria-pressed', show ? 'true' : 'false');
                btn.setAttribute('title', show ? 'Hide password' : 'Show password');
            });
        }());
    </script>
    <script src="assets/js/app.js"></script>
</body>
</html>