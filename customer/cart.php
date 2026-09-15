<?php
require_once __DIR__ . '/../config/db_connect.php';

// Start session for customer login management

// Redirect to login page if user is not logged in or not a customer
if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] == "" || $_SESSION['role'] != 'customer') {
    header("Location: ../login.php");
    exit();
}


$user_id = $_SESSION['user_id'];
$message = "";
$error = "";


// Get or create cart for this customer
$cart_id = 0;
$cart_query = "SELECT id FROM cart WHERE user_id = '$user_id' LIMIT 1";
$cart_result = mysqli_query($conn, $cart_query);

if ($cart_result && mysqli_num_rows($cart_result) > 0) {
    $cart_row = mysqli_fetch_assoc($cart_result);
    $cart_id = $cart_row['id'];
} else {
    $create_cart_query = "INSERT INTO cart (user_id) VALUES ('$user_id')";
    if (mysqli_query($conn, $create_cart_query)) {
        $cart_id = mysqli_insert_id($conn);
    }
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        verify_csrf();
// 1. Remove Item
    if (isset($_POST['remove_id'])) {
        $remove_id = $_POST['remove_id'];
        $delete_query = "DELETE FROM cart_items WHERE id = '$remove_id' AND cart_id = '$cart_id'";
        mysqli_query($conn, $delete_query);
        $message = "Item removed from your cart.";
    }

    // 2. Update Quantity
    if (isset($_POST['update_id']) && isset($_POST['quantity'])) {
        $update_id = $_POST['update_id'];
        $quantity = (int)$_POST['quantity'];

        if ($quantity <= 0) {
            $delete_query = "DELETE FROM cart_items WHERE id = '$update_id' AND cart_id = '$cart_id'";
            mysqli_query($conn, $delete_query);
            $message = "Item removed from your cart.";
        } else {
            // Check stock
            $stock_query = "SELECT p.stock FROM cart_items ci JOIN products p ON p.id = ci.product_id WHERE ci.id = '$update_id' AND ci.cart_id = '$cart_id' LIMIT 1";
            $stock_result = mysqli_query($conn, $stock_query);

            if ($stock_result && mysqli_num_rows($stock_result) > 0) {
                $stock_row = mysqli_fetch_assoc($stock_result);
                $available_stock = (int)$stock_row['stock'];

                if ($quantity > $available_stock) {
                    $quantity = $available_stock;
                    $message = "Quantity adjusted to current stock.";
                } else {
                    $message = "Cart updated.";
                }

                $update_query = "UPDATE cart_items SET quantity = '$quantity' WHERE id = '$update_id' AND cart_id = '$cart_id'";
                mysqli_query($conn, $update_query);
            } else {
                $error = "Cart item not found.";
            }
        }
    }

    // 3. Save to Wishlist
    if (isset($_POST['save_id'])) {
        $save_id = (int)$_POST['save_id'];
        $find_query = "SELECT product_id FROM cart_items WHERE id = '$save_id' AND cart_id = '$cart_id' LIMIT 1";
        $find_result = mysqli_query($conn, $find_query);

        if ($find_result && mysqli_num_rows($find_result) > 0) {
            $find_row = mysqli_fetch_assoc($find_result);
            $product_id = (int)$find_row['product_id'];

            $wish_id = 0;
            $wish_result = mysqli_query($conn, "SELECT id FROM wishlist WHERE user_id='$user_id' LIMIT 1");
            if ($wish_result && mysqli_num_rows($wish_result) > 0) {
                $wish_row = mysqli_fetch_assoc($wish_result);
                $wish_id = (int)$wish_row['id'];
            } else {
                $wish_stmt = mysqli_prepare($conn, 'INSERT INTO wishlist (user_id) VALUES (?)');
                if ($wish_stmt) {
                    mysqli_stmt_bind_param($wish_stmt, 'i', $user_id);
                    mysqli_stmt_execute($wish_stmt);
                    $wish_id = mysqli_insert_id($conn);
                    mysqli_stmt_close($wish_stmt);
                }
            }

            if ($wish_id > 0) {
                $wish_stmt = mysqli_prepare($conn, 'INSERT IGNORE INTO wishlist_items (wishlist_id, product_id) VALUES (?, ?)');
                if ($wish_stmt) {
                    mysqli_stmt_bind_param($wish_stmt, 'ii', $wish_id, $product_id);
                    mysqli_stmt_execute($wish_stmt);
                    mysqli_stmt_close($wish_stmt);
                }
            }

            $delete_query = "DELETE FROM cart_items WHERE id = '$save_id' AND cart_id = '$cart_id'";
            mysqli_query($conn, $delete_query);
            $message = "Item saved to your wishlist.";
        }
    }
}

// Fetch all cart items
$items = array();
$total = 0;

