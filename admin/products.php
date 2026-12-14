<?php
// =========================================================
// Admin - Product list with stock (US-A06) + delete / restore (US-A04)
// Shows ALL products (visible and hidden) in a table:
// image, name, category, price, stock, status and the buttons
// Edit, Delete (hide) and Restore (show again).
// Stock 0 is marked red "Out of stock", stock 5 or less is marked "Low".
// The stock itself is changed in the product form (product-form.php?id=...).
// Hidden products (is_active = 0) are shown greyed out.
// =========================================================

// 1. Only admins may see this page.
//    auth.php also loads functions.php and db-connect.php for us.
require_once __DIR__ . '/../components/auth.php';
require_admin();


// ---------------------------------------------------------
// 2. Load all products with the name of their category
// ---------------------------------------------------------
// JOIN: every product has a category (category_id can't be empty),
// so we get the category name from the table "categories".
// "categories.name AS category_name": the products table also has a column "name",
// so we give the category name its own name.
// We load ALL products, also hidden ones (is_active = 0).
// There is no user input in this query, so we don't need a prepared statement.
$sql = "SELECT products.id, products.name, products.price, products.stock,
               products.image, products.is_active,
               categories.name AS category_name
        FROM products
        JOIN categories ON categories.id = products.category_id
        ORDER BY products.name";
$result = mysqli_query($connect, $sql);

// All rows in one list (array), so we can loop over it in the HTML
$products = mysqli_fetch_all($result, MYSQLI_ASSOC);


// ---------------------------------------------------------
// 3. HTML
// ---------------------------------------------------------
$page_title = "Products";
require_once __DIR__ . '/components/admin-header.php';
?>

<div class="admin-layout">

    <?php require_once __DIR__ . '/components/sidebar.php'; ?>

    <main class="admin-content">
        <!-- Messages from set_flash() (e.g. "Product created." from product-form.php) -->
        <?php show_flash(); ?>

        <!-- Title on the left, "+ Add Product" button on the right -->
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h1 class="mb-0">Products</h1>
            <a href="<?= BASE_URL ?>admin/product-form.php" class="btn btn-admin">
                <i class="bi bi-plus-circle"></i> Add Product
            </a>
        </div>

        <?php if (count($products) === 0): ?>
            <p>There are no products yet.</p>
        <?php else: ?>
            <!-- table-responsive: on small screens the table can scroll sideways -->
            <div class="table-responsive">
                <table class="table table-bordered bg-white admin-table align-middle">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                            <?php
                            // The image column can be empty (NULL) in the database.
                            // Then we show the default picture.
                            $image = $product['image'];
                            if ($image === null || $image === '') {
                                $image = 'default.jpg';
                            }
                            ?>
                            <!-- Hidden products (US-A04) are greyed out:
                                 table-secondary = gray background, text-muted = gray text -->
                            <tr class="<?= $product['is_active'] == 0 ? 'table-secondary text-muted' : '' ?>">
                                <!-- Small picture (thumbnail), 50px wide -->
                                <td>
                                    <img src="<?= BASE_URL ?>images/products/<?= e($image) ?>"
                                         alt="<?= e($product['name']) ?>"
                                         class="img-thumbnail" style="width: 50px;">
                                </td>

                                <td><?= e($product['name']) ?></td>
                                <td><?= e($product['category_name']) ?></td>

                                <!-- format_price() comes from functions.php: 29.9 → "29.90 €" -->
                                <td><?= format_price($product['price']) ?></td>

                                <!-- Stock: the number, and a warning if it is 0 or low -->
                                <td>
                                    <?= $product['stock'] ?>
                                    <?php if ($product['stock'] == 0): ?>
                                        <span class="text-danger fw-bold">Out of stock</span>
                                    <?php elseif ($product['stock'] <= 5): ?>
                                        <span class="badge text-bg-warning">Low</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Status: is_active 1 = visible in the shop, 0 = hidden -->
                                <td>
                                    <?php if ($product['is_active'] == 1): ?>
                                        <span class="badge text-bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge text-bg-secondary">Hidden</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <!-- "Edit" opens the product form with the id of this product (US-A03) -->
                                    <a href="<?= BASE_URL ?>admin/product-form.php?id=<?= $product['id'] ?>"
                                       class="btn btn-sm btn-admin">
                                        <i class="bi bi-pencil"></i> Edit
                                    </a>

                                    <?php if ($product['is_active'] == 1): ?>
                                        <!-- "Delete" (US-A04) is a small POST form, not a link.
                                             It does not really delete, it only hides the product
                                             (product-delete.php sets is_active = 0).
                                             onsubmit: the browser asks first, "Cancel" = nothing is sent.
                                             d-inline keeps the button next to "Edit". -->
                                        <form method="post" action="<?= BASE_URL ?>admin/product-delete.php"
                                              class="d-inline"
                                              onsubmit="return confirm('Remove this product from the shop?');">
                                            <input type="hidden" name="id" value="<?= $product['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-trash"></i> Delete
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <!-- "Restore" makes a hidden product visible again
                                             (product-restore.php sets is_active = 1) -->
                                        <form method="post" action="<?= BASE_URL ?>admin/product-restore.php"
                                              class="d-inline">
                                            <input type="hidden" name="id" value="<?= $product['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-success">
                                                <i class="bi bi-arrow-counterclockwise"></i> Restore
                                            </button>
                                        </form>
                                    <?php endif; ?>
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
