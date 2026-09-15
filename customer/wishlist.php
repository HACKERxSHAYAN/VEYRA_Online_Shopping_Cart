<?php
require_once __DIR__ . '/../config/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] == '' || !isset($_SESSION['role']) || $_SESSION['role'] != 'customer') {
    header('Location: ../login.php');
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    verify_csrf();
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    $product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;

    if ($product_id > 0 && ($action == 'add' || $action == 'remove')) {
        $product_check = mysqli_query($conn, "SELECT id, product_name FROM products WHERE id=$product_id LIMIT 1");
        if ($product_check && mysqli_num_rows($product_check) > 0) {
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
                if ($action == 'add') {
                    $stmt = mysqli_prepare($conn, 'INSERT IGNORE INTO wishlist_items (wishlist_id, product_id) VALUES (?, ?)');
                    if ($stmt) {
                        mysqli_stmt_bind_param($stmt, 'ii', $wish_id, $product_id);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);
                        $message = 'Product saved to your wishlist.';
                    }
                } else {
                    $stmt = mysqli_prepare($conn, 'DELETE FROM wishlist_items WHERE wishlist_id=? AND product_id=?');
                    if ($stmt) {
                        mysqli_stmt_bind_param($stmt, 'ii', $wish_id, $product_id);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);
                        $message = 'Product removed from your wishlist.';
                    }
                }
            }
        } else {
            $error = 'Product not found.';
        }
    }
}

$products = array();
$sql = "SELECT p.id, p.product_id, p.product_name, p.price, p.image, p.stock, p.warranty, c.category_name
        FROM wishlist w
        JOIN wishlist_items wi ON wi.wishlist_id=w.id
        JOIN products p ON p.id=wi.product_id
        LEFT JOIN categories c ON c.id=p.category_id
        WHERE w.user_id=$user_id
        ORDER BY wi.created_at DESC";
$result = mysqli_query($conn, $sql);
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $products[] = $row;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <link rel="icon" href="../favicon.svg" type="image/svg+xml">
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>VEYRA — Wishlist</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="../assets/css/styles.css">
    <link rel="stylesheet" href="../assets/css/finishing-touches.css">
</head>
<body>
<nav class="navbar navbar-premium"><div class="container"><a class="navbar-brand" href="customer_dashboard.php">VEYRA</a><div class="d-flex gap-2"><a class="nav-link" href="shop.php">Shop</a><a class="nav-link active" href="wishlist.php">Wishlist</a><a class="nav-link" href="cart.php">Cart</a><a class="btn btn-outline-light btn-sm" href="customer_dashboard.php?logout=1">Logout</a></div></div></nav>
<main class="container section-padding">
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2"><div><span class="badge badge-veyra-secondary">SAVED FOR LATER</span><h1 class="mt-2">Your Wishlist</h1><p class="text-muted mb-0">Saved to your customer account, not just this browser.</p></div><a class="btn btn-primary" href="shop.php">Discover More</a></div>
<?php if($message!=''): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<?php if($error!=''): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
<?php if(count($products)==0): ?><div class="card p-5 text-center"><h3>Your wishlist is empty.</h3><p class="text-muted">Save products you want to revisit.</p><a class="btn btn-primary" href="shop.php">Browse Products</a></div><?php else: ?>
<div class="row g-4"><?php foreach($products as $p): ?><div class="col-sm-6 col-lg-4"><div class="card h-100 overflow-hidden"><div style="height:220px;background:linear-gradient(135deg,#210815,#17131c);display:grid;place-items:center"><?php if($p['image']!=''): ?><img src="<?php echo htmlspecialchars($p['image']); ?>" alt="<?php echo htmlspecialchars($p['product_name']); ?>" loading="lazy" style="max-width:90%;max-height:90%;object-fit:contain"><?php else: ?><span class="display-4" style="color:var(--gold2)">✦</span><?php endif; ?></div><div class="card-body d-flex flex-column"><div class="small text-muted mb-1"><?php echo htmlspecialchars($p['category_name'] ? $p['category_name'] : 'Curated'); ?></div><h5><?php echo htmlspecialchars($p['product_name']); ?></h5><div class="product-price mb-2">PKR <?php echo number_format($p['price'],2); ?></div><div class="small text-muted mb-3">Ref ID: <?php echo htmlspecialchars($p['product_id']); ?> · Stock: <?php echo (int)$p['stock']; ?></div><div class="mt-auto d-flex gap-2"><a href="product.php?id=<?php echo $p['id']; ?>" class="btn btn-primary flex-fill">View Product</a><form method="POST"><input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>"><input type="hidden" name="action" value="remove"><input type="hidden" name="product_id" value="<?php echo $p['id']; ?>"><button class="btn btn-outline-secondary">Remove</button></form></div></div></div></div><?php endforeach; ?></div>
<?php endif; ?>
</main><script src="../assets/js/app.js"></script></body></html>
