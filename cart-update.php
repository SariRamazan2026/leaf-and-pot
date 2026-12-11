<?php
// =========================================================
// Change the quantity of a cart line (US-R05) – POST only
// Quantity must be a whole number, at least 1 and not more than the stock.
// Only lines of the logged-in user can be changed.
// =========================================================
require_once __DIR__ . '/components/functions.php';
require_once __DIR__ . '/components/db-connect.php';
require_once __DIR__ . '/components/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('cart.php');
}

$user_id  = (int) $_SESSION['user_id'];
$line_id  = filter_var($_POST['line_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$quantity = filter_var($_POST['quantity'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($line_id === false) {
    redirect('cart.php');
}
if ($quantity === false) {
    set_flash('danger', 'The quantity must be a whole number of at least 1. To take a product out, use "Remove".');
    redirect('cart.php');
}

// Find the line – "AND ci.user_id = ?" makes sure it is MY line
$stmt = mysqli_prepare($connect,
    "SELECT ci.id, p.name, p.stock, p.is_active
     FROM cart_items ci
     JOIN products p ON p.id = ci.product_id
     WHERE ci.id = ? AND ci.user_id = ?");
mysqli_stmt_bind_param($stmt, "ii", $line_id, $user_id);
mysqli_stmt_execute($stmt);
$line = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$line) {
    set_flash('danger', 'This item is not in your cart.');
    redirect('cart.php');
}

if (!$line['is_active']) {
    set_flash('danger', e($line['name']) . ' is no longer available. Please remove it.');
    redirect('cart.php');
}

if ($quantity > (int) $line['stock']) {
    set_flash('warning', 'Only ' . (int) $line['stock'] . ' of ' . e($line['name']) . ' left in stock.');
    redirect('cart.php');
}

$stmt = mysqli_prepare($connect, "UPDATE cart_items SET quantity = ? WHERE id = ? AND user_id = ?");
mysqli_stmt_bind_param($stmt, "iii", $quantity, $line_id, $user_id);
mysqli_stmt_execute($stmt);

set_flash('success', 'Quantity of ' . e($line['name']) . ' updated.');
redirect('cart.php');
