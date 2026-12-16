<?php
// Shared helper functions – include this FIRST on every page:
// require_once __DIR__ . '/components/functions.php';      (main folder)
// require_once __DIR__ . '/../components/functions.php';   (admin/)

// ---------------------------------------------------------
// Session: needed for login, cart and flash messages
// ---------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    // F4 (test report): the session cookie is NOT sent when a form on ANOTHER website
    // posts to our shop (SameSite=Lax). So a fake page can't e.g. cancel an order
    // for a logged-in customer. httponly = JavaScript can't read the cookie.
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

// ---------------------------------------------------------
// BASE_URL: the web path of the project, worked out automatically.
// XAMPP (htdocs/leaf-and-pot)            → "/leaf-and-pot/"
// WAMP  (www/backend/Plants/leaf-and-pot) → "/backend/Plants/leaf-and-pot/"
// Use it for every link, image and CSS file, so they work from admin/ too,
// e.g. a link to the shop: href = BASE_URL . 'shop.php'
// ---------------------------------------------------------
if (!defined('BASE_URL')) {
    $docRoot     = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
    $projectRoot = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $path        = '/';

    if ($docRoot !== '' && stripos($projectRoot, $docRoot) === 0) {
        $path = substr($projectRoot, strlen($docRoot));
        $path = '/' . trim($path, '/') . '/';
        $path = str_replace('//', '/', $path);
    }
    define('BASE_URL', $path);
}

// ---------------------------------------------------------
// Clean form input (trim spaces, remove HTML tags, escape special characters)
// $name = clean($_POST['name']);
// ---------------------------------------------------------
function clean($value)
{
    return htmlspecialchars(strip_tags(trim($value ?? '')), ENT_QUOTES, 'UTF-8');
}

// ---------------------------------------------------------
// Safe output: escape text before printing it in HTML
// Example: echo e($product['name']);
// (does not escape twice, so text that went through clean() is fine too)
// ---------------------------------------------------------
function e($value)
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8', false);
}

// ---------------------------------------------------------
// Prices: 29.9 → "29.90 €"
// ---------------------------------------------------------
function format_price($price)
{
    return number_format((float) $price, 2, '.', '') . ' €';
}

// ---------------------------------------------------------
// Flash messages: a message that is shown once on the next page
// set_flash('success', 'Product saved.');   then redirect
// The navbar shows it automatically.
// Types: success, danger, warning, info (Bootstrap alert colours)
// ---------------------------------------------------------
function set_flash($type, $message)
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function show_flash()
{
    if (empty($_SESSION['flash'])) {
        return;
    }
    $type    = e($_SESSION['flash']['type']);
    $message = e($_SESSION['flash']['message']);
    unset($_SESSION['flash']);

    echo "<div class='alert alert-$type alert-dismissible fade show' role='alert'>
            $message
            <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
          </div>";
}

// ---------------------------------------------------------
// Redirect to another page of the project and stop
// redirect('shop.php');   redirect('admin/dashboard.php');
// ---------------------------------------------------------
function redirect($page)
{
    header('Location: ' . BASE_URL . $page);
    exit;
}

// ---------------------------------------------------------
// Who is logged in?
// Login (US-R02) saves: $_SESSION['user_id'], $_SESSION['role'], $_SESSION['first_name']
// ---------------------------------------------------------
function is_logged_in()
{
    return isset($_SESSION['user_id']);
}

function is_admin()
{
    return is_logged_in() && ($_SESSION['role'] ?? '') === 'admin';
}

// ---------------------------------------------------------
// Number of items in the cart (for the navbar)
// ---------------------------------------------------------
function cart_count($connect)
{
    if (!is_logged_in()) {
        return 0;
    }
    $stmt = mysqli_prepare($connect, "SELECT COALESCE(SUM(quantity), 0) AS total FROM cart_items WHERE user_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    return (int) $row['total'];
}

// Ids of the plants on the logged-in customer's wishlist (only plants still in the shop).
// Asked once per page, then remembered, because every product card needs it.
function wishlist_ids($connect)
{
    static $ids = null;
    if ($ids !== null) {
        return $ids;
    }

    $ids = [];
    if (!is_logged_in() || is_admin()) {
        return $ids;
    }

    $stmt = mysqli_prepare($connect,
        "SELECT w.product_id
         FROM wishlist_items w
         JOIN products p ON p.id = w.product_id
         WHERE w.user_id = ? AND p.is_active = 1");
    mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $ids[] = (int) $row['product_id'];
    }
    return $ids;
}

// Number for the heart in the navbar
function wishlist_count($connect)
{
    return count(wishlist_ids($connect));
}

// The customer's OWN order number: their 1st order is #1, their 2nd is #2 …
// orders.id counts the orders of the whole shop – that number is only shown to admins.
// (We never delete orders, cancelled ones stay, so this number never changes.)
function customer_order_no($connect, $order)
{
    $stmt = mysqli_prepare($connect, "SELECT COUNT(*) AS order_no FROM orders WHERE user_id = ? AND id <= ?");
    $user_id  = (int) $order['user_id'];
    $order_id = (int) $order['id'];
    mysqli_stmt_bind_param($stmt, "ii", $user_id, $order_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    return (int) $row['order_no'];
}
