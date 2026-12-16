<?php
// =========================================================
// Admin - Add a product (US-A02) with an image (US-A05)
//         and edit a product (US-A03)
// A form with name, description, price, stock, category,
// image and a "Featured product" checkbox.
//   product-form.php        → add a new product
//   product-form.php?id=5   → edit product 5 (the form is filled in)
// The server checks every field. If something is wrong,
// the errors are shown and nothing is saved.
// If everything is okay, the product is saved and we go
// to the product list (admin/products.php, comes with US-A06).
// The image is optional: a new product without an image gets default.jpg,
// an edited product without a new image keeps its old image.
// =========================================================

// 1. Only admins may see this page.
//    auth.php also loads functions.php and db-connect.php for us.
//    This must happen BEFORE any HTML and before we save anything.
require_once __DIR__ . '/../components/auth.php';
require_admin();

// Our upload function upload_image() (US-A05)
require_once __DIR__ . '/../components/upload.php';
require_once __DIR__ . '/../components/care-scale.php';

// $errors is a list of error messages, one for each field.
// Example: $errors['price'] = 'Price must be greater than 0.';
// An empty list means: no errors.
$errors = [];

// The values we put back into the form.
// At the start they are empty, after sending the form
// they hold what the admin typed (so nothing gets lost).
$name_value = '';
$description_value = '';
$price_value = '';
$stock_value = '';
// F1: the stock the form showed when it was opened (only when editing), see step 5
$stock_loaded = '';
$category_value = 0;
$featured_value = 0;
// Plant care 1–5 as text ('' = not a plant), keys = the columns in the products table
$care_values = ['care_level' => '', 'water_level' => '', 'sun_level' => ''];

// $product_id is the id of the product we edit (0 = we add a new one).
// $current_image is the image file the product has now (only when editing).
$product_id = 0;
$current_image = '';


// ---------------------------------------------------------
// 2. Load all categories for the dropdown
// ---------------------------------------------------------
// There is no user input in this query, so we don't need a prepared statement.
$result = mysqli_query($connect, "SELECT id, name FROM categories ORDER BY name");
$categories = mysqli_fetch_all($result, MYSQLI_ASSOC);


// ---------------------------------------------------------
// 3. Edit mode (US-A03): which product do we edit?
// ---------------------------------------------------------
// The id comes from the link (?id=5) when the page is opened,
// or from the hidden field "id" when the form is sent.
// (The hidden field is only in the form when we edit, see the HTML below.)
// (int) turns it into a whole number, something wrong like "abc" becomes 0,
// and no product has the id 0, so we show "Product not found".
if (isset($_GET['id']) || isset($_POST['id'])) {

    if (isset($_GET['id'])) {
        $product_id = (int) $_GET['id'];
    } else {
        $product_id = (int) $_POST['id'];
    }
    // Load the product. We also load hidden products (is_active = 0),
    // because the admin may edit them too.
    $stmt = mysqli_prepare($connect, "SELECT * FROM products WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $product_id);
    mysqli_stmt_execute($stmt);
    $product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$product) {
        // Wrong id: message + back to the product list (no error page)
        set_flash('warning', 'Product not found.');
        redirect('admin/products.php');
    }

    // Remember the old image, so we can keep it if no new one is chosen
    $current_image = $product['image'];

    // Fill the form with the saved data (only when the page is opened,
    // after sending the form it shows what the admin typed)
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $name_value = $product['name'];
        $description_value = $product['description'];
        $price_value = $product['price'];
        $stock_value = $product['stock'];
        $stock_loaded = $product['stock'];
        $category_value = (int) $product['category_id'];
        $featured_value = (int) $product['is_featured'];
        foreach ($care_values as $field => $value) {
            $care_values[$field] = $product[$field] === null ? '' : (string) $product[$field];
        }
    }
}


