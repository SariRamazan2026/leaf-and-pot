<?php
// =========================================================
// Cancel a pending order (US-R08) – POST only, from order-details.php
// In ONE transaction: status → cancelled AND the stock goes back up.
// Only my own orders, only while "pending" – also when the POST is faked.
// =========================================================
require_once __DIR__ . '/components/functions.php';
require_once __DIR__ . '/components/db-connect.php';
require_once __DIR__ . '/components/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('orders.php');
}

$user_id  = (int) $_SESSION['user_id'];
$order_id = filter_var($_POST['order_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($order_id === false) {
    redirect('orders.php');
}

try {
    mysqli_begin_transaction($connect);

    // 1. Lock MY order and check its status
    //    (FOR UPDATE: if the admin changes the status at the same moment, one of us waits)
    $stmt = mysqli_prepare($connect, "SELECT id, status FROM orders WHERE id = ? AND user_id = ? FOR UPDATE");
    mysqli_stmt_bind_param($stmt, "ii", $order_id, $user_id);
    mysqli_stmt_execute($stmt);
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$order) {
        mysqli_rollback($connect);
        set_flash('danger', 'Order not found.');
        redirect('orders.php');
    }

    if ($order['status'] !== 'pending') {
        mysqli_rollback($connect);
        set_flash('warning', 'Only pending orders can be cancelled. This order is ' . e($order['status']) . '.');
        redirect('order-details.php?id=' . $order_id);
    }

    // 2. Status → cancelled
    $stmt = mysqli_prepare($connect, "UPDATE orders SET status = 'cancelled' WHERE id = ? AND user_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $order_id, $user_id);
    mysqli_stmt_execute($stmt);

    // 3. Put the stock back – exactly the quantities of this order
    $stmt = mysqli_prepare($connect,
        "UPDATE products p
         JOIN order_items oi ON oi.product_id = p.id
         SET p.stock = p.stock + oi.quantity
         WHERE oi.order_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $order_id);
    mysqli_stmt_execute($stmt);

    mysqli_commit($connect);

} catch (Throwable $ex) {
    mysqli_rollback($connect);
    set_flash('danger', 'Sorry, something went wrong. The order was not cancelled. Please try again.');
    redirect('order-details.php?id=' . $order_id);
}

set_flash('success', 'Order #' . customer_order_no($connect, ['id' => $order_id, 'user_id' => $user_id]) . ' was cancelled.');
redirect('order-details.php?id=' . $order_id);
