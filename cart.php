<?php
// =========================================================
// Cart (US-R05) – lines, line totals, cart total, empty state
// Change quantity → cart-update.php · Remove → cart-remove.php
// =========================================================
require_once __DIR__ . '/components/functions.php';
require_once __DIR__ . '/components/db-connect.php';
require_once __DIR__ . '/components/auth.php';
require_login();

$user_id = (int) $_SESSION['user_id'];

// Only MY cart. Prices always come from the products table (never from a form).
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

// Work out line totals, the cart total and problems (hidden product, not enough stock)
$total        = 0;
$has_problems = false;

foreach ($lines as $i => $line) {
    $problem = '';
    if (!$line['is_active']) {
        $problem = 'This product is no longer available. Please remove it.';
    } elseif ((int) $line['stock'] <= 0) {
        $problem = 'Out of stock. Please remove it.';
    } elseif ((int) $line['quantity'] > (int) $line['stock']) {
        $problem = 'Only ' . (int) $line['stock'] . ' left in stock. Please lower the quantity.';
    }

    $lines[$i]['problem']    = $problem;
    $lines[$i]['line_total'] = $line['price'] * $line['quantity'];

    if ($problem !== '') {
        $has_problems = true;
    }
    $total += $lines[$i]['line_total'];
}

$page_title = "Cart";
require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/components/navbar.php';
?>

<main class="container my-4">
    <h1 class="mb-4">Your cart</h1>

    <?php if (count($lines) === 0): ?>

        <!-- Empty cart -->
        <div class="alert alert-info">Your cart is empty.</div>
        <a class="btn btn-success" href="<?= BASE_URL ?>shop.php"><i class="bi bi-arrow-left"></i> Go to the shop</a>

    <?php else: ?>

        <div class="table-responsive">
            <table class="table align-middle bg-white cart-table">
                <thead>
                    <tr>
                        <th scope="col">Product</th>
                        <th scope="col" class="text-end">Price</th>
                        <th scope="col" style="min-width: 11rem">Quantity</th>
                        <th scope="col" class="text-end">Total</th>
                        <th scope="col"><span class="visually-hidden">Remove</span></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($lines as $line): ?>
                    <tr class="<?= $line['problem'] !== '' ? 'table-warning' : '' ?>">
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <?php if ($line['image']): ?>
                                    <img src="<?= BASE_URL ?>images/products/<?= e(rawurlencode($line['image'])) ?>"
                                         alt="<?= e($line['name']) ?>" width="64" height="64"
                                         class="rounded object-fit-cover">
                                <?php endif; ?>
                                <div>
                                    <a href="<?= BASE_URL ?>product.php?id=<?= (int) $line['product_id'] ?>" class="fw-semibold">
                                        <?= e($line['name']) ?>
                                    </a>
                                    <?php if ($line['problem'] !== ''): ?>
                                        <div class="small text-danger"><?= e($line['problem']) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>

                        <td class="text-end"><?= format_price($line['price']) ?></td>

                        <td>
                            <!-- Change quantity -->
                            <form method="post" action="<?= BASE_URL ?>cart-update.php" class="d-flex gap-2">
                                <input type="hidden" name="line_id" value="<?= (int) $line['line_id'] ?>">
                                <label class="visually-hidden" for="qty-<?= (int) $line['line_id'] ?>">Quantity</label>
                                <input type="number" id="qty-<?= (int) $line['line_id'] ?>" name="quantity"
                                       value="<?= (int) $line['quantity'] ?>" min="1"
                                       <?php if ($line['is_active'] && (int) $line['stock'] > 0): ?>max="<?= (int) $line['stock'] ?>"<?php endif; ?>
                                       class="form-control form-control-sm" style="max-width: 5rem" required>
                                <button type="submit" class="btn btn-sm btn-outline-success">Update</button>
                            </form>
                        </td>

                        <td class="text-end fw-semibold"><?= format_price($line['line_total']) ?></td>

                        <td class="text-end">
                            <!-- Remove -->
                            <form method="post" action="<?= BASE_URL ?>cart-remove.php">
                                <input type="hidden" name="line_id" value="<?= (int) $line['line_id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Remove <?= e($line['name']) ?>">
                                    <i class="bi bi-trash"></i> Remove
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="3" class="text-end">Cart total</th>
                        <th class="text-end fs-5"><?= format_price($total) ?></th>
                        <th></th>
                    </tr>
                </tfoot>
            </table>
        </div>

        <?php if ($has_problems): ?>
            <div class="alert alert-warning">Please fix the marked lines before you go to checkout.</div>
        <?php endif; ?>

        <div class="d-flex flex-column flex-sm-row justify-content-between gap-2">
            <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>shop.php"><i class="bi bi-arrow-left"></i> Keep shopping</a>
            <?php if ($has_problems): ?>
                <button type="button" class="btn btn-success btn-lg" disabled>Go to checkout</button>
            <?php else: ?>
                <a class="btn btn-success btn-lg" href="<?= BASE_URL ?>checkout.php">Go to checkout <i class="bi bi-arrow-right"></i></a>
            <?php endif; ?>
        </div>

    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/components/footer.php'; ?>
