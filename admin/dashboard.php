<?php
// =========================================================
// Admin dashboard (US-A01) - start page of the admin area
// Shows at one glance:
//   - 4 cards: active products (+ total stock), all orders,
//     pending orders and users
//   - the 5 latest orders (click → order details)
//   - active products with low stock (5 or less)
// Hidden products (is_active = 0) are not counted.
// =========================================================

// 1. Only admins may see this page.
//    auth.php also loads functions.php and db-connect.php for us.
//    require_admin() sends visitors to the login page
//    and normal users to the shop.
//    This must happen BEFORE any HTML, otherwise the redirect does not work.
require_once __DIR__ . '/../components/auth.php';
require_admin();

// There is no user input in any query on this page,
// so we don't need prepared statements here.


// ---------------------------------------------------------
// 2. The numbers for the 4 cards
// ---------------------------------------------------------

// Active products and their total stock.
// COUNT(*) counts the rows, SUM(stock) adds up all stock numbers.
// COALESCE(..., 0): if there are no products, SUM gives NULL,
// COALESCE turns NULL into 0.
$result = mysqli_query($connect,
    "SELECT COUNT(*) AS product_count, COALESCE(SUM(stock), 0) AS total_stock
     FROM products
     WHERE is_active = 1");
$product_numbers = mysqli_fetch_assoc($result);

// All orders
$result = mysqli_query($connect, "SELECT COUNT(*) AS total FROM orders");
$order_count = mysqli_fetch_assoc($result)['total'];

// Pending orders (new orders that still have to be handled)
$result = mysqli_query($connect, "SELECT COUNT(*) AS total FROM orders WHERE status = 'pending'");
$pending_count = mysqli_fetch_assoc($result)['total'];

// Users (all accounts in the users table)
$result = mysqli_query($connect, "SELECT COUNT(*) AS total FROM users");
$user_count = mysqli_fetch_assoc($result)['total'];


// ---------------------------------------------------------
// 3. The 5 latest orders
// ---------------------------------------------------------
// Same query as on orders.php, but LIMIT 5 = only the first 5 rows.
$result = mysqli_query($connect,
    "SELECT orders.id, orders.total, orders.status, users.first_name, users.last_name
     FROM orders
     JOIN users ON users.id = orders.user_id
     ORDER BY orders.order_date DESC, orders.id DESC
     LIMIT 5");
$latest_orders = mysqli_fetch_all($result, MYSQLI_ASSOC);


// ---------------------------------------------------------
// 4. Low stock: active products with 5 or less
// ---------------------------------------------------------
// ORDER BY stock: the smallest stock comes first (0 on top)
$result = mysqli_query($connect,
    "SELECT id, name, stock
     FROM products
     WHERE is_active = 1 AND stock <= 5
     ORDER BY stock, name");
$low_stock_products = mysqli_fetch_all($result, MYSQLI_ASSOC);

// The color of the status badge (same as on orders.php)
$badge_colors = [
    'pending'    => 'warning',
    'processing' => 'info',
    'shipped'    => 'primary',
    'delivered'  => 'success',
    'cancelled'  => 'secondary',
];


// ---------------------------------------------------------
// 5. HTML
// ---------------------------------------------------------
$page_title = "Dashboard";
require_once __DIR__ . '/components/admin-header.php';
?>

<!-- Admin layout: sidebar on the left, page content on the right -->
<div class="admin-layout">

    <?php require_once __DIR__ . '/components/sidebar.php'; ?>

    <main class="admin-content">
        <!-- Shows a message from set_flash(), if there is one -->
        <?php show_flash(); ?>

        <h1>Dashboard</h1>

        <!-- 4 cards: row + col = Bootstrap grid.
             col-6 = 2 cards per row on phones, col-lg-3 = 4 cards per row on big screens -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="card h-100 text-center">
                    <div class="card-body">
                        <p class="text-muted mb-1">Products</p>
                        <p class="fs-2 fw-bold mb-0"><?= $product_numbers['product_count'] ?></p>
                        <p class="small text-muted mb-0">Total stock: <?= $product_numbers['total_stock'] ?></p>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card h-100 text-center">
                    <div class="card-body">
                        <p class="text-muted mb-1">Orders</p>
                        <p class="fs-2 fw-bold mb-0"><?= $order_count ?></p>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card h-100 text-center">
                    <div class="card-body">
                        <p class="text-muted mb-1">Pending orders</p>
                        <p class="fs-2 fw-bold mb-0"><?= $pending_count ?></p>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card h-100 text-center">
                    <div class="card-body">
                        <p class="text-muted mb-1">Users</p>
                        <p class="fs-2 fw-bold mb-0"><?= $user_count ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Latest orders -->
        <h2 class="h4">Latest orders</h2>
        <?php if (count($latest_orders) === 0): ?>
            <p>There are no orders yet.</p>
        <?php else: ?>
            <div class="table-responsive mb-4">
                <table class="table table-bordered bg-white admin-table">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($latest_orders as $order): ?>
                            <tr>
                                <!-- The order number is a link to the order details -->
                                <td>
                                    <a href="<?= BASE_URL ?>admin/order-detail.php?id=<?= $order['id'] ?>">#<?= $order['id'] ?></a>
                                </td>
                                <td><?= e($order['first_name'] . ' ' . $order['last_name']) ?></td>
                                <td><?= format_price($order['total']) ?></td>
                                <td>
                                    <span class="badge text-bg-<?= $badge_colors[$order['status']] ?? 'secondary' ?>">
                                        <?= e($order['status']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <!-- Low stock -->
        <h2 class="h4">Low stock <small class="text-muted fs-6">(stock 5 or less)</small></h2>
        <?php if (count($low_stock_products) === 0): ?>
            <p>No product has low stock.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered bg-white admin-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Stock</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($low_stock_products as $product): ?>
                            <tr>
                                <!-- The name is a link to the product form, so the admin
                                     can change the stock right away -->
                                <td>
                                    <a href="<?= BASE_URL ?>admin/product-form.php?id=<?= $product['id'] ?>"><?= e($product['name']) ?></a>
                                </td>
                                <!-- Stock 0 in red -->
                                <td class="<?= $product['stock'] == 0 ? 'text-danger fw-bold' : '' ?>">
                                    <?= $product['stock'] ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>

</div>

<?php
// Footer from the shop (closes the page and loads the Bootstrap JavaScript)
require_once __DIR__ . '/../components/footer.php';
?>
