<?php
require_once __DIR__ . '/components/functions.php';
require_once __DIR__ . '/components/db-connect.php';
require_once __DIR__ . '/components/auth.php';
require_once __DIR__ . '/components/badges.php';
require_login();   // only for logged-in users

// Only MY orders, newest on top.
// Check the column names (total_price, status, created_at) against database/leaf_and_pot.sql
$user_id = (int)$_SESSION['user_id'];
$stmt = mysqli_prepare($connect,
    "SELECT id, total_price, status, created_at
     FROM orders
     WHERE user_id = ?
     ORDER BY created_at DESC, id DESC");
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
              <td>#<?= (int)$o['id'] ?></td>
              <td><?= e(date('d.m.Y', strtotime($o['created_at']))) ?></td>
              <td><?= format_price($o['total_price']) ?></td>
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