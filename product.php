<?php
require_once __DIR__ . '/components/functions.php';
require_once __DIR__ . '/components/db-connect.php';
require_once __DIR__ . '/components/badges.php';
require_once __DIR__ . '/components/care-scale.php';
require_once __DIR__ . '/components/add-to-cart.php';

// 1. Load the product (hidden products count as "not found")
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$product = null;

if ($id > 0) {
    $stmt = mysqli_prepare($connect,
        "SELECT p.id, p.name, p.description, p.price, p.stock, p.image, p.care_level, p.water_level, p.sun_level, c.name AS category
         FROM products p
         JOIN categories c ON c.id = p.category_id
         WHERE p.id = ? AND p.is_active = 1");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

if (!$product) {
    http_response_code(404);
}

$page_title = $product ? $product['name'] : "Product not found";
require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/components/navbar.php';
?>
<main class="container my-4">

<?php if (!$product): ?>

  <div class="alert alert-warning">Product not found.</div>
  <a class="btn btn-primary" href="<?= BASE_URL ?>shop.php">Back to shop</a>

<?php else: ?>

  <div class="row g-4">

    <!-- Photo -->
    <div class="col-md-5">
      <?php if ($product['image']): ?>
        <img class="product-card-img" src="<?= e(product_image_url($product['image'])) ?>" alt="<?= e($product['name']) ?>">
      <?php else: ?>
        <div class="product-card-img" aria-hidden="true"></div>
      <?php endif; ?>
      <p class="mt-3"><a href="<?= BASE_URL ?>shop.php"> Back to shop</a></p>
    </div>

    <!-- Details -->
    <div class="col-md-7">
      <h1><?= e($product['name']) ?></h1>
      <p class="price fs-4"><?= format_price($product['price']) ?></p>
      <p class="text-muted mb-2">Category: <?= e($product['category']) ?></p>
      <p><?= stock_badge($product['stock']) ?></p>

      <?php if (has_care_info($product)): ?>
        <!-- Plant care scale 1–5 (only plants, pots and tools have no values) -->
        <div class="card mb-3 care-card">
          <div class="card-body">
            <h2 class="h6">Plant care</h2>
            <?php foreach (CARE_SCALES as $field => $scale): ?>
              <?php if ($product[$field] !== null): ?>
                <?= care_scale($field, $product[$field]) ?>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <!-- Description: also explains light and water in words -->
      <div class="card mb-3">
        <div class="card-body">
          <h2 class="h6">Description</h2>
          <p class="mb-0"><?= nl2br(e($product['description'])) ?></p>
        </div>
      </div>

      <?php if ((int)$product['stock'] <= 0): ?>

        <button class="btn btn-primary" type="button" disabled>Out of stock</button>

      <?php elseif (!(function_exists('is_logged_in') && is_logged_in())): ?>

        <a class="btn btn-primary" href="<?= BASE_URL ?>login.php">Add to cart</a>
        <p class="text-muted small mt-2">Please log in to add plants to your cart.</p>

      <?php else: ?>

        <!-- Quantity field + button, max = stock. Sends to cart-add.php (Ramazan, US-R04) -->
        <?= add_to_cart_form($product, true) ?>

      <?php endif; ?>
    </div>
  </div>

<?php endif; ?>

</main>
<?php require_once __DIR__ . '/components/footer.php'; ?>