<?php
// =========================================================
// Admin - Cancel an order (US-A11)
// Gets the form from admin/order-detail.php (only the order id).
// - pending / processing: normal cancel (the order was not sent yet)
// - shipped / delivered:  cancel because of a return (the parcel came back)
// In both cases the status becomes "cancelled" and the items go back to stock.
// An order that is already cancelled can't be cancelled again.
// Everything happens in ONE transaction: either all steps work, or nothing is saved.
// This file has no HTML. It always goes back to a page with a message.
// =========================================================

// 1. Only admins may cancel orders.
//    auth.php also loads functions.php and db-connect.php for us.
require_once __DIR__ . '/../components/auth.php';
require_admin();

// 2. Only accept the form (POST).
//    If someone opens this file directly in the browser (GET),
//    nothing is changed, we just go back to the order list.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/orders.php');
}

// 3. Read the order id from the hidden field.
//    (int) turns it into a whole number, something wrong becomes 0.
$order_id = (int) ($_POST['id'] ?? 0);

try {
    // 4. Start the transaction.
    //    From now on nothing is saved for real until mysqli_commit().
    mysqli_begin_transaction($connect);

    // 5. Load the order and LOCK it until the end of the transaction.
    //    FOR UPDATE: if the user cancels or someone changes the status
    //    at the same moment, the other one has to wait.
    $stmt = mysqli_prepare($connect, "SELECT id, status FROM orders WHERE id = ? FOR UPDATE");
    mysqli_stmt_bind_param($stmt, "i", $order_id);
    mysqli_stmt_execute($stmt);
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    // The order does not exist (wrong or faked id)
    if (!$order) {
        mysqli_rollback($connect);
        set_flash('warning', 'Order not found.');
        redirect('admin/orders.php');
    }

    // Already cancelled: the items are already back in stock,
    // so we must not put them back a second time.
    if ($order['status'] === 'cancelled') {
        mysqli_rollback($connect);
        set_flash('danger', 'This order is already cancelled.');
        redirect('admin/order-detail.php?id=' . $order_id);
    }

    // Was the parcel already sent? Then this cancel is a return.
    // We only need this for the message at the end.
    $is_return = ($order['status'] === 'shipped' || $order['status'] === 'delivered');

    // 6. Status → cancelled
    $stmt = mysqli_prepare($connect, "UPDATE orders SET status = 'cancelled' WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $order_id);
    mysqli_stmt_execute($stmt);

    // 7. Put the stock back: for every item of this order,
    //    the product gets its ordered quantity back.
    //    JOIN order_items: we need the quantity of each product in this order.
    $stmt = mysqli_prepare($connect,
        "UPDATE products
         JOIN order_items ON order_items.product_id = products.id
         SET products.stock = products.stock + order_items.quantity
         WHERE order_items.order_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $order_id);
    mysqli_stmt_execute($stmt);

    // 8. Everything worked → save all changes at once
    mysqli_commit($connect);
} catch (mysqli_sql_exception $ex) {
    // Something went wrong → undo EVERYTHING from this transaction
    mysqli_rollback($connect);
    set_flash('danger', 'Something went wrong. The order was not cancelled. Please try again.');
    redirect('admin/order-detail.php?id=' . $order_id);
}

// 9. Success message (shown on the order detail page) and go back
if ($is_return) {
    set_flash('success', 'Order #' . $order_id . ' was cancelled (return). The items are back in stock.');
} else {
    set_flash('success', 'Order #' . $order_id . ' was cancelled. The items are back in stock.');
}
redirect('admin/order-detail.php?id=' . $order_id);
