<?php
// =========================================================
// Admin - Categories (US-A07: list + create)
// Shows all categories with their number of products
// and a form on top to add a new category.
// =========================================================

// 1. Only admins may see this page.
//    auth.php also loads functions.php and db-connect.php for us.
//    This must happen BEFORE any HTML and before we save anything.
require_once __DIR__ . '/../components/auth.php';
require_admin();

// $error holds the error message for the form ("" = no error).
// $name_value is the text we put back into the input field,
// so the admin does not have to type it again after an error.
$error = '';
$name_value = '';


// ---------------------------------------------------------
// 2. The form was sent: check the name and save the new category
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // We take the category name from the form.
    // clean() removes spaces at the start and the end (so "   " counts as empty),
    // removes HTML tags and turns special characters like & into &amp;.
    // ?? '' means: if the field is missing, use an empty text.
    $name = clean($_POST['name'] ?? '');
    $name_value = $name;

    // Check 1: the name is required
    if ($name === '') {
        $error = 'Please enter a category name.';

    // Check 2: at most 100 characters (the column in the database is VARCHAR(100)).
    // mb_strlen() counts letters correctly, also special ones like ä.
    } elseif (mb_strlen($name) > 100) {
        $error = 'The category name can have at most 100 characters.';

    // Check 3: the name must not exist yet.
    // We ask the database with a prepared statement (the ? is filled in safely).
    // The database does not care about big and small letters here,
    // so "herbs" counts as the same name as "Herbs".
    } else {
        $stmt = mysqli_prepare($connect, "SELECT id FROM categories WHERE name = ?");
        mysqli_stmt_bind_param($stmt, "s", $name);
        mysqli_stmt_execute($stmt);
        $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if ($existing) {
            $error = 'A category with this name already exists.';
        }
    }

    // No error: save the new category
    if ($error === '') {
        $stmt = mysqli_prepare($connect, "INSERT INTO categories (name) VALUES (?)");
        mysqli_stmt_bind_param($stmt, "s", $name);

        try {
            mysqli_stmt_execute($stmt);
        } catch (mysqli_sql_exception $ex) {
            // 1062 = the name is already in the table.
            // This only happens if someone else saved the same name a second ago.
            if ($ex->getCode() === 1062) {
                $error = 'A category with this name already exists.';
            } else {
                $error = 'Something went wrong. Please try again.';
            }
        }

        if ($error === '') {
            // Success: show a message on the next page and reload this page.
            // The redirect stops the browser from sending the form again
            // when the admin presses F5.
            set_flash('success', 'The category was added.');
            redirect('admin/categories.php');
        }
    }
}


// ---------------------------------------------------------
// 3. Load all categories with their number of products
// ---------------------------------------------------------
// LEFT JOIN: we also get categories that have no products yet.
// COUNT(products.id) counts only real products, so an empty category shows 0.
// Hidden products (is_active = 0) are counted too, because they still
// belong to the category.
// There is no user input in this query, so we don't need a prepared statement.
$sql = "SELECT categories.id, categories.name, COUNT(products.id) AS product_count
        FROM categories
        LEFT JOIN products ON products.category_id = categories.id
        GROUP BY categories.id, categories.name
        ORDER BY categories.name";
$result = mysqli_query($connect, $sql);

// We put all rows into one list (array), so we can loop over it in the HTML.
$categories = mysqli_fetch_all($result, MYSQLI_ASSOC);


// ---------------------------------------------------------
// 4. HTML
// ---------------------------------------------------------
$page_title = "Categories";
require_once __DIR__ . '/components/admin-header.php';
?>

<div class="admin-layout">

    <?php require_once __DIR__ . '/components/sidebar.php'; ?>

    <main class="admin-content">
        <!-- Success message after saving (comes from set_flash()) -->
        <?php show_flash(); ?>

        <h1>Categories</h1>

        <!-- Form to add a new category.
             The browser already checks "required" and "maxlength",
             the server checks it again above (browser checks can be skipped). -->
        <form method="post" action="<?= BASE_URL ?>admin/categories.php" class="row g-2 mb-4" style="max-width: 600px;">
            <div class="col-sm">
                <label for="name" class="visually-hidden">Category name</label>
                <input type="text" id="name" name="name"
                       class="form-control <?= $error !== '' ? 'is-invalid' : '' ?>"
                       placeholder="New category name"
                       value="<?= e($name_value) ?>"
                       maxlength="100" required>

                <?php if ($error !== ''): ?>
                    <!-- Error message under the input (red, from Bootstrap) -->
                    <div class="invalid-feedback"><?= e($error) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-sm-auto">
                <button type="submit" class="btn btn-admin">Add Category</button>
            </div>
        </form>

        <!-- List of all categories -->
        <?php if (count($categories) === 0): ?>
            <p>There are no categories yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered bg-white admin-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Products</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $category): ?>
                            <tr>
                                <!-- e() shows the name safely, "&amp;" from the database
                                     appears as a normal "&" in the browser -->
                                <td><?= e($category['name']) ?></td>
                                <td><?= $category['product_count'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>

</div>

<?php require_once __DIR__ . '/../components/footer.php'; ?>
