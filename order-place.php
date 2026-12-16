<?php
// =========================================================
// Place order (US-R07) – POST only, from the "Place order" button on checkout-summary.php
//
// Everything happens in ONE transaction: either all steps work, or nothing is saved.
//   1. lock the products in the cart (FOR UPDATE) and check them again
//   2. calculate the total on the server from the DATABASE prices
//   3. save the order + one order_items line per product (with the price of today)
//   4. lower the stock
//   5. empty the cart
// =========================================================
require_once __DIR__ . '/components/functions.php';
require_once __DIR__ . '/components/db-connect.php';
require_once __DIR__ . '/components/auth.php';
require_login();

// Only POST – typing the URL or reloading never places an order
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('checkout-summary.php');
}

// Shipping details from the checkout page
if (empty($_SESSION['checkout'])) {
    redirect('checkout.php');
}
$ship    = $_SESSION['checkout'];
$user_id = (int) $_SESSION['user_id'];

try {
    // ---------------------------------------------------------
    // Start the transaction
    // ---------------------------------------------------------
    mysqli_begin_transaction($connect);

    // 1. Load the cart and LOCK these product rows until commit/rollback.
    //    Two people buying the last plant at the same time → the second one waits
    //    and then sees the new stock.
    $stmt = mysqli_prepare($connect,
        "SELECT ci.product_id, ci.quantity, p.name, p.price, p.stock, p.is_active
         FROM cart_items ci
         JOIN products p ON p.id = ci.product_id
         WHERE ci.user_id = ?
         ORDER BY ci.id
         FOR UPDATE");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $lines = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

    if (count($lines) === 0) {
        mysqli_rollback($connect);
        set_flash('info', 'Your cart is empty – nothing was ordered.');
        redirect('cart.php');
    }

    // 2. Check every line again (stock may have changed since the cart page)
    $problems = [];
    $total    = 0;
    foreach ($lines as $line) {
        if (!$line['is_active']) {
            $problems[] = $line['name'] . ' is no longer available';
        } elseif ((int) $line['quantity'] > (int) $line['stock']) {
            $problems[] = 'only ' . (int) $line['stock'] . ' of ' . $line['name'] . ' left in stock';
        }
        // Total from the DATABASE prices – nothing from the form is used
        $total += $line['price'] * $line['quantity'];
    }
    $total = round($total, 2);

    if (!empty($problems)) {
        mysqli_rollback($connect);
        set_flash('danger', 'Your order was not placed: ' . e(implode(', ', $problems)) . '. Please check your cart.');
        redirect('cart.php');
    }

    // 2b. F2 (test report): the customer only pays the total they SAW on the summary page.
    //     If a price (or a quantity in another tab) changed since then → show the summary again.
    $shown_total = $_SESSION['checkout_total'] ?? null;
    if ($shown_total === null || abs($total - (float) $shown_total) > 0.001) {
        mysqli_rollback($connect);
        set_flash('warning', 'The total of your order has changed (a price or a quantity changed). '
                           . 'Please check the new total and click "Place order" again.');
        redirect('checkout-summary.php');
    }

    // 3a. Save the order (status "pending" and order_date come from the database defaults)
    $stmt = mysqli_prepare($connect,
        "INSERT INTO orders (user_id, total, shipping_name, shipping_address, shipping_city, shipping_zip)
         VALUES (?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "idssss", $user_id, $total,
        $ship['shipping_name'], $ship['shipping_address'], $ship['shipping_city'], $ship['shipping_zip']);
    mysqli_stmt_execute($stmt);
    $order_id = mysqli_insert_id($connect);

    // 3b. One line per product, with the price of TODAY (unit_price)
    $item_stmt  = mysqli_prepare($connect,
        "INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)");
    // 4. Lower the stock – "AND stock >= ?" is an extra safety net, it can never go below 0
    $stock_stmt = mysqli_prepare($connect,
        "UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");

    foreach ($lines as $line) {
        $product_id = (int) $line['product_id'];
        $quantity   = (int) $line['quantity'];
        $price      = (float) $line['price'];

        mysqli_stmt_bind_param($item_stmt, "iiid", $order_id, $product_id, $quantity, $price);
        mysqli_stmt_execute($item_stmt);

        mysqli_stmt_bind_param($stock_stmt, "iii", $quantity, $product_id, $quantity);
        mysqli_stmt_execute($stock_stmt);
        if (mysqli_stmt_affected_rows($stock_stmt) !== 1) {
            throw new Exception('Stock could not be updated for product ' . $product_id);
        }
    }

    // 5. Empty the cart
    $stmt = mysqli_prepare($connect, "DELETE FROM cart_items WHERE user_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);

    // ---------------------------------------------------------
    // Everything worked → save it all at once
    // ---------------------------------------------------------
    mysqli_commit($connect);

} catch (Throwable $ex) {
    // Something failed → undo EVERYTHING from this transaction (no half orders)
    mysqli_rollback($connect);
    set_flash('danger', 'Sorry, something went wrong. Your order was not placed and nothing was charged. Please try again.');
    redirect('checkout-summary.php');
}

// The shipping details and the shown total are not needed any more
unset($_SESSION['checkout'], $_SESSION['checkout_total']);

set_flash('success', 'Thank you! Your order was placed.');
redirect('order-success.php?id=' . $order_id);
