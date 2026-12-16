<?php
// Storefront helpers (Mabinty). Add this line to a page:
//   require_once __DIR__ . '/components/badges.php';
// Uses nothing from the database. Prices: use format_price() from functions.php.

if (!defined('LOW_STOCK_LIMIT')) {
    define('LOW_STOCK_LIMIT', 5);   // "Only X left" is shown at this stock or below
}

// Safe output for HTML (use for everything that comes from the database)
if (!function_exists('e')) {
    function e($text) {
        return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
    }
}

// Product image URL (images/products/<file>); returns '' if there is no image
if (!function_exists('product_image_url')) {
    function product_image_url($file) {
        return $file ? BASE_URL . 'images/products/' . rawurlencode($file) : '';
    }
}

// Stock badge: In stock / Only X left / Out of stock
function stock_badge($stock) {
    $stock = (int)$stock;
    if ($stock <= 0) {
        $class = 'badge-stock--out';  $text = 'Out of stock';
    } elseif ($stock <= LOW_STOCK_LIMIT) {
        $class = 'badge-stock--low';  $text = 'Only ' . $stock . ' left';
    } else {
        $class = 'badge-stock--in';   $text = 'In stock';
    }
    return '<span class="badge-stock ' . $class . '">' . e($text) . '</span>';
}

// Order status badge: pending, processing, shipped, delivered, cancelled
function status_badge($status) {
    $labels = [
        'pending'    => 'Pending',
        'processing' => 'Processing',
        'shipped'    => 'Shipped',
        'delivered'  => 'Delivered',
        'cancelled'  => 'Cancelled',
    ];
    $status = strtolower((string)$status);
    if (!isset($labels[$status])) {
        $status = 'pending';
    }
    return '<span class="status-badge status-badge--' . $status . '">' . $labels[$status] . '</span>';
}

// One product card with a heart button (used on Home, Shop and Wishlist).
// $show_details = true also shows the category and a short description.
function product_card($p, $show_details = false) {
    global $connect;   // the database connection from db-connect.php
    $id = (int)$p['id'];

    // Heart only for logged-in customers; filled if the plant is on MY wishlist
    $show_heart = is_logged_in() && !is_admin();
    $liked = $show_heart && in_array($id, wishlist_ids($connect), true);
    ob_start();
    ?>
    <div class="product-card-wrap" id="product-<?= $id ?>">
      <a class="product-card" href="<?= BASE_URL ?>product.php?id=<?= $id ?>">
        <?php if (!empty($p['image'])): ?>
          <img class="product-card-img" src="<?= e(product_image_url($p['image'])) ?>" alt="<?= e($p['name']) ?>">
        <?php else: ?>
          <div class="product-card-img" aria-hidden="true"></div>
        <?php endif; ?>
        <h3 class="product-card-title"><?= e($p['name']) ?></h3>
        <?php if ($show_details): ?>
          <p class="text-muted small mb-1"><?= e($p['category']) ?></p>
          <p class="small mb-2"><?= e(mb_strimwidth((string)($p['description'] ?? ''), 0, 90, '...')) ?></p>
        <?php endif; ?>
        <p class="price"><?= format_price($p['price']) ?></p>
        <?= stock_badge($p['stock']) ?>
      </a>
      <?php if ($show_heart): ?>
        <!-- Heart: saves the plant in MY account (wishlist-toggle.php), then back to this card -->
        <form method="post" action="<?= BASE_URL ?>wishlist-toggle.php">
          <input type="hidden" name="product_id" value="<?= $id ?>">
          <input type="hidden" name="back" value="<?= e($_SERVER['REQUEST_URI'] ?? '') ?>#product-<?= $id ?>">
          <button type="submit" class="wish-btn<?= $liked ? ' is-liked' : '' ?>" aria-pressed="<?= $liked ? 'true' : 'false' ?>"
                  aria-label="<?= $liked ? 'Remove ' . e($p['name']) . ' from' : 'Add ' . e($p['name']) . ' to' ?> wishlist">
            <i class="bi <?= $liked ? 'bi-heart-fill' : 'bi-heart' ?>"></i>
          </button>
        </form>
      <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

// Takes the first column that exists in a database row (our column names may differ from the team's).
// Example: pick($order, ['total_price', 'total', 'total_amount'], 0)
function pick($row, $keys, $default = '') {
    foreach ($keys as $key) {
        if (is_array($row) && array_key_exists($key, $row) && $row[$key] !== null) {
            return $row[$key];
        }
    }
    return $default;
}