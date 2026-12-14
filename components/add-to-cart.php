<?php
// "Add to cart" button (US-R04) – one function, used on the shop cards and on the product page.
//
// Shop card (button only, quantity 1):
//   require_once __DIR__ . '/components/add-to-cart.php';
//   echo add_to_cart_form($p);
//
// Product page (with a quantity field):
//   echo add_to_cart_form($product, true);
//
// $product needs at least: id, stock

require_once __DIR__ . '/functions.php';

function add_to_cart_form($product, $show_quantity = false)
{
    $id    = (int) $product['id'];
    $stock = (int) $product['stock'];

    // Out of stock → no form, just a disabled button
    if ($stock <= 0) {
        return '<button type="button" class="btn btn-outline-secondary w-100" disabled>Out of stock</button>';
    }

    // Where to come back to after adding (the page we are on now)
    $back = e($_SERVER['REQUEST_URI'] ?? '');

    $html  = '<form method="post" action="' . BASE_URL . 'cart-add.php" class="add-to-cart-form d-flex gap-2">';
    $html .= '<input type="hidden" name="product_id" value="' . $id . '">';
    $html .= '<input type="hidden" name="back" value="' . $back . '">';

    if ($show_quantity) {
        $html .= '<label class="visually-hidden" for="qty-' . $id . '">Quantity</label>';
        $html .= '<input type="number" id="qty-' . $id . '" name="quantity" value="1" min="1" max="' . $stock . '" '
               . 'class="form-control" style="max-width: 6rem" required>';
    } else {
        $html .= '<input type="hidden" name="quantity" value="1">';
    }

    $html .= '<button type="submit" class="btn btn-success flex-grow-1"><i class="bi bi-cart-plus"></i> Add to cart</button>';
    $html .= '</form>';

    return $html;
}
