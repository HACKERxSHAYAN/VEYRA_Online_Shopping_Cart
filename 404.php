<?php
require_once __DIR__ . '/config/db_connect.php';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>VEYRA — Page Not Found</title>
<meta name="description" content="The requested VEYRA page could not be found.">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
<nav class="navbar navbar-premium"><div class="container"><a class="navbar-brand" href="index.php">VEYRA</a><a class="btn btn-outline-light btn-sm" href="login.php">Account</a></div></nav>
<main class="container section-padding">
<div class="card p-5 text-center mx-auto" style="max-width:760px">
<span class="badge badge-veyra-secondary align-self-center">404 · NAVIGATION ERROR</span>
<h1 class="display-2 mt-3 mb-2">Lost in the collection.</h1>
<p class="lead text-muted">The page you requested is not available. The VEYRA storefront is still here.</p>
<div class="d-flex justify-content-center gap-2 flex-wrap mt-3"><a class="btn btn-primary" href="index.php">Return Home</a><a class="btn btn-outline-secondary" href="customer/shop.php">Browse Shop</a><a class="btn btn-outline-secondary" href="contact.php">Contact VEYRA</a></div>
</div>
</main>
</body>
</html>
