<?php
// Bottom of every page: footer, Bootstrap JavaScript, closing tags.
// require_once __DIR__ . '/components/footer.php';
?>
<footer class="site-footer mt-auto py-4 border-top">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
        <span>&copy; <?= date('Y') ?> Leaf &amp; Pot · Plants for everyone</span>
        <nav class="d-flex gap-3">
            <a href="<?= BASE_URL ?>index.php" class="text-decoration-none">Home</a>
            <a href="<?= BASE_URL ?>shop.php" class="text-decoration-none">Shop</a>
            <?php if (is_logged_in()): ?>
                <a href="<?= BASE_URL ?>orders.php" class="text-decoration-none">My orders</a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>login.php" class="text-decoration-none">Login</a>
            <?php endif; ?>
        </nav>
    </div>
</footer>

<!-- Bootstrap JavaScript (needed for the mobile menu, dropdowns and closing alerts) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
