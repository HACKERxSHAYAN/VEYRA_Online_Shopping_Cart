<?php
require_once __DIR__ . '/../config/db_connect.php';


// Check if customer is logged in
$loggedCustomer = false;
if (isset($_SESSION['user_id']) && $_SESSION['user_id'] != "" && isset($_SESSION['role']) && $_SESSION['role'] == 'customer') {
    $loggedCustomer = true;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$p = null;
$related = array();
$error = "";
$message = "";

// Handle Add to Cart action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    verify_csrf();
    if (!$loggedCustomer) {
        header("Location: ../login.php?error=Please+sign+in+before+shopping.");
        exit();
    }

    $user_id = $_SESSION['user_id'];

    // Check product availability and stock
    $prod_query = "SELECT id, stock FROM products WHERE id = '$id' LIMIT 1";
    $prod_result = mysqli_query($conn, $prod_query);

    if ($prod_result && mysqli_num_rows($prod_result) > 0) {
        $row = mysqli_fetch_assoc($prod_result);
        $stock = (int)$row['stock'];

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
            $item_query = "SELECT id, quantity FROM cart_items WHERE cart_id = '$cartId' AND product_id = '$id' LIMIT 1";
            $item_result = mysqli_query($conn, $item_query);

            if ($item_result && mysqli_num_rows($item_result) > 0) {
                $existing = mysqli_fetch_assoc($item_result);
                $existing_qty = (int)$existing['quantity'];

                if ($existing_qty >= $stock) {
                    $error = "Maximum available quantity is already in your cart.";
                } else {
                    $item_id = $existing['id'];
                    $update_qty = "UPDATE cart_items SET quantity = quantity + 1 WHERE id = '$item_id'";
                    mysqli_query($conn, $update_qty);
                    header("Location: product.php?id=" . $id . "&added=1");
                    exit();
                }
            } else {
                $insert_item = "INSERT INTO cart_items (cart_id, product_id, quantity) VALUES ('$cartId', '$id', 1)";
                mysqli_query($conn, $insert_item);
                header("Location: product.php?id=" . $id . "&added=1");
                exit();
            }
        }
    } else {
        $error = "Product not found.";
    }
}

