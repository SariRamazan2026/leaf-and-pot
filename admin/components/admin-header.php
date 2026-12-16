<?php
// =========================================================
// Admin header: the <head> part and the dark green top bar
// for every page in the admin area.
//
// How to use it on an admin page (the order is important):
//   1. require_once __DIR__ . '/../components/auth.php';
//   2. require_admin();          // only admins get past this line
//   3. $page_title = "Categories";
//   4. require_once __DIR__ . '/components/admin-header.php';
//
// We have our own <head> here (and don't use components/header.php),
// because the admin pages also need css/admin.css.
// So we don't have to change the shared header file.
// =========================================================
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <!-- This line makes the page fit on phones -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Tab title, e.g. "Categories · Leaf & Pot Admin".
         If a page has no $page_title, we only show "Leaf & Pot Admin". -->
    <title><?= isset($page_title) ? e($page_title) . ' · ' : '' ?>Leaf &amp; Pot Admin</title>
    <!-- Browser tab icon: the plant in the pot from our logo -->
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>images/favicon.png">
    <link rel="apple-touch-icon" href="<?= BASE_URL ?>images/apple-touch-icon.png">

    <!-- Bootstrap 5 (same version as in components/header.php) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons (small pictures like the leaf or the pencil) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Our shared styles (Mabinty) -->
    <link href="<?= BASE_URL ?>css/style.css" rel="stylesheet">
    <!-- Styles only for the admin area - loaded last, so they win -->
    <link href="<?= BASE_URL ?>css/admin.css" rel="stylesheet">
</head>
<!-- Same body classes as the shop pages: the footer stays at the bottom -->
<body class="d-flex flex-column min-vh-100">

<!-- Top bar: shop name on the left, name of the admin + Logout on the right -->
<header class="admin-header">
    <a class="admin-logo" href="<?= BASE_URL ?>admin/dashboard.php">
        <!-- Our logo on a light badge (same as in the shop navbar) + the word "Admin" -->
        <span class="brand-logo"><img src="<?= BASE_URL ?>images/logo.png" alt="Leaf &amp; Pot" width="480" height="240"></span>
        <span>Admin</span>
    </a>

    <div class="admin-header-right">
        <!-- The login saves the first name in the session (see functions.php).
             e() makes the name safe to show in HTML. -->
        <span>Hello, <?= e($_SESSION['first_name'] ?? '') ?></span>
        <a href="<?= BASE_URL ?>logout.php" class="btn btn-sm btn-light">Logout</a>
    </div>
</header>
