<?php
// =========================================================
// Printable order receipt (Nice-to-have #2)
// Opened with receipt.php?id=12
// Shows a clean receipt: shop name, order number, date,
// shipping address, items (quantity, unit price, subtotal) and total.
// Who may see it: the user who placed the order OR an admin.
// Everyone else gets "Order not found" (so nobody can find out
// which order numbers exist).
// The button "Print receipt" opens the print window of the browser.
// css/print.css hides the navbar, the footer and the buttons when printing.
// =========================================================

// 1. Only logged-in users (user or admin).
//    auth.php also loads functions.php and db-connect.php for us.
//    Not logged in → login page.
require_once __DIR__ . '/components/auth.php';
require_login();


// ---------------------------------------------------------
// 2. Load the order
// ---------------------------------------------------------
// (int) turns the id from the link into a whole number, "abc" becomes 0.
$order_id = (int) ($_GET['id'] ?? 0);

$stmt = mysqli_prepare($connect, "SELECT * FROM orders WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $order_id);
mysqli_stmt_execute($stmt);
$order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// 3. Is this user allowed to see the order?
//    Allowed: the owner of the order (orders.user_id = the logged-in user)
//    or an admin. For everyone else we act as if the order does not exist.
if ($order && $order['user_id'] != $_SESSION['user_id'] && !is_admin()) {
    $order = null;
}

// 4. Load the items (only if the order may be shown)
$items = [];
if ($order) {
    // JOIN products for the name. No is_active check, so hidden products
    // still appear. The price is order_items.unit_price = the price at the
    // time of the order.
    $stmt = mysqli_prepare($connect,
        "SELECT products.name, order_items.quantity, order_items.unit_price
         FROM order_items
         JOIN products ON products.id = order_items.product_id
         WHERE order_items.order_id = ?
         ORDER BY order_items.id");
    mysqli_stmt_bind_param($stmt, "i", $order_id);
    mysqli_stmt_execute($stmt);
    $items = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
} else {
    // 404 = the status code for "not found" (for the browser)
    http_response_code(404);
}


// ---------------------------------------------------------
// 5. HTML (shop layout: header + navbar + footer from Ramazan)
// ---------------------------------------------------------
$page_title = "Receipt";
require_once __DIR__ . '/components/header.php';
?>
<!-- The styles for printing. We load them here and don't change
     the shared components/header.php. -->
<link href="<?= BASE_URL ?>css/print.css" rel="stylesheet">
<?php require_once __DIR__ . '/components/navbar.php'; ?>

<main class="container my-4">

    <?php if (!$order): ?>
        <div class="alert alert-warning">Order not found.</div>
    <?php else: ?>

        <!-- Buttons (hidden when printing: class "no-print") -->
        <div class="no-print d-flex gap-2 mb-3">
            <!-- window.print() opens the print window of the browser -->
            <button type="button" class="btn btn-success" onclick="window.print();">
                <i class="bi bi-printer"></i> Print receipt
            </button>
            <!-- Back: admins go to the admin order details, users to "My orders" -->
            <?php if (is_admin()): ?>
                <a href="<?= BASE_URL ?>admin/order-detail.php?id=<?= $order['id'] ?>" class="btn btn-secondary">Back</a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>orders.php" class="btn btn-secondary">Back</a>
            <?php endif; ?>
        </div>

        <!-- The receipt itself -->
        <div class="receipt border rounded p-4 bg-white">

            <!-- Shop name on the left, order number + date on the right -->
            <div class="d-flex justify-content-between flex-wrap mb-4">
                <div>
                    <h1 class="h3 mb-0"><img src="<?= BASE_URL ?>images/logo.png" alt="Leaf &amp; Pot" class="receipt-logo" width="480" height="240"></h1>
                    <p class="text-muted mb-0">Plants for everyone</p>
                </div>
                <div class="text-end">
                    <!-- Customer: their own number (#1, #2 …) · Admin: the shop-wide order id -->
                    <p class="fw-bold mb-0">Receipt for order #<?= is_admin() ? (int) $order['id'] : customer_order_no($connect, $order) ?></p>
                    <p class="mb-0">Date: <?= date('d.m.Y', strtotime($order['order_date'])) ?></p>
                </div>
            </div>

            <!-- Shipping address -->
            <h2 class="h6">Shipping address</h2>
            <p>
                <?= e($order['shipping_name']) ?><br>
                <?= e($order['shipping_address']) ?><br>
                <?= e($order['shipping_zip']) ?> <?= e($order['shipping_city']) ?>
            </p>

            <!-- Items -->
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th class="text-end">Qty</th>
                        <th class="text-end">Unit price</th>
                        <th class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td><?= e($item['name']) ?></td>
                            <td class="text-end"><?= $item['quantity'] ?></td>
                            <td class="text-end"><?= format_price($item['unit_price']) ?></td>
                            <!-- Subtotal = quantity × unit price -->
                            <td class="text-end"><?= format_price($item['quantity'] * $item['unit_price']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <!-- The total that was saved with the order -->
                    <tr>
                        <th colspan="3" class="text-end">Total</th>
                        <th class="text-end"><?= format_price($order['total']) ?></th>
                    </tr>
                </tfoot>
            </table>

            <p class="small text-muted mb-0">Thank you for your order!</p>
        </div>

    <?php endif; ?>

</main>

<?php require_once __DIR__ . '/components/footer.php'; ?>
