<?php
require_once __DIR__ . '/components/functions.php';
require_once __DIR__ . '/components/db-connect.php';
require_once __DIR__ . '/components/auth.php';
require_once __DIR__ . '/components/badges.php';
require_login();

$user_id = (int)$_SESSION['user_id'];

// Load the current user
// Check the column names against database/leaf_and_pot.sql
$stmt = mysqli_prepare($connect,
    "SELECT first_name, last_name, email, address, city, zip FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$user) {
    redirect('login.php');
}

$form = $user;                 // values shown in the profile form
$profile_errors  = [];
$password_errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ---------- Save profile ----------
    if ($action === 'profile') {
        $form = [
            'first_name' => clean($_POST['first_name'] ?? ''),
            'last_name'  => clean($_POST['last_name'] ?? ''),
            'email'      => clean($_POST['email'] ?? ''),
            'address'    => clean($_POST['address'] ?? ''),
            'city'       => clean($_POST['city'] ?? ''),
            'zip'        => clean($_POST['zip'] ?? ''),
        ];

        if ($form['first_name'] === '') $profile_errors[] = 'Please enter your first name.';
        if ($form['last_name'] === '')  $profile_errors[] = 'Please enter your last name.';
        if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
            $profile_errors[] = 'Please enter a valid email address.';
        } else {
            // Email must not belong to another user
            $stmt = mysqli_prepare($connect, "SELECT id FROM users WHERE email = ? AND id <> ?");
            mysqli_stmt_bind_param($stmt, "si", $form['email'], $user_id);
            mysqli_stmt_execute($stmt);
            if (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
                $profile_errors[] = 'This email address is already used.';
            }
        }

        if (!$profile_errors) {
            $stmt = mysqli_prepare($connect,
                "UPDATE users SET first_name = ?, last_name = ?, email = ?, address = ?, city = ?, zip = ?
                 WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "ssssssi",
                $form['first_name'], $form['last_name'], $form['email'],
                $form['address'], $form['city'], $form['zip'], $user_id);
            mysqli_stmt_execute($stmt);
            $_SESSION['first_name'] = $form['first_name'];   // navbar: "Hello, ..."
            set_flash('success', 'Your profile was saved.');
            redirect('profile.php');
        }
    }

    // ---------- Change password ----------
    if ($action === 'password') {
        $current = $_POST['current_password'] ?? '';   // passwords are NOT cleaned
        $new     = $_POST['new_password'] ?? '';
        $repeat  = $_POST['repeat_password'] ?? '';

        $stmt = mysqli_prepare($connect, "SELECT password FROM users WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if (!$row || !password_verify($current, $row['password'])) {
            $password_errors[] = 'Your current password is not correct.';
        }
        if (strlen($new) < 8) {
            $password_errors[] = 'The new password needs at least 8 characters.';
        }
        if ($new !== $repeat) {
            $password_errors[] = 'The new passwords do not match.';
        }

        if (!$password_errors) {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($connect, "UPDATE users SET password = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "si", $hash, $user_id);
            mysqli_stmt_execute($stmt);
            set_flash('success', 'Your password was changed.');
            redirect('profile.php');
        }
    }
}

$page_title = "My profile";
require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/components/navbar.php';
?>
<main class="container my-4">
  <h1 class="mb-4">My profile</h1>

  <div class="row g-4">

    <!-- Profile form -->
    <div class="col-lg-6">
      <div class="card">
        <div class="card-body">
          <h2 class="h5 mb-3">Your details</h2>

          <?php if ($profile_errors): ?>
            <div class="alert alert-danger" role="alert">
              <?php foreach ($profile_errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
            </div>
          <?php endif; ?>

          <form method="post" novalidate>
            <input type="hidden" name="action" value="profile">
            <div class="mb-3">
              <label class="form-label" for="first_name">First name</label>
              <input class="form-control" id="first_name" name="first_name" autocomplete="given-name"
                     value="<?= e($form['first_name']) ?>" required>
            </div>
            <div class="mb-3">
              <label class="form-label" for="last_name">Last name</label>
              <input class="form-control" id="last_name" name="last_name" autocomplete="family-name"
                     value="<?= e($form['last_name']) ?>" required>
            </div>
            <div class="mb-3">
              <label class="form-label" for="email">Email</label>
              <input class="form-control" type="email" id="email" name="email" autocomplete="email"
                     value="<?= e($form['email']) ?>" required>
            </div>
            <div class="mb-3">
              <label class="form-label" for="address">Address</label>
              <input class="form-control" id="address" name="address" autocomplete="street-address"
                     value="<?= e($form['address']) ?>">
            </div>
            <div class="row g-3 mb-3">
              <div class="col-8">
                <label class="form-label" for="city">City</label>
                <input class="form-control" id="city" name="city" autocomplete="address-level2"
                       value="<?= e($form['city']) ?>">
              </div>
              <div class="col-4">
                <label class="form-label" for="zip">ZIP</label>
                <input class="form-control" id="zip" name="zip" autocomplete="postal-code"
                       value="<?= e($form['zip']) ?>">
              </div>
            </div>
            <button class="btn btn-primary" type="submit">Save changes</button>
          </form>
        </div>
      </div>
    </div>

    <!-- Change password -->
    <div class="col-lg-6">
      <div class="card">
        <div class="card-body">
          <h2 class="h5 mb-3">Change password</h2>

          <?php if ($password_errors): ?>
            <div class="alert alert-danger" role="alert">
              <?php foreach ($password_errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
            </div>
          <?php endif; ?>

          <form method="post" novalidate>
            <input type="hidden" name="action" value="password">
            <div class="mb-3">
              <label class="form-label" for="current_password">Current password</label>
              <input class="form-control" type="password" id="current_password" name="current_password"
                     autocomplete="current-password" required>
            </div>
            <div class="mb-3">
              <label class="form-label" for="new_password">New password</label>
              <input class="form-control" type="password" id="new_password" name="new_password"
                     autocomplete="new-password" minlength="8" required>
              <div class="form-text">At least 8 characters.</div>
            </div>
            <div class="mb-3">
              <label class="form-label" for="repeat_password">Repeat new password</label>
              <input class="form-control" type="password" id="repeat_password" name="repeat_password"
                     autocomplete="new-password" required>
            </div>
            <button class="btn btn-primary" type="submit">Change password</button>
          </form>
        </div>
      </div>
    </div>

  </div>
</main>

<?php require_once __DIR__ . '/components/footer.php'; ?>