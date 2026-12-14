<?php
// =========================================================
// Admin - User list (US-R09) + block / unblock buttons (US-R10)
// Table with name, email, role, status, number of orders and the buttons
// Edit (user-form.php?id=...) and Block / Unblock (user-block.php, POST).
// An admin can't block their own account (no button in their own row).
// =========================================================

// 1. Only admins may see this page.
//    auth.php also loads functions.php and db-connect.php for us.
require_once __DIR__ . '/../components/auth.php';
require_admin();


// ---------------------------------------------------------
// 2. Load all users + how many orders each one has
// ---------------------------------------------------------
// LEFT JOIN: users without orders are listed too (with 0 orders).
// COUNT(orders.id) counts only real orders, GROUP BY makes one row per user.
// There is no user input in this query, so no prepared statement is needed.
$sql = "SELECT users.id, users.first_name, users.last_name, users.email,
               users.role, users.status, users.created_at,
               COUNT(orders.id) AS order_count
        FROM users
        LEFT JOIN orders ON orders.user_id = users.id
        GROUP BY users.id
        ORDER BY users.role = 'admin' DESC, users.last_name, users.first_name";
$result = mysqli_query($connect, $sql);
$users  = mysqli_fetch_all($result, MYSQLI_ASSOC);

$my_id = (int) $_SESSION['user_id'];


// ---------------------------------------------------------
// 3. HTML
// ---------------------------------------------------------
$page_title = "Users";
require_once __DIR__ . '/components/admin-header.php';
?>

<div class="admin-layout">

    <?php require_once __DIR__ . '/components/sidebar.php'; ?>

    <main class="admin-content">
        <!-- Messages from set_flash() (e.g. "User created." from user-form.php) -->
        <?php show_flash(); ?>

        <!-- Title on the left, "+ Add User" button on the right -->
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h1 class="mb-0">Users</h1>
            <a href="<?= BASE_URL ?>admin/user-form.php" class="btn btn-admin">
                <i class="bi bi-person-plus"></i> Add User
            </a>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered bg-white admin-table align-middle">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Orders</th>
                        <th>Registered</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <?php $is_me = ((int) $user['id'] === $my_id); ?>
                        <!-- Blocked users are greyed out -->
                        <tr class="<?= $user['status'] === 'blocked' ? 'table-secondary text-muted' : '' ?>">
                            <td>
                                <?= e($user['first_name'] . ' ' . $user['last_name']) ?>
                                <?php if ($is_me): ?>
                                    <span class="badge text-bg-light border">You</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e($user['email']) ?></td>

                            <!-- Role: admin or user -->
                            <td>
                                <?php if ($user['role'] === 'admin'): ?>
                                    <span class="badge text-bg-dark">Admin</span>
                                <?php else: ?>
                                    <span class="badge text-bg-light border">User</span>
                                <?php endif; ?>
                            </td>

                            <!-- Status: active or blocked (text + colour, not only colour) -->
                            <td>
                                <?php if ($user['status'] === 'active'): ?>
                                    <span class="badge text-bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge text-bg-danger">Blocked</span>
                                <?php endif; ?>
                            </td>

                            <td><?= (int) $user['order_count'] ?></td>
                            <td><?= e(date('d.m.Y', strtotime($user['created_at']))) ?></td>

                            <td class="text-nowrap">
                                <!-- "Edit" opens the user form with the id of this user -->
                                <a href="<?= BASE_URL ?>admin/user-form.php?id=<?= (int) $user['id'] ?>"
                                   class="btn btn-sm btn-admin">
                                    <i class="bi bi-pencil"></i> Edit
                                </a>

                                <?php if (!$is_me): ?>
                                    <!-- Block / Unblock (US-R10): small POST form with a confirm question.
                                         user-block.php switches the status. -->
                                    <form method="post" action="<?= BASE_URL ?>admin/user-block.php" class="d-inline"
                                          onsubmit="return confirm('<?= $user['status'] === 'active'
                                              ? 'Block this user? They will not be able to log in.'
                                              : 'Unblock this user? They will be able to log in again.' ?>');">
                                        <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                        <?php if ($user['status'] === 'active'): ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-slash-circle"></i> Block
                                            </button>
                                        <?php else: ?>
                                            <button type="submit" class="btn btn-sm btn-outline-success">
                                                <i class="bi bi-check-circle"></i> Unblock
                                            </button>
                                        <?php endif; ?>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>

</div>

<?php require_once __DIR__ . '/../components/footer.php'; ?>
