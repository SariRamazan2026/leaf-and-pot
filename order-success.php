<?php
// =========================================================
// Order confirmation (US-R07) – order-success.php?id=…
// Only the user who placed the order can open it.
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
    // "AND user_id = ?" → another user's order number shows "Order not found"
    $stmt = mysqli_prepare($connect, "SELECT * FROM orders WHERE id = ? AND user_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $order_id, $user_id);
    mysqli_stmt_execute($stmt);
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

if ($order) {
    // Items with the price they had when ordering (unit_price) – no is_active filter,
    // so products hidden later still show up here
    $stmt = mysqli_prepare($connect,
        "SELECT oi.quantity, oi.unit_price, p.name
         FROM order_items oi
         JOIN products p ON p.id = oi.product_id
         WHERE oi.order_id = ?
         ORDER BY oi.id");
    mysqli_stmt_bind_param($stmt, "i", $order_id);
    mysqli_stmt_execute($stmt);
    $items = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    // The email address the payment details go to
    $stmt = mysqli_prepare($connect, "SELECT email FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $email = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['email'] ?? '';
} else {
    http_response_code(404);
}

// My own order number (#1, #2 …), not the shop-wide id
$order_no   = $order ? customer_order_no($connect, $order) : 0;
$page_title = $order ? "Order placed" : "Order not found";
require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/components/navbar.php';
?>

<main class="container my-4">
    <?php if (!$order): ?>

        <div class="alert alert-warning">Order not found.</div>
        <a href="<?= BASE_URL ?>orders.php" class="btn btn-outline-secondary">Go to my orders</a>

    <?php else: ?>

        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card shadow-sm">
                    <div class="card-body p-4 p-md-5">

                        <div class="text-center mb-4">
                            <i class="bi bi-check-circle-fill text-success display-4" aria-hidden="true"></i>
                            <h1 class="h3 mt-3">Thank you for your order!</h1>
                            <p class="text-muted mb-1">
                                Order <strong>#<?= $order_no ?></strong>
                                · <?= e(date('d.m.Y H:i', strtotime($order['order_date']))) ?>
                            </p>
                            <p class="mb-0">Status: <?= status_badge($order['status']) ?></p>
                        </div>

                        <!-- How to pay: we don't take payments on the website (no online payment yet) -->
                        <div class="alert alert-info d-flex gap-3 align-items-start mb-4" role="status">
                            <i class="bi bi-envelope-paper fs-3" aria-hidden="true"></i>
                            <div>
                                <strong>How to pay</strong><br>
                                We will send the payment details (bank transfer) to
                                <strong><?= e($email) ?></strong> within 24 hours.<br>
                                Your plants are shipped as soon as the payment has arrived.
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr>
                                        <th scope="col">Product</th>
                                        <th scope="col" class="text-center">Qty</th>
                                        <th scope="col" class="text-end">Price</th>
                                        <th scope="col" class="text-end">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td><?= e($item['name']) ?></td>
                                        <td class="text-center"><?= (int) $item['quantity'] ?></td>
                                        <td class="text-end"><?= format_price($item['unit_price']) ?></td>
                                        <td class="text-end"><?= format_price($item['unit_price'] * $item['quantity']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th colspan="3" class="text-end">Total</th>
                                        <th class="text-end fs-5"><?= format_price($order['total']) ?></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <h2 class="h6 mt-4">Shipping to</h2>
                        <address class="mb-4">
                            <?= e($order['shipping_name']) ?><br>
                            <?= e($order['shipping_address']) ?><br>
                            <?= e($order['shipping_zip']) ?> <?= e($order['shipping_city']) ?>
                        </address>

                        <div class="d-flex flex-column flex-sm-row justify-content-center gap-2">
                            <a href="<?= BASE_URL ?>orders.php" class="btn btn-success">View my orders</a>
                            <a href="<?= BASE_URL ?>shop.php" class="btn btn-outline-secondary">Continue shopping</a>
                            <a href="<?= BASE_URL ?>receipt.php?id=<?= (int) $order['id'] ?>" class="btn btn-outline-secondary">
                                <i class="bi bi-printer"></i> Receipt
                            </a>
                        </div>

                    </div>
                </div>
            </div>
        </div>

    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/components/footer.php'; ?>
