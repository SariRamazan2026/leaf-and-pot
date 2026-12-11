<?php
require_once __DIR__ . '/components/functions.php';   // 1. always first
require_once __DIR__ . '/components/db-connect.php';  // 2. database
require_once __DIR__ . '/components/badges.php';

// Categories (from the database)
$result = mysqli_query($connect, "SELECT id, name FROM categories ORDER BY id");
$categories = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Featured plants: only active products, max 4
$result = mysqli_query($connect,
    "SELECT id, name, price, stock, image FROM products
     WHERE is_featured = 1 AND is_active = 1
     ORDER BY id LIMIT 4");
$featured = mysqli_fetch_all($result, MYSQLI_ASSOC);

$page_title = "Home";
require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/components/navbar.php';
?>

<section class="hero hero--image" style="--hero-image: url('<?= BASE_URL ?>images/banner.avif');">
  <div class="container">
    <h1>Plants for everyone</h1>
    <p class="lead">Easy plants, pots and care tools for beginners and balcony gardeners.</p>
    <a class="btn btn-light btn-lg" href="<?= BASE_URL ?>shop.php">Shop now</a>
  </div>
</section>

<main class="container my-4">
  <section class="section">
    <h2>Categories</h2>
    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-3">
      <?php foreach ($categories as $cat): ?>
        <div class="col">
          <a class="category-card" href="<?= BASE_URL ?>shop.php?category=<?= (int)$cat['id'] ?>"><?= e($cat['name']) ?></a>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <?php if (count($featured) > 0): /* section is hidden if there are no featured plants */ ?>
  <section class="section">
    <h2>Featured plants</h2>
    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3">
      <?php foreach ($featured as $p): ?>
        <div class="col">
          <a class="product-card" href="<?= BASE_URL ?>product.php?id=<?= (int)$p['id'] ?>">
            <?php if ($p['image']): ?>
              <img class="product-card-img" src="<?= e(product_image_url($p['image'])) ?>" alt="<?= e($p['name']) ?>">
            <?php else: ?>
              <div class="product-card-img" aria-hidden="true"></div>
            <?php endif; ?>
            <h3 class="product-card-title"><?= e($p['name']) ?></h3>
            <p class="price"><?= format_price($p['price']) ?></p>
            <?= stock_badge($p['stock']) ?>
          </a>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>
</main>

<?php require_once __DIR__ . '/components/footer.php'; ?>