// Fetch single product details
if ($id > 0) {
    $p_query = "SELECT p.*, c.category_name 
                FROM products p 
                LEFT JOIN categories c ON c.id = p.category_id 
                WHERE p.id = '$id' LIMIT 1";
    $p_result = mysqli_query($conn, $p_query);

    if ($p_result && mysqli_num_rows($p_result) > 0) {
        $p = mysqli_fetch_assoc($p_result);

        // Fetch related products from same category
        $cat_id = $p['category_id'];
        $related_query = "SELECT id, product_name, price, image, stock, product_id 
                         FROM products 
                         WHERE category_id = '$cat_id' AND id != '$id' AND stock > 0 
                         ORDER BY id DESC LIMIT 4";
        $related_result = mysqli_query($conn, $related_query);

        if ($related_result) {
            while ($r_row = mysqli_fetch_assoc($related_result)) {
                $related[] = $r_row;
            }
        }
    } else {
        $error = "Product not found.";
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <link rel="icon" href="../favicon.svg" type="image/svg+xml">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?php echo htmlspecialchars($p != null ? $p['product_name'] : 'Product'); ?> — VEYRA</title>
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <link rel="stylesheet" href="../assets/css/finishing-touches.css">
    <style>
        .product-gallery-box {
            height: min(60vh, 520px);
            background: radial-gradient(circle at 30% 20%, rgba(217,182,90,.25), transparent 35%), linear-gradient(135deg, #250916, #101017);
            display: grid;
            place-items: center;
            border-radius: 12px;
            overflow: hidden;
        }
        .product-gallery-box img {
            max-width: 85%;
            max-height: 85%;
            object-fit: contain;
            transition: transform 0.3s ease;
        }
        .product-gallery-box img:hover {
            transform: scale(1.05);
        }
        .tab-content {
            background: rgba(255, 255, 255, 0.03);
            border-radius: 0 0 8px 8px;
            padding: 20px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-top: none;
        }
    </style>
</head>
<body>

    <!-- Navigation Bar -->
    <nav class="navbar navbar-premium">
        <div class="container">
            <a class="navbar-brand" href="../index.php">VEYRA</a>
            <div class="d-flex gap-2 flex-wrap">
                <a class="nav-link" href="shop.php">Shop</a>
                <?php if ($loggedCustomer): ?>
                    <a class="nav-link" href="cart.php">Cart</a>
                    <a class="nav-link" href="my_orders.php">Orders</a>
                    <a class="btn btn-outline-light btn-sm" href="customer_dashboard.php?logout=1">Logout</a>
                <?php else: ?>
                    <a class="btn btn-primary btn-sm" href="../login.php">Login</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Main Section Container -->
    <main class="container section-padding">
        <?php if ($p != null): ?>
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item"><a href="../index.php">Home</a></li>
                    <li class="breadcrumb-item"><a href="shop.php">Shop</a></li>
                    <?php if (!empty($p['category_name'])): ?><li class="breadcrumb-item"><a href="shop.php?category=<?php echo urlencode($p['category_id']); ?>"><?php echo htmlspecialchars($p['category_name']); ?></a></li><?php endif; ?>
                    <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($p['product_name']); ?></li>
                </ol>
            </nav>
        <?php endif; ?>
        <?php if ($error != ""): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($p != null): ?>
            <div class="row g-5 align-items-center">
                <!-- Product Image Column -->
                <div class="col-lg-6">
                    <div class="card overflow-hidden">
                        <div class="product-gallery-box">
                            <?php if ($p['image'] != ""): ?>
                                <img src="<?php echo htmlspecialchars($p['image']); ?>" alt="<?php echo htmlspecialchars($p['product_name']); ?>">
                            <?php else: ?>
                                <div class="display-1" style="color:var(--gold2);opacity:.8">✦</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Product Details Column -->
                <div class="col-lg-6">
                    <span class="badge badge-veyra-secondary">
                        <?php echo htmlspecialchars($p['category_name'] != "" ? $p['category_name'] : 'CURATED'); ?>
                    </span>
                    <h1 class="mt-3" style="font-family:'Playfair Display', Georgia, serif; color:#800020"><?php echo htmlspecialchars($p['product_name']); ?></h1>
                    <div class="text-muted small mb-2">Product Reference ID: <strong><?php echo htmlspecialchars($p['product_id']); ?></strong></div>
                    <div class="product-price display-6 mb-3 text-warning">PKR <?php echo number_format($p['price'], 2); ?></div>
                    <p class="text-muted lead"><?php echo htmlspecialchars($p['description'] != "" ? $p['description'] : 'A curated VEYRA selection.'); ?></p>

                    <!-- Availability & Warranty Badges -->
                    <div class="card p-3 my-4 bg-dark">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Stock Status</span>
                            <strong>
                                <?php if ((int)$p['stock'] > 0): ?>
                                    <span class="text-success">In Stock (<?php echo htmlspecialchars($p['stock']); ?> left)</span>
                                <?php else: ?>
                                    <span class="text-danger">Out of Stock</span>
                                <?php endif; ?>
                            </strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>Warranty Coverage</span>
                            <strong><?php echo htmlspecialchars($p['warranty'] != "" ? $p['warranty'] : '1 Year Standard Warranty'); ?></strong>
                        </div>
                    </div>

                    <?php if (isset($_GET['added'])): ?>
                        <div class="alert alert-success">Item added to your shopping cart.</div>
                    <?php endif; ?>

                    <?php if ($loggedCustomer): ?>
                        <form method="POST" action="product.php?id=<?php echo $id; ?>">
                            <input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                            <button type="submit" name="add_to_cart" class="btn btn-primary btn-lg w-100 mb-2" <?php echo ((int)$p['stock'] <= 0 ? 'disabled' : ''); ?>>Add to Cart ✦</button>
                        </form>
                    <?php else: ?>
                        <a href="../login.php" class="btn btn-primary btn-lg w-100 mb-2">Login to Purchase</a>
                    <?php endif; ?>

                    <a href="shop.php" class="btn btn-outline-secondary w-100">Back to Shop Catalogue</a>
                </div>
            </div>

            <!-- Product Tabs Section -->
            <div class="row mt-5">
                <div class="col-12">
                    <ul class="nav nav-tabs" id="productTab" role="tablist">
                        <li class="nav-item">
                            <button class="nav-link active" id="desc-tab" data-bs-toggle="tab" data-bs-target="#desc" type="button">Product Description</button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link" id="shipping-tab" data-bs-toggle="tab" data-bs-target="#shipping" type="button">Shipping & Returns</button>
                        </li>
                    </ul>
                    <div class="tab-content" id="productTabContent">
                        <div class="tab-pane fade show active" id="desc">
                            <p><?php echo htmlspecialchars($p['description'] != "" ? $p['description'] : 'No extended description available.'); ?></p>
                        </div>
                        <div class="tab-pane fade" id="shipping">
                            <p>All VEYRA products feature nationwide express delivery within 24 to 48 hours. Eligible for return within 7 days of arrival in original packaging.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Related Products Section -->
            <?php if (count($related) > 0): ?>
                <section class="mt-5">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <span class="badge badge-veyra-primary">RECOMMENDED</span>
                            <h3 class="mt-2" style="font-family:'Playfair Display', Georgia, serif; color:#800020">More from this category</h3>
                        </div>
                    </div>
                    <div class="row g-4">
                        <?php foreach ($related as $r): ?>
                            <div class="col-6 col-lg-3">
                                <div class="card h-100">
                                    <div style="height:160px;background:linear-gradient(135deg,#210815,#17131c);display:grid;place-items:center;overflow:hidden">
                                        <?php if ($r['image'] != ""): ?>
                                            <img src="<?php echo htmlspecialchars($r['image']); ?>" alt="<?php echo htmlspecialchars($r['product_name']); ?>" loading="lazy" style="width:100%;height:100%;object-fit:cover" onerror="this.style.display='none'">
                                        <?php else: ?>
                                            <span style="font-size:2.5rem;color:var(--gold2)">✦</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="card-body">
                                        <div class="small text-muted"><?php echo htmlspecialchars($r['product_id']); ?></div>
                                        <h6><?php echo htmlspecialchars($r['product_name']); ?></h6>
                                        <div class="product-price mb-2 text-warning">PKR <?php echo number_format($r['price'], 0); ?></div>
                                        <a class="btn btn-sm btn-outline-secondary w-100" href="product.php?id=<?php echo $r['id']; ?>">View Details</a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

        <?php else: ?>
            <div class="alert alert-info">Product not found.</div>
        <?php endif; ?>
    </main>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/app.js"></script>
</body>
</html>