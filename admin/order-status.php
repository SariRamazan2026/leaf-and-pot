<?php
// =========================================================
// Admin - Change the status of an order (US-A10)
// Gets the form from admin/order-detail.php (id + new status).
// Only "processing", "shipped" and "delivered" are allowed.
// Cancelled orders can't be changed.
// This file has no HTML. It always goes back to a page with a message.
// =========================================================

// 1. Only admins may change orders.
//    auth.php also loads functions.php and db-connect.php for us.
require_once __DIR__ . '/../components/auth.php';
require_admin();

// 2. Only accept the form (POST).
//    If someone opens this file directly in the browser (GET),
//    nothing is changed, we just go back to the order list.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/orders.php');
}

// 3. Read the form
//    (int) turns the id into a whole number, something wrong becomes 0.
$order_id = (int) ($_POST['id'] ?? 0);
$new_status = $_POST['status'] ?? '';

// 4. Does this order exist?
//    F3 (test report): everything happens in ONE transaction and the order row is LOCKED
//    (FOR UPDATE) – the same lock the customer's "Cancel order" uses (order-cancel.php).
//    So a cancel and a status change can never happen "in between" each other:
//    one waits for the other, then sees the new status.
//    Before, a cancel in the same second could be overwritten with "shipped",
//    and the order was shipped AND back in stock.
mysqli_begin_transaction($connect);

$stmt = mysqli_prepare($connect, "SELECT id, status FROM orders WHERE id = ? FOR UPDATE");
mysqli_stmt_bind_param($stmt, "i", $order_id);
mysqli_stmt_execute($stmt);
$order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$order) {
    mysqli_rollback($connect);
    set_flash('warning', 'Order not found.');
    redirect('admin/orders.php');
}

// 5. Is the new status allowed?
//    in_array() checks if the value is in the list.
//    true at the end = also check the type (strict), so only these exact texts work.
//    A faked value like "pending" or "free" is rejected.
$allowed_statuses = ['processing', 'shipped', 'delivered'];

if (!in_array($new_status, $allowed_statuses, true)) {
    mysqli_rollback($connect);
    set_flash('danger', 'This status is not allowed.');
    redirect('admin/order-detail.php?id=' . $order_id);
}

// 6. Cancelled orders can't be changed (the form is hidden,
//    but someone could still send the form, or the customer just cancelled it)
if ($order['status'] === 'cancelled') {
    mysqli_rollback($connect);
    set_flash('danger', 'This order was cancelled. The status can\'t be changed.');
    redirect('admin/order-detail.php?id=' . $order_id);
}

// 7. Save the new status with a prepared statement, then end the transaction
//    "si" = a text (the status) and a whole number (the id)
$stmt = mysqli_prepare($connect, "UPDATE orders SET status = ? WHERE id = ?");
mysqli_stmt_bind_param($stmt, "si", $new_status, $order_id);
mysqli_stmt_execute($stmt);
mysqli_commit($connect);

// 8. Back to the order details with a success message
set_flash('success', 'The order status was updated.');
redirect('admin/order-detail.php?id=' . $order_id);
