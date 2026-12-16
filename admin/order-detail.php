<?php
// =========================================================
// Admin - Order details (US-A09) + change the status (US-A10)
//         + cancel the order (US-A11)
// Opened with admin/order-detail.php?id=12 (from the "View" button).
// Shows the shipping name + address, the e-mail of the user,
// the current status and all items of the order.
// Prices come from order_items.unit_price = the price at the time
// of the order, NOT the current price of the product.
// The form "Update Status" sends the new status to admin/order-status.php.
// The button "Cancel order" sends the order id to admin/order-cancel.php.
// =========================================================

// 1. Only admins may see this page.
//    auth.php also loads functions.php and db-connect.php for us.
require_once __DIR__ . '/../components/auth.php';
require_admin();


// ---------------------------------------------------------
// 2. Load the order
// ---------------------------------------------------------
// (int) turns the id from the link into a whole number, "abc" becomes 0.
$order_id = (int) ($_GET['id'] ?? 0);

// JOIN users: we also need the e-mail of the user who ordered.
$stmt = mysqli_prepare($connect,
    "SELECT orders.*, users.email
     FROM orders
     JOIN users ON users.id = orders.user_id
     WHERE orders.id = ?");
mysqli_stmt_bind_param($stmt, "i", $order_id);
mysqli_stmt_execute($stmt);
$order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$order) {
    // Wrong id: message + back to the order list (no error page)
    set_flash('warning', 'Order not found.');
    redirect('admin/orders.php');
}


