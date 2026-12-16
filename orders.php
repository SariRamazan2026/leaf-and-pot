<?php
require_once __DIR__ . '/components/functions.php';
require_once __DIR__ . '/components/db-connect.php';
require_once __DIR__ . '/components/auth.php';
require_once __DIR__ . '/components/badges.php';
require_login();   // only for logged-in users

// Only MY orders, newest on top. order_no = my own order number (my 1st order = #1).
$user_id = (int)$_SESSION['user_id'];
$stmt = mysqli_prepare($connect, "SELECT o.id, o.total, o.status, o.order_date,
            (SELECT COUNT(*) FROM orders o2 WHERE o2.user_id = o.user_id AND o2.id <= o.id) AS order_no
     FROM orders o
     WHERE o.user_id = ?
     ORDER BY o.order_date DESC, o.id DESC");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$orders = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$page_title = "My orders";
require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/components/navbar.php';
?>
<main class="container my-4">
  <h1 class="mb-4">My orders</h1>

  <?php if (count($orders) === 0): ?>

    <div class="alert alert-info mb-3">You haven't ordered anything yet.</div>
    <a class="btn btn-primary" href="<?= BASE_URL ?>shop.php">Go to the shop</a>

  <?php else: ?>

    <div class="table-responsive">
      <table class="table table-hover align-middle bg-white">
        <thead>
          <tr>
            <th scope="col">Order #</th>
            <th scope="col">Date</th>
            <th scope="col">Total</th>
            <th scope="col">Status</th>
            <th scope="col"><span class="visually-hidden">Details</span></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($orders as $o): ?>
            <tr>
              <td>#<?= (int)$o['order_no'] ?></td>
              <td><?= e(date('d.m.Y', strtotime($o['order_date']))) ?></td>
              <td><?= format_price($o['total']) ?></td>
              <td><?= status_badge($o['status']) ?></td>
              <td class="text-end">
                <a class="btn btn-outline-primary btn-sm" href="<?= BASE_URL ?>order-details.php?id=<?= (int)$o['id'] ?>">Details</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

  <?php endif; ?>
</main>

<?php require_once __DIR__ . '/components/footer.php'; ?>