<?php
// Cart helpers – used by checkout, the order summary and placing the order.
// require_once __DIR__ . '/components/cart-helpers.php';

// Loads the logged-in user's cart with the CURRENT prices from the database.
// Returns ['lines' => [...], 'total' => 0.00, 'has_problems' => bool]
// A line has a "problem" if the product was hidden, is sold out or has less stock than the quantity.
function get_cart($connect, $user_id)
{
    $stmt = mysqli_prepare($connect,
        "SELECT ci.id AS line_id, ci.quantity,
                p.id AS product_id, p.name, p.price, p.stock, p.image, p.is_active
         FROM cart_items ci
         JOIN products p ON p.id = ci.product_id
         WHERE ci.user_id = ?
         ORDER BY ci.id");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $lines = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

    $total        = 0;
    $has_problems = false;

    foreach ($lines as $i => $line) {
        $problem = '';
        if (!$line['is_active']) {
            $problem = 'no longer available';
        } elseif ((int) $line['stock'] <= 0) {
            $problem = 'out of stock';
        } elseif ((int) $line['quantity'] > (int) $line['stock']) {
            $problem = 'only ' . (int) $line['stock'] . ' left in stock';
        }

        $lines[$i]['problem']    = $problem;
        $lines[$i]['line_total'] = $line['price'] * $line['quantity'];

        if ($problem !== '') {
            $has_problems = true;
        }
        $total += $lines[$i]['line_total'];
    }

    return ['lines' => $lines, 'total' => $total, 'has_problems' => $has_problems];
}

// Checkout steps at the top of checkout pages: Cart > Checkout > Confirm
function checkout_steps($active)
{
    $steps = [1 => 'Cart', 2 => 'Shipping details', 3 => 'Confirm order'];
    $html  = '<ol class="checkout-steps list-inline small text-muted mb-4">';
    foreach ($steps as $nr => $label) {
        $class = $nr === $active ? 'fw-bold text-success' : '';
        $sep   = $nr < 3 ? ' <span aria-hidden="true">›</span>' : '';
        $current = $nr === $active ? ' aria-current="step"' : '';
        $html .= '<li class="list-inline-item ' . $class . '"' . $current . '>' . $nr . '. ' . $label . $sep . '</li>';
    }
    return $html . '</ol>';
}
