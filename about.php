<?php 
require_once __DIR__ . '/config/db_connect.php'; 
?>
<!doctype html>
<html lang="en">
<head>
    <link rel="icon" href="favicon.svg" type="image/svg+xml">
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>VEYRA — About</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/css/styles.css">
    <link rel="stylesheet" href="assets/css/finishing-touches.css">
</head>
<body>

  <!-- Navigation -->
  <nav class="navbar navbar-expand-lg navbar-premium">
    <div class="container">
      <a class="navbar-brand" href="index.php">VEYRA</a>
      <div class="d-flex gap-2">
        <a class="nav-link" href="index.php">Home</a>
        <a class="nav-link active" href="about.php">About</a>
        <a class="nav-link" href="contact.php">Contact</a>
        <a class="btn btn-primary btn-sm" href="login.php">Enter Store</a>
      </div>
    </div>
  </nav>

  <!-- Hero Section -->
  <section class="hero-banner">
    <div class="container">
      <span class="badge badge-veyra-secondary">THE VEYRA STORY</span>
      <h1>Commerce, elevated.</h1>
      <p>A complete digital shopping ecosystem where discovery, checkout, customer care and operations feel like one beautifully connected experience.</p>
    </div>
  </section>

  <!-- Main Content -->
  <main class="container section-padding">
    <div class="row g-4 align-items-stretch">
      
      <!-- Mission Card -->
      <div class="col-lg-7">
        <div class="card h-100 p-4 p-lg-5">
          <span class="badge badge-veyra-primary mb-3">OUR MISSION</span>
          <h2>Make every interaction feel intentional.</h2>
          <p class="text-muted">VEYRA is designed around one simple idea: an online store should not feel like a collection of pages. It should feel like a product. Every screen has a purpose, every action has feedback, and every role has a clear workspace.</p>
          
          <div class="row g-3 mt-2">
            <div class="col-sm-4">
              <div class="kpi-card">
                <div class="kpi-value">01</div>
                <small class="text-muted">Discover</small>
              </div>
            </div>
            <div class="col-sm-4">
              <div class="kpi-card">
                <div class="kpi-value">02</div>
                <small class="text-muted">Purchase</small>
              </div>
            </div>
            <div class="col-sm-4">
              <div class="kpi-card">
                <div class="kpi-value">03</div>
                <small class="text-muted">Deliver</small>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Roles Card -->
      <div class="col-lg-5">
        <div class="card h-100 p-4 p-lg-5">
          <span class="badge badge-veyra-secondary mb-3">BUILT FOR EVERY ROLE</span>
          <h3>Customer</h3>
          <p class="text-muted">Browse, search, cart, checkout, order history, feedback and returns.</p>
          <h3>Employee</h3>
          <p class="text-muted">Process orders, manage dispatch and keep deliveries moving.</p>
          <h3>Admin</h3>
          <p class="text-muted">Control products, people, orders, records and the operational picture.</p>
        </div>
      </div>

    </div>

    <!-- Feature Cards -->
    <div class="row g-4 mt-2">
      <div class="col-md-4">
        <div class="card h-100 p-4">
          <h4>Premium UX</h4>
          <p class="text-muted">Glassmorphism, layered depth, micro-interactions, responsive layouts and motion that communicates state.</p>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card h-100 p-4">
          <h4>Real backend</h4>
          <p class="text-muted">PHP + procedural MySQLi powers authentication, products, carts, orders, payments, returns and role-based dashboards.</p>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card h-100 p-4">
          <h4>Ready to grow</h4>
          <p class="text-muted">The same architecture can be extended with payment gateways, email notifications, analytics and inventory automation.</p>
        </div>
      </div>
    </div>
  </main>

  <!-- Footer -->
  <footer class="footer-premium">
    <div class="container">
      <div class="row g-4">
        <div class="col-md-6">
          <h5>VEYRA</h5>
          <p class="text-muted">Luxury commerce with operational intelligence.</p>
        </div>
        <div class="col-md-6 text-md-end">
          <a href="index.php" class="me-3">Home</a>
          <a href="contact.php" class="me-3">Contact</a>
          <a href="faq.php">FAQ</a>
        </div>
      </div>
      <div class="footer-bottom">
        © 2026 VEYRA. All rights reserved.
      </div>
    </div>
  </footer>

  <script src="assets/js/app.js"></script>
</body>
</html>