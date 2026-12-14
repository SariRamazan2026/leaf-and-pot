<?php
// =========================================================
// Admin - Delete a product = soft delete (US-A04)
// Agreed with the mentor: we never really delete products.
// This file only HIDES the product: is_active = 0.
// The product disappears from the shop, but it stays in the database,
// so old orders can still show its name and price.
// There is no DELETE query in this file.
// This file has no HTML. It always goes back to the product list.
// =========================================================

// 1. Only admins may delete.
//    auth.php also loads functions.php and db-connect.php for us.
require_once __DIR__ . '/../components/auth.php';
require_admin();

// 2. Only accept the form (POST).
//    If someone opens this file directly in the browser (GET),
//    nothing happens, we just go back to the list.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/products.php');
}

// 3. The id of the product from the hidden form field.
//    (int) turns it into a whole number, something wrong becomes 0.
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

// 5. Is it already hidden? (e.g. clicked in two browser tabs)
if ($product['is_active'] == 0) {
    set_flash('info', 'This product is already hidden.');
    redirect('admin/products.php');
}

// 6. Hide the product: is_active = 0 (soft delete, no DELETE query!)
$stmt = mysqli_prepare($connect, "UPDATE products SET is_active = 0 WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

// 7. Back to the product list with a message
set_flash('success', 'The product was removed from the shop.');
redirect('admin/products.php');
