<?php
/**
 * Global Footer Component
 * Contains closing layout tags, social links, and the script injection call.
 */
require_once __DIR__ . '/../config.php';
?>
</main>

<footer>
    <div class="container">
        <div class="footer-socials">
            <a href="#" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
            <a href="#" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
            <a href="#" aria-label="Twitter"><i class="fa-brands fa-twitter"></i></a>
        </div>
        <p>&copy; <?= date('Y') ?> <strong><?= SITE_NAME ?></strong>. All rights reserved. Crafted with <i class="fa-solid fa-heart" style="color: var(--primary);"></i> for premium experiences.</p>
    </div>
</footer>

<!-- Core JavaScript -->
<script src="<?= BASE_URL ?>assets/js/main.js"></script>
</body>
</html>
