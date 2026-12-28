    <!-- Footer -->
    <footer class="site-footer">
      <div class="footer-inner">
        <div class="footer-left">
          <a href="<?= $logoHref ?>" class="logo" aria-label="reka.ai">
            <span>reka<span class="logo-suffix">.ai</span></span>
          </a>
          <span class="footer-tagline">© 2026 reka.ai. All rights reserved.</span>
        </div>

        <nav class="footer-links" aria-label="Footer Navigation">
          <div class="footer-col">
            <h4 class="footer-col-title">Company</h4>
            <ul class="footer-list">
              <?php foreach (['about.php' => 'About', 'experience.php' => 'Experience', 'princing.php' => 'Services', 'contact.php' => 'Contact'] as $href => $label): ?>
                <li><a href="<?= $href ?>" class="footer-link"><?= $label ?></a></li>
              <?php endforeach; ?>
            </ul>
          </div>

          <div class="footer-col">
            <h4 class="footer-col-title">Reference</h4>
            <ul class="footer-list">
              <li><a href="https://x.ai/company" target="_blank" rel="noopener noreferrer" class="footer-link">x.ai</a>
              <li><a href="https://one.google.com/intl/en_my/about/" target="_blank" rel="noopener noreferrer" class="footer-link">Google One</a>
              </li>
            </ul>
          </div>
        </nav>
      </div>
    </footer>
  </div>

  <script src="assets/js/main.js?v=2.4" defer></script>
</body>

</html>
