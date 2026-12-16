<?php
// =========================================================
// Checkout – step 2: shipping details (US-R06)
// Pre-filled from the profile, checked in the browser and on the server,
// then saved in the session → order summary (checkout-summary.php)
// =========================================================
require_once __DIR__ . '/components/functions.php';
require_once __DIR__ . '/components/db-connect.php';
require_once __DIR__ . '/components/auth.php';
require_once __DIR__ . '/components/cart-helpers.php';
require_once __DIR__ . '/components/validation.php';
require_login();

$user_id = (int) $_SESSION['user_id'];

// 1. The cart must not be empty and must not have problems
$cart = get_cart($connect, $user_id);
if (count($cart['lines']) === 0) {
    set_flash('info', 'Your cart is empty – add some plants first.');
    redirect('cart.php');
}
if ($cart['has_problems']) {
    set_flash('warning', 'Please fix the marked lines in your cart first.');
    redirect('cart.php');
}

// 2. Start values: from an earlier visit to this page, otherwise from the profile
if (isset($_SESSION['checkout'])) {
    $values = $_SESSION['checkout'];
} else {
    $stmt = mysqli_prepare($connect, "SELECT first_name, last_name, address, city, zip FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    $values = [
        'shipping_name'    => trim($user['first_name'] . ' ' . $user['last_name']),
        'shipping_address' => $user['address'] ?? '',
        'shipping_city'    => $user['city'] ?? '',
        'shipping_zip'     => $user['zip'] ?? '',
    ];
}

$errors = [];

// 3. Form sent → check every field
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values = [
        'shipping_name'    => clean($_POST['shipping_name'] ?? ''),
        'shipping_address' => clean($_POST['shipping_address'] ?? ''),
        'shipping_city'    => clean($_POST['shipping_city'] ?? ''),
        'shipping_zip'     => clean($_POST['shipping_zip'] ?? ''),
    ];

    // max lengths = the column sizes in the database
    $rules = [
        'shipping_name'    => ['Full name', 101],
        'shipping_address' => ['Address', 255],
        'shipping_city'    => ['City', 100],
        'shipping_zip'     => ['ZIP code', 10],
    ];
    foreach ($rules as $field => [$label, $max]) {
        if ($values[$field] === '') {
            $errors[$field] = $label . ' is required.';
        } elseif (mb_strlen($values[$field]) > $max) {
            $errors[$field] = $label . ' can have at most ' . $max . ' characters.';
        }
    }

    // Letters and numbers in the right fields (rules in components/validation.php)
    if (!isset($errors['shipping_name']) && !valid_name($values['shipping_name'])) {
        $errors['shipping_name'] = MSG_NAME;
    }
    if (!isset($errors['shipping_address']) && !valid_street($values['shipping_address'])) {
        $errors['shipping_address'] = MSG_STREET;
    }
    if (!isset($errors['shipping_city']) && !valid_city($values['shipping_city'])) {
        $errors['shipping_city'] = MSG_CITY;
    }
    if (!isset($errors['shipping_zip']) && !valid_zip($values['shipping_zip'])) {
        $errors['shipping_zip'] = MSG_ZIP;
    }

    // 4. All good → remember the details and go to the summary
    if (empty($errors)) {
        $_SESSION['checkout'] = $values;
        redirect('checkout-summary.php');
    }
}

function invalid_class($field, $errors)
{
    return isset($errors[$field]) ? 'is-invalid' : '';
}

function error_text($field, $errors)
{
    return isset($errors[$field]) ? '<div class="invalid-feedback">' . e($errors[$field]) . '</div>' : '';
}

$page_title = "Checkout";
require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/components/navbar.php';
?>

<main class="container my-4">
    <?= checkout_steps(2) ?>
    <h1 class="mb-4">Shipping details</h1>

    <div class="row g-4">
        <!-- Left: form -->
        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <form method="post" action="">
                        <div class="mb-3">
                            <label for="shipping_name" class="form-label">Full name</label>
                            <input type="text" id="shipping_name" name="shipping_name"
                                   class="form-control <?= invalid_class('shipping_name', $errors) ?>"
                                   value="<?= e($values['shipping_name']) ?>" maxlength="101" required autocomplete="name"
                                   pattern="<?= e(PATTERN_NAME) ?>" title="<?= e(MSG_NAME) ?>">
                            <?= error_text('shipping_name', $errors) ?>
                        </div>

                        <div class="mb-3">
                            <label for="shipping_address" class="form-label">Street and house number</label>
                            <input type="text" id="shipping_address" name="shipping_address"
                                   class="form-control <?= invalid_class('shipping_address', $errors) ?>"
                                   value="<?= e($values['shipping_address']) ?>" maxlength="255" required autocomplete="street-address"
                                   pattern="<?= e(PATTERN_STREET) ?>" title="<?= e(MSG_STREET) ?>">
                            <?= error_text('shipping_address', $errors) ?>
                        </div>

                        <div class="row g-3">
                            <div class="col-sm-4">
                                <label for="shipping_zip" class="form-label">ZIP code</label>
                                <input type="text" id="shipping_zip" name="shipping_zip"
                                       class="form-control <?= invalid_class('shipping_zip', $errors) ?>"
                                       value="<?= e($values['shipping_zip']) ?>" maxlength="5" inputmode="numeric" required
                                       pattern="<?= e(PATTERN_ZIP) ?>" title="<?= e(MSG_ZIP) ?>" autocomplete="postal-code">
                                <?= error_text('shipping_zip', $errors) ?>
                            </div>
                            <div class="col-sm-8">
                                <label for="shipping_city" class="form-label">City</label>
                                <input type="text" id="shipping_city" name="shipping_city"
                                       class="form-control <?= invalid_class('shipping_city', $errors) ?>"
                                       value="<?= e($values['shipping_city']) ?>" maxlength="100" required autocomplete="address-level2"
                                       pattern="<?= e(PATTERN_CITY) ?>" title="<?= e(MSG_CITY) ?>">
                                <?= error_text('shipping_city', $errors) ?>
                            </div>
                        </div>

                        <div class="d-flex flex-column flex-sm-row justify-content-between gap-2 mt-4">
                            <a href="<?= BASE_URL ?>cart.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Back to cart</a>
                            <button type="submit" class="btn btn-success">Continue to summary <i class="bi bi-arrow-right"></i></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Right: short overview of the cart -->
        <div class="col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h5 mb-3">Your order</h2>
                    <ul class="list-unstyled mb-3">
                        <?php foreach ($cart['lines'] as $line): ?>
                            <li class="d-flex justify-content-between mb-1">
                                <span><?= e($line['name']) ?> × <?= (int) $line['quantity'] ?></span>
                                <span><?= format_price($line['line_total']) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <div class="d-flex justify-content-between text-muted small"><span>Shipping</span><span>free</span></div>
                    <hr>
                    <div class="d-flex justify-content-between fw-bold fs-5"><span>Total</span><span><?= format_price($cart['total']) ?></span></div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/components/footer.php'; ?>
