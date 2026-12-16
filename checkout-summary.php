<?php
// =========================================================
// Checkout – step 3: order summary (US-R06)
// Last look at everything before "Place order" (→ order-place.php, US-R07)
// =========================================================
require_once __DIR__ . '/components/functions.php';
require_once __DIR__ . '/components/db-connect.php';
require_once __DIR__ . '/components/auth.php';
require_once __DIR__ . '/components/cart-helpers.php';
require_login();

$user_id = (int) $_SESSION['user_id'];

// 1. Cart must be filled and OK (it may have changed since the checkout page)
$cart = get_cart($connect, $user_id);
if (count($cart['lines']) === 0) {
    set_flash('info', 'Your cart is empty – add some plants first.');
    redirect('cart.php');
}
if ($cart['has_problems']) {
    set_flash('warning', 'Something in your cart changed. Please check the marked lines.');
    redirect('cart.php');
}

// 2. Shipping details must have been entered on the checkout page
if (empty($_SESSION['checkout'])) {
    redirect('checkout.php');
}
$ship = $_SESSION['checkout'];

// 3. F2 (test report): remember the total the customer sees on this page.
//    order-place.php compares it with the total from the database when "Place order" is clicked,
//    so a price that changed in the meantime is never charged without asking first.
$_SESSION['checkout_total'] = round($cart['total'], 2);

$page_title = "Confirm your order";
require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/components/navbar.php';
?>

<main class="container my-4">
    <?= checkout_steps(3) ?>
    <h1 class="mb-4">Confirm your order</h1>

    <div class="row g-4">
        <!-- Items -->
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col" class="ps-4">Product</th>
                                    <th scope="col" class="text-end">Price</th>
                                    <th scope="col" class="text-center">Qty</th>
                                    <th scope="col" class="text-end pe-4">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($cart['lines'] as $line): ?>
                                <tr>
                                    <td class="ps-4"><?= e($line['name']) ?></td>
                                    <td class="text-end"><?= format_price($line['price']) ?></td>
                                    <td class="text-center"><?= (int) $line['quantity'] ?></td>
                                    <td class="text-end pe-4"><?= format_price($line['line_total']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3" class="text-end ps-4 text-muted">Shipping</td>
                                    <td class="text-end pe-4 text-muted">free</td>
                                </tr>
                                <tr>
                                    <th colspan="3" class="text-end ps-4">Total</th>
                                    <th class="text-end pe-4 fs-5"><?= format_price($cart['total']) ?></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Shipping + buttons -->
        <div class="col-lg-4">
            <div class="card shadow-sm mb-3">
                <div class="card-body p-4">
                    <h2 class="h5 mb-3">Shipping to</h2>
                    <address class="mb-3">
                        <?= e($ship['shipping_name']) ?><br>
                        <?= e($ship['shipping_address']) ?><br>
                        <?= e($ship['shipping_zip']) ?> <?= e($ship['shipping_city']) ?>
                    </address>
                    <a href="<?= BASE_URL ?>checkout.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i> Edit details</a>
                </div>
            </div>

            <!-- The ONLY place where an order is placed. The server recalculates everything,
                 so no prices or totals are sent with this form. -->
            <form method="post" action="<?= BASE_URL ?>order-place.php">
                <div class="d-grid">
                    <button type="submit" class="btn btn-success btn-lg"><i class="bi bi-bag-check"></i> Place order</button>
                </div>
            </form>
            <p class="small text-muted mt-2 mb-0">The stock is checked again when you place the order.</p>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/components/footer.php'; ?>
