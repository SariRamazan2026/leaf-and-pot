<?php
// Storefront helpers (Mabinty)

if (!defined('LOW_STOCK_LIMIT')) {
    define('LOW_STOCK_LIMIT', 5);
}

if (!function_exists('e')) {
    function e($text) {
        return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('product_image_url')) {
    function product_image_url($file) {
        return $file ? BASE_URL . 'images/products/' . rawurlencode($file) : '';
    }
}

function stock_badge($stock) {
    $stock = (int)$stock;
    if ($stock <= 0) {
        $class = 'badge-stock--out';  $text = 'Out of stock';
    } elseif ($stock <= LOW_STOCK_LIMIT) {
        $class = 'badge-stock--low';  $text = 'Only ' . $stock . ' left';
    } else {
        $class = 'badge-stock--in';   $text = 'In stock';
    }
    return '<span class="badge-stock ' . $class . '">' . e($text) . '</span>';
}

function status_badge($status) {
    $labels = [
        'pending'    => 'Pending',
        'processing' => 'Processing',
        'shipped'    => 'Shipped',
        'delivered'  => 'Delivered',
        'cancelled'  => 'Cancelled',
    ];
    $status = strtolower((string)$status);
    if (!isset($labels[$status])) {
        $status = 'pending';
    }
    return '<span class="status-badge status-badge--' . $status . '">' . $labels[$status] . '</span>';
}