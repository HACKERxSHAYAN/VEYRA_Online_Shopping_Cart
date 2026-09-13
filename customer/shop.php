<?php
require_once __DIR__ . '/../config/db_connect.php';


// Check if customer is logged in
$loggedCustomer = false;
if (isset($_SESSION['user_id']) && $_SESSION['user_id'] != "" && isset($_SESSION['role']) && $_SESSION['role'] == 'customer') {
    $loggedCustomer = true;
}

// Handle logout action
if (isset($_GET['logout']) && $loggedCustomer) {
    session_unset();
    session_destroy();
    header("Location: ../login.php");
    exit();
}

$message = "";
$error = "";

// Handle Wishlist additions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['wishlist_product_id'])) {
    verify_csrf();
    if (!$loggedCustomer) {
        header("Location: ../login.php?error=Please+sign+in+to+save+wishlist+items.");
        exit();
    }

    $wid = (int)$_POST['wishlist_product_id'];
    $user_id = (int)$_SESSION['user_id'];
    if ($wid > 0) {
        $check_result = mysqli_query($conn, "SELECT id FROM products WHERE id=$wid LIMIT 1");
        if ($check_result && mysqli_num_rows($check_result) > 0) {
            $wish_id = 0;
            $wish_result = mysqli_query($conn, "SELECT id FROM wishlist WHERE user_id=$user_id LIMIT 1");
            if ($wish_result && mysqli_num_rows($wish_result) > 0) {
                $wish_row = mysqli_fetch_assoc($wish_result);
                $wish_id = (int)$wish_row['id'];
            } else {
                $stmt = mysqli_prepare($conn, 'INSERT INTO wishlist (user_id) VALUES (?)');
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'i', $user_id);
                    mysqli_stmt_execute($stmt);
                    $wish_id = mysqli_insert_id($conn);
                    mysqli_stmt_close($stmt);
                }
            }
            if ($wish_id > 0) {
                $stmt = mysqli_prepare($conn, 'INSERT IGNORE INTO wishlist_items (wishlist_id, product_id) VALUES (?, ?)');
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'ii', $wish_id, $wid);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
            }
        }
    }
    header("Location: shop.php");
    exit();
}

// Handle Add to Cart action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
    verify_csrf();
    if (!$loggedCustomer) {
        header("Location: ../login.php?error=Please+sign+in+before+adding+products+to+your+cart.");
        exit();
    }
    
    $productId = (int)$_POST['product_id'];
    $user_id = $_SESSION['user_id'];
    
    // Check product availability and stock
    $prod_query = "SELECT id, stock FROM products WHERE id = '$productId' LIMIT 1";
    $prod_result = mysqli_query($conn, $prod_query);
    
    if ($prod_result && mysqli_num_rows($prod_result) > 0) {
        $product = mysqli_fetch_assoc($prod_result);
        $stock = (int)$product['stock'];
        
        if ($stock < 1) {
            $error = "This product is currently out of stock.";
        } else {
            // Get or create cart for user
            $cartId = 0;
            $cart_query = "SELECT id FROM cart WHERE user_id = '$user_id' LIMIT 1";
            $cart_result = mysqli_query($conn, $cart_query);
            
            if ($cart_result && mysqli_num_rows($cart_result) > 0) {
                $cart_row = mysqli_fetch_assoc($cart_result);
                $cartId = $cart_row['id'];
            } else {
                $create_cart = "INSERT INTO cart (user_id) VALUES ('$user_id')";
                if (mysqli_query($conn, $create_cart)) {
                    $cartId = mysqli_insert_id($conn);
                }
            }
            
            // Check if item already exists in cart_items
            $item_query = "SELECT id, quantity FROM cart_items WHERE cart_id = '$cartId' AND product_id = '$productId' LIMIT 1";
            $item_result = mysqli_query($conn, $item_query);
            
            if ($item_result && mysqli_num_rows($item_result) > 0) {
                $existing = mysqli_fetch_assoc($item_result);
                $existing_qty = (int)$existing['quantity'];
                
                if ($existing_qty >= $stock) {
                    $error = "You already have the maximum available quantity in your cart.";
                } else {
                    $item_id = $existing['id'];
                    $update_qty = "UPDATE cart_items SET quantity = quantity + 1 WHERE id = '$item_id'";
                    mysqli_query($conn, $update_qty);
                    $message = "Product added to cart successfully.";
                }
            } else {
                $insert_item = "INSERT INTO cart_items (cart_id, product_id, quantity) VALUES ('$cartId', '$productId', 1)";
                mysqli_query($conn, $insert_item);
                $message = "Product added to cart successfully.";
            }
        }
    } else {
        $error = "Product not found.";
    }
}

