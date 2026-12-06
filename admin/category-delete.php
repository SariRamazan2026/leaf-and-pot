<?php
// =========================================================
// Admin - Delete a category (US-A08)
// This file has no HTML. It gets the id from the "Delete" form
// on admin/categories.php, deletes the category if it is empty,
// and always goes back to the category list with a message.
// =========================================================

// 1. Only admins may delete.
//    auth.php also loads functions.php and db-connect.php for us.
require_once __DIR__ . '/../components/auth.php';
require_admin();

// 2. Only accept the form (POST).
//    If someone opens this file directly in the browser (GET),
//    nothing is deleted, we just go back to the list.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/categories.php');
}

// 3. The id of the category from the hidden form field.
//    (int) turns it into a whole number, something wrong becomes 0.
$id = (int) ($_POST['id'] ?? 0);

// 4. Does this category exist?
//    (Maybe it was already deleted in another browser tab.)
$stmt = mysqli_prepare($connect, "SELECT id FROM categories WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$category = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$category) {
    set_flash('warning', 'This category does not exist.');
    redirect('admin/categories.php');
}

// 5. Count the products in this category.
//    We count ALL products, also hidden ones (is_active = 0),
//    because they still belong to the category.
$stmt = mysqli_prepare($connect, "SELECT COUNT(*) AS total FROM products WHERE category_id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if ($row['total'] > 0) {
    // Not empty: show the error and delete nothing
    set_flash('danger', 'This category still has products.');
    redirect('admin/categories.php');
}

// 6. The category is empty: delete it
$stmt = mysqli_prepare($connect, "DELETE FROM categories WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);

try {
    mysqli_stmt_execute($stmt);
    set_flash('success', 'The category was deleted.');
} catch (mysqli_sql_exception $ex) {
    // 1451 = the database blocks the delete because a product still uses
    // this category (ON DELETE RESTRICT). This only happens if someone
    // added a product a second ago. Our check above normally catches it.
    if ($ex->getCode() === 1451) {
        set_flash('danger', 'This category still has products.');
    } else {
        set_flash('danger', 'Something went wrong. Please try again.');
    }
}

// 7. Back to the category list (the message is shown there)
redirect('admin/categories.php');
