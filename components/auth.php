<?php
// Auth guards (US-R03) – put ONE line at the very top of a protected page,
// before any HTML:
//
//   Pages for logged-in users (cart, checkout, orders, profile):
//   require_once __DIR__ . '/components/auth.php';
//   require_login();
//
//   Admin pages (everything in admin/):
//   require_once __DIR__ . '/../components/auth.php';
//   require_admin();

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db-connect.php';

// ---------------------------------------------------------
// Checks the logged-in user against the database on every protected page.
// If an admin blocked or deleted the account in the meantime, the session
// ends right away. The role is also refreshed (e.g. after "make admin").
// ---------------------------------------------------------
function refresh_logged_in_user()
{
    global $connect;

    $stmt = mysqli_prepare($connect, "SELECT role, status, first_name FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$user || $user['status'] === 'blocked') {
        // log out, but keep the session so the message can be shown
        unset($_SESSION['user_id'], $_SESSION['role'], $_SESSION['first_name']);
        set_flash('danger', 'Your account has been blocked. Please contact us.');
        redirect('login.php');
    }

    $_SESSION['role']       = $user['role'];
    $_SESSION['first_name'] = $user['first_name'];
}

// ---------------------------------------------------------
// Only logged-in users (user or admin)
// Not logged in → login page, and back to this page after logging in
// ---------------------------------------------------------
function require_login()
{
    if (!is_logged_in()) {
        // remember where the visitor wanted to go (login can send them back here)
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        set_flash('warning', 'Please log in first.');
        redirect('login.php');
    }

    refresh_logged_in_user();
}

// ---------------------------------------------------------
// Only admins
// Not logged in → login page · logged in but not admin → shop
// ---------------------------------------------------------
function require_admin()
{
    require_login();

    if (!is_admin()) {
        set_flash('danger', 'You don\'t have access to this page.');
        redirect('shop.php');
    }
}
