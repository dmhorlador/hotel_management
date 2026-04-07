
<!-- Footer -->
<footer class="ghh-footer mt-auto">
    <div class="container">
        <div class="row g-4 py-5">
            <div class="col-lg-4">
                <h5 class="footer-brand"><?= APP_NAME ?></h5>
                <p class="footer-text mt-2">
                    Experience the pinnacle of luxury and comfort. Every stay is crafted to exceed your expectations.
                </p>
                <div class="social-links mt-3">
                    <a href="#" class="social-link"><i class="bi bi-facebook"></i></a>
                    <a href="#" class="social-link"><i class="bi bi-instagram"></i></a>
                    <a href="#" class="social-link"><i class="bi bi-twitter-x"></i></a>
                </div>
            </div>
            <div class="col-lg-2 col-6">
                <h6 class="footer-heading">Explore</h6>
                <ul class="footer-links">
                    <li><a href="<?= APP_URL ?>/index.php">Home</a></li>
                    <li><a href="<?= APP_URL ?>/pages/rooms.php">Our Rooms</a></li>
                    <li><a href="<?= APP_URL ?>/pages/about.php">About Us</a></li>
                </ul>
            </div>
            <div class="col-lg-2 col-6">
                <h6 class="footer-heading">Account</h6>
                <ul class="footer-links">
                    <li><a href="<?= APP_URL ?>/pages/login.php">Login</a></li>
                    <li><a href="<?= APP_URL ?>/pages/register.php">Register</a></li>
                    <li><a href="<?= APP_URL ?>/pages/my_reservations.php">My Reservations</a></li>
                </ul>
            </div>
            <div class="col-lg-4">
                <h6 class="footer-heading">Contact</h6>
                <ul class="footer-contact">
                    <li><i class="bi bi-geo-alt"></i> 1 Grand Horizon Blvd, Metro Manila, PH</li>
                    <li><i class="bi bi-telephone"></i> +63 2 8888 0000</li>
                    <li><i class="bi bi-envelope"></i> reservations@grandhotel.com</li>
                    <li><i class="bi bi-clock"></i> Reception: 24 / 7</li>
                </ul>
            </div>
        </div>
        <hr class="footer-divider">
        <div class="row align-items-center py-3">
            <div class="col-md-6">
                <p class="footer-copy mb-0">&copy; <?= date('Y') ?> <?= APP_NAME ?>. All rights reserved.</p>
            </div>
            <div class="col-md-6 text-md-end">
                <span class="footer-copy">
                    <i class="bi bi-shield-check text-success me-1"></i>Secured by PayPal &nbsp;|&nbsp;
                    <i class="bi bi-lock text-success me-1"></i>SSL Encrypted
                </span>
            </div>
        </div>
    </div>
</footer>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom JS -->
<script src="<?= APP_URL ?>/assets/js/main.js"></script>
</body>
</html>
