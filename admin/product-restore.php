<?php
// =========================================================
// Admin - Restore a hidden product (US-A04, optional part)
// The opposite of product-delete.php: is_active = 1,
// so the product is visible in the shop again.
// This file has no HTML. It always goes back to the product list.
// =========================================================

// 1. Only admins may restore.
//    auth.php also loads functions.php and db-connect.php for us.
require_once __DIR__ . '/../components/auth.php';
require_admin();

// 2. Only accept the form (POST), not a normal link (GET)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/products.php');
}

// 3. The id of the product from the hidden form field
$id = (int) ($_POST['id'] ?? 0);

// 4. Does this product exist?
$stmt = mysqli_prepare($connect, "SELECT id, is_active FROM products WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$product) {
    set_flash('warning', 'Product not found.');
    redirect('admin/products.php');
}

// 5. Is it already visible?
if ($product['is_active'] == 1) {
    set_flash('info', 'This product is already visible in the shop.');
    redirect('admin/products.php');
}

// 6. Show the product again: is_active = 1
$stmt = mysqli_prepare($connect, "UPDATE products SET is_active = 1 WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

// 7. Back to the product list with a message
set_flash('success', 'The product is visible in the shop again.');
redirect('admin/products.php');
