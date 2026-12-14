<?php
// Footer for all customer pages (Leaf & Pot).
// It needs: BASE_URL and is_logged_in() (from functions.php).
// If the page has a database connection ($connect), the categories come from the database.

$footer_categories = [];
if (isset($connect) && $connect) {
    $result = mysqli_query($connect, "SELECT id, name FROM categories ORDER BY id");
    if ($result) {
        $footer_categories = mysqli_fetch_all($result, MYSQLI_ASSOC);
    }
}
$footer_logged_in = function_exists('is_logged_in') && is_logged_in();
?>

<!-- Font Awesome: the Visa, Mastercard and PayPal logos -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<footer class="site-footer mt-5">
  <div class="container">
    <div class="row g-4">

      <!-- Column 1: about the shop -->
      <div class="col-12 col-md-6 col-lg-3">
        <div class="footer-brand">Leaf & Pot</div>
        <p class="mt-2">Plants, pots and plant care for beginners and balcony gardeners.</p>
      </div>

      <!-- Column 2: categories (each one opens the shop with that filter) -->
      <div class="col-6 col-md-3 col-lg-3">
        <h2 class="footer-title">Shop</h2>
        <ul class="footer-links">
          <li><a href="<?= BASE_URL ?>shop.php">All plants</a></li>
          <?php foreach ($footer_categories as $cat): ?>
            <li><a href="<?= BASE_URL ?>shop.php?category=<?= (int)$cat['id'] ?>"><?= htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8', false) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>

      <!-- Column 3: account links (different for visitors and logged-in users) -->
      <div class="col-6 col-md-3 col-lg-3">
        <h2 class="footer-title">My account</h2>
        <ul class="footer-links">
          <?php if ($footer_logged_in): ?>
            <li><a href="<?= BASE_URL ?>orders.php">My orders</a></li>
            <li><a href="<?= BASE_URL ?>profile.php">My profile</a></li>
            <li><a href="<?= BASE_URL ?>logout.php">Logout</a></li>
          <?php else: ?>
            <li><a href="<?= BASE_URL ?>login.php">Login</a></li>
            <li><a href="<?= BASE_URL ?>register.php">Register</a></li>
          <?php endif; ?>
        </ul>
      </div>

      <!-- Column 4: contact (change the email to your team's address) -->
      <div class="col-12 col-md-6 col-lg-3">
        <h2 class="footer-title">Contact</h2>
        <ul class="footer-links">
          <li><a href="mailto:support@leafandpot.test">support@leafandpot.test</a></li>
          <li>Vienna, Austria</li>
        </ul>
      </div>
    </div>

    <!-- Bottom bar: copyright + payment methods -->
    <div class="footer-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
      <span>&copy; <?= date('Y') ?> Leaf & Pot</span>
      <span class="payment-icons" role="img" aria-label="We accept Visa, Mastercard and PayPal">
        <i class="fa-brands fa-cc-visa" aria-hidden="true" title="Visa"></i>
        <i class="fa-brands fa-cc-mastercard" aria-hidden="true" title="Mastercard"></i>
        <i class="fa-brands fa-cc-paypal" aria-hidden="true" title="PayPal"></i>
      </span>
    </div>
  </div>
</footer>

<script src="<?= BASE_URL ?>js/wishlist.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>