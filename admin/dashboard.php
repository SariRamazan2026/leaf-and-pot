<?php
// =========================================================
// Admin dashboard (start page of the admin area)
// For now it only shows the admin layout.
// The numbers, latest orders and low stock come with US-A01.
// =========================================================

// 1. Only admins may see this page.
//    auth.php also loads functions.php and db-connect.php for us.
//    require_admin() sends visitors to the login page
//    and normal users to the shop.
//    This must happen BEFORE any HTML, otherwise the redirect does not work.
require_once __DIR__ . '/../components/auth.php';
require_admin();

// 2. Title for the browser tab
$page_title = "Dashboard";

// 3. HTML: admin header (top bar) first
require_once __DIR__ . '/components/admin-header.php';
?>

<!-- Admin layout: sidebar on the left, page content on the right -->
<div class="admin-layout">

    <?php require_once __DIR__ . '/components/sidebar.php'; ?>

    <main class="admin-content">
        <!-- Shows a message from set_flash(), if there is one -->
        <?php show_flash(); ?>

        <h1>Dashboard</h1>
        <p>Welcome to the admin area, <?= e($_SESSION['first_name'] ?? '') ?>!</p>
        <p class="text-muted">Here you will soon see the number of products and orders,
            the latest orders and the products with low stock.</p>
    </main>

</div>

<?php
// 4. Footer from the shop (closes the page and loads the Bootstrap JavaScript)
require_once __DIR__ . '/../components/footer.php';
?>
