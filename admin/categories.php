<?php
// =========================================================
// Admin - Categories (US-A07: list + create + edit, US-A08: delete button)
// Shows all categories with their number of products.
// The form on top adds a new category.
// After clicking "Edit" (?edit=ID) the same form changes the name
// of this category ("Save" + "Cancel").
// "Delete" sends a small form to admin/category-delete.php.
// =========================================================

// 1. Only admins may see this page.
//    auth.php also loads functions.php and db-connect.php for us.
//    This must happen BEFORE any HTML and before we save anything.
require_once __DIR__ . '/../components/auth.php';
require_admin();

// $error holds the error message for the form ("" = no error).
// $name_value is the text we put into the input field.
// $edit_id is the id of the category we are editing (0 = we add a new one).
$error = '';
$name_value = '';
$edit_id = 0;


// ---------------------------------------------------------
// 2. Edit mode: the admin clicked "Edit" (the link adds ?edit=ID)
// ---------------------------------------------------------
if (isset($_GET['edit'])) {

    // (int) turns the text from the URL into a whole number.
    // Something wrong like ?edit=abc becomes 0.
    $edit_id = (int) $_GET['edit'];

    // Load this category, so we can put its name into the input
    $stmt = mysqli_prepare($connect, "SELECT id, name FROM categories WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $edit_id);
    mysqli_stmt_execute($stmt);
    $category_to_edit = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$category_to_edit) {
        // Wrong id in the URL (or the category was deleted):
        // show a message and go back to the normal page instead of an error.
        set_flash('warning', 'This category does not exist.');
        redirect('admin/categories.php');
    }

    $name_value = $category_to_edit['name'];
}


// ---------------------------------------------------------
// 3. The form was sent: check the name, then add or update
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // We take the category name from the form.
    // clean() removes spaces at the start and the end (so "   " counts as empty),
    // removes HTML tags and turns special characters like & into &amp;.
    // ?? '' means: if the field is missing, use an empty text.
    $name = clean($_POST['name'] ?? '');
    $name_value = $name;

    // The hidden field "id" tells us which category we edit.
    // It is 0 (or missing) when we add a new category.
    $edit_id = (int) ($_POST['id'] ?? 0);

    // When editing: check on the server that this category still exists.
    // (The id comes from the browser, so it could be changed.)
    if ($edit_id > 0) {
        $stmt = mysqli_prepare($connect, "SELECT id FROM categories WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $edit_id);
        mysqli_stmt_execute($stmt);

        if (!mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
            set_flash('warning', 'This category does not exist.');
            redirect('admin/categories.php');
        }
    }

    // Check 1: the name is required
    if ($name === '') {
        $error = 'Please enter a category name.';

    // Check 2: at most 100 characters (the column in the database is VARCHAR(100)).
    // mb_strlen() counts letters correctly, also special ones like ä.
    } elseif (mb_strlen($name) > 100) {
        $error = 'The category name can have at most 100 characters.';

    // Check 3: no OTHER category may have this name.
    // "id != ?" leaves out the category we are editing,
    // so the admin can click "Save" without changing the name.
    // For a new category $edit_id is 0, and no category has the id 0.
    // The database does not care about big and small letters here,
    // so "herbs" counts as the same name as "Herbs".
    } else {
        $stmt = mysqli_prepare($connect, "SELECT id FROM categories WHERE name = ? AND id != ?");
        mysqli_stmt_bind_param($stmt, "si", $name, $edit_id);
        mysqli_stmt_execute($stmt);
        $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if ($existing) {
            $error = 'A category with this name already exists.';
        }
    }

    // No error: save
    if ($error === '') {

        if ($edit_id > 0) {
            // Edit: change the name of this one category
            $stmt = mysqli_prepare($connect, "UPDATE categories SET name = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "si", $name, $edit_id);
            $success_message = 'The category was updated.';
        } else {
            // New: add a new row
            $stmt = mysqli_prepare($connect, "INSERT INTO categories (name) VALUES (?)");
            mysqli_stmt_bind_param($stmt, "s", $name);
            $success_message = 'The category was added.';
        }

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
            // when the admin presses F5. It also ends the edit mode.
            set_flash('success', $success_message);
            redirect('admin/categories.php');
        }
    }
}


// ---------------------------------------------------------
// 4. Load all categories with their number of products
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
// 5. HTML
// ---------------------------------------------------------
$page_title = "Categories";
require_once __DIR__ . '/components/admin-header.php';
?>

<div class="admin-layout">

    <?php require_once __DIR__ . '/components/sidebar.php'; ?>

    <main class="admin-content">
        <!-- Messages from set_flash() (success, "does not exist",
             or "This category still has products" from category-delete.php) -->
        <?php show_flash(); ?>

        <h1>Categories</h1>

        <!-- One form for both: add a new category OR edit one.
             The browser already checks "required" and "maxlength",
             the server checks it again above (browser checks can be skipped). -->
        <form method="post" action="<?= BASE_URL ?>admin/categories.php" class="row g-2 mb-4" style="max-width: 600px;">

            <!-- Hidden field: the id of the category we edit (0 = new category) -->
            <input type="hidden" name="id" value="<?= $edit_id ?>">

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
                <?php if ($edit_id > 0): ?>
                    <!-- Edit mode: "Save" and "Cancel" (Cancel just reloads the normal page) -->
                    <button type="submit" class="btn btn-admin">Save</button>
                    <a href="<?= BASE_URL ?>admin/categories.php" class="btn btn-secondary">Cancel</a>
                <?php else: ?>
                    <!-- Normal mode -->
                    <button type="submit" class="btn btn-admin">Add Category</button>
                <?php endif; ?>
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
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $category): ?>

                            <!-- The row we are editing gets the class "admin-row-editing" (bold, light green) -->
                            <tr class="<?= (int) $category['id'] === $edit_id ? 'admin-row-editing' : '' ?>">
                                <!-- e() shows the name safely, "&amp;" from the database
                                     appears as a normal "&" in the browser -->
                                <td><?= e($category['name']) ?></td>
                                <td><?= $category['product_count'] ?></td>
                                <td>
                                    <!-- "Edit" opens this page again with ?edit=ID -->
                                    <a href="<?= BASE_URL ?>admin/categories.php?edit=<?= $category['id'] ?>"
                                       class="btn btn-sm btn-admin">
                                        <i class="bi bi-pencil"></i> Edit
                                    </a>

                                    <!-- "Delete" is a small POST form, not a link.
                                         A link (GET) could be opened by accident, e.g. from the browser history.
                                         onsubmit: the browser asks first. "Cancel" = return false = nothing is sent.
                                         d-inline keeps the button next to "Edit". -->
                                    <form method="post" action="<?= BASE_URL ?>admin/category-delete.php"
                                          class="d-inline"
                                          onsubmit="return confirm('Delete this category?');">
                                        <input type="hidden" name="id" value="<?= $category['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-trash"></i> Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>

                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>

</div>

<?php require_once __DIR__ . '/../components/footer.php'; ?>