// ---------------------------------------------------------
// 4. The form was sent: check every field
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // --- Very big file ---
    // If the whole form is bigger than post_max_size (8 MB in php.ini),
    // PHP throws away ALL fields and $_POST is empty.
    // CONTENT_LENGTH is the size the browser sent. So: something was sent,
    // but nothing arrived → the file was much too big.
    if (empty($_POST) && ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $errors['general'] = 'The image is too big. The maximum is 2 MB. Please fill in the form again.';
    }

    // --- Name ---
    // clean() removes spaces at the start and the end, removes HTML tags
    // and turns special characters like & into &amp;.
    // ?? '' means: if the field is missing, use an empty text.
    $name_value = clean($_POST['name'] ?? '');

    if ($name_value === '') {
        $errors['name'] = 'Please enter a product name.';
    } elseif (mb_strlen($name_value) > 100) {
        // The column "name" in the database is VARCHAR(100).
        // mb_strlen() counts letters correctly, also special ones like ä.
        $errors['name'] = 'The name can have at most 100 characters.';
    }

    // --- Description ---
    $description_value = clean($_POST['description'] ?? '');

    if ($description_value === '') {
        $errors['description'] = 'Please enter a description.';
    }

    // --- Price ---
    // We don't use clean() here, because a price is only a number.
    // trim() removes spaces. str_replace() turns a comma into a dot,
    // so "29,90" works the same as "29.90".
    $price_value = str_replace(',', '.', trim($_POST['price'] ?? ''));

    if ($price_value === '') {
        $errors['price'] = 'Please enter a price.';
    } elseif (!is_numeric($price_value)) {
        // is_numeric() checks if the text is a number (e.g. "abc" is not)
        $errors['price'] = 'The price must be a number, e.g. 29.90.';
    } elseif ($price_value <= 0) {
        $errors['price'] = 'Price must be greater than 0.';
    } elseif ($price_value > 99999999.99) {
        // The column "price" is DECIMAL(10,2): at most 99999999.99
        $errors['price'] = 'The price is too high.';
    } elseif (round($price_value, 2) != $price_value) {
        // round(..., 2) keeps 2 numbers after the dot.
        // If the price changes by rounding, it had more than 2 (e.g. 1.999).
        $errors['price'] = 'The price can have at most 2 numbers after the dot.';
    }

    // --- Stock ---
    $stock_value = trim($_POST['stock'] ?? '');
    $stock_loaded = trim($_POST['stock_loaded'] ?? '');   // F1: hidden field, see the HTML

    if ($stock_value === '') {
        $errors['stock'] = 'Please enter the stock.';
    } elseif (!ctype_digit($stock_value)) {
        // ctype_digit() is only true if there are ONLY digits 0-9 in the text.
        // So "-3" (minus) and "1.5" (dot) are rejected, "0" and "12" are okay.
        $errors['stock'] = 'Stock must be a whole number (0 or more).';
    } elseif ((int) $stock_value > 2147483647) {
        // The column "stock" is INT, the biggest INT number is 2147483647
        $errors['stock'] = 'The stock number is too big.';
    }

    // --- Category ---
    // (int) turns the value into a whole number, something wrong becomes 0
    $category_value = (int) ($_POST['category_id'] ?? 0);

    // Check on the server that this category really exists.
    // (The dropdown could be changed in the browser.)
    $stmt = mysqli_prepare($connect, "SELECT id FROM categories WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $category_value);
    mysqli_stmt_execute($stmt);

    if (!mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        $errors['category_id'] = 'Please choose a category.';
    }

    // --- Featured ---
    // A checkbox is only sent when it is ticked.
    // isset() = ticked → 1, not ticked → 0
    $featured_value = isset($_POST['is_featured']) ? 1 : 0;

    // --- Plant care 1–5 (optional: pots and tools stay empty = "not a plant") ---
    // Only '', 1, 2, 3, 4 or 5 is accepted – a faked value like 9 is rejected.
    foreach ($care_values as $field => $value) {
        $care_values[$field] = trim($_POST[$field] ?? '');
        if ($care_values[$field] !== '' && !in_array($care_values[$field], ['1', '2', '3', '4', '5'], true)) {
            $errors[$field] = 'Please choose a value from 1 to 5.';
        }
    }

    // --- Image (US-A05) ---
    // Without a new image:
    //   - a new product gets the default picture
    //   - an edited product keeps its old picture (US-A03)
    if ($product_id > 0) {
        $image = $current_image;
    } else {
        $image = 'default.jpg';
    }

    // Was a file chosen? UPLOAD_ERR_NO_FILE means: the file field was empty.
    $image_chosen = isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE;

    if (count($errors) === 0) {
        // Only upload the image when all other fields are okay.
        // Otherwise we would save image files for products that are never saved.
        $upload = upload_image($_FILES['image'] ?? null);

        if ($upload['error'] !== '') {
            // Wrong type, too big, ... → show the message under the file field
            $errors['image'] = $upload['error'];
        } elseif ($upload['file'] !== '') {
            // The upload worked: use the new file name
            $image = $upload['file'];
        }
    } elseif ($image_chosen) {
        // There are other errors. A browser can't keep a chosen file
        // in the file field, so the admin has to choose it again.
        $errors['image'] = 'Please choose the image again.';
    }


    // ---------------------------------------------------------
    // 5. No errors: save the product
    // ---------------------------------------------------------
    if (count($errors) === 0) {

        // Turn the checked texts into numbers for the database
        $price = (float) $price_value;
        $stock = (int) $stock_value;

        // F1 (test report): customers may have bought something while this form was open.
        // Example: form opened with stock 15, a customer buys 5 (stock is now 10 in the database).
        // If we saved "15" again, the 5 sold plants would be back in stock.
        // So when editing we only save the CHANGE the admin typed (15 → 15 = +0, 15 → 20 = +5)
        // and add it to the stock that is in the database NOW.
        if ($product_id > 0) {
            $stock_in_db  = (int) $product['stock'];          // read at the top of this page
            $stock_change = ctype_digit($stock_loaded)
                ? $stock - (int) $stock_loaded                // what the admin changed in the form
                : $stock - $stock_in_db;                      // no hidden field → same as before
            $stock_after  = max(0, $stock_in_db + $stock_change);
        }
        // '' → NULL in the database (not a plant), otherwise the number 1–5
        $care  = $care_values['care_level']  === '' ? null : (int) $care_values['care_level'];
        $water = $care_values['water_level'] === '' ? null : (int) $care_values['water_level'];
        $sun   = $care_values['sun_level']   === '' ? null : (int) $care_values['sun_level'];

        if ($product_id > 0) {
            // Edit (US-A03): change this one product.
            // We only change the table "products". The table "order_items"
            // has its own unit_price for every old order, so old orders
            // keep the price they had when they were ordered.
            // "issdisiiiii" = 11 values: the 10 from below + the id at the end
            $stmt = mysqli_prepare($connect,
                "UPDATE products
                 SET category_id = ?, name = ?, description = ?, price = ?, stock = GREATEST(0, stock + ?), image = ?, is_featured = ?,
                     care_level = ?, water_level = ?, sun_level = ?
                 WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "issdisiiiii",
                $category_value, $name_value, $description_value, $price, $stock_change, $image, $featured_value,
                $care, $water, $sun, $product_id);
            $success_message = 'Product updated.';
            // Tell the admin if the stock changed while the form was open
            if ($product_id > 0 && ctype_digit($stock_loaded) && (int) $stock_loaded !== $stock_in_db) {
                $success_message .= ' Note: the stock changed while you were editing (orders or another admin)'
                                  . ' – it is now ' . $stock_after . '.';
            }
        } else {
            // New product (US-A02).
            // is_active is not in the list: the database sets it to 1 (visible in the shop).
            // "issdisiiii" = the types of the 10 values in the same order:
            // i = integer (whole number), s = string (text), d = double (number with a dot)
            // (a PHP null in $care / $water / $sun is saved as NULL)
            $stmt = mysqli_prepare($connect,
                "INSERT INTO products (category_id, name, description, price, stock, image, is_featured,
                                       care_level, water_level, sun_level)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "issdisiiii",
                $category_value, $name_value, $description_value, $price, $stock, $image, $featured_value,
                $care, $water, $sun);
            $success_message = 'Product created.';
        }

        try {
            mysqli_stmt_execute($stmt);

            // Success: show a message on the next page and go to the product list.
            // The redirect also stops the browser from sending the form again (F5).
            set_flash('success', $success_message);
            redirect('admin/products.php');

        } catch (mysqli_sql_exception $ex) {
            // Should not happen, because we checked everything above
            $errors['general'] = 'Something went wrong. Please try again.';
        }
    }
}


