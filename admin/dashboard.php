<?php
// PLACEHOLDER – only here so the guard and the navbar "Admin" link can be tested.
// Tanja replaces it with the real dashboard (US-A01) and the admin layout.
require_once __DIR__ . '/../components/auth.php';
require_admin();   // only admins get past this line

$page_title = "Admin dashboard";
require_once __DIR__ . '/../components/header.php';
require_once __DIR__ . '/../components/navbar.php';
?>

<main class="container my-4">
    <h1>Admin dashboard</h1>
    <p>Hello, <?= htmlspecialchars($_SESSION['first_name']) ?>! Only admins can see this page.</p>
</main>

<?php require_once __DIR__ . '/../components/footer.php'; ?>
