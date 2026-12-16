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

// Number of items in the cart (only for logged-in customers, admins have no cart)
$cart_items = (is_logged_in() && !is_admin()) ? (int)cart_count($connect) : 0;

// Wishlist heart: only for logged-in customers (every user has their own list in the database)
$show_wishlist = is_logged_in() && !is_admin();
$wish_items    = $show_wishlist ? wishlist_count($connect) : 0;
?>
<!-- data-bs-theme="dark" = white text on our dark green navbar -->
<!-- No "border-bottom" anymore: it made a grey line between the navbar and the green banner -->
<nav class="navbar navbar-expand-lg site-navbar" data-bs-theme="dark">
    <div class="container">
        <!-- Our logo (images/logo.png) on a light badge, so the dark green text is readable on the green navbar -->
        <a class="navbar-brand brand-logo" href="<?= BASE_URL ?>index.php">
            <img src="<?= BASE_URL ?>images/logo.png" alt="Leaf &amp; Pot – Plant shop, go to the home page" width="480" height="240">
        </a>

        <!-- Heart + cart: OUTSIDE the collapsing menu, so they stay at the top on mobile too -->
        <?php if (!is_admin()): ?>
            <div class="nav-icons d-flex align-items-center ms-auto me-2 order-lg-last">
                <?php if ($show_wishlist): ?>
                    <a class="nav-icon <?= nav_active('wishlist.php') ?>" href="<?= BASE_URL ?>wishlist.php"
                       aria-label="Wishlist, <?= $wish_items ?> <?= $wish_items === 1 ? 'plant' : 'plants' ?>">
                        <i class="bi bi-heart"></i>
                        <?php if ($wish_items > 0): ?>
                            <span class="nav-badge"><?= $wish_items ?></span>
                        <?php endif; ?>
                    </a>
                <?php endif; ?>
                <a class="nav-icon <?= nav_active('cart.php') ?>" href="<?= BASE_URL ?>cart.php"
                   aria-label="Cart, <?= $cart_items ?> items">
                    <i class="bi bi-cart3"></i>
                    <?php if ($cart_items > 0): ?>
                        <span class="nav-badge"><?= $cart_items ?></span>
                    <?php endif; ?>
                </a>
            </div>
        <?php endif; ?>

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
                <button class="btn btn-sm btn-light" type="submit" aria-label="Search"><i class="bi bi-search"></i></button>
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
                        <!-- User (the cart is now an icon at the top) -->
                        <li class="nav-item"><a class="nav-link <?= nav_active('orders.php') ?>" href="<?= BASE_URL ?>orders.php">My orders</a></li>
                    <?php endif; ?>

                    <!-- Both: name + dropdown -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle"></i> Hello, <?= e($_SESSION['first_name'] ?? '') ?>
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

<!-- Flash message (set with set_flash() before a redirect).
     The box is only printed when there IS a message – an empty box with mt-3
     made a light gap (the "white line") between the navbar and the banner. -->
<?php if (!empty($_SESSION['flash'])): ?>
    <div class="container mt-3">
        <?php show_flash(); ?>
    </div>
<?php endif; ?>