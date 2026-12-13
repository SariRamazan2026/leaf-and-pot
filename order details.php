<?php
require_once __DIR__ . '/components/functions.php';
require_once __DIR__ . '/components/db-connect.php';
require_once __DIR__ . '/components/auth.php';
require_once __DIR__ . '/components/badges.php';
require_login();

$user_id  = (int)$_SESSION['user_id'];
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// 1. Load the order, but ONLY if it belongs to the logged-in user
$order = null;
if ($order_id > 0) {
    $stmt = mysqli_prepare($connect, "SELECT * FROM orders WHERE id = ? AND user_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $order_id, $user_id);
    mysqli_stmt_execute($stmt);
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

// Name of the status column in the team's table
$status_col = ($order && !array_key_exists('status', $order) && array_key_exists('order_status', $order))
    ? 'order_status' : 'status';

// 2. Cancel (only while pending): status -> cancelled AND the stock goes back
if ($order && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    mysqli_begin_transaction($connect);

    $stmt = mysqli_prepare($connect,
        "UPDATE orders SET $status_col = 'cancelled' WHERE id = ? AND user_id = ? AND $status_col = 'pending'");
    mysqli_stmt_bind_param($stmt, "ii", $order_id, $user_id);
    mysqli_stmt_execute($stmt);

    if (mysqli_stmt_affected_rows($stmt) === 1) {
        // Put every item back into stock
        $stmt = mysqli_prepare($connect, "SELECT * FROM order_items WHERE order_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $order_id);
        mysqli_stmt_execute($stmt);
        $rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

        $restock = mysqli_prepare($connect, "UPDATE products SET stock = stock + ? WHERE id = ?");
        foreach ($rows as $row) {
            $qty = (int)pick($row, ['quantity', 'qty'], 0);
            $pid = (int)pick($row, ['product_id'], 0);
            mysqli_stmt_bind_param($restock, "ii", $qty, $pid);
            mysqli_stmt_execute($restock);
        }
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
        "SELECT oi.*, p.name AS product_name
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

if ($order) {
    $total  = pick($order, ['total_price', 'total', 'total_amount', 'grand_total', 'order_total', 'amount'], 0);
    $date   = pick($order, ['created_at', 'order_date', 'ordered_at', 'date', 'created']);
    $status = pick($order, [$status_col, 'status', 'order_status'], 'pending');
    $ship_name    = pick($order, ['shipping_name', 'ship_name', 'name', 'full_name']);
    $ship_address = pick($order, ['shipping_address', 'ship_address', 'address']);
    $ship_city    = pick($order, ['shipping_city', 'ship_city', 'city']);
    $ship_zip     = pick($order, ['shipping_zip', 'ship_zip', 'zip', 'postal_code']);
}
?>
<main class="container my-4">

<?php if (!$order): ?>

  <div class="alert alert-warning">Order not found.</div>
  <a class="btn btn-primary" href="<?= BASE_URL ?>orders.php">Back to my orders</a>

<?php else: ?>

  <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
      <h1 class="mb-0">Order #<?= (int)$order['id'] ?></h1>
      <p class="text-muted mb-0"><?= $date ? e(date('d.m.Y', strtotime($date))) : '' ?></p>
    </div>
    <div class="fs-6">Status: <?= status_badge($status) ?></div>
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
        <?php foreach ($items as $item):
            $qty   = (int)pick($item, ['quantity', 'qty'], 0);
            $price = (float)pick($item, ['price', 'unit_price', 'price_at_order', 'price_each'], 0);
        ?>
          <tr>
            <td><?= e($item['product_name'] ?? 'Product no longer available') ?></td>
            <td><?= $qty ?></td>
            <td><?= format_price($price) ?></td>
            <td><?= format_price($price * $qty) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr>
          <th colspan="3" class="text-end">Total</th>
          <th><?= format_price($total) ?></th>
        </tr>
      </tfoot>
    </table>
  </div>
  <p class="text-muted small">Price = price at the time of the order.</p>

  <div class="card mb-4">
    <div class="card-body">
      <h2 class="h6">Shipping details</h2>
      <p class="mb-0">
        <?= e($ship_name) ?><br>
        <?= e($ship_address) ?><br>
        <?= e($ship_zip) ?> <?= e($ship_city) ?>
      </p>
    </div>
  </div>

  <div class="d-flex flex-wrap align-items-center gap-3">
    <?php if ($status === 'pending'): ?>
      <form method="post" onsubmit="return confirm('Cancel this order?');">
        <input type="hidden" name="action" value="cancel">
        <button class="btn btn-danger" type="submit">Cancel order</button>
      </form>
      <span class="text-muted small">You can only cancel while the order is pending.</span>
    <?php endif; ?>
    <a href="<?= BASE_URL ?>orders.php">‹ Back to my orders</a>
  </div>

<?php endif; ?>

</main>
<?php require_once __DIR__ . '/components/footer.php'; ?>