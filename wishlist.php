<?php
// =========================================================
// My wishlist – only for logged-in customers
// The plants come from the database (wishlist_items), so every user sees only their own list,
// on every device.
// =========================================================
require_once __DIR__ . '/components/functions.php';
require_once __DIR__ . '/components/db-connect.php';
require_once __DIR__ . '/components/auth.php';
require_once __DIR__ . '/components/badges.php';
require_once __DIR__ . '/components/add-to-cart.php';

require_login();   // visitors go to the login page and come back here afterwards

if (is_admin()) {
    set_flash('info', 'The wishlist is for customer accounts.');
    redirect('admin/dashboard.php');
}

// Only MY plants, only plants that are still in the shop, newest heart first
$user_id = (int) $_SESSION['user_id'];
$stmt = mysqli_prepare($connect,
    "SELECT p.id, p.name, p.description, p.price, p.stock, p.image, c.name AS category
     FROM wishlist_items w
     JOIN products p   ON p.id = w.product_id
     JOIN categories c ON c.id = p.category_id
     WHERE w.user_id = ? AND p.is_active = 1
     ORDER BY w.created_at DESC, w.id DESC");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$products = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$page_title = "My wishlist";
require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/components/navbar.php';
?>
<main class="container my-4">
  <h1 class="mb-2">My wishlist</h1>
  <p class="text-muted">Your favourite plants, saved in your account.</p>

  <?php if (empty($products)): ?>
    <div class="alert alert-info">
      No favourites yet. Tap the heart on a plant to save it here.
      <a href="<?= BASE_URL ?>shop.php">Go to the shop</a>
    </div>
  <?php else: ?>
    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3">
      <?php foreach ($products as $p): ?>
        <div class="col d-flex flex-column">
          <div class="flex-grow-1"><?= product_card($p) ?></div>
          <div class="mt-2"><?= add_to_cart_form($p) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>

<?php require_once __DIR__ . '/components/footer.php'; ?>
