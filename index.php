<?php
require_once __DIR__ . '/config/db_connect.php';

// Start session



// Fetch top featured products directly from database
$featuredProducts = array();
if ($conn) {
    $prod_query = "SELECT * FROM products ORDER BY id DESC LIMIT 6";
    $prod_result = mysqli_query($conn, $prod_query);

    if ($prod_result) {
        while ($row = mysqli_fetch_assoc($prod_result)) {
            $featuredProducts[] = $row;
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>VEYRA — Luxury Commerce Store</title>
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>

    <!-- 1. Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-premium fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">VEYRA</a>
            <button class="navbar-toggler btn-outline-light" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navMenu">
                <ul class="navbar-nav me-auto ms-4 mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link active" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="customer/shop.php">Shop Catalog</a></li>
                    <li class="nav-item"><a class="nav-link" href="about.php">About VEYRA</a></li>
                    <li class="nav-item"><a class="nav-link" href="faq.php">FAQ</a></li>
                    <li class="nav-item"><a class="nav-link" href="contact.php">Contact</a></li>
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <a href="customer/cart.php" class="btn btn-outline-light btn-sm">Cart 🛒</a>
                    <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] != ""): ?>
                        <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                            <a href="admin/admin_dashboard.php" class="btn btn-primary btn-sm">Admin Center</a>
                        <?php elseif (isset($_SESSION['role']) && $_SESSION['role'] == 'employee'): ?>
                            <a href="employee/employee_dashboard.php" class="btn btn-primary btn-sm">Ops Hub</a>
                        <?php else: ?>
                            <a href="customer/customer_dashboard.php" class="btn btn-primary btn-sm">My Account</a>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-outline-light btn-sm">Sign In</a>
                        <a href="register.php" class="btn btn-primary btn-sm">Register</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- 2. Hero Section -->
    <header class="section-padding text-center mt-5" style="background: radial-gradient(circle at center, #2b0c1b 0%, #0d0a10 100%); padding-top: 100px; padding-bottom: 80px;">
        <div class="container">
            <span class="badge badge-veyra-secondary mb-3">EXCLUSIVE LUXURY COLLECTION</span>
            <h1 class="display-3 fw-bold mb-3" style="font-family: 'Playfair Display', Georgia, serif; color: #fff;">
                Where every purchase feels intentional.
            </h1>
            <p class="lead text-white-50 mx-auto mb-4" style="max-width: 700px;">
                Discover handpicked luxury goods, crafted with timeless precision. Explore high-end tech, accessories, and curated lifestyle essentials.
            </p>
            <div class="d-flex justify-content-center gap-3">
                <a href="customer/shop.php" class="btn btn-primary btn-lg">Explore Store ↗</a>
                <a href="#featured-products" class="btn btn-outline-light btn-lg">View Featured</a>
            </div>
        </div>
    </header>

    <!-- 3. Value Proposition Badges -->
    <section class="py-4 border-top border-bottom border-secondary border-opacity-25 bg-dark">
        <div class="container">
            <div class="row text-center g-4">
                <div class="col-6 col-md-3">
                    <h5 class="text-gold mb-1">⚡ Express Delivery</h5>
                    <small class="text-muted">Safe & fast nationwide dispatch</small>
                </div>
                <div class="col-6 col-md-3">
                    <h5 class="text-gold mb-1">✦ 100% Authentic</h5>
                    <small class="text-muted">Certified genuine luxury goods</small>
                </div>
                <div class="col-6 col-md-3">
                    <h5 class="text-gold mb-1">🛡️ Secure Payment</h5>
                    <small class="text-muted">Encrypted checkout options</small>
                </div>
                <div class="col-6 col-md-3">
                    <h5 class="text-gold mb-1">💬 24/7 Support</h5>
                    <small class="text-muted">Dedicated concierge care</small>
                </div>
            </div>
        </div>
    </section>

    <!-- 4. Categories Showcase Grid -->
    <section class="section-padding container">
        <div class="text-center mb-5">
            <span class="badge badge-veyra-secondary">CURATED DEPARTMENTS</span>
            <h2 class="mt-2" style="font-family: 'Playfair Display', Georgia, serif; color: #800020;">Explore Categories</h2>
        </div>
        <div class="row g-4">
            <div class="col-md-3">
                <div class="card h-100 p-4 text-center overflow-hidden">
                    <h3 style="font-family: 'Playfair Display', serif;">Luxury Watches</h3>
                    <p class="text-muted small">Precision timepieces engineered for sophistication.</p>
                    <a href="customer/shop.php" class="btn btn-outline-secondary btn-sm mt-auto">Browse Watches</a>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card h-100 p-4 text-center overflow-hidden">
                    <h3 style="font-family: 'Playfair Display', serif;">Premium Electronics</h3>
                    <p class="text-muted small">State of the art gadgets built for seamless lifestyle.</p>
                    <a href="customer/shop.php" class="btn btn-outline-secondary btn-sm mt-auto">Browse Tech</a>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card h-100 p-4 text-center overflow-hidden">
                    <h3 style="font-family: 'Playfair Display', serif;">Executive Accessories</h3>
                    <p class="text-muted small">Leather goods and handcrafted personal items.</p>
                    <a href="customer/shop.php" class="btn btn-outline-secondary btn-sm mt-auto">Browse Accessories</a>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card h-100 p-4 text-center overflow-hidden">
                    <h3 style="font-family: 'Playfair Display', serif;">Technology</h3>
                    <p class="text-muted small">Latest gadgets and digital essentials.</p>
                    <a href="customer/shop.php" class="btn btn-outline-secondary btn-sm mt-auto">Browse Technology</a>
                </div>
            </div>
        </div>
    </section>

    <!-- 5. Featured Products Showcase -->
    <section id="featured-products" class="section-padding bg-dark">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <span class="badge badge-veyra-secondary">HANDPICKED FOR YOU</span>
                    <h2 class="mt-2" style="font-family: 'Playfair Display', Georgia, serif; color: #fff;">Featured Products</h2>
                </div>
                <a href="customer/shop.php" class="btn btn-outline-light">View Full Catalog ➔</a>
            </div>

            <div class="row g-4">
                <?php if (count($featuredProducts) == 0): ?>
                    <div class="col-12 text-center py-5">
                        <p class="text-muted">No products available in database currently.</p>
                        <a href="customer/shop.php" class="btn btn-primary">Check Store</a>
                    </div>
                <?php else: ?>
                    <?php foreach ($featuredProducts as $item): ?>
                        <div class="col-sm-6 col-lg-4">
                            <div class="card h-100 overflow-hidden">
                                <div class="card-img-container">
                                    <?php if ($item['image'] != ""): ?>
                                        <img src="<?php echo htmlspecialchars($item['image']); ?>" alt="Product">
                                    <?php else: ?>
                                        <div class="d-flex align-items-center justify-content-center h-100">
                                            <span class="display-4" style="color:var(--gold2)">✦</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="card-body d-flex flex-column">
                                    <h5 class="card-title"><?php echo htmlspecialchars($item['product_name']); ?></h5>
                                    <p class="text-muted small mb-2"><?php echo htmlspecialchars(substr($item['description'], 0, 80)); ?>...</p>
                                    <div class="product-price mb-3 fw-bold text-warning">
                                        PKR <?php echo number_format($item['price'], 2); ?>
                                    </div>
                                    <div class="mt-auto d-flex gap-2">
                                        <a href="customer/product.php?id=<?php echo $item['id']; ?>" class="btn btn-primary btn-sm flex-fill">View Details</a>
                                        <a href="customer/cart.php?add=<?php echo $item['id']; ?>" class="btn btn-outline-secondary btn-sm">Add Cart</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- 6. Footer -->
    <footer class="py-5 bg-black border-top border-secondary border-opacity-25 text-white-50">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center small">
                <span>© <?php echo date('Y'); ?> VEYRA Commerce System. All rights reserved.</span>
                <span>Designed for excellence</span>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>