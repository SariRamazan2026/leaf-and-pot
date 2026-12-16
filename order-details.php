<?php
// =========================================================
// Order details (US-S08) – order-details.php?id=…
// Shows one of MY orders. While it is "pending" there is a "Cancel order" button (US-R08).
// =========================================================
require_once __DIR__ . '/components/functions.php';
require_once __DIR__ . '/components/db-connect.php';
require_once __DIR__ . '/components/auth.php';
require_once __DIR__ . '/components/badges.php';
require_login();

$user_id  = (int) $_SESSION['user_id'];
$order_id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

$order = null;
$items = [];

if ($order_id !== false) {
    // "AND user_id = ?" → someone else's order id in the URL shows "Order not found"
    $stmt = mysqli_prepare($connect, "SELECT * FROM orders WHERE id = ? AND user_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $order_id, $user_id);
    mysqli_stmt_execute($stmt);
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

if ($order) {
    // unit_price = the price when ordering (old orders keep their totals).
    // No is_active filter: products hidden later still show up in old orders.
    $stmt = mysqli_prepare($connect,
        "SELECT oi.quantity, oi.unit_price, p.id AS product_id, p.name, p.image, p.is_active
         FROM order_items oi
         JOIN products p ON p.id = oi.product_id
         WHERE oi.order_id = ?
         ORDER BY oi.id");
    mysqli_stmt_bind_param($stmt, "i", $order_id);
    mysqli_stmt_execute($stmt);
    $items = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
} else {
    http_response_code(404);
}

// My own order number (#1, #2 …), not the shop-wide id
$order_no   = $order ? customer_order_no($connect, $order) : 0;
$page_title = $order ? "Order #" . $order_no : "Order not found";
require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/components/navbar.php';
?>

<main class="container my-4">
    <a href="<?= BASE_URL ?>orders.php" class="d-inline-block mb-3"><i class="bi bi-arrow-left"></i> Back to my orders</a>

    <?php if (!$order): ?>

        <div class="alert alert-warning">Order not found.</div>

    <?php else: ?>

        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-4">
            <div>
                <h1 class="h3 mb-1">Order #<?= $order_no ?></h1>
                <p class="text-muted mb-0">Ordered on <?= e(date('d.m.Y \a\t H:i', strtotime($order['order_date']))) ?></p>
            </div>
            <div class="fs-5"><?= status_badge($order['status']) ?></div>
        </div>

        <div class="row g-4">
            <!-- Items -->
            <div class="col-lg-8">
                <div class="card shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col" class="ps-4">Product</th>
                                        <th scope="col" class="text-center">Qty</th>
                                        <th scope="col" class="text-end">Price</th>
                                        <th scope="col" class="text-end pe-4">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <?php if ($item['is_active']): ?>
                                                <a href="<?= BASE_URL ?>product.php?id=<?= (int) $item['product_id'] ?>"><?= e($item['name']) ?></a>
                                            <?php else: ?>
                                                <?= e($item['name']) ?> <span class="small text-muted">(no longer in the shop)</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center"><?= (int) $item['quantity'] ?></td>
                                        <td class="text-end"><?= format_price($item['unit_price']) ?></td>
                                        <td class="text-end pe-4"><?= format_price($item['unit_price'] * $item['quantity']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="3" class="text-end ps-4 text-muted">Shipping</td>
                                        <td class="text-end pe-4 text-muted">free</td>
                                    </tr>
                                    <tr>
                                        <th colspan="3" class="text-end ps-4">Total</th>
                                        <th class="text-end pe-4 fs-5"><?= format_price($order['total']) ?></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Shipping + actions -->
            <div class="col-lg-4">
                <div class="card shadow-sm mb-3">
                    <div class="card-body p-4">
                        <h2 class="h6">Shipping to</h2>
                        <address class="mb-0">
                            <?= e($order['shipping_name']) ?><br>
                            <?= e($order['shipping_address']) ?><br>
                            <?= e($order['shipping_zip']) ?> <?= e($order['shipping_city']) ?>
                        </address>
                    </div>
                </div>

                <div class="d-grid gap-2">
                    <a href="<?= BASE_URL ?>receipt.php?id=<?= (int) $order['id'] ?>" class="btn btn-outline-secondary">
                        <i class="bi bi-printer"></i> Receipt
                    </a>

                    <?php if ($order['status'] === 'pending'): ?>
                        <!-- Cancel (US-R08): only while pending. POST + confirm() – the server checks everything again. -->
                        <form method="post" action="<?= BASE_URL ?>order-cancel.php"
                              onsubmit="return confirm('Cancel this order? This cannot be undone.');">
                            <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                            <button type="submit" class="btn btn-outline-danger w-100">
                                <i class="bi bi-x-circle"></i> Cancel order
                            </button>
                        </form>
                        <p class="small text-muted mb-0">You can cancel as long as the order is pending.</p>
                    <?php elseif ($order['status'] === 'cancelled'): ?>
                        <p class="small text-muted mb-0">This order was cancelled.</p>
                    <?php else: ?>
                        <p class="small text-muted mb-0">This order is already being processed and can't be cancelled any more.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/components/footer.php'; ?>
