<?php
// =========================================================
// Admin - Block / unblock a user (US-R10) – POST only, from admin/users.php
// Switches the status between "active" and "blocked".
// - A blocked user can't log in (login.php checks the status)
// - A blocked user who is still logged in is logged out on the next page
//   (components/auth.php checks the status on every protected page)
// - Their orders stay in the database and still show in admin orders
// - An admin can't block their own account
// =========================================================
require_once __DIR__ . '/../components/auth.php';
require_admin();

// Only POST – a link or a typed URL can't block anybody
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/users.php');
}

$user_id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($user_id === false) {
    redirect('admin/users.php');
}

// The server refuses blocking yourself (also if someone changes the id in devtools)
if ($user_id === (int) $_SESSION['user_id']) {
    set_flash('danger', 'You can\'t block your own account.');
    redirect('admin/users.php');
}

// Load the user
$stmt = mysqli_prepare($connect, "SELECT first_name, last_name, status FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$user) {
    set_flash('danger', 'User not found.');
    redirect('admin/users.php');
}

// Switch: active → blocked, blocked → active
$new_status = $user['status'] === 'active' ? 'blocked' : 'active';

$stmt = mysqli_prepare($connect, "UPDATE users SET status = ? WHERE id = ?");
mysqli_stmt_bind_param($stmt, "si", $new_status, $user_id);
mysqli_stmt_execute($stmt);

$name = $user['first_name'] . ' ' . $user['last_name'];
if ($new_status === 'blocked') {
    set_flash('success', e($name) . ' is now blocked and can\'t log in any more.');
} else {
    set_flash('success', e($name) . ' is unblocked and can log in again.');
}
redirect('admin/users.php');
