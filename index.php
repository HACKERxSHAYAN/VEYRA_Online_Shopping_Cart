<?php
require_once __DIR__ . '/config/db_connect.php';

// Fetch featured products directly from the existing VEYRA database.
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
    <link rel="icon" href="favicon.svg" type="image/svg+xml">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>VEYRA Online Shopping Cart — Luxury Commerce Store</title>
    <meta name="description" content="VEYRA Online Shopping Cart — a premium shopping experience with curated products, structured order tracking, secure checkout and service-focused support.">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/styles.css">
    <link rel="stylesheet" href="assets/css/finishing-touches.css">
</head>
<body>

    <!-- 1. Navigation -->
    <nav class="navbar navbar-expand-lg navbar-premium fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">VEYRA</a>
            <button class="navbar-toggler btn-outline-light" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu" aria-controls="navMenu" aria-expanded="false" aria-label="Toggle navigation">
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
                <div class="d-flex align-items-center gap-2 flex-wrap">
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

    <div id="veyra-marquee-home" class="veyra-marquee" aria-label="VEYRA service highlights">
        <div class="veyra-marquee-track">
            <span>✦ Guest browsing is welcome</span><span>✦ Secure checkout flow</span><span>✦ Clear order tracking</span><span>✦ Return & replacement support</span><span>✦ Guest browsing is welcome</span><span>✦ Secure checkout flow</span><span>✦ Clear order tracking</span><span>✦ Return & replacement support</span>
        </div>
    </div>

    <!-- 2. Hero -->
    <header class="section-padding text-center mt-5" style="background:radial-gradient(circle at 50% 20%,#3a1023 0%,#1b0a14 42%,#0d0a10 100%);padding-top:125px;padding-bottom:105px;">
        <div class="container">
            <span class="badge badge-veyra-secondary mb-3">VEYRA ONLINE SHOPPING CART</span>
            <h1 class="display-2 fw-bold mb-3" style="font-family:'Playfair Display',Georgia,serif;color:#fff;">Where every purchase feels intentional.</h1>
            <p class="lead text-white-50 mx-auto mb-4" style="max-width:800px;">
                VEYRA combines a curated shopping experience with a structured commerce workflow — from product discovery and cart management to checkout, payment, dispatch, delivery and after-sales service.
            </p>
            <div class="d-flex justify-content-center gap-3 flex-wrap">
                <a href="customer/shop.php" class="btn btn-primary btn-lg">Explore Store ↗</a>
                <a href="#why-veyra" class="btn btn-outline-light btn-lg">Discover VEYRA</a>
            </div>
            <div class="row g-3 justify-content-center mt-5">
                <div class="col-6 col-md-3"><div class="glass-toolbar h-100"><div class="h3 mb-1">01</div><small class="text-muted">Curated Catalog</small></div></div>
                <div class="col-6 col-md-3"><div class="glass-toolbar h-100"><div class="h3 mb-1">02</div><small class="text-muted">Structured Checkout</small></div></div>
                <div class="col-6 col-md-3"><div class="glass-toolbar h-100"><div class="h3 mb-1">03</div><small class="text-muted">Live Order Flow</small></div></div>
                <div class="col-6 col-md-3"><div class="glass-toolbar h-100"><div class="h3 mb-1">04</div><small class="text-muted">After-Sales Care</small></div></div>
            </div>
        </div>
    </header>

    <!-- 3. Trust Strip -->
    <section class="py-4 border-top border-bottom border-secondary border-opacity-25 bg-dark">
        <div class="container">
            <div class="row text-center g-4">
                <div class="col-6 col-md-3"><h5 class="text-gold mb-1">⚡ Express Delivery</h5><small class="text-muted">Clear dispatch and delivery stages</small></div>
                <div class="col-6 col-md-3"><h5 class="text-gold mb-1">✦ Curated Products</h5><small class="text-muted">Focused catalog for quality-first shopping</small></div>
                <div class="col-6 col-md-3"><h5 class="text-gold mb-1">🛡️ Protected Checkout</h5><small class="text-muted">Session-aware and CSRF-protected actions</small></div>
                <div class="col-6 col-md-3"><h5 class="text-gold mb-1">💬 Service Support</h5><small class="text-muted">Feedback, follow-ups, returns and replacement flow</small></div>
            </div>
        </div>
    </section>

    <!-- 4. Why VEYRA -->
    <section id="why-veyra" class="section-padding container">
        <div class="text-center mb-5">
            <span class="badge badge-veyra-secondary">WHY CHOOSE VEYRA</span>
            <h2 class="mt-2" style="font-family:'Playfair Display',Georgia,serif;color:#800020;">A shopping system built around the complete journey</h2>
            <p class="text-muted mx-auto" style="max-width:760px;">VEYRA is more than a product grid. Its value comes from connecting the customer-facing shopping experience with the operational workflow behind every order.</p>
        </div>
        <div class="row g-4">
            <div class="col-md-6 col-lg-4"><div class="card h-100 p-4"><div class="display-6 mb-3">🧭</div><h4>Easy Discovery</h4><p class="text-muted mb-0">Browse products, categories and product details from a clean catalog designed to help a customer decide quickly.</p></div></div>
            <div class="col-md-6 col-lg-4"><div class="card h-100 p-4"><div class="display-6 mb-3">🛒</div><h4>Smart Cart Journey</h4><p class="text-muted mb-0">Add, review, update and remove cart items before moving into a guided checkout experience.</p></div></div>
            <div class="col-md-6 col-lg-4"><div class="card h-100 p-4"><div class="display-6 mb-3">💳</div><h4>Flexible Payment Flow</h4><p class="text-muted mb-0">Supports the project's defined payment methods and records payment status alongside the order.</p></div></div>
            <div class="col-md-6 col-lg-4"><div class="card h-100 p-4"><div class="display-6 mb-3">📦</div><h4>Visible Order Lifecycle</h4><p class="text-muted mb-0">Orders can move through processing, dispatch, out-for-delivery and delivered states instead of becoming a black box after checkout.</p></div></div>
            <div class="col-md-6 col-lg-4"><div class="card h-100 p-4"><div class="display-6 mb-3">🔔</div><h4>Operational Awareness</h4><p class="text-muted mb-0">Notifications, order history and follow-up records make important changes easier to track across roles.</p></div></div>
            <div class="col-md-6 col-lg-4"><div class="card h-100 p-4"><div class="display-6 mb-3">↩️</div><h4>After-Sales Support</h4><p class="text-muted mb-0">Delivered orders can continue into feedback, return or replacement requests, connecting sales with service.</p></div></div>
        </div>
    </section>

    <!-- 5. Categories -->
    <section class="section-padding bg-dark">
        <div class="container">
            <div class="text-center mb-5">
                <span class="badge badge-veyra-secondary">CURATED DEPARTMENTS</span>
                <h2 class="mt-2" style="font-family:'Playfair Display',Georgia,serif;color:#fff;">Explore the VEYRA world</h2>
                <p class="text-white-50 mx-auto" style="max-width:720px;">The storefront is organized around premium lifestyle, technology and accessory categories so the first visit feels focused rather than overwhelming.</p>
            </div>
            <div class="row g-4">
                <div class="col-md-6 col-lg-3"><div class="card h-100 p-4 text-center"><div class="display-5 mb-3">⌚</div><h3>Luxury Watches</h3><p class="text-muted small">Precision timepieces engineered for an elevated everyday look.</p><a href="customer/shop.php" class="btn btn-outline-secondary btn-sm mt-auto">Browse Watches</a></div></div>
                <div class="col-md-6 col-lg-3"><div class="card h-100 p-4 text-center"><div class="display-5 mb-3">💻</div><h3>Premium Electronics</h3><p class="text-muted small">Modern devices and digital essentials selected for utility and style.</p><a href="customer/shop.php" class="btn btn-outline-secondary btn-sm mt-auto">Browse Tech</a></div></div>
                <div class="col-md-6 col-lg-3"><div class="card h-100 p-4 text-center"><div class="display-5 mb-3">👜</div><h3>Executive Accessories</h3><p class="text-muted small">Refined accessories and personal items designed for confident presentation.</p><a href="customer/shop.php" class="btn btn-outline-secondary btn-sm mt-auto">Browse Accessories</a></div></div>
                <div class="col-md-6 col-lg-3"><div class="card h-100 p-4 text-center"><div class="display-5 mb-3">✨</div><h3>Technology</h3><p class="text-muted small">Useful gadgets and digital lifestyle products for the modern customer.</p><a href="customer/shop.php" class="btn btn-outline-secondary btn-sm mt-auto">Browse Technology</a></div></div>
            </div>
        </div>
    </section>

    <!-- 6. Featured Products -->
    <section id="featured-products" class="section-padding">
        <div class="container">
            <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-4">
                <div><span class="badge badge-veyra-secondary">HANDPICKED FOR YOU</span><h2 class="mt-2" style="font-family:'Playfair Display',Georgia,serif;">Featured Products</h2><p class="text-muted mb-0">A live selection pulled from the VEYRA product catalog.</p></div>
                <a href="customer/shop.php" class="btn btn-outline-light">View Full Catalog ➔</a>
            </div>
            <div class="row g-4">
                <?php if (count($featuredProducts) == 0): ?>
                    <div class="col-12 text-center py-5"><p class="text-muted">No products available in the database currently.</p><a href="customer/shop.php" class="btn btn-primary">Check Store</a></div>
                <?php else: ?>
                    <?php foreach ($featuredProducts as $item): ?>
                        <div class="col-sm-6 col-lg-4">
                            <div class="card h-100 overflow-hidden">
                                <div class="card-img-container">
                                    <?php if ($item['image'] != ""): ?><img src="<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['product_name']); ?>" loading="lazy"><?php else: ?><div class="d-flex align-items-center justify-content-center h-100"><span class="display-4" style="color:var(--gold2)">✦</span></div><?php endif; ?>
                                </div>
                                <div class="card-body d-flex flex-column">
                                    <h5 class="card-title"><?php echo htmlspecialchars($item['product_name']); ?></h5>
                                    <p class="text-muted small mb-2"><?php echo htmlspecialchars(substr($item['description'], 0, 100)); ?>...</p>
                                    <div class="product-price mb-3 fw-bold text-warning">PKR <?php echo number_format($item['price'], 2); ?></div>
                                    <div class="mt-auto d-flex gap-2"><a href="customer/product.php?id=<?php echo $item['id']; ?>" class="btn btn-primary btn-sm flex-fill">View Details</a><a href="customer/cart.php?add=<?php echo $item['id']; ?>" class="btn btn-outline-secondary btn-sm">Add Cart</a></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- 7. How It Works -->
    <section class="section-padding bg-dark">
        <div class="container">
            <div class="text-center mb-5"><span class="badge badge-veyra-secondary">HOW VEYRA WORKS</span><h2 class="mt-2" style="font-family:'Playfair Display',Georgia,serif;color:#fff;">From first click to final delivery</h2><p class="text-white-50 mx-auto" style="max-width:760px;">Every stage has a defined purpose so the customer can understand what is happening and the operational team can act on the order.</p></div>
            <div class="row g-4">
                <div class="col-md-6 col-lg-3"><div class="glass-toolbar h-100 text-center p-4"><div class="display-6">01</div><h5 class="mt-3">Discover</h5><p class="text-muted mb-0">Explore products, review details and choose the items that fit your needs.</p></div></div>
                <div class="col-md-6 col-lg-3"><div class="glass-toolbar h-100 text-center p-4"><div class="display-6">02</div><h5 class="mt-3">Checkout</h5><p class="text-muted mb-0">Confirm cart contents, delivery choice and payment details before placing the order.</p></div></div>
                <div class="col-md-6 col-lg-3"><div class="glass-toolbar h-100 text-center p-4"><div class="display-6">03</div><h5 class="mt-3">Operate</h5><p class="text-muted mb-0">An employee claims, processes and dispatches the order through the operational queue.</p></div></div>
                <div class="col-md-6 col-lg-3"><div class="glass-toolbar h-100 text-center p-4"><div class="display-6">04</div><h5 class="mt-3">Complete</h5><p class="text-muted mb-0">The order moves to out-for-delivery and delivered, followed by feedback or after-sales service.</p></div></div>
            </div>
        </div>
    </section>

    <!-- 8. Role Experience -->
    <section class="section-padding container">
        <div class="text-center mb-5"><span class="badge badge-veyra-secondary">DESIGNED FOR EVERY ROLE</span><h2 class="mt-2" style="font-family:'Playfair Display',Georgia,serif;color:#800020;">One commerce system, three focused workspaces</h2><p class="text-muted mx-auto" style="max-width:760px;">Each account type sees the controls that belong to its responsibility, keeping customer shopping separate from operational and administrative work.</p></div>
        <div class="row g-4">
            <div class="col-lg-4"><div class="card h-100 p-4"><div class="small text-uppercase text-muted mb-2">Customer</div><h3>Shop with confidence</h3><p class="text-muted">Customers can browse, use the cart, checkout, review their own orders, track progress and continue into feedback or return/replacement support.</p><div class="mt-auto"><a href="register.php" class="btn btn-primary">Create Customer Account</a></div></div></div>
            <div class="col-lg-4"><div class="card h-100 p-4"><div class="small text-uppercase text-muted mb-2">Employee</div><h3>Run the order queue</h3><p class="text-muted">Employees focus on assigned operations: claim the order, process it, dispatch it, move it out for delivery and mark it delivered.</p><div class="mt-auto"><a href="login.php" class="btn btn-outline-secondary">Employee Login</a></div></div></div>
            <div class="col-lg-4"><div class="card h-100 p-4"><div class="small text-uppercase text-muted mb-2">Admin / Dealer</div><h3>Control the system</h3><p class="text-muted">Administrative tools cover products, employees, orders, customers, payments, FAQs, records and operational oversight.</p><div class="mt-auto"><a href="login.php" class="btn btn-outline-secondary">Admin Login</a></div></div></div>
        </div>
    </section>

    <!-- 9. Premium Standards -->
    <section class="section-padding bg-dark">
        <div class="container">
            <div class="row g-4 align-items-center">
                <div class="col-lg-5"><span class="badge badge-veyra-secondary">THE VEYRA STANDARD</span><h2 class="mt-2 text-white" style="font-family:'Playfair Display',Georgia,serif;">Premium quality is more than appearance.</h2><p class="text-white-50">A strong shopping project should feel polished on the surface and remain structured underneath. VEYRA is designed to demonstrate both sides during evaluation.</p></div>
                <div class="col-lg-7">
                    <div class="row g-3">
                        <div class="col-sm-6"><div class="card h-100 p-4"><h5>Clean Interfaces</h5><p class="text-muted small mb-0">Dark glassmorphism, focused typography and clear action hierarchy.</p></div></div>
                        <div class="col-sm-6"><div class="card h-100 p-4"><h5>Controlled Actions</h5><p class="text-muted small mb-0">Role restrictions and form security protect important operations.</p></div></div>
                        <div class="col-sm-6"><div class="card h-100 p-4"><h5>Traceable Orders</h5><p class="text-muted small mb-0">Order status, delivery state, status history and notifications work together.</p></div></div>
                        <div class="col-sm-6"><div class="card h-100 p-4"><h5>Service Continuity</h5><p class="text-muted small mb-0">Support does not end at checkout; returns, replacement and feedback remain connected.</p></div></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 10. Project Snapshot -->
    <section class="section-padding container">
        <div class="text-center mb-5"><span class="badge badge-veyra-secondary">PROJECT SNAPSHOT</span><h2 class="mt-2" style="font-family:'Playfair Display',Georgia,serif;color:#800020;">What makes the platform stand out</h2></div>
        <div class="row g-4">
            <div class="col-6 col-lg-3"><div class="kpi-card h-100"><div class="display-6">🛍️</div><div class="h3 mt-2">Catalog</div><p class="text-muted small mb-0">Product browsing, categories and detail pages.</p></div></div>
            <div class="col-6 col-lg-3"><div class="kpi-card h-100"><div class="display-6">📋</div><div class="h3 mt-2">Operations</div><p class="text-muted small mb-0">Employee order queue and delivery workflow.</p></div></div>
            <div class="col-6 col-lg-3"><div class="kpi-card h-100"><div class="display-6">🔐</div><div class="h3 mt-2">Security</div><p class="text-muted small mb-0">Session checks, CSRF protection and role boundaries.</p></div></div>
            <div class="col-6 col-lg-3"><div class="kpi-card h-100"><div class="display-6">💡</div><div class="h3 mt-2">Experience</div><p class="text-muted small mb-0">A premium presentation designed for practical usability.</p></div></div>
        </div>
    </section>

    <!-- 11. FAQ Preview -->
    <section class="section-padding bg-dark">
        <div class="container">
            <div class="text-center mb-5"><span class="badge badge-veyra-secondary">QUICK ANSWERS</span><h2 class="mt-2 text-white" style="font-family:'Playfair Display',Georgia,serif;">Questions customers usually ask</h2></div>
            <div class="accordion" id="veyraHomeFaq">
                <div class="accordion-item bg-transparent text-white border-secondary"><h2 class="accordion-header"><button class="accordion-button collapsed bg-dark text-white" type="button" data-bs-toggle="collapse" data-bs-target="#faqOne">How do I start shopping?</button></h2><div id="faqOne" class="accordion-collapse collapse" data-bs-parent="#veyraHomeFaq"><div class="accordion-body text-white-50">Open the Shop Catalog, review a product and add the item to your cart. Registration or sign-in is used when you continue into protected shopping actions.</div></div></div>
                <div class="accordion-item bg-transparent text-white border-secondary"><h2 class="accordion-header"><button class="accordion-button collapsed bg-dark text-white" type="button" data-bs-toggle="collapse" data-bs-target="#faqTwo">How can I track my order?</button></h2><div id="faqTwo" class="accordion-collapse collapse" data-bs-parent="#veyraHomeFaq"><div class="accordion-body text-white-50">Customers can use My Orders to review the current order status, delivery details and status history.</div></div></div>
                <div class="accordion-item bg-transparent text-white border-secondary"><h2 class="accordion-header"><button class="accordion-button collapsed bg-dark text-white" type="button" data-bs-toggle="collapse" data-bs-target="#faqThree">What happens after an order is placed?</button></h2><div id="faqThree" class="accordion-collapse collapse" data-bs-parent="#veyraHomeFaq"><div class="accordion-body text-white-50">The operational queue takes the order through claim, processing, dispatch, out-for-delivery and delivery stages as applicable.</div></div></div>
                <div class="accordion-item bg-transparent text-white border-secondary"><h2 class="accordion-header"><button class="accordion-button collapsed bg-dark text-white" type="button" data-bs-toggle="collapse" data-bs-target="#faqFour">Can I request a return or replacement?</button></h2><div id="faqFour" class="accordion-collapse collapse" data-bs-parent="#veyraHomeFaq"><div class="accordion-body text-white-50">Delivered orders can move into the return/replacement and feedback flow from the customer's order experience.</div></div></div>
            </div>
            <div class="text-center mt-4"><a href="faq.php" class="btn btn-outline-light">Open Full FAQ</a></div>
        </div>
    </section>

    <!-- 12. Final CTA -->
    <section class="section-padding text-center" style="background:radial-gradient(circle at center,#3d1126 0%,#170a12 45%,#0d0a10 100%);">
        <div class="container">
            <span class="badge badge-veyra-secondary mb-3">READY WHEN YOU ARE</span>
            <h2 class="display-5 fw-bold text-white" style="font-family:'Playfair Display',Georgia,serif;">Step inside the VEYRA experience.</h2>
            <p class="lead text-white-50 mx-auto mb-4" style="max-width:760px;">Discover products, build your cart and experience a commerce journey that stays connected from the first interaction to after-sales service.</p>
            <div class="d-flex justify-content-center gap-3 flex-wrap"><a href="customer/shop.php" class="btn btn-primary btn-lg">Start Shopping ↗</a><a href="about.php" class="btn btn-outline-light btn-lg">Learn About VEYRA</a></div>
        </div>
    </section>

    <!-- 13. Footer -->
    <footer class="py-5 bg-black border-top border-secondary border-opacity-25 text-white-50">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-5"><div class="navbar-brand text-white">VEYRA</div><p class="small mt-3 mb-0">A premium online shopping cart project focused on product discovery, secure actions and a complete order lifecycle.</p></div>
                <div class="col-6 col-lg-2"><h6 class="text-white">Explore</h6><div class="small d-grid gap-2"><a class="text-white-50 text-decoration-none" href="customer/shop.php">Shop</a><a class="text-white-50 text-decoration-none" href="about.php">About</a><a class="text-white-50 text-decoration-none" href="faq.php">FAQ</a></div></div>
                <div class="col-6 col-lg-2"><h6 class="text-white">Account</h6><div class="small d-grid gap-2"><a class="text-white-50 text-decoration-none" href="login.php">Sign In</a><a class="text-white-50 text-decoration-none" href="register.php">Register</a><a class="text-white-50 text-decoration-none" href="customer/cart.php">Cart</a></div></div>
                <div class="col-lg-3"><h6 class="text-white">Support</h6><div class="small d-grid gap-2"><a class="text-white-50 text-decoration-none" href="contact.php">Contact VEYRA</a><a class="text-white-50 text-decoration-none" href="legal.php">Legal & Privacy</a><span>Structured for final evaluation readiness.</span></div></div>
            </div>
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 small border-top border-secondary border-opacity-25 mt-4 pt-4"><span>© <?php echo date('Y'); ?> VEYRA Online Shopping Cart. All rights reserved.</span><span>Designed for excellence.</span></div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