// ---------------------------------------------------------
// 3. Load the items of this order
// ---------------------------------------------------------
// JOIN products: we need the name of the product.
// We do NOT check is_active here, so products that were hidden later
// (soft delete, US-A04) still appear in old orders.
$stmt = mysqli_prepare($connect,
    "SELECT products.name, order_items.quantity, order_items.unit_price
     FROM order_items
     JOIN products ON products.id = order_items.product_id
     WHERE order_items.order_id = ?
     ORDER BY order_items.id");
mysqli_stmt_bind_param($stmt, "i", $order_id);
mysqli_stmt_execute($stmt);
$items = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

// The color of the status badge (same as on orders.php)
$badge_colors = [
    'pending'    => 'warning',
    'processing' => 'info',
    'shipped'    => 'primary',
    'delivered'  => 'success',
    'cancelled'  => 'secondary',
];

// The status values the admin may choose (US-A10).
// The same list is checked again on the server in order-status.php.
$allowed_statuses = ['processing', 'shipped', 'delivered'];


// ---------------------------------------------------------
// 4. HTML
// ---------------------------------------------------------
$page_title = "Order #" . $order['id'];
require_once __DIR__ . '/components/admin-header.php';
?>

<div class="admin-layout">

    <?php require_once __DIR__ . '/components/sidebar.php'; ?>

    <main class="admin-content">
        <!-- Messages from set_flash() -->
        <?php show_flash(); ?>

        <!-- Title on the left, "Back to orders" on the right -->
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div>
                <h1 class="mb-0">Order #<?= $order['id'] ?></h1>
                <!-- The number the customer sees (their 1st order = #1) – useful when a customer asks about "my order #1" -->
                <p class="text-muted mb-0">Customer's order #<?= customer_order_no($connect, $order) ?></p>
            </div>
            <div class="d-flex gap-2">
                <!-- Printable receipt (nice-to-have), receipt.php is in the main folder -->
                <a href="<?= BASE_URL ?>receipt.php?id=<?= $order['id'] ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-printer"></i> Receipt
                </a>
                <a href="<?= BASE_URL ?>admin/orders.php" class="btn btn-secondary">Back to orders</a>
            </div>
        </div>

        <!-- Two boxes next to each other (under each other on phones):
             row + col-md-6 = Bootstrap grid, each box is half the width -->
        <div class="row g-3 mb-4">

            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-body">
                        <h2 class="h5">Shipping details</h2>
                        <p class="mb-1"><?= e($order['shipping_name']) ?></p>
                        <p class="mb-1"><?= e($order['shipping_address']) ?></p>
                        <p class="mb-1"><?= e($order['shipping_zip']) ?> <?= e($order['shipping_city']) ?></p>
                        <p class="mb-0"><?= e($order['email']) ?></p>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-body">
                        <h2 class="h5">Status</h2>
                        <!-- date('d.m.Y H:i') = day.month.year hour:minute -->
                        <p class="mb-1">Order date: <?= date('d.m.Y H:i', strtotime($order['order_date'])) ?></p>
                        <p>Current status:
                            <span class="badge text-bg-<?= $badge_colors[$order['status']] ?? 'secondary' ?>">
                                <?= e($order['status']) ?>
                            </span>
                        </p>

                        <?php if ($order['status'] === 'cancelled'): ?>
                            <!-- Cancelled orders can't be changed: no form, only this text.
                                 (order-status.php also refuses it on the server.) -->
                            <p class="text-danger mb-0">This order was cancelled.</p>
                        <?php else: ?>
                            <!-- Change the status (US-A10): a POST form to order-status.php -->
                            <form method="post" action="<?= BASE_URL ?>admin/order-status.php">
                                <!-- Hidden field: which order we change -->
                                <input type="hidden" name="id" value="<?= $order['id'] ?>">

                                <label for="status" class="form-label">Change status</label>
                                <div class="d-flex gap-2">
                                    <select id="status" name="status" class="form-select">
                                        <?php foreach ($allowed_statuses as $status): ?>
                                            <!-- "selected" = the current status is chosen at the start -->
                                            <option value="<?= $status ?>" <?= $order['status'] === $status ? 'selected' : '' ?>>
                                                <?= $status ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-admin text-nowrap">Update Status</button>
                                </div>
                            </form>

                            <!-- Cancel the order (US-A11): a POST form to order-cancel.php.
                                 Not sent yet (pending / processing) → normal cancel.
                                 Already sent (shipped / delivered) → cancel because of a return.
                                 confirm() asks first: "Cancel" in the dialog = nothing is sent. -->
                            <?php if ($order['status'] === 'shipped' || $order['status'] === 'delivered'): ?>
                                <form method="post" action="<?= BASE_URL ?>admin/order-cancel.php" class="mt-3"
                                      onsubmit="return confirm('Cancel this order because it was returned? The items go back to stock.');">
                                    <input type="hidden" name="id" value="<?= $order['id'] ?>">
                                    <button type="submit" class="btn btn-outline-danger">
                                        <i class="bi bi-arrow-return-left"></i> Cancel order (return)
                                    </button>
                                </form>
                            <?php else: ?>
                                <form method="post" action="<?= BASE_URL ?>admin/order-cancel.php" class="mt-3"
                                      onsubmit="return confirm('Cancel this order? The items go back to stock.');">
                                    <input type="hidden" name="id" value="<?= $order['id'] ?>">
                                    <button type="submit" class="btn btn-outline-danger">
                                        <i class="bi bi-x-circle"></i> Cancel order
                                    </button>
                                </form>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>

        <h2 class="h4">Items</h2>

        <div class="table-responsive">
            <table class="table table-bordered bg-white admin-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Quantity</th>
                        <th>Unit price</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td><?= e($item['name']) ?></td>
                            <td><?= $item['quantity'] ?></td>
                            <!-- unit_price = the price when the order was placed -->
                            <td><?= format_price($item['unit_price']) ?></td>
                            <!-- Subtotal = quantity × unit price -->
                            <td><?= format_price($item['quantity'] * $item['unit_price']) ?></td>
                        </tr>
                    <?php endforeach; ?>

                    <!-- The total that was saved with the order -->
                    <tr>
                        <td colspan="3"><strong>Total</strong></td>
                        <td><strong><?= format_price($order['total']) ?></strong></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <p class="text-muted small">Unit price = price at the time of the order.</p>
    </main>

</div>

<?php require_once __DIR__ . '/../components/footer.php'; ?>
