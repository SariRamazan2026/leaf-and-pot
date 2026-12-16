<?php
// =========================================================
// My profile – edit profile (US-S09) + change password (US-S10)
// Two separate forms on one page. A hidden field "form" tells the server
// which one was sent, so a mistake in one form never changes the other.
// Only the logged-in user's OWN data can be changed (WHERE id = session user id).
// =========================================================
require_once __DIR__ . '/components/functions.php';
require_once __DIR__ . '/components/db-connect.php';
require_once __DIR__ . '/components/auth.php';
require_once __DIR__ . '/components/validation.php';
require_login();

$user_id = (int) $_SESSION['user_id'];

// ---------------------------------------------------------
// 1. Load my current data
// ---------------------------------------------------------
function load_user($connect, $user_id)
{
    $stmt = mysqli_prepare($connect,
        "SELECT first_name, last_name, email, address, city, zip, password FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

$user = load_user($connect, $user_id);

// Values for the profile form (never the password)
$values = [
    'first_name' => $user['first_name'],
    'last_name'  => $user['last_name'],
    'email'      => $user['email'],
    'address'    => $user['address'] ?? '',
    'city'       => $user['city'] ?? '',
    'zip'        => $user['zip'] ?? '',
];

$profile_errors  = [];   // errors of the profile form
$password_errors = [];   // errors of the password form


// ---------------------------------------------------------
// 2a. Profile form sent (US-S09)
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'profile') {

    $values = [
        'first_name' => clean($_POST['first_name'] ?? ''),
        'last_name'  => clean($_POST['last_name'] ?? ''),
        'email'      => strtolower(trim($_POST['email'] ?? '')),
        'address'    => clean($_POST['address'] ?? ''),
        'city'       => clean($_POST['city'] ?? ''),
        'zip'        => clean($_POST['zip'] ?? ''),
    ];

    // Required: first name, last name, email (max lengths = column sizes)
    foreach (['first_name' => 'First name', 'last_name' => 'Last name'] as $field => $label) {
        if ($values[$field] === '') {
            $profile_errors[$field] = $label . ' is required.';
        } elseif (mb_strlen($values[$field]) > 50) {
            $profile_errors[$field] = $label . ' can have at most 50 characters.';
        } elseif (!valid_name($values[$field])) {
            $profile_errors[$field] = MSG_NAME;
        }
    }

    if ($values['email'] === '') {
        $profile_errors['email'] = 'Email is required.';
    } elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 100) {
        $profile_errors['email'] = 'Please enter a valid email address.';
    } else {
        // Not used by ANOTHER user (my own email is fine)
        $stmt = mysqli_prepare($connect, "SELECT id FROM users WHERE email = ? AND id <> ?");
        mysqli_stmt_bind_param($stmt, "si", $values['email'], $user_id);
        mysqli_stmt_execute($stmt);
        if (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
            $profile_errors['email'] = 'This email is already used by another account.';
        }
    }

    // Address fields are optional (they are filled in at checkout), but not too long
    // … and if they are filled in, letters and numbers must be in the right fields
    if (mb_strlen($values['address']) > 255) {
        $profile_errors['address'] = 'The address can have at most 255 characters.';
    } elseif ($values['address'] !== '' && !valid_street($values['address'])) {
        $profile_errors['address'] = MSG_STREET;
    }
    if (mb_strlen($values['city']) > 100) {
        $profile_errors['city'] = 'The city can have at most 100 characters.';
    } elseif ($values['city'] !== '' && !valid_city($values['city'])) {
        $profile_errors['city'] = MSG_CITY;
    }
    if ($values['zip'] !== '' && !valid_zip($values['zip'])) {
        $profile_errors['zip'] = MSG_ZIP;
    }

    if (empty($profile_errors)) {
        // Empty optional fields are saved as NULL (like a new account)
        $address = $values['address'] !== '' ? $values['address'] : null;
        $city    = $values['city'] !== '' ? $values['city'] : null;
        $zip     = $values['zip'] !== '' ? $values['zip'] : null;

        try {
            $stmt = mysqli_prepare($connect,
                "UPDATE users SET first_name = ?, last_name = ?, email = ?, address = ?, city = ?, zip = ?
                 WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "ssssssi",
                $values['first_name'], $values['last_name'], $values['email'], $address, $city, $zip, $user_id);
            mysqli_stmt_execute($stmt);

            // The navbar shows the new name right away
            $_SESSION['first_name'] = $values['first_name'];
            // Checkout should use the new address next time
            unset($_SESSION['checkout']);

            set_flash('success', 'Your profile was saved.');
            redirect('profile.php');

        } catch (mysqli_sql_exception $ex) {
            // 1062 = duplicate email (someone took it a second ago)
            $profile_errors['email'] = $ex->getCode() === 1062
                ? 'This email is already used by another account.'
                : 'Something went wrong. Please try again.';
        }
    }
}


