<?php
require_once __DIR__ . '/components/functions.php';
require_once __DIR__ . '/components/db-connect.php';
require_once __DIR__ . '/components/auth.php';
require_once __DIR__ . '/components/badges.php';
require_login();

$user_id  = (int)$_SESSION['user_id'];
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// 1. Load the order, but ONLY if it belongs to the logged-in user
// Check the column names against database/leaf_and_pot.sql
$order = null;
if ($order_id > 0) {
    $stmt = mysqli_prepare($connect,
        "SELECT id, total_price, status, created_at,
                shipping_name, shipping_address, shipping_city, shipping_zip
         FROM orders
         WHERE id = ? AND user_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $order_id, $user_id);
    mysqli_stmt_execute($stmt);
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

// 2. Cancel (only while pending): status -> cancelled AND the stock goes back
if ($order && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    mysqli_begin_transaction($connect);

    $stmt = mysqli_prepare($connect,
        "UPDATE orders SET status = 'cancelled'
         WHERE id = ? AND user_id = ? AND status = 'pending'");
    mysqli_stmt_bind_param($stmt, "ii", $order_id, $user_id);
    mysqli_stmt_execute($stmt);

    if (mysqli_stmt_affected_rows($stmt) === 1) {
        $stmt = mysqli_prepare($connect,
            "UPDATE products p
             JOIN order_items oi ON oi.product_id = p.id
             SET p.stock = p.stock + oi.quantity
             WHERE oi.order_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $order_id);
        mysqli_stmt_execute($stmt);
        mysqli_commit($connect);
        set_flash('success', 'Your order was cancelled.');
    } else {
        mysqli_rollback($connect);
        set_flash('warning', 'This order can no longer be cancelled.');
    }
    redirect('order-details.php?id=' . $order_id);
}

// 3. Items of this order (price = price at the time of the order)
$items = [];
if ($order) {
    $stmt = mysqli_prepare($connect,
        "SELECT oi.quantity, oi.price, p.name
         FROM order_items oi
         LEFT JOIN products p ON p.id = oi.product_id
         WHERE oi.order_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $order_id);
    mysqli_stmt_execute($stmt);
    $items = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
} else {
    http_response_code(404);
}

$page_title = $order ? "Order #" . $order['id'] : "Order not found";
require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/components/navbar.php';
?>
<main class="container my-4">

<?php if (!$order): ?>

  <div class="alert alert-warning">Order not found.</div>
  <a class="btn btn-primary" href="<?= BASE_URL ?>orders.php">Back to my orders</a>

<?php else: ?>

  <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
      <h1 class="mb-0">Order #<?= (int)$order['id'] ?></h1>
      <p class="text-muted mb-0"><?= e(date('d.m.Y', strtotime($order['created_at']))) ?></p>
    </div>
    <div class="fs-6">Status: <?= status_badge($order['status']) ?></div>
  </div>

  <div class="table-responsive">
    <table class="table align-middle bg-white">
      <thead>
        <tr>
          <th scope="col">Item</th>
          <th scope="col">Qty</th>
          <th scope="col">Price</th>
          <th scope="col">Subtotal</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $item): ?>
          <tr>
            <td><?= e($item['name'] ?? 'Product no longer available') ?></td>
            <td><?= (int)$item['quantity'] ?></td>
            <td><?= format_price($item['price']) ?></td>
            <td><?= format_price($item['price'] * $item['quantity']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr>
          <th colspan="3" class="text-end">Total</th>
          <th><?= format_price($order['total_price']) ?></th>
        </tr>
      </tfoot>
    </table>
  </div>
  <p class="text-muted small">Price = price at the time of the order.</p>

  <div class="card mb-4">
    <div class="card-body">
      <h2 class="h6">Shipping details</h2>
      <p class="mb-0">
        <?= e($order['shipping_name']) ?><br>
        <?= e($order['shipping_address']) ?><br>
        <?= e($order['shipping_zip']) ?> <?= e($order['shipping_city']) ?>
      </p>
    </div>
  </div>

  <div class="d-flex flex-wrap align-items-center gap-3">
    <?php if ($order['status'] === 'pending'): ?>
      <form method="post" onsubmit="return confirm('Cancel this order?');">
        <input type="hidden" name="action" value="cancel">
        <button class="btn btn-danger" type="submit">Cancel order</button>
      </form>
      <span class="text-muted small">You can only cancel while the order is pending.</span>
    <?php endif; ?>
    <a href="<?= BASE_URL ?>orders.php">&; Back to my orders</a>
  </div>

<?php endif; ?>

</main>
<?php require_once __DIR__ . '/components/footer.php'; ?>