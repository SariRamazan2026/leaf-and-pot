<?php
// =========================================================
// Admin sidebar: the menu on the left side of every admin page.
// On phones it moves to the top (see css/admin.css).
//
// How to use it (inside the admin layout, see admin/dashboard.php):
//   require_once __DIR__ . '/components/sidebar.php';
// =========================================================

// Which page are we on right now?
// basename() only keeps the file name, e.g. "categories.php".
$current_admin_page = basename($_SERVER['PHP_SELF']);

// This function gives back the CSS classes for one menu link.
// The link of the page we are on also gets the class "active",
// so it is highlighted (darker background, see css/admin.css).
function admin_menu_class($page, $current_page)
{
    if ($page === $current_page) {
        return 'admin-menu-link active';
    }
    return 'admin-menu-link';
}
?>
<nav class="admin-sidebar" aria-label="Admin menu">
    <a class="<?= admin_menu_class('dashboard.php', $current_admin_page) ?>"
       href="<?= BASE_URL ?>admin/dashboard.php">
        <i class="bi bi-speedometer2"></i> Dashboard
    </a>
    <a class="<?= admin_menu_class('products.php', $current_admin_page) ?>"
       href="<?= BASE_URL ?>admin/products.php">
        <i class="bi bi-box-seam"></i> Products
    </a>
    <a class="<?= admin_menu_class('product-form.php', $current_admin_page) ?>"
       href="<?= BASE_URL ?>admin/product-form.php">
        <i class="bi bi-plus-circle"></i> Add Product
    </a>
    <a class="<?= admin_menu_class('categories.php', $current_admin_page) ?>"
       href="<?= BASE_URL ?>admin/categories.php">
        <i class="bi bi-tags"></i> Categories
    </a>
    <a class="<?= admin_menu_class('orders.php', $current_admin_page) ?>"
       href="<?= BASE_URL ?>admin/orders.php">
        <i class="bi bi-receipt"></i> Orders
    </a>
    <a class="<?= admin_menu_class('users.php', $current_admin_page) ?>"
       href="<?= BASE_URL ?>admin/users.php">
        <i class="bi bi-people"></i> Users
    </a>
</nav>
