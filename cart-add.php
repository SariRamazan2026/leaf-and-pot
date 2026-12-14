<?php
// =========================================================
// Add to cart (US-R04) – POST only, from the shop cards or the product page
// Same product again → quantity goes up (no second line). Never more than the stock.
// =========================================================
require_once __DIR__ . '/components/functions.php';
require_once __DIR__ . '/components/db-connect.php';
require_once __DIR__ . '/components/auth.php';

// Only POST (a link or a typed URL can't add things to the cart)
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

// 1. Visitors have to log in first – afterwards they come back to the page they were on
if (!is_logged_in()) {
    $_SESSION['redirect_after_login'] = $back;
    set_flash('warning', 'Please log in to use the cart.');
    redirect('login.php');
}
require_login();   // also logs out users who were blocked in the meantime

// Admins manage the shop, they don't buy
if (is_admin()) {
    set_flash('info', 'Please use a customer account to shop.');
    go_back($back);
}

// 2. Check the input: whole numbers, at least 1
$product_id = filter_var($_POST['product_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$quantity   = filter_var($_POST['quantity'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($product_id === false || $quantity === false) {
    set_flash('danger', 'Please choose a valid quantity (1 or more).');
    go_back($back);
}

// 3. The product must exist and be visible in the shop
$stmt = mysqli_prepare($connect, "SELECT id, name, stock FROM products WHERE id = ? AND is_active = 1");
mysqli_stmt_bind_param($stmt, "i", $product_id);
mysqli_stmt_execute($stmt);
$product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$product) {
    set_flash('danger', 'This product is not available.');
    go_back($back);
}

$stock = (int) $product['stock'];
if ($stock <= 0) {
    set_flash('danger', e($product['name']) . ' is out of stock.');
    go_back($back);
}

// 4. How many are already in the cart?
$user_id = (int) $_SESSION['user_id'];
$stmt = mysqli_prepare($connect, "SELECT id, quantity FROM cart_items WHERE user_id = ? AND product_id = ?");
mysqli_stmt_bind_param($stmt, "ii", $user_id, $product_id);
mysqli_stmt_execute($stmt);
$line = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$in_cart   = $line ? (int) $line['quantity'] : 0;
$new_total = $in_cart + $quantity;

// 5. Never more than the stock
if ($new_total > $stock) {
    if ($in_cart > 0) {
        set_flash('warning', 'Only ' . $stock . ' left in stock – you already have ' . $in_cart . ' in your cart.');
    } else {
        set_flash('warning', 'Only ' . $stock . ' left in stock.');
    }
    go_back($back);
}

// 6. Save: raise the quantity of the existing line, or add a new line
if ($line) {
    $stmt = mysqli_prepare($connect, "UPDATE cart_items SET quantity = ? WHERE id = ? AND user_id = ?");
    $line_id = (int) $line['id'];
    mysqli_stmt_bind_param($stmt, "iii", $new_total, $line_id, $user_id);
} else {
    $stmt = mysqli_prepare($connect, "INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "iii", $user_id, $product_id, $quantity);
}
mysqli_stmt_execute($stmt);

set_flash('success', e($product['name']) . ' was added to your cart.');
go_back($back);
