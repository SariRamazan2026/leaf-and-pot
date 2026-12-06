<?php
// =========================================================
// Login (US-R02)
// Email + password → password_verify() → session → admin: dashboard / user: shop
// =========================================================
require_once __DIR__ . '/components/functions.php';
require_once __DIR__ . '/components/db-connect.php';

// Where does this person belong after logging in?
function home_for_role($role)
{
    return $role === 'admin' ? 'admin/dashboard.php' : 'shop.php';
}

// Already logged in? Then go straight to the right place.
if (is_logged_in()) {
    redirect(home_for_role($_SESSION['role']));
}

$error = '';      // one general message for the whole form
$email = '';      // to refill the email field (never the password)

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1. Read the form
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';        // NOT cleaned: compared with the hash

    if ($email === '' || $password === '') {
        $error = 'Please enter your email and password.';
    } else {

        // 2. Find the user by email (prepared statement)
        $stmt = mysqli_prepare($connect,
            "SELECT id, first_name, password, role, status FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        // 3. Check the password – same message whether the email or the password is wrong
        if (!$user || !password_verify($password, $user['password'])) {
            $error = 'Email or password is wrong.';

        // 4. Blocked users can't log in (US-R10)
        } elseif ($user['status'] === 'blocked') {
            $error = 'Your account has been blocked. Please contact us.';

        // 5. Everything OK → log in
        } else {
            session_regenerate_id(true);     // new session id after login (security)
            $_SESSION['user_id']    = (int) $user['id'];
            $_SESSION['role']       = $user['role'];
            $_SESSION['first_name'] = $user['first_name'];

            set_flash('success', 'Welcome back, ' . $user['first_name'] . '!');

            // Back to the page the visitor wanted before (set by require_login()),
            // but only if it is a page of our own project
            $back = $_SESSION['redirect_after_login'] ?? '';
            unset($_SESSION['redirect_after_login']);

            if ($back !== '' && strpos($back, BASE_URL) === 0 && strpos($back, '//') !== 0) {
                header('Location: ' . $back);
                exit;
            }

            redirect(home_for_role($user['role']));
        }
    }
}

$page_title = "Login";
require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/components/navbar.php';
?>

<main class="container my-4 my-md-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5 col-xl-4">
            <div class="card shadow-sm auth-card">
                <div class="card-body p-4 p-md-5">

                    <h1 class="h3 text-center mb-1">Login</h1>
                    <p class="text-center text-muted mb-4">Welcome back to Leaf &amp; Pot.</p>

                    <?php if ($error !== ''): ?>
                        <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
                    <?php endif; ?>

                    <form method="post" action="">
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" id="email" name="email" class="form-control"
                                   value="<?= e($email) ?>" maxlength="100" required autofocus autocomplete="email">
                        </div>

                        <div class="mb-4">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" id="password" name="password" class="form-control"
                                   required autocomplete="current-password">
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-success btn-lg">Login</button>
                        </div>
                    </form>

                    <p class="text-center mt-4 mb-0">
                        No account yet? <a href="<?= BASE_URL ?>register.php">Register here</a>
                    </p>

                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/components/footer.php'; ?>
