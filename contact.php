<?php
require_once __DIR__ . '/config/db_connect.php';

// Start session for login check


$message = "";
$error = "";

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit'])) {
    verify_csrf();

    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $rating = (int)$_POST['rating'];
    $msg = trim($_POST['message']);

    // Simple check for empty fields
    if ($name == "" || $email == "" || $msg == "") {
        $error = "Please complete your name, email, and message.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        $safe_name=mysqli_real_escape_string($conn,$name);
        $safe_email=mysqli_real_escape_string($conn,$email);
        $safe_msg=mysqli_real_escape_string($conn,$msg);
        $user_id='NULL';
        if(isset($_SESSION['user_id']) && $_SESSION['user_id']!=''){ $user_id=(int)$_SESSION['user_id']; }
        $sql = "INSERT INTO feedback (user_id, message, rating, feedback_date) VALUES ($user_id, '$safe_msg', $rating, CURDATE())";

        if (mysqli_query($conn, $sql)) {
            $message = "Your message has been received. The VEYRA team will review it shortly.";
        } else {
            $error = "Unable to send your message right now.";
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <link rel="icon" href="favicon.svg" type="image/svg+xml">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>VEYRA — Contact</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/styles.css">
    <link rel="stylesheet" href="assets/css/finishing-touches.css">
</head>
<body>

    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-premium">
        <div class="container">
            <a class="navbar-brand" href="index.php">VEYRA</a>
            <div class="d-flex gap-2">
                <a class="nav-link" href="index.php">Home</a>
                <a class="nav-link" href="about.php">About</a>
                <a class="nav-link active" href="contact.php">Contact</a>
                <a class="btn btn-primary btn-sm" href="login.php">Account</a>
            </div>
        </div>
    </nav>

    <!-- Hero Banner -->
    <section class="hero-banner">
        <div class="container">
            <span class="badge badge-veyra-secondary">CONCIERGE DESK</span>
            <h1>Let's talk.</h1>
            <p>Questions, feedback, order concerns or ideas? Send a message directly into the VEYRA feedback system.</p>
        </div>
    </section>

    <!-- Main Content -->
    <main class="container section-padding">
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card p-4 p-lg-5">
                    <h2>Contact VEYRA</h2>
                    
                    <?php if ($message != ""): ?>
                        <div class="alert alert-success"><?php echo $message; ?></div>
                    <?php endif; ?>
                    
                    <?php if ($error != ""): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <form method="POST" action="contact.php">
            <input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Name</label>
                                <input class="form-control" name="name" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input class="form-control" type="email" name="email" required>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label">Rating</label>
                                <select class="form-select" name="rating">
                                    <option value="5">★★★★★ — Excellent</option>
                                    <option value="4">★★★★☆ — Great</option>
                                    <option value="3">★★★☆☆ — Good</option>
                                    <option value="2">★★☆☆☆ — Needs work</option>
                                    <option value="1">★☆☆☆☆ — Poor</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Message</label>
                                <textarea class="form-control" name="message" rows="6" required placeholder="Tell us what you need..."></textarea>
                            </div>
                            <div class="col-12">
                                <button class="btn btn-primary btn-lg" type="submit" name="submit">Send Message ↗</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="col-lg-5">
                <div class="card p-4 p-lg-5 h-100">
                    <span class="badge badge-veyra-primary mb-3">SUPPORT</span>
                    <h3>Need a quick route?</h3>
                    <div class="glass-toolbar mb-3">
                        <strong>Shopping</strong>
                        <p class="text-muted mb-0">Go to the storefront and explore the catalogue.</p>
                        <a href="login.php" class="btn btn-outline-secondary btn-sm mt-2">Open Store</a>
                    </div>
                    <div class="glass-toolbar mb-3">
                        <strong>Order help</strong>
                        <p class="text-muted mb-0">Customers can review orders, returns and feedback from their portal.</p>
                    </div>
                    <div class="glass-toolbar">
                        <strong>General questions</strong>
                        <p class="text-muted mb-0">Check the FAQ for common answers before contacting support.</p>
                        <a href="faq.php" class="btn btn-outline-secondary btn-sm mt-2">Read FAQ</a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer-premium">
        <div class="container">
            <div class="footer-bottom">© 2026 VEYRA — Customer care, redesigned.</div>
        </div>
    </footer>

    <script src="assets/js/app.js"></script>
</body>
</html>