// Handle search, filter, and sort variables
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$q_sql = mysqli_real_escape_string($conn, $q);
$category = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$sort = isset($_GET['sort']) ? $_GET['sort'] : "newest";

// Map sort options to SQL order by clause using basic if-else
$orderBy = "p.id DESC";
if ($sort == "price_low") {
    $orderBy = "p.price ASC";
} else if ($sort == "price_high") {
    $orderBy = "p.price DESC";
} else if ($sort == "name") {
    $orderBy = "p.product_name ASC";
} else if ($sort == "stock") {
    $orderBy = "p.stock DESC";
}

// Fetch categories for dropdown
$categories = array();
$cat_query = "SELECT id, category_name FROM categories ORDER BY category_name ASC";
$cat_result = mysqli_query($conn, $cat_query);
if ($cat_result) {
    while ($cat_row = mysqli_fetch_assoc($cat_result)) {
        $categories[] = $cat_row;
    }
}

// Build products query dynamically
$sql = "SELECT p.id, p.product_id, p.product_name, p.price, p.image, p.stock, p.description, c.category_name 
        FROM products p 
        LEFT JOIN categories c ON c.id = p.category_id 
        WHERE p.stock > 0";

if ($q != "") {
    $sql .= " AND (p.product_name LIKE '%$q_sql%' OR p.product_id LIKE '%$q_sql%' OR p.description LIKE '%$q_sql%')";
}

if ($category > 0) {
    $sql .= " AND p.category_id = '$category'";
}

$sql .= " ORDER BY " . $orderBy;

