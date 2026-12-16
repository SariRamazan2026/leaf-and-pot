<?php
// =========================================================
// Register (US-R01)
// New customer account → saved with password_hash() → logged in → shop
// =========================================================
require_once __DIR__ . '/components/functions.php';
require_once __DIR__ . '/components/db-connect.php';
require_once __DIR__ . '/components/validation.php';

// Already logged in? Then there is nothing to register.
if (is_logged_in()) {
    redirect('shop.php');
}

$errors = [];                                      // field name → error message
$values = ['first_name' => '', 'last_name' => '', 'email' => ''];   // to refill the form (never the passwords)

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1. Read the form
    $first_name = clean($_POST['first_name'] ?? '');
    $last_name  = clean($_POST['last_name'] ?? '');
    $email      = strtolower(trim($_POST['email'] ?? ''));
    $password   = $_POST['password'] ?? '';          // NOT cleaned: it is hashed, never shown
    $password2  = $_POST['password_confirm'] ?? '';

    $values = ['first_name' => $first_name, 'last_name' => $last_name, 'email' => $email];

    // 2. Check every field (server side – the browser checks can be skipped)
    if ($first_name === '') {
        $errors['first_name'] = 'Please enter your first name.';
    } elseif (mb_strlen($first_name) > 50) {
        $errors['first_name'] = 'The first name can have at most 50 characters.';
    } elseif (!valid_name($first_name)) {
        $errors['first_name'] = MSG_NAME;
    }

    if ($last_name === '') {
        $errors['last_name'] = 'Please enter your last name.';
    } elseif (mb_strlen($last_name) > 50) {
        $errors['last_name'] = 'The last name can have at most 50 characters.';
    } elseif (!valid_name($last_name)) {
        $errors['last_name'] = MSG_NAME;
    }

    if ($email === '') {
        $errors['email'] = 'Please enter your email.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $errors['email'] = 'Please enter a valid email address.';
    } else {
        // email already registered?
        $stmt = mysqli_prepare($connect, "SELECT id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        if (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
            $errors['email'] = 'This email is already registered. Please log in instead.';
        }
    }

    if (strlen($password) < 8) {
        $errors['password'] = 'The password needs at least 8 characters.';
    }

    if ($password2 !== $password) {
        $errors['password_confirm'] = 'The two passwords do not match.';
    }

    // 3. Everything OK → save the user
    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        // role = 'user' and status = 'active' come from the database defaults
        $stmt = mysqli_prepare($connect,
            "INSERT INTO users (first_name, last_name, email, password) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssss", $first_name, $last_name, $email, $hash);

        try {
            mysqli_stmt_execute($stmt);
        } catch (mysqli_sql_exception $ex) {
            // 1062 = duplicate email (someone registered it a second ago)
            if ($ex->getCode() === 1062) {
                $errors['email'] = 'This email is already registered. Please log in instead.';
            } else {
                $errors['form'] = 'Something went wrong. Please try again.';
            }
        }

        if (empty($errors)) {
            // 4. Log the new user in right away
            session_regenerate_id(true);    // new session id after login (security)
            $_SESSION['user_id']    = mysqli_insert_id($connect);
            $_SESSION['role']       = 'user';
            $_SESSION['first_name'] = $first_name;

            set_flash('success', 'Welcome to Leaf & Pot, ' . $first_name . '! Your account is ready.');
            redirect('shop.php');
        }
    }
}

// Bootstrap helpers for the form: red border + message under a field with an error
function invalid_class($field, $errors)
{
    return isset($errors[$field]) ? 'is-invalid' : '';
}

function error_text($field, $errors)
{
    return isset($errors[$field]) ? '<div class="invalid-feedback">' . e($errors[$field]) . '</div>' : '';
}

$page_title = "Register";
require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/components/navbar.php';
?>

<main class="container my-4 my-md-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6 col-xl-5">
            <div class="card shadow-sm auth-card">
                <div class="card-body p-4 p-md-5">

                    <h1 class="h3 text-center mb-1">Create an account</h1>
                    <p class="text-center text-muted mb-4">Order plants and follow your orders.</p>

                    <?php if (isset($errors['form'])): ?>
                        <div class="alert alert-danger"><?= e($errors['form']) ?></div>
                    <?php endif; ?>

                    <!-- Browser checks: required, type="email", minlength. Server checks above. -->
                    <form method="post" action="" id="registerForm">
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label for="first_name" class="form-label">First name</label>
                                <input type="text" id="first_name" name="first_name"
                                       class="form-control <?= invalid_class('first_name', $errors) ?>"
                                       value="<?= e($values['first_name']) ?>" maxlength="50" required autocomplete="given-name"
                                       pattern="<?= e(PATTERN_NAME) ?>" title="<?= e(MSG_NAME) ?>">
                                <?= error_text('first_name', $errors) ?>
                            </div>

                            <div class="col-sm-6">
                                <label for="last_name" class="form-label">Last name</label>
                                <input type="text" id="last_name" name="last_name"
                                       class="form-control <?= invalid_class('last_name', $errors) ?>"
                                       value="<?= e($values['last_name']) ?>" maxlength="50" required autocomplete="family-name"
                                       pattern="<?= e(PATTERN_NAME) ?>" title="<?= e(MSG_NAME) ?>">
                                <?= error_text('last_name', $errors) ?>
                            </div>

                            <div class="col-12">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" id="email" name="email"
                                       class="form-control <?= invalid_class('email', $errors) ?>"
                                       value="<?= e($values['email']) ?>" maxlength="100" required autocomplete="email">
                                <?= error_text('email', $errors) ?>
                            </div>

                            <div class="col-12">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" id="password" name="password"
                                       class="form-control <?= invalid_class('password', $errors) ?>"
                                       minlength="8" required autocomplete="new-password">
                                <div class="form-text">At least 8 characters.</div>
                                <?= error_text('password', $errors) ?>
                            </div>

                            <div class="col-12">
                                <label for="password_confirm" class="form-label">Repeat password</label>
                                <input type="password" id="password_confirm" name="password_confirm"
                                       class="form-control <?= invalid_class('password_confirm', $errors) ?>"
                                       minlength="8" required autocomplete="new-password">
                                <?= error_text('password_confirm', $errors) ?>
                            </div>

                            <div class="col-12 d-grid mt-4">
                                <button type="submit" class="btn btn-success btn-lg">Create account</button>
                            </div>
                        </div>
                    </form>

                    <p class="text-center mt-4 mb-0">
                        Already registered? <a href="<?= BASE_URL ?>login.php">Log in here</a>
                    </p>

                </div>
            </div>
        </div>
    </div>
</main>

<script>
    // Browser check: both passwords must match before the form is sent
    const pw  = document.getElementById('password');
    const pw2 = document.getElementById('password_confirm');

    function checkMatch() {
        pw2.setCustomValidity(pw2.value !== '' && pw2.value !== pw.value ? 'The two passwords do not match.' : '');
    }
    pw.addEventListener('input', checkMatch);
    pw2.addEventListener('input', checkMatch);
</script>

<?php require_once __DIR__ . '/components/footer.php'; ?>
