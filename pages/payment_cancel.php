<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/helpers.php';

$pageTitle = 'Payment Cancelled';
include __DIR__ . '/../includes/header.php';
?>
<section class="py-5 text-center" style="min-height: 60vh; display:flex; align-items:center; background: var(--cream);">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="ghh-card p-5 fade-in-up">
                    <div style="font-size: 3.5rem; color: #F39C12;" class="mb-3">
                        <i class="bi bi-x-circle"></i>
                    </div>
                    <h3 style="font-family: var(--font-serif);">Payment Cancelled</h3>
                    <p class="text-muted mb-4">
                        Your payment was cancelled. Your reservation is still saved as <strong>pending</strong>.
                        You can complete the payment from your reservations page.
                    </p>
                    <div class="d-flex gap-3 justify-content-center flex-wrap">
                        <a href="<?= APP_URL ?>/pages/my_reservations.php" class="btn btn-gold px-4">
                            <i class="bi bi-calendar-check me-2"></i>My Reservations
                        </a>
                        <a href="<?= APP_URL ?>/index.php" class="btn btn-outline-secondary px-4">
                            <i class="bi bi-house me-2"></i>Home
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
