<?php
require_once __DIR__ . '/../config/db_connect.php';

// Start session for admin check

// Verify admin user status
if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] == "" || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Handle logout
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: ../login.php");
    exit();
}


$message = "";
$error = "";

// Delete Product through POST only
if ($_SERVER['REQUEST_METHOD']=='POST' && isset($_POST['delete_id'])) {
    verify_csrf();
    $delete_id=(int)$_POST['delete_id'];
    $stmt=mysqli_prepare($conn,'DELETE FROM products WHERE id=? LIMIT 1');
    if($stmt){ mysqli_stmt_bind_param($stmt,'i',$delete_id); if(mysqli_stmt_execute($stmt)){$message='Product deleted successfully.';}else{$error='Unable to delete this product. It may be used by an existing order.';} mysqli_stmt_close($stmt); }
}

// Add or Edit Product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_name'])) {
        verify_csrf();
$editId = isset($_POST['edit_id']) ? $_POST['edit_id'] : '';
    $productName = trim(isset($_POST['product_name']) ? $_POST['product_name'] : '');
    $categoryId = (int)(isset($_POST['category_id']) ? $_POST['category_id'] : 0);
    $price = (float)(isset($_POST['price']) ? $_POST['price'] : 0);
    $description = trim(isset($_POST['description']) ? $_POST['description'] : '');
    $stock = (int)(isset($_POST['stock']) ? $_POST['stock'] : 0);
    $image = trim(isset($_POST['image']) ? $_POST['image'] : '');
    $warranty = trim(isset($_POST['warranty']) ? $_POST['warranty'] : '');

    if ($productName == "" || $categoryId == "" || $price == "" || $stock == "") {
        $error = "Please fill in all required fields.";
    } else {
        if ($editId != "") {
            // Update existing product
            $safe_name=mysqli_real_escape_string($conn,$productName);
            $safe_desc=mysqli_real_escape_string($conn,$description);
            $safe_image=mysqli_real_escape_string($conn,$image);
            $safe_warranty=mysqli_real_escape_string($conn,$warranty);
            $edit_id=(int)$editId;
            $update_query = "UPDATE products SET product_name='$safe_name', category_id=$categoryId, price=$price, description='$safe_desc', stock=$stock, image='$safe_image', warranty='$safe_warranty' WHERE id=$edit_id";
            if (mysqli_query($conn, $update_query)) {
                $message = "Product updated successfully.";
            } else {
                $error = "Database error while updating.";
            }
        } else {
            // Create a unique 7-digit product id required by the brief.
            $productId = 0;
            for($try=0;$try<25;$try++){
                $candidate=rand(1000000,9999999);
                $candidate_check=mysqli_query($conn,"SELECT id FROM products WHERE product_id='$candidate' LIMIT 1");
                if($candidate_check && mysqli_num_rows($candidate_check)==0){$productId=$candidate;break;}
            }
            $safe_name=mysqli_real_escape_string($conn,$productName);
            $safe_desc=mysqli_real_escape_string($conn,$description);
            $safe_image=mysqli_real_escape_string($conn,$image);
            $safe_warranty=mysqli_real_escape_string($conn,$warranty);
            $insert_query = "INSERT INTO products (product_id, product_name, category_id, price, description, stock, image, warranty) VALUES ('$productId','$safe_name',$categoryId,$price,'$safe_desc',$stock,'$safe_image','$safe_warranty')";
            if ($productId>0 && mysqli_query($conn, $insert_query)) {
                $message = "Product added successfully.";
            } else {
                $error = "Database error while adding.";
            }
        }
    }
}

// Fetch all products
$products = array();
$prod_query = "SELECT p.*, c.category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC";
$prod_result = mysqli_query($conn, $prod_query);

if ($prod_result) {
    while ($row = mysqli_fetch_assoc($prod_result)) {
        $products[] = $row;
    }
}

// Fetch categories for form dropdown
$categories = array();
$cat_query = "SELECT id, category_name FROM categories ORDER BY CASE WHEN category_name='Technology' THEN 0 ELSE 1 END, category_name ASC";
$cat_result = mysqli_query($conn, $cat_query);

