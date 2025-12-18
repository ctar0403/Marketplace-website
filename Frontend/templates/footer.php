    </main>
    
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <!-- About Section -->
                <div class="footer-section">
                    <h4><?= SITE_NAME ?></h4>
                    <p class="text-secondary text-sm">
                        Your local marketplace for buying and selling. 
                        Find great deals in your area.
                    </p>
                </div>
                
                <!-- Categories -->
                <div class="footer-section">
                    <h4>Categories</h4>
                    <div class="footer-links">
                        <a href="<?= BASE_PATH ?>/browse.php?category=buy-sell" class="footer-link">Buy & Sell</a>
                        <a href="<?= BASE_PATH ?>/browse.php?category=vehicles" class="footer-link">Cars & Vehicles</a>
                        <a href="<?= BASE_PATH ?>/browse.php?category=real-estate" class="footer-link">Real Estate</a>
                        <a href="<?= BASE_PATH ?>/browse.php?category=jobs" class="footer-link">Jobs</a>
                        <a href="<?= BASE_PATH ?>/browse.php?category=services" class="footer-link">Services</a>
                    </div>
                </div>
                
                <!-- Support -->
                <div class="footer-section">
                    <h4>Support</h4>
                    <div class="footer-links">
                        <a href="<?= BASE_PATH ?>/help.php" class="footer-link">Help Center</a>
                        <a href="<?= BASE_PATH ?>/safety.php" class="footer-link">Safety Tips</a>
                        <a href="<?= BASE_PATH ?>/contact.php" class="footer-link">Contact Us</a>
                        <a href="<?= BASE_PATH ?>/report.php" class="footer-link">Report a Problem</a>
                    </div>
                </div>
                
                <!-- Legal -->
                <div class="footer-section">
                    <h4>Legal</h4>
                    <div class="footer-links">
                        <a href="<?= BASE_PATH ?>/terms.php" class="footer-link">Terms of Use</a>
                        <a href="<?= BASE_PATH ?>/privacy.php" class="footer-link">Privacy Policy</a>
                        <a href="<?= BASE_PATH ?>/posting-rules.php" class="footer-link">Posting Rules</a>
                    </div>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p class="footer-copyright">
                    &copy; <?= date('Y') ?> <?= SITE_NAME ?>. All rights reserved.
                </p>
            </div>
        </div>
    </footer>
    
    <!-- Scripts -->
    <script src="<?= BASE_PATH ?>/Frontend/js/main.js"></script>
    <?php if (isset($extraScripts)): ?>
        <?php foreach ($extraScripts as $script): ?>
            <script src="<?= htmlspecialchars($script) ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>

