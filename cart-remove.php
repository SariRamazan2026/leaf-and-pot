<?php
// =========================================================
// Remove a line from the cart (US-R05) – POST only
// Only lines of the logged-in user can be removed.
// =========================================================
require_once __DIR__ . '/components/functions.php';
require_once __DIR__ . '/components/db-connect.php';
require_once __DIR__ . '/components/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('cart.php');
}

$user_id = (int) $_SESSION['user_id'];
$line_id = filter_var($_POST['line_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($line_id === false) {
    redirect('cart.php');
}

// "AND user_id = ?" → someone else's cart line is never touched
$stmt = mysqli_prepare($connect, "DELETE FROM cart_items WHERE id = ? AND user_id = ?");
mysqli_stmt_bind_param($stmt, "ii", $line_id, $user_id);
mysqli_stmt_execute($stmt);

if (mysqli_stmt_affected_rows($stmt) === 1) {
    set_flash('success', 'The product was removed from your cart.');
} else {
    set_flash('danger', 'This item is not in your cart.');
}
redirect('cart.php');
