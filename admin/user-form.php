<?php
// =========================================================
// Admin - Add user / Edit user (US-R09)
//   admin/user-form.php        → create a new user
//   admin/user-form.php?id=5   → edit user 5 (form is pre-filled)
// Fields: first name, last name, email, password, role.
// - Create: password required (at least 8 characters)
// - Edit:   password optional – empty = keep the old password
// - Email must be valid and not used by another user
// - Role only "user" or "admin" (a faked value like "superadmin" is rejected)
// - An admin can't take away their own admin role
// Block / unblock is done with the button in the user list (user-block.php).
// =========================================================
require_once __DIR__ . '/../components/auth.php';
require_once __DIR__ . '/../components/validation.php';
require_admin();

$my_id = (int) $_SESSION['user_id'];
$roles = ['user', 'admin'];   // the only allowed roles (same as the ENUM in the database)


// ---------------------------------------------------------
// 1. Create or edit?
// ---------------------------------------------------------
$edit_id = null;
$values  = ['first_name' => '', 'last_name' => '', 'email' => '', 'role' => 'user'];

if (isset($_GET['id'])) {
    $edit_id = filter_var($_GET['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    $user = null;
    if ($edit_id !== false) {
        $stmt = mysqli_prepare($connect, "SELECT id, first_name, last_name, email, role FROM users WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $edit_id);
        mysqli_stmt_execute($stmt);
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    }

    if (!$user) {
        set_flash('danger', 'User not found.');
        redirect('admin/users.php');
    }

    $values = [
        'first_name' => $user['first_name'],
        'last_name'  => $user['last_name'],
        'email'      => $user['email'],
        'role'       => $user['role'],
    ];
}

$is_edit = $edit_id !== null;
$is_me   = $is_edit && $edit_id === $my_id;
$errors  = [];


// ---------------------------------------------------------
// 2. Form sent → check everything on the server
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values = [
        'first_name' => clean($_POST['first_name'] ?? ''),
        'last_name'  => clean($_POST['last_name'] ?? ''),
        'email'      => strtolower(trim($_POST['email'] ?? '')),
        'role'       => $_POST['role'] ?? '',
    ];
    $password = $_POST['password'] ?? '';   // NOT cleaned: it is hashed, never shown

    // First + last name
    foreach (['first_name' => 'First name', 'last_name' => 'Last name'] as $field => $label) {
        if ($values[$field] === '') {
            $errors[$field] = $label . ' is required.';
        } elseif (mb_strlen($values[$field]) > 50) {
            $errors[$field] = $label . ' can have at most 50 characters.';
        } elseif (!valid_name($values[$field])) {
            $errors[$field] = MSG_NAME;
        }
    }

    // Email: valid + not used by ANOTHER user (when editing, the user's own email is fine)
    if ($values['email'] === '') {
        $errors['email'] = 'Email is required.';
    } elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 100) {
        $errors['email'] = 'Please enter a valid email address.';
    } else {
        $other_id = $is_edit ? $edit_id : 0;
        $stmt = mysqli_prepare($connect, "SELECT id FROM users WHERE email = ? AND id <> ?");
        mysqli_stmt_bind_param($stmt, "si", $values['email'], $other_id);
        mysqli_stmt_execute($stmt);
        if (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
            $errors['email'] = 'This email is already used by another user.';
        }
    }

    // Password: required when creating, optional when editing
    if (!$is_edit && $password === '') {
        $errors['password'] = 'Password is required.';
    } elseif ($password !== '' && strlen($password) < 8) {
        $errors['password'] = 'The password needs at least 8 characters.';
    }

    // Role: only the allowed values
    if (!in_array($values['role'], $roles, true)) {
        $errors['role'] = 'Please choose a valid role.';
    } elseif ($is_me && $values['role'] !== 'admin') {
        // Otherwise the last admin could lock everybody out of the admin area
        $errors['role'] = 'You can\'t remove your own admin role.';
    }


    // ---------------------------------------------------------
    // 3. Everything OK → save
    // ---------------------------------------------------------
    if (empty($errors)) {
        try {
            if (!$is_edit) {
                // New user – status "active" comes from the database default
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = mysqli_prepare($connect,
                    "INSERT INTO users (first_name, last_name, email, password, role) VALUES (?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "sssss",
                    $values['first_name'], $values['last_name'], $values['email'], $hash, $values['role']);
                mysqli_stmt_execute($stmt);

                set_flash('success', 'User ' . e($values['first_name'] . ' ' . $values['last_name']) . ' was created.');

            } elseif ($password !== '') {
                // Edit + new password
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = mysqli_prepare($connect,
                    "UPDATE users SET first_name = ?, last_name = ?, email = ?, role = ?, password = ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "sssssi",
                    $values['first_name'], $values['last_name'], $values['email'], $values['role'], $hash, $edit_id);
                mysqli_stmt_execute($stmt);

                set_flash('success', 'User saved. The new password works from now on.');

            } else {
                // Edit without a password → the old password stays
                $stmt = mysqli_prepare($connect,
                    "UPDATE users SET first_name = ?, last_name = ?, email = ?, role = ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "ssssi",
                    $values['first_name'], $values['last_name'], $values['email'], $values['role'], $edit_id);
                mysqli_stmt_execute($stmt);

                set_flash('success', 'User saved.');
            }

            // Edited my own name → the navbar shows the new name right away
            if ($is_me) {
                $_SESSION['first_name'] = $values['first_name'];
            }

            redirect('admin/users.php');

        } catch (mysqli_sql_exception $ex) {
            // 1062 = duplicate email (someone took it a second ago)
            if ($ex->getCode() === 1062) {
                $errors['email'] = 'This email is already used by another user.';
            } else {
                $errors['form'] = 'Something went wrong. Please try again.';
            }
        }
    }
}


// ---------------------------------------------------------
// 4. HTML
// ---------------------------------------------------------
$page_title = $is_edit ? "Edit user" : "Add user";
require_once __DIR__ . '/components/admin-header.php';
?>

<div class="admin-layout">

    <?php require_once __DIR__ . '/components/sidebar.php'; ?>

    <main class="admin-content">
        <?php show_flash(); ?>

        <h1 class="mb-3"><?= $is_edit ? 'Edit user' : 'Add user' ?></h1>

        <?php if (isset($errors['form'])): ?>
            <div class="alert alert-danger"><?= e($errors['form']) ?></div>
        <?php endif; ?>

        <form method="post" action="" class="bg-white p-4 border rounded" style="max-width: 640px;">
            <div class="row g-3">
                <div class="col-sm-6">
                    <label for="first_name" class="form-label">First name</label>
                    <input type="text" id="first_name" name="first_name" maxlength="50" required
                           pattern="<?= e(PATTERN_NAME) ?>" title="<?= e(MSG_NAME) ?>"
                           class="form-control <?= isset($errors['first_name']) ? 'is-invalid' : '' ?>"
                           value="<?= e($values['first_name']) ?>">
                    <?php if (isset($errors['first_name'])): ?>
                        <div class="invalid-feedback"><?= e($errors['first_name']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="col-sm-6">
                    <label for="last_name" class="form-label">Last name</label>
                    <input type="text" id="last_name" name="last_name" maxlength="50" required
                           pattern="<?= e(PATTERN_NAME) ?>" title="<?= e(MSG_NAME) ?>"
                           class="form-control <?= isset($errors['last_name']) ? 'is-invalid' : '' ?>"
                           value="<?= e($values['last_name']) ?>">
                    <?php if (isset($errors['last_name'])): ?>
                        <div class="invalid-feedback"><?= e($errors['last_name']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="col-12">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" id="email" name="email" maxlength="100" required
                           class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                           value="<?= e($values['email']) ?>">
                    <?php if (isset($errors['email'])): ?>
                        <div class="invalid-feedback"><?= e($errors['email']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="col-sm-6">
                    <label for="password" class="form-label">Password</label>
                    <!-- Create: required. Edit: optional (empty = keep the old one). -->
                    <input type="password" id="password" name="password" minlength="8" autocomplete="new-password"
                           <?= $is_edit ? '' : 'required' ?>
                           class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>">
                    <div class="form-text">
                        <?= $is_edit ? 'Leave empty to keep the old password.' : 'At least 8 characters.' ?>
                    </div>
                    <?php if (isset($errors['password'])): ?>
                        <div class="invalid-feedback d-block"><?= e($errors['password']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="col-sm-6">
                    <label for="role" class="form-label">Role</label>
                    <select id="role" name="role" required
                            class="form-select <?= isset($errors['role']) ? 'is-invalid' : '' ?>"
                            <?= $is_me ? 'disabled' : '' ?>>
                        <?php foreach ($roles as $role): ?>
                            <option value="<?= $role ?>" <?= $values['role'] === $role ? 'selected' : '' ?>>
                                <?= ucfirst($role) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($is_me): ?>
                        <!-- A disabled select is not sent, so we send the value in a hidden field.
                             The server checks it again anyway. -->
                        <input type="hidden" name="role" value="admin">
                        <div class="form-text">You can't change your own role.</div>
                    <?php endif; ?>
                    <?php if (isset($errors['role'])): ?>
                        <div class="invalid-feedback d-block"><?= e($errors['role']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-admin">Save</button>
                <a href="<?= BASE_URL ?>admin/users.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </main>

</div>

<?php require_once __DIR__ . '/../components/footer.php'; ?>