// ---------------------------------------------------------
// 6. HTML
// ---------------------------------------------------------
// The same page has two titles: "Edit Product" or "Add Product"
if ($product_id > 0) {
    $page_title = "Edit Product";
} else {
    $page_title = "Add Product";
}
require_once __DIR__ . '/components/admin-header.php';
?>

<div class="admin-layout">

    <?php require_once __DIR__ . '/components/sidebar.php'; ?>

    <main class="admin-content">
        <!-- Messages from set_flash() -->
        <?php show_flash(); ?>

        <h1><?= $page_title ?></h1>

        <?php if (isset($errors['general'])): ?>
            <!-- Error that does not belong to one field -->
            <div class="alert alert-danger"><?= e($errors['general']) ?></div>
        <?php endif; ?>

        <!-- The browser checks "required", "maxlength", "min" and "step" first.
             The server checks everything again above (browser checks can be skipped).
             Every field gets the class "is-invalid" (red border) if it has an error,
             and the error text is shown under it in "invalid-feedback". -->
        <!-- enctype="multipart/form-data" is needed, otherwise the browser
             does not send the image file (only its name). -->
        <form method="post" action="<?= BASE_URL ?>admin/product-form.php"
              enctype="multipart/form-data" style="max-width: 600px;">

            <?php if ($product_id > 0): ?>
                <!-- Only when editing: the id of the product, sent with the form -->
                <input type="hidden" name="id" value="<?= $product_id ?>">
                <!-- F1: the stock when the form was opened, so saving never undoes sales made meanwhile -->
                <input type="hidden" name="stock_loaded" value="<?= e($stock_loaded) ?>">
            <?php endif; ?>

            <!-- Name -->
            <div class="mb-3">
                <label for="name" class="form-label">Name</label>
                <input type="text" id="name" name="name"
                       class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                       placeholder="Monstera"
                       value="<?= e($name_value) ?>"
                       maxlength="100" required>
                <?php if (isset($errors['name'])): ?>
                    <div class="invalid-feedback"><?= e($errors['name']) ?></div>
                <?php endif; ?>
            </div>

            <!-- Description -->
            <div class="mb-3">
                <label for="description" class="form-label">Description (light and water needs)</label>
                <textarea id="description" name="description" rows="4"
                          class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"
                          placeholder="Bright indirect light. Water once a week."
                          required><?= e($description_value) ?></textarea>
                <?php if (isset($errors['description'])): ?>
                    <div class="invalid-feedback"><?= e($errors['description']) ?></div>
                <?php endif; ?>
            </div>

            <!-- Price: min="0.01" = greater than 0, step="0.01" = 2 numbers after the dot -->
            <div class="mb-3">
                <label for="price" class="form-label">Price (€)</label>
                <input type="number" id="price" name="price"
                       class="form-control <?= isset($errors['price']) ? 'is-invalid' : '' ?>"
                       placeholder="29.90"
                       value="<?= e($price_value) ?>"
                       min="0.01" step="0.01" required>
                <?php if (isset($errors['price'])): ?>
                    <div class="invalid-feedback"><?= e($errors['price']) ?></div>
                <?php endif; ?>
            </div>

            <!-- Stock: min="0" and step="1" = whole number, 0 or more -->
            <div class="mb-3">
                <label for="stock" class="form-label">Stock</label>
                <input type="number" id="stock" name="stock"
                       class="form-control <?= isset($errors['stock']) ? 'is-invalid' : '' ?>"
                       placeholder="10"
                       value="<?= e($stock_value) ?>"
                       min="0" step="1" required>
                <?php if (isset($errors['stock'])): ?>
                    <div class="invalid-feedback"><?= e($errors['stock']) ?></div>
                <?php endif; ?>
            </div>

            <!-- Category: the options come from the database.
                 The first option has an empty value, so "required" works. -->
            <div class="mb-3">
                <label for="category_id" class="form-label">Category</label>
                <select id="category_id" name="category_id"
                        class="form-select <?= isset($errors['category_id']) ? 'is-invalid' : '' ?>"
                        required>
                    <option value="">Please choose a category</option>
                    <!-- "selected" keeps the chosen category after an error -->
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= $category['id'] ?>"
                            <?= (int) $category['id'] === $category_value ? 'selected' : '' ?>>
                            <?= e($category['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['category_id'])): ?>
                    <div class="invalid-feedback"><?= e($errors['category_id']) ?></div>
                <?php endif; ?>
            </div>

            <!-- Plant care 1–5: shown on the product page. Pots and tools: leave "not a plant". -->
            <fieldset class="mb-3">
                <legend class="form-label fs-6 mb-1">Plant care <span class="text-muted small">(only for plants)</span></legend>
                <div class="row g-2">
                    <?php foreach (CARE_SCALES as $field => $scale): ?>
                        <div class="col-sm-4">
                            <label for="<?= $field ?>" class="form-label small mb-1"><?= e($scale['label']) ?></label>
                            <select id="<?= $field ?>" name="<?= $field ?>"
                                    class="form-select <?= isset($errors[$field]) ? 'is-invalid' : '' ?>">
                                <option value="">– not a plant –</option>
                                <?php foreach ($scale['words'] as $level => $word): ?>
                                    <option value="<?= $level ?>" <?= $care_values[$field] === (string) $level ? 'selected' : '' ?>>
                                        <?= $level ?> · <?= e($word) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors[$field])): ?>
                                <div class="invalid-feedback"><?= e($errors[$field]) ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <!-- Image (US-A05): optional, so no "required".
                 accept=... only shows these files in the file window,
                 the real check happens on the server in upload_image(). -->
            <div class="mb-3">
                <label for="image" class="form-label">Image</label>

                <?php if ($product_id > 0): ?>
                    <!-- Only when editing: show the image the product has now -->
                    <div class="mb-2">
                        <img src="<?= BASE_URL ?>images/products/<?= e($current_image) ?>"
                             alt="Current image" class="img-thumbnail" style="max-width: 150px;">
                        <div class="form-text">Current image. Choose a new file only if you want to change it.</div>
                    </div>
                <?php endif; ?>

                <input type="file" id="image" name="image"
                       class="form-control <?= isset($errors['image']) ? 'is-invalid' : '' ?>"
                       accept=".jpg,.jpeg,.png,.webp">
                <?php if (isset($errors['image'])): ?>
                    <div class="invalid-feedback"><?= e($errors['image']) ?></div>
                <?php endif; ?>
                <?php if ($product_id > 0): ?>
                    <div class="form-text">JPG, PNG or WEBP, max. 2 MB · no new image → the old image stays</div>
                <?php else: ?>
                    <div class="form-text">JPG, PNG or WEBP, max. 2 MB · no image → default image</div>
                <?php endif; ?>
            </div>

            <!-- Featured: "checked" keeps the tick after an error -->
            <div class="mb-3 form-check">
                <input type="checkbox" id="is_featured" name="is_featured" value="1"
                       class="form-check-input"
                       <?= $featured_value === 1 ? 'checked' : '' ?>>
                <label for="is_featured" class="form-check-label">Featured product (shown on the home page)</label>
            </div>

            <!-- Buttons: "Cancel" goes back to the product list without saving -->
            <button type="submit" class="btn btn-admin">Save</button>
            <a href="<?= BASE_URL ?>admin/products.php" class="btn btn-secondary">Cancel</a>
        </form>
    </main>

</div>

<?php require_once __DIR__ . '/../components/footer.php'; ?>