if ($cart_id > 0) {
    $items_query = "SELECT ci.id AS ci_id, ci.quantity, p.product_id, p.product_name, p.price, p.image, p.stock 
                    FROM cart_items ci 
                    JOIN products p ON p.id = ci.product_id 
                    WHERE ci.cart_id = '$cart_id' 
                    ORDER BY ci.id DESC";
    $items_result = mysqli_query($conn, $items_query);

    if ($items_result) {
        while ($row = mysqli_fetch_assoc($items_result)) {
            $items[] = $row;
            $total = $total + ($row['price'] * $row['quantity']);
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <link rel="icon" href="../favicon.svg" type="image/svg+xml">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>VEYRA — Your Cart</title>
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <link rel="stylesheet" href="../assets/css/finishing-touches.css">
</head>
<body>

    <!-- Navigation Bar -->
    <nav class="navbar navbar-premium">
        <div class="container">
            <a class="navbar-brand" href="customer_dashboard.php">VEYRA</a>
            <div class="d-flex gap-2">
                <a class="btn btn-outline-light btn-sm" href="shop.php">Continue Shopping</a>
                <a class="btn btn-primary btn-sm" href="customer_dashboard.php?logout=1">Logout</a>
            </div>
        </div>
    </nav>

    <!-- Main Container -->
    <div class="container section-padding">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <div>
                <span class="badge badge-veyra-secondary">YOUR SELECTION</span>
                <h1 class="mt-2">Shopping Cart</h1>
                <p class="text-muted">Live stock and database pricing are checked before checkout.</p>
            </div>
            <a class="btn btn-outline-secondary" href="my_orders.php">My Orders</a>
        </div>

        <?php if ($message != ""): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <?php if ($error != ""): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-8">
                <?php if (count($items) == 0): ?>
                    <div class="card p-5 text-center">
                        <div class="display-4 mb-3">🛍</div>
                        <h3>Your cart is waiting.</h3>
                        <p class="text-muted">Add something you love from the shop.</p>
                        <a href="shop.php" class="btn btn-primary">Browse Products</a>
                    </div>
                <?php else: ?>
                    <?php foreach ($items as $it): ?>
                        <div class="card mb-3">
                            <div class="card-body">
                                <div class="row align-items-center g-3">
                                    <div class="col-3 col-md-2">
                                        <?php if ($it['image'] != ""): ?>
                                            <img src="<?php echo htmlspecialchars($it['image']); ?>" alt="<?php echo htmlspecialchars($it['product_name']); ?>" loading="lazy" class="rounded-4" style="width:100%;height:90px;object-fit:cover" onerror="this.style.display='none'">
                                        <?php else: ?>
                                            <div class="rounded-4 d-grid place-items-center" style="height:90px;background:rgba(255,255,255,.05)">VEYRA</div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="col-9 col-md-4">
                                        <h5 class="mb-1"><?php echo htmlspecialchars($it['product_name']); ?></h5>
                                        <div class="text-muted small">Product ID: <?php echo htmlspecialchars($it['product_id']); ?></div>
                                        <div class="text-muted">PKR <?php echo number_format($it['price'], 2); ?></div>
                                        <div class="small mt-1 <?php echo ((int)$it['stock'] < (int)$it['quantity']) ? 'text-danger' : 'text-success'; ?>">
                                            Stock available: <?php echo htmlspecialchars($it['stock']); ?>
                                        </div>
                                    </div>

                                    <div class="col-md-3">
                                        <form method="POST" action="cart.php" class="d-flex gap-2">
            <input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                                            <input type="hidden" name="update_id" value="<?php echo $it['ci_id']; ?>">
                                            <input class="form-control" type="number" name="quantity" min="0" max="99" value="<?php echo $it['quantity']; ?>">
                                            <button class="btn btn-outline-secondary" title="Update quantity">↻</button>
                                        </form>
                                    </div>

                                    <div class="col-md-3 text-md-end">
                                        <strong class="product-price">PKR <?php echo number_format($it['price'] * $it['quantity'], 2); ?></strong>
                                        <div class="mt-2 d-flex d-md-inline-flex gap-2">
                                            <form method="POST" action="cart.php">
            <input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                                                <input type="hidden" name="save_id" value="<?php echo $it['ci_id']; ?>">
                                                <button class="btn btn-sm btn-outline-secondary">Save</button>
                                            </form>
                                            <form method="POST" action="cart.php">
            <input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                                                <input type="hidden" name="remove_id" value="<?php echo $it['ci_id']; ?>">
                                                <button class="btn btn-sm btn-outline-danger">Remove</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Order Summary Column -->
            <div class="col-lg-4">
                <div class="card sticky-lg-top" style="top:100px">
                    <div class="card-body p-4">
                        <h3>Order Summary</h3>
                        <hr>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Subtotal</span>
                            <strong>PKR <?php echo number_format($total, 2); ?></strong>
                        </div>
                        <div class="d-flex justify-content-between mb-3">
                            <span class="text-muted">Delivery</span>
                            <span class="text-success">Selected at checkout</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-4">
                            <strong>Total</strong>
                            <strong class="product-price">PKR <?php echo number_format($total, 2); ?></strong>
                        </div>
                        <?php if (count($items) > 0): ?>
                            <a href="checkout.php" class="btn btn-primary w-100">Secure Checkout →</a>
                        <?php else: ?>
                            <button type="button" class="btn btn-secondary w-100" disabled>Secure Checkout →</button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- External App Script -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/app.js"></script>
</body>
</html>