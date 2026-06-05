<?php
$whatsAppMessage = rawurlencode('Hello O2 VERIFIED BOUTIQUE, I am contacting you from the online store. I would like to make an enquiry.');
$year = date('Y');
$newsletterNotice = $_SESSION['newsletter_notice'] ?? '';
$newsletterError = $_SESSION['newsletter_error'] ?? '';
unset($_SESSION['newsletter_notice'], $_SESSION['newsletter_error']);
$subscriberCount = function_exists('newsletter_subscriber_count') ? newsletter_subscriber_count() : 0;
$currentUrl = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http')
    . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')
    . ($_SERVER['REQUEST_URI'] ?? '/');
?>
</main>
<footer class="site-footer">
    <div class="footer-grid">
        <div class="footer-column footer-brand">
            <div class="footer-logo-row">
                <img class="footer-logo" src="<?= e(app_url('uploads/o2-verified-logo-transparent.png')) ?>" alt="<?= e(APP_NAME) ?> logo">
                <strong class="brand-rotator footer-brand-rotator" aria-label="<?= e(APP_NAME) ?>">
                    <span><?= e(APP_NAME) ?></span>
                    <span>Luxury Ordering</span>
                    <span>Men&apos;s Fashion</span>
                    <span>Grooming Essentials</span>
                </strong>
            </div>
            <p>Premium men&apos;s fashion, luxury accessories, and grooming essentials with reliable local delivery.</p>
            <p class="footer-note">Shop elegant collections, enjoy fast delivery, and stay confident in every outfit.</p>
        </div>

        <div class="footer-column">
            <h3>Quick links</h3>
            <ul class="footer-list">
                <li><a href="<?= e(app_url('index.php')) ?>">Home</a></li>
                <li><a href="<?= e(app_url('products.php')) ?>">All Items</a></li>
                <li><a href="<?= e(app_url('gallery.php')) ?>">Gallery</a></li>
                <li><a href="<?= e(app_url('support.php')) ?>">Support</a></li>
                <li><a href="<?= e(app_url('track-order.php')) ?>">Track Order</a></li>
            </ul>
        </div>

        <div class="footer-column">
            <h3>Customer support</h3>
            <ul class="footer-list">
                <li><a href="<?= e(app_url('account.php')) ?>">My Account</a></li>
                <li><a href="<?= e(app_url('customer-payments.php')) ?>">Payments</a></li>
                <li><a href="<?= e(app_url('checkout.php')) ?>">Checkout</a></li>
                <li><a href="<?= e(app_url('login.php')) ?>">Login / Register</a></li>
            </ul>
        </div>

        <div class="footer-column">
            <h3>Contact us</h3>
            <p>Along Princess Sarah Road-NSUK, Keffi, Nasarawa State, Nigeria.</p>
            <p>Email: <a href="mailto:orders@o2verifiedboutique.test">orders@o2verifiedboutique.test</a></p>
            <p>Phone: <a href="tel:+2347068578754">+234 706 857 8754</a></p>
            <div class="social-links">
                <a href="https://instagram.com" target="_blank" rel="noreferrer">Instagram</a>
                <a href="https://facebook.com" target="_blank" rel="noreferrer">Facebook</a>
                <a href="https://wa.me/2347068578754?text=<?= $whatsAppMessage ?>" target="_blank" rel="noreferrer">WhatsApp</a>
            </div>
            <div class="footer-newsletter">
                <p>Subscribe for new arrivals, style tips, and special offers.</p>
                <p class="footer-count"><?= number_format($subscriberCount) ?> subscriber<?= $subscriberCount === 1 ? '' : 's' ?> joined.</p>
                <?php if ($newsletterNotice): ?><p class="notice success"><?= e($newsletterNotice) ?></p><?php endif; ?>
                <?php if ($newsletterError): ?><p class="notice error"><?= e($newsletterError) ?></p><?php endif; ?>
                <form action="<?= e(app_url('newsletter-subscribe.php')) ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="return_to" value="<?= e($currentUrl) ?>">
                    <input type="email" name="email" placeholder="Enter your email" required>
                    <button type="submit">Subscribe</button>
                </form>
            </div>
        </div>
    </div>

    <div class="footer-bottom">
        <span>&copy; <?= $year ?> O2 VERIFIED BOUTIQUE. Premium men&apos;s fashion, grooming, and luxury ordering.</span>
        <span>Secure shopping with reliable delivery and customer care.</span>
    </div>
</footer>
<script src="<?= e(app_url('assets/js/app.js')) ?>"></script>
</body>

</html>