// Fetch products
$products = array();
$prod_result = mysqli_query($conn, $sql);
if ($prod_result) {
    while ($prod_row = mysqli_fetch_assoc($prod_result)) {
        $products[] = $prod_row;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>VEYRA — Curated Shop Catalogue</title>
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <style>
        /* Smooth Ticker / Moving Line Animation */
        .marquee-wrapper {
            background: #800020;
            color: #ffffff;
            overflow: hidden;
            white-space: nowrap;
            padding: 8px 0;
            font-size: 0.85rem;
            letter-spacing: 1px;
            text-transform: uppercase;
            font-weight: 600;
        }
        .marquee-content {
            display: inline-block;
            animation: marquee 22s linear infinite;
        }
        @keyframes marquee {
            0% { transform: translateX(100%); }
            100% { transform: translateX(-100%); }
        }
    </style>
</head>
<body>

    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-premium">
        <div class="container">
            <a class="navbar-brand" href="../index.php">VEYRA</a>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <?php if ($loggedCustomer): ?>
                    <a class="nav-link" href="customer_dashboard.php">Dashboard</a>
                    <a class="nav-link active" href="shop.php">Shop</a>
                    <a class="nav-link" href="cart.php">Cart</a>
                    <a class="nav-link" href="my_orders.php">Orders</a>
                    <a class="btn btn-outline-light btn-sm" href="shop.php?logout=1">Logout</a>
                <?php else: ?>
                    <a class="nav-link active" href="shop.php">Shop</a>
                    <a class="btn btn-outline-light btn-sm" href="../login.php">Login</a>
                    <a class="btn btn-primary btn-sm" href="../register.php">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Automatic Left-to-Right Animated Announcement Banner -->
    <div class="marquee-wrapper">
        <div class="marquee-content">
            ✦ FREE NATIONWIDE EXPRESS SHIPPING ON ALL ORDERS ✦ 100% CERTIFIED LUXURY PRODUCTS ✦ EXCLUSIVE DISCOUNTS ON NEW ARRIVALS ✦ SECURE ENCRYPTED CHECKOUT ✦
        </div>
    </div>

    <!-- Main Shop Container -->
    <main class="container section-padding mt-3">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
            <div>
                <span class="badge badge-veyra-secondary">CURATED CATALOGUE</span>
                <h1 class="mt-2" style="font-family:'Playfair Display',Georgia,serif;color:#800020">Explore Products</h1>
                <p class="text-muted mb-0">Browse the live VEYRA catalogue. Search by category, availability, or product title.</p>
            </div>
        </div>

        <!-- Filter / Search Form -->
        <form method="GET" action="shop.php" class="card p-3 mb-4 shadow-sm">
            <div class="row g-2 align-items-end">
                <div class="col-lg-5">
                    <label class="form-label font-weight-bold">Search</label>
                    <input class="form-control" name="q" value="<?php echo htmlspecialchars($q); ?>" placeholder="Search name, Product ID, or tags...">
                </div>
                <div class="col-md-4 col-lg-3">
                    <label class="form-label font-weight-bold">Category</label>
                    <select class="form-select" name="category">
                        <option value="0">All categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo ($category == $cat['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['category_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 col-lg-2">
                    <label class="form-label font-weight-bold">Sort By</label>
                    <select class="form-select" name="sort">
                        <option value="newest" <?php echo ($sort == 'newest') ? 'selected' : ''; ?>>Newest Arrivals</option>
                        <option value="price_low" <?php echo ($sort == 'price_low') ? 'selected' : ''; ?>>Price: Low to High</option>
                        <option value="price_high" <?php echo ($sort == 'price_high') ? 'selected' : ''; ?>>Price: High to Low</option>
                        <option value="name" <?php echo ($sort == 'name') ? 'selected' : ''; ?>>Alphabetical</option>
                        <option value="stock" <?php echo ($sort == 'stock') ? 'selected' : ''; ?>>Stock Level</option>
                    </select>
                </div>
                <div class="col-md-4 col-lg-2 d-grid">
                    <button type="submit" class="btn btn-primary">Apply Filters</button>
                </div>
            </div>
        </form>

        <!-- Status Alerts -->
        <?php if ($message != ""): ?>
            <div class="alert alert-success alert-dismissible fade show"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <?php if ($error != ""): ?>
            <div class="alert alert-danger alert-dismissible fade show"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- Products Grid Display -->
        <?php if (count($products) == 0): ?>
            <div class="alert alert-info text-center py-5">
                <h4>No products found matching your search criteria.</h4>
                <p class="text-muted">Try clearing search filters or checking back later.</p>
                <a href="shop.php" class="btn btn-outline-primary btn-sm mt-2">Reset Filters</a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($products as $product): ?>
                    <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                        <div class="card h-100 overflow-hidden">
                            <div class="card-img-container">
                                <?php if ($product['image'] != ""): ?>
                                    <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['product_name']); ?>">
                                <?php else: ?>
                                    <div class="d-flex align-items-center justify-content-center h-100" style="color:var(--gold2)">
                                        <span class="display-6">✦</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="card-body d-flex flex-column">
                                <span class="badge badge-veyra-secondary align-self-start mb-2">
                                    <?php echo htmlspecialchars($product['category_name'] != "" ? $product['category_name'] : 'Curated'); ?>
                                </span>
                                <h5 class="card-title mb-1"><?php echo htmlspecialchars($product['product_name']); ?></h5>
                                <p class="card-text text-muted small mb-2">Ref ID: <strong><?php echo htmlspecialchars($product['product_id']); ?></strong></p>
                                <div class="product-price fs-5 fw-bold text-warning mb-2">PKR <?php echo number_format($product['price'], 2); ?></div>
                                <small class="text-muted mb-3">Available Stock: <strong><?php echo htmlspecialchars($product['stock']); ?></strong></small>
                                
                                <div class="mt-auto d-flex gap-2">
                                    <a href="product.php?id=<?php echo $product['id']; ?>" class="btn btn-outline-secondary flex-fill">Details</a>
                                    <?php if ($loggedCustomer): ?>
                                        <form action="shop.php" method="POST" class="d-inline"><input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>"><input type="hidden" name="wishlist_product_id" value="<?php echo $product['id']; ?>"><button type="submit" class="btn btn-outline-secondary" title="Save to wishlist">♡</button></form>
                                        <form action="shop.php" method="POST" class="flex-fill">
            <input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                                            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                            <button type="submit" class="btn btn-primary w-100">Add Cart</button>
                                        </form>
                                    <?php else: ?>
                                        <a href="../login.php" class="btn btn-primary flex-fill">Login to Buy</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <!-- App Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>