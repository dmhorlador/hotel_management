<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/helpers.php';

if (is_logged_in()) {
    redirect(APP_URL . '/pages/dashboard.php');
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if (!check_rate_limit('login', 5, 300)) {
        $error = 'Too many login attempts. Please wait 5 minutes.';
    } else {
        $email    = sanitize_email($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!$email || !$password) {
            $error = 'Please enter your email and password.';
        } else {
            $stmt = db()->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1 LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                login_user($user);
                $redirect = $_SESSION['redirect_after_login'] ?? APP_URL . '/pages/dashboard.php';
                unset($_SESSION['redirect_after_login']);
                redirect($redirect, 'success', 'Welcome back, ' . $user['first_name'] . '!');
            } else {
                // Prevent timing attacks by always running password_verify
                password_verify('dummy', '$2y$12$invalidhashinvalid12345678901234567890');
                $error = 'Invalid email or password.';
            }
        }
    }
}

$pageTitle = 'Login';
include __DIR__ . '/../includes/header.php';
?>

<div class="auth-wrapper py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="auth-card fade-in-up">
                    <div class="auth-card-header">
                        <div class="auth-logo mb-2"><i class="bi bi-building me-2"></i><?= APP_NAME ?></div>
                        <p class="auth-subtitle mb-0">Sign in to your account</p>
                    </div>
                    <div class="auth-card-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger">
                                <i class="bi bi-exclamation-triangle me-2"></i><?= clean($error) ?>
                            </div>
                        <?php endif; ?>

                        <?php if (isset($_GET['msg']) && $_GET['msg'] === 'registered'): ?>
                            <div class="alert alert-success">
                                <i class="bi bi-check-circle me-2"></i>
                                Account created successfully. Please log in.
                            </div>
                        <?php endif; ?>

                        <form method="POST" data-validate>
                            <?= csrf_field() ?>
                            <div class="mb-3">
                                <label class="form-label">Email Address</label>
                                <input type="email" name="email" class="form-control"
                                       value="<?= clean($email) ?>"
                                       placeholder="you@example.com" required autocomplete="email">
                            </div>
                            <div class="mb-4">
                                <div class="d-flex justify-content-between">
                                    <label class="form-label">Password</label>
                                    <a href="#" class="small text-gold">Forgot password?</a>
                                </div>
                                <input type="password" name="password" class="form-control"
                                       placeholder="••••••••" required autocomplete="current-password">
                            </div>
                            <button type="submit" class="btn btn-gold w-100 py-2 mb-3">
                                <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
                            </button>
                        </form>

                        <p class="text-center text-muted small mb-0">
                            Don't have an account?
                            <a href="<?= APP_URL ?>/pages/register.php" class="text-gold fw-500">Create one</a>
                        </p>
                    </div>
                </div>

                <!-- Demo credentials -->
                <div class="text-center mt-3 p-3 rounded-3" style="background: rgba(201,168,76,.08); border: 1px solid rgba(201,168,76,.2);">
                    <p class="small text-muted mb-1"><strong>Demo Admin</strong></p>
                    <p class="small mb-0 text-muted">admin@grandhotel.com / Admin@1234</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
