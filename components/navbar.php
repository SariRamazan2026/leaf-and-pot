<?php
// Navbar for the shop pages. Shows a different menu for visitors, users and admins,
// and below it any flash message.
// require_once __DIR__ . '/components/navbar.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db-connect.php';

$current_page = basename($_SERVER['PHP_SELF']);

// Adds "active" to the link of the page we are on
function nav_active($page)
{
    global $current_page;
    return $current_page === $page ? 'active' : '';
}
?>
<nav class="navbar navbar-expand-lg site-navbar border-bottom">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= BASE_URL ?>index.php">
            <i class="bi bi-flower1"></i> Leaf &amp; Pot
        </a>

        <!-- Mobile menu button -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="Open menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <!-- Left: pages for everyone -->
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link <?= nav_active('index.php') ?>" href="<?= BASE_URL ?>index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link <?= nav_active('shop.php') ?>" href="<?= BASE_URL ?>shop.php">Shop</a></li>
            </ul>

            <!-- Search (US-S04): sends ?search=… to the shop page -->
            <form class="d-flex my-2 my-lg-0 me-lg-3" action="<?= BASE_URL ?>shop.php" method="get" role="search">
                <input class="form-control form-control-sm me-2" type="search" name="search" placeholder="Search plants…"
                       value="<?= htmlspecialchars($_GET['search'] ?? '') ?>" aria-label="Search">
                <button class="btn btn-sm btn-outline-success" type="submit"><i class="bi bi-search"></i></button>
            </form>

            <!-- Right: depends on who is logged in -->
            <ul class="navbar-nav align-items-lg-center">
                <?php if (!is_logged_in()): ?>
                    <!-- Visitor -->
                    <li class="nav-item"><a class="nav-link <?= nav_active('login.php') ?>" href="<?= BASE_URL ?>login.php">Login</a></li>
                    <li class="nav-item"><a class="nav-link <?= nav_active('register.php') ?>" href="<?= BASE_URL ?>register.php">Register</a></li>

                <?php else: ?>
                    <?php if (is_admin()): ?>
                        <!-- Admin -->
                        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>admin/dashboard.php"><i class="bi bi-speedometer2"></i> Admin</a></li>
                    <?php else: ?>
                        <!-- User -->
                        <li class="nav-item">
                            <a class="nav-link <?= nav_active('cart.php') ?>" href="<?= BASE_URL ?>cart.php">
                                <i class="bi bi-cart3"></i> Cart
                                <span class="badge rounded-pill text-bg-success"><?= cart_count($connect) ?></span>
                            </a>
                        </li>
                        <li class="nav-item"><a class="nav-link <?= nav_active('orders.php') ?>" href="<?= BASE_URL ?>orders.php">My orders</a></li>
                    <?php endif; ?>

                    <!-- Both: name + dropdown -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle"></i> Hello, <?= htmlspecialchars($_SESSION['first_name'] ?? '') ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="<?= BASE_URL ?>profile.php">My profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?= BASE_URL ?>logout.php">Logout</a></li>
                        </ul>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- Flash message (set with set_flash() before a redirect) -->
<div class="container mt-3">
    <?php show_flash(); ?>
</div>