if ($cat_result) {
    while ($row = mysqli_fetch_assoc($cat_result)) {
        $categories[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" href="../favicon.svg" type="image/svg+xml">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VEYRA - Manage Products</title>
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <link rel="stylesheet" href="../assets/css/finishing-touches.css">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-premium">
    <div class="container">
        <a class="navbar-brand" href="admin_dashboard.php">VEYRA</a>
        <div class="ms-auto">
            <a href="manage_products.php?logout=1" class="btn btn-outline-light btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container section-padding">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 style="font-family: 'Playfair Display', Georgia, serif; color: #800020;">Manage Products</h2>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#productModal" onclick="resetForm()">
            + Add New Product
        </button>
    </div>

    <?php if ($message != ""): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($error != ""): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Product ID</th>
                            <th>Product Name</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($products) == 0): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">No products found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($products as $product): ?>
                                <tr data-product='<?php echo htmlspecialchars(json_encode([
                                    'id' => $product['id'],
                                    'name' => $product['product_name'],
                                    'category_id' => $product['category_id'] ?? '',
                                    'price' => $product['price'],
                                    'stock' => $product['stock'],
                                    'description' => $product['description'] ?? '',
                                    'warranty' => $product['warranty'] ?? '',
                                    'image' => $product['image'] ?? ''
                                ]), ENT_QUOTES, 'UTF-8'); ?>'>
                                    <td><?php echo htmlspecialchars($product['product_id']); ?></td>
                                    <td><?php echo htmlspecialchars($product['product_name']); ?></td>
                                    <td><?php echo htmlspecialchars($product['category_name'] != "" ? $product['category_name'] : 'N/A'); ?></td>
                                    <td><?php echo number_format($product['price'], 2); ?></td>
                                    <td><?php echo htmlspecialchars($product['stock']); ?></td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="editProduct(<?php echo $product['id']; ?>)">Edit</button>
                                        <form method="POST" class="d-inline"><input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>"><input type="hidden" name="delete_id" value="<?php echo $product['id']; ?>"><button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this product?')">Delete</button></form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Product Form Modal -->
<div class="modal fade" id="productModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Add New Product</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="manage_products.php" method="POST">
            <input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                <div class="modal-body">
                    <input type="hidden" name="edit_id" id="edit_id" value="">

                    <div class="mb-3">
                        <label for="product_name" class="form-label">Product Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="product_name" name="product_name" required>
                    </div>

                    <div class="mb-3">
                        <label for="category_id" class="form-label">Category <span class="text-danger">*</span></label>
                        <select class="form-select" id="category_id" name="category_id" required>
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['category_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="price" class="form-label">Price <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" class="form-control" id="price" name="price" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="stock" class="form-label">Stock <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="stock" name="stock" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="image" class="form-label">Image URL</label>
                        <input type="text" class="form-control" id="image" name="image" placeholder="https://example.com/image.jpg">
                    </div>

                    <div class="mb-3">
                        <label for="warranty" class="form-label">Warranty</label>
                        <input type="text" class="form-control" id="warranty" name="warranty" placeholder="e.g. 1 Year">
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Product</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editProduct(id) {
    var row = document.querySelector('button[onclick="editProduct(' + id + ')"]').closest('tr');
    var data = JSON.parse(row.getAttribute('data-product'));

    document.getElementById('edit_id').value = data.id;
    document.getElementById('product_name').value = data.name;
    document.getElementById('category_id').value = data.category_id;
    document.getElementById('price').value = data.price;
    document.getElementById('stock').value = data.stock;
    document.getElementById('description').value = data.description;
    document.getElementById('warranty').value = data.warranty;
    document.getElementById('image').value = data.image;

    document.getElementById('modalTitle').innerText = 'Edit Product';
    new bootstrap.Modal(document.getElementById('productModal')).show();
}

function resetForm() {
    document.getElementById('edit_id').value = '';
    document.getElementById('product_name').value = '';
    document.getElementById('category_id').value = '';
    document.getElementById('price').value = '';
    document.getElementById('stock').value = '';
    document.getElementById('image').value = '';
    document.getElementById('warranty').value = '';
    document.getElementById('description').value = '';
    document.getElementById('modalTitle').innerText = 'Add New Product';
}
</script>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/app.js"></script>
</body>
</html>