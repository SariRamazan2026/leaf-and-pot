<?php
require_once __DIR__ . '/components/functions.php';
require_once __DIR__ . '/components/db-connect.php';
require_once __DIR__ . '/components/badges.php';

// 1. Read the filter values from the URL (shop.php?category=3&search=mint&sort=price_asc)
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$search      = trim($_GET['search'] ?? '');
$sort        = $_GET['sort'] ?? 'default';

// Only these sort options are allowed (safe for SQL)
$sort_options = [
    'default'    => ['label' => 'Sort by price',      'sql' => 'p.id ASC'],
    'price_asc'  => ['label' => 'Price: low to high', 'sql' => 'p.price ASC'],
    'price_desc' => ['label' => 'Price: high to low', 'sql' => 'p.price DESC'],
];
if (!isset($sort_options[$sort])) {
    $sort = 'default';
}

// 2. Build the query: only active products; category filter + search work together
$where  = ["p.is_active = 1"];
$types  = '';
$params = [];

if ($category_id > 0) {
    $where[]  = "p.category_id = ?";
    $types   .= 'i';
    $params[] = $category_id;
}
if ($search !== '') {
    $where[]  = "(p.name LIKE ? OR c.name LIKE ? OR p.description LIKE ?)";   // name OR category OR description
    $types   .= 'sss';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

$sql = "SELECT p.id, p.name, p.description, p.price, p.stock, p.image, c.name AS category
        FROM products p
        JOIN categories c ON c.id = p.category_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY " . $sort_options[$sort]['sql'];

$stmt = mysqli_prepare($connect, $sql);
if ($params) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$products = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$result = mysqli_query($connect, "SELECT id, name FROM categories ORDER BY id");
$categories = mysqli_fetch_all($result, MYSQLI_ASSOC);

// 3. Helper: build a shop link and keep the other filters
$current = [
    'category' => $category_id > 0 ? $category_id : null,
    'q'        => $search !== '' ? $search : null,
    'sort'     => $sort !== 'default' ? $sort : null,
];
function shop_link($current, $changes) {
    $params = array_filter(array_merge($current, $changes), function ($v) {
        return $v !== null && $v !== '';
    });
    return BASE_URL . 'shop.php' . ($params ? '?' . http_build_query($params) : '');
}

$page_title = "Shop";
require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/components/navbar.php';
?>
<main class="container my-4">
  <h1 class="mb-4">Shop</h1>

  <div class="row g-4">

    <!-- Left: categories -->
    <aside class="col-lg-3">
      <h2 class="h5">Categories</h2>
      <div class="list-group">
        <a class="list-group-item list-group-item-action <?= $category_id === 0 ? 'active' : '' ?>"
           href="<?= e(shop_link($current, ['category' => null])) ?>">All</a>
        <?php foreach ($categories as $cat): ?>
          <a class="list-group-item list-group-item-action <?= $category_id === (int)$cat['id'] ? 'active' : '' ?>"
             href="<?= e(shop_link($current, ['category' => $cat['id']])) ?>"><?= e($cat['name']) ?></a>
        <?php endforeach; ?>
      </div>
    </aside>

    <!-- Right: search, sort and products -->
    <section class="col-lg-9">

      <form class="row g-2 mb-3" method="get" action="<?= BASE_URL ?>shop.php">
        <?php if ($category_id > 0): ?>
          <input type="hidden" name="category" value="<?= $category_id ?>">
        <?php endif; ?>
        <div class="col-12 col-md">
          <label class="visually-hidden" for="q">Search by name, category or care info</label>
          <input class="form-control" type="search" id="q" name="q" value="<?= e($search) ?>"
                 placeholder="Search by name, category or care info">
        </div>
        <div class="col-8 col-md-auto">
          <label class="visually-hidden" for="sort">Sort by</label>
          <select class="form-select" id="sort" name="sort">
            <?php foreach ($sort_options as $key => $opt): ?>
              <option value="<?= e($key) ?>" <?= $sort === $key ? 'selected' : '' ?>><?= e($opt['label']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-4 col-md-auto">
          <button class="btn btn-primary w-100" type="submit">Search</button>
        </div>
      </form>

      <p class="text-muted">
        <?= count($products) ?> <?= count($products) === 1 ? 'plant' : 'plants' ?> found
        <?php if ($search !== '' || $category_id > 0): ?>
          &; <a href="<?= BASE_URL ?>shop.php">Show all</a>
        <?php endif; ?>
      </p>

      <?php if (count($products) === 0): ?>
        <div class="alert alert-info">No plants found. Try another word or <a href="<?= BASE_URL ?>shop.php">show all plants</a>.</div>
      <?php else: ?>
        <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-3">
          <?php foreach ($products as $p): ?>
            <div class="col">
              <a class="product-card" href="<?= BASE_URL ?>product.php?id=<?= (int)$p['id'] ?>">
                <?php if ($p['image']): ?>
                  <img class="product-card-img" src="<?= e(product_image_url($p['image'])) ?>" alt="<?= e($p['name']) ?>">
                <?php else: ?>
                  <div class="product-card-img" aria-hidden="true"></div>
                <?php endif; ?>
                <h3 class="product-card-title"><?= e($p['name']) ?></h3>
                <p class="text-muted small mb-1"><?= e($p['category']) ?></p>
                <p class="small mb-2"><?= e(mb_strimwidth($p['description'], 0, 90, '...')) ?></p>
                <p class="price"><?= format_price($p['price']) ?></p>
                <?= stock_badge($p['stock']) ?>
              </a>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    </section>
  </div>
</main>

<?php require_once __DIR__ . '/components/footer.php'; ?>