// ---------------------------------------------------------
// 2b. Password form sent (US-S10)
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'password') {

    // Passwords are NOT cleaned: they are only compared and hashed, never shown
    $current  = $_POST['current_password'] ?? '';
    $new      = $_POST['new_password'] ?? '';
    $repeated = $_POST['new_password_confirm'] ?? '';

    if ($current === '') {
        $password_errors['current_password'] = 'Please enter your current password.';
    } elseif (!password_verify($current, $user['password'])) {
        $password_errors['current_password'] = 'Your current password is not correct.';
    }

    if (strlen($new) < 8) {
        $password_errors['new_password'] = 'The new password needs at least 8 characters.';
    } elseif ($new === $current) {
        $password_errors['new_password'] = 'The new password must be different from the current one.';
    }

    if ($repeated !== $new) {
        $password_errors['new_password_confirm'] = 'The two new passwords do not match.';
    }

    if (empty($password_errors)) {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($connect, "UPDATE users SET password = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $hash, $user_id);
        mysqli_stmt_execute($stmt);

        session_regenerate_id(true);   // new session id after a password change (security)

        set_flash('success', 'Your password was changed. Please use the new one next time you log in.');
        redirect('profile.php');
    }
}


// ---------------------------------------------------------
// Small helpers for the form: red border + message under the field
// ---------------------------------------------------------
function invalid_class($field, $errors)
{
    return isset($errors[$field]) ? 'is-invalid' : '';
}

function error_text($field, $errors)
{
    return isset($errors[$field]) ? '<div class="invalid-feedback">' . e($errors[$field]) . '</div>' : '';
}


// ---------------------------------------------------------
// 3. HTML
// ---------------------------------------------------------
$page_title = "My profile";
require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/components/navbar.php';
?>

<main class="container my-4">
    <h1 class="mb-4">My profile</h1>

    <div class="row g-4">

        <!-- ========== Profile (US-S09) ========== -->
        <div class="col-lg-7">
            <div class="card shadow-sm h-100">
                <div class="card-body p-4">
                    <h2 class="h5 mb-3">Personal details</h2>

                    <form method="post" action="">
                        <input type="hidden" name="form" value="profile">

                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label for="first_name" class="form-label">First name</label>
                                <input type="text" id="first_name" name="first_name" maxlength="50" required
                                       pattern="<?= e(PATTERN_NAME) ?>" title="<?= e(MSG_NAME) ?>"
                                       class="form-control <?= invalid_class('first_name', $profile_errors) ?>"
                                       value="<?= e($values['first_name']) ?>" autocomplete="given-name">
                                <?= error_text('first_name', $profile_errors) ?>
                            </div>

                            <div class="col-sm-6">
                                <label for="last_name" class="form-label">Last name</label>
                                <input type="text" id="last_name" name="last_name" maxlength="50" required
                                       pattern="<?= e(PATTERN_NAME) ?>" title="<?= e(MSG_NAME) ?>"
                                       class="form-control <?= invalid_class('last_name', $profile_errors) ?>"
                                       value="<?= e($values['last_name']) ?>" autocomplete="family-name">
                                <?= error_text('last_name', $profile_errors) ?>
                            </div>

                            <div class="col-12">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" id="email" name="email" maxlength="100" required
                                       class="form-control <?= invalid_class('email', $profile_errors) ?>"
                                       value="<?= e($values['email']) ?>" autocomplete="email">
                                <?= error_text('email', $profile_errors) ?>
                            </div>

                            <div class="col-12">
                                <label for="address" class="form-label">Street and house number <span class="text-muted small">(optional)</span></label>
                                <input type="text" id="address" name="address" maxlength="255"
                                       pattern="<?= e(PATTERN_STREET) ?>" title="<?= e(MSG_STREET) ?>"
                                       class="form-control <?= invalid_class('address', $profile_errors) ?>"
                                       value="<?= e($values['address']) ?>" autocomplete="street-address">
                                <?= error_text('address', $profile_errors) ?>
                            </div>

                            <div class="col-sm-4">
                                <label for="zip" class="form-label">ZIP code</label>
                                <input type="text" id="zip" name="zip" maxlength="5" inputmode="numeric"
                                       pattern="<?= e(PATTERN_ZIP) ?>" title="<?= e(MSG_ZIP) ?>"
                                       class="form-control <?= invalid_class('zip', $profile_errors) ?>"
                                       value="<?= e($values['zip']) ?>" autocomplete="postal-code">
                                <?= error_text('zip', $profile_errors) ?>
                            </div>

                            <div class="col-sm-8">
                                <label for="city" class="form-label">City</label>
                                <input type="text" id="city" name="city" maxlength="100"
                                       pattern="<?= e(PATTERN_CITY) ?>" title="<?= e(MSG_CITY) ?>"
                                       class="form-control <?= invalid_class('city', $profile_errors) ?>"
                                       value="<?= e($values['city']) ?>" autocomplete="address-level2">
                                <?= error_text('city', $profile_errors) ?>
                            </div>
                        </div>

                        <p class="form-text mt-2 mb-0">Your address is filled in automatically at checkout.</p>

                        <button type="submit" class="btn btn-success mt-3">Save changes</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- ========== Change password (US-S10) ========== -->
        <div class="col-lg-5">
            <div class="card shadow-sm h-100">
                <div class="card-body p-4">
                    <h2 class="h5 mb-3">Change password</h2>

                    <form method="post" action="" id="passwordForm">
                        <input type="hidden" name="form" value="password">

                        <div class="mb-3">
                            <label for="current_password" class="form-label">Current password</label>
                            <input type="password" id="current_password" name="current_password" required
                                   class="form-control <?= invalid_class('current_password', $password_errors) ?>"
                                   autocomplete="current-password">
                            <?= error_text('current_password', $password_errors) ?>
                        </div>

                        <div class="mb-3">
                            <label for="new_password" class="form-label">New password</label>
                            <input type="password" id="new_password" name="new_password" minlength="8" required
                                   class="form-control <?= invalid_class('new_password', $password_errors) ?>"
                                   autocomplete="new-password">
                            <div class="form-text">At least 8 characters.</div>
                            <?= error_text('new_password', $password_errors) ?>
                        </div>

                        <div class="mb-3">
                            <label for="new_password_confirm" class="form-label">Repeat new password</label>
                            <input type="password" id="new_password_confirm" name="new_password_confirm" minlength="8" required
                                   class="form-control <?= invalid_class('new_password_confirm', $password_errors) ?>"
                                   autocomplete="new-password">
                            <?= error_text('new_password_confirm', $password_errors) ?>
                        </div>

                        <button type="submit" class="btn btn-outline-success">Change password</button>
                    </form>
                </div>
            </div>
        </div>

    </div>
</main>

<script>
    // Browser check: both new passwords must match before the form is sent
    const newPw    = document.getElementById('new_password');
    const repeatPw = document.getElementById('new_password_confirm');

    function checkMatch() {
        repeatPw.setCustomValidity(repeatPw.value !== '' && repeatPw.value !== newPw.value
            ? 'The two new passwords do not match.' : '');
    }
    newPw.addEventListener('input', checkMatch);
    repeatPw.addEventListener('input', checkMatch);
</script>

<?php require_once __DIR__ . '/components/footer.php'; ?>
