<?php
// =========================================================
// Wishlist heart – POST only, from the product cards
// Plant not on my wishlist yet → add it. Already there → remove it.
// Saved in the database (wishlist_items), so every user has their own list.
// =========================================================
require_once __DIR__ . '/components/functions.php';
require_once __DIR__ . '/components/db-connect.php';
require_once __DIR__ . '/components/auth.php';

// Only POST (a link or a typed URL can't change the wishlist)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('shop.php');
}

// Where to go back to – only pages of our own project, otherwise the shop
$back = $_POST['back'] ?? '';
if ($back === '' || strpos($back, BASE_URL) !== 0 || strpos($back, '//') === 0) {
    $back = BASE_URL . 'shop.php';
}

function go_back($back)
{
    header('Location: ' . $back);
    exit;
}

// 1. Only for logged-in customers
if (!is_logged_in()) {
    $_SESSION['redirect_after_login'] = $back;
    set_flash('warning', 'Please log in to use your wishlist.');
    redirect('login.php');
}
require_login();   // also logs out users who were blocked in the meantime

if (is_admin()) {
    set_flash('info', 'The wishlist is for customer accounts.');
    go_back($back);
}

// 2. Check the input: a whole number, at least 1
$product_id = filter_var($_POST['product_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($product_id === false) {
    set_flash('danger', 'This product is not available.');
    go_back($back);
}

// 3. The product must exist
$stmt = mysqli_prepare($connect, "SELECT name, is_active FROM products WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $product_id);
mysqli_stmt_execute($stmt);
$product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$product) {
    set_flash('danger', 'This product is not available.');
    go_back($back);
}

$user_id = (int) $_SESSION['user_id'];

// 4. Already on my wishlist? → remove it (only MY row: user_id in the WHERE)
$stmt = mysqli_prepare($connect, "DELETE FROM wishlist_items WHERE user_id = ? AND product_id = ?");
mysqli_stmt_bind_param($stmt, "ii", $user_id, $product_id);
mysqli_stmt_execute($stmt);

if (mysqli_stmt_affected_rows($stmt) > 0) {
    set_flash('success', e($product['name']) . ' was removed from your wishlist.');
    go_back($back);
}

// 5. Not on it yet → add it (hidden products can't be added)
if ((int) $product['is_active'] !== 1) {
    set_flash('danger', 'This product is not available.');
    go_back($back);
}

// INSERT IGNORE: a double click can't add the same plant twice (UNIQUE user_id + product_id)
$stmt = mysqli_prepare($connect, "INSERT IGNORE INTO wishlist_items (user_id, product_id) VALUES (?, ?)");
mysqli_stmt_bind_param($stmt, "ii", $user_id, $product_id);
mysqli_stmt_execute($stmt);

set_flash('success', e($product['name']) . ' was added to your wishlist.');
go_back($back);
