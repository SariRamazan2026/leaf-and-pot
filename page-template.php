<?php
// =========================================================
// PAGE TEMPLATE – copy this file to start a new shop page
// (for admin pages: use ../ in the paths, see the comments)
// =========================================================

// 1. Functions + database FIRST (before any HTML, so redirects still work)
require_once __DIR__ . '/components/functions.php';     // admin/: __DIR__ . '/../components/functions.php'
require_once __DIR__ . '/components/db-connect.php';    // admin/: __DIR__ . '/../components/db-connect.php'

// 2. Page logic: read the database, handle the form, then redirect if needed
// if ($_SERVER['REQUEST_METHOD'] === 'POST') {
//     $name = clean($_POST['name']);
//     ...
//     set_flash('success', 'Saved!');
//     redirect('shop.php');
// }

// 3. HTML
$page_title = "Page title";
require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/components/navbar.php';
?>

<main class="container my-4">
    <h1>Page title</h1>
    <p>Content goes here. Prices: <?= format_price(29.9) ?></p>
</main>

<?php require_once __DIR__ . '/components/footer.php'; ?>
