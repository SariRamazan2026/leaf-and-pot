<?php
require_once __DIR__ . '/components/functions.php';
require_once __DIR__ . '/components/db-connect.php';
require_once __DIR__ . '/components/badges.php';

// All active plants are on the page, but hidden. js/wishlist.js shows only the ones you tapped a heart on.
$result = mysqli_query($connect,
    "SELECT p.id, p.name, p.description, p.price, p.stock, p.image, c.name AS category
     FROM products p
     JOIN categories c ON c.id = p.category_id
     WHERE p.is_active = 1
     ORDER BY p.name");
$products = mysqli_fetch_all($result, MYSQLI_ASSOC);

$page_title = "My wishlist";
require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/components/navbar.php';
?>
<main class="container my-4">
  <h1 class="mb-2">My wishlist</h1>
  <p class="text-muted">Your favourite plants. They are saved in this browser.</p>

  <div id="wishEmpty" class="alert alert-info">
    No favourites yet. Tap the heart on a plant to save it here.
    <a href="<?= BASE_URL ?>shop.php">Go to the shop</a>
  </div>

  <div id="wishGrid" class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3">
    <?php foreach ($products as $p): ?>
      <div class="col d-none" data-wish-card="<?= (int)$p['id'] ?>">
        <?= product_card($p) ?>
      </div>
    <?php endforeach; ?>
  </div>
</main>

<?php require_once __DIR__ . '/components/footer.php'; ?>