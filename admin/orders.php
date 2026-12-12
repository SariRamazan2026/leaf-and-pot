<?php
// =========================================================
// Admin - Order list (US-A09)
// Shows the orders of ALL users, the newest first:
// order number, date, customer, total, status and a "View" button.
// "View" opens admin/order-detail.php?id=... with all details.
// =========================================================

// 1. Only admins may see this page.
//    auth.php also loads functions.php and db-connect.php for us.
require_once __DIR__ . '/../components/auth.php';
require_admin();


// ---------------------------------------------------------
// 2. Load all orders with the name of the user
// ---------------------------------------------------------
// JOIN users: every order belongs to one user (orders.user_id),
// so we can show the first and last name of the customer.
// ORDER BY order_date DESC: the newest order comes first.
// (If two orders have the same time, the bigger id = the newer one comes first.)
// There is no user input in this query, so we don't need a prepared statement.
$sql = "SELECT orders.id, orders.order_date, orders.total, orders.status,
               users.first_name, users.last_name
        FROM orders
        JOIN users ON users.id = orders.user_id
        ORDER BY orders.order_date DESC, orders.id DESC";
$result = mysqli_query($connect, $sql);
$orders = mysqli_fetch_all($result, MYSQLI_ASSOC);

// The color of the status badge for every status (Bootstrap colors).
// Example: $badge_colors['shipped'] is 'primary' → class "text-bg-primary" (blue)
$badge_colors = [
    'pending'    => 'warning',
    'processing' => 'info',
    'shipped'    => 'primary',
    'delivered'  => 'success',
    'cancelled'  => 'secondary',
];


// ---------------------------------------------------------
// 3. HTML
// ---------------------------------------------------------
$page_title = "Orders";
require_once __DIR__ . '/components/admin-header.php';
?>

<div class="admin-layout">

    <?php require_once __DIR__ . '/components/sidebar.php'; ?>

    <main class="admin-content">
        <!-- Messages from set_flash() (e.g. "Order not found." from order-detail.php) -->
        <?php show_flash(); ?>

        <h1>Orders</h1>

        <?php if (count($orders) === 0): ?>
            <p>There are no orders yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered bg-white admin-table align-middle">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Date</th>
                            <th>Customer</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <!-- The order number is the id of the order, e.g. #12 -->
                                <td>#<?= $order['id'] ?></td>

                                <!-- strtotime() reads the date from the database (2026-12-05 14:30:00),
                                     date('d.m.Y') writes it the Austrian way: 05.12.2026 -->
                                <td><?= date('d.m.Y', strtotime($order['order_date'])) ?></td>

                                <td><?= e($order['first_name'] . ' ' . $order['last_name']) ?></td>

                                <!-- format_price() from functions.php: 34.4 → "34.40 €" -->
                                <td><?= format_price($order['total']) ?></td>

                                <!-- Status badge in the color from $badge_colors -->
                                <td>
                                    <span class="badge text-bg-<?= $badge_colors[$order['status']] ?? 'secondary' ?>">
                                        <?= e($order['status']) ?>
                                    </span>
                                </td>

                                <td>
                                    <a href="<?= BASE_URL ?>admin/order-detail.php?id=<?= $order['id'] ?>"
                                       class="btn btn-sm btn-admin">
                                        <i class="bi bi-eye"></i> View
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>

</div>

<?php require_once __DIR__ . '/../components/footer.php'; ?>
