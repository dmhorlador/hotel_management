<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/helpers.php';

if (is_logged_in()) redirect(APP_URL . '/pages/dashboard.php');

$errors = [];
$data   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if (!check_rate_limit('register', 3, 600)) {
        $errors[] = 'Too many registration attempts. Please try again later.';
    } else {
        $data = [
            'first_name' => clean($_POST['first_name'] ?? ''),
            'last_name'  => clean($_POST['last_name']  ?? ''),
            'email'      => sanitize_email($_POST['email'] ?? ''),
            'phone'      => clean($_POST['phone'] ?? ''),
            'password'   => $_POST['password'] ?? '',
            'password2'  => $_POST['password2'] ?? '',
        ];

        // Validate
        if (strlen($data['first_name']) < 2) $errors[] = 'First name must be at least 2 characters.';
        if (strlen($data['last_name'])  < 2) $errors[] = 'Last name must be at least 2 characters.';
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
        if (strlen($data['password']) < 8) $errors[] = 'Password must be at least 8 characters.';
        if (!preg_match('/[A-Z]/', $data['password'])) $errors[] = 'Password must contain an uppercase letter.';
        if (!preg_match('/[0-9]/', $data['password'])) $errors[] = 'Password must contain a number.';
        if ($data['password'] !== $data['password2']) $errors[] = 'Passwords do not match.';

        if (empty($errors)) {
            // Check duplicate email
            $stmt = db()->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$data['email']]);
            if ($stmt->fetch()) {
                $errors[] = 'This email address is already registered.';
            } else {
                $hash = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
                $stmt = db()->prepare("
                    INSERT INTO users (first_name, last_name, email, password_hash, phone, role, is_active, email_verified)
                    VALUES (?, ?, ?, ?, ?, 'guest', 1, 1)
                ");
                $stmt->execute([
                    $data['first_name'], $data['last_name'],
                    $data['email'], $hash, $data['phone']
                ]);
                redirect(APP_URL . '/pages/login.php?msg=registered');
            }
        }
    }
}

$pageTitle = 'Create Account';
include __DIR__ . '/../includes/header.php';
?>

<div class="auth-wrapper py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="auth-card fade-in-up">
                    <div class="auth-card-header">
                        <div class="auth-logo mb-2"><i class="bi bi-building me-2"></i><?= APP_NAME ?></div>
                        <p class="auth-subtitle mb-0">Create your guest account</p>
                    </div>
                    <div class="auth-card-body">
                        <?php if ($errors): ?>
                            <div class="alert alert-danger">
                                <i class="bi bi-exclamation-triangle me-2"></i>
                                <strong>Please fix the following:</strong>
                                <ul class="mb-0 mt-2 ps-3">
                                    <?php foreach ($errors as $e): ?>
                                        <li><?= clean($e) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <form method="POST" data-validate>
                            <?= csrf_field() ?>
                            <div class="row g-3">
                                <div class="col-6">
                                    <label class="form-label">First Name</label>
                                    <input type="text" name="first_name" class="form-control"
                                           value="<?= clean($data['first_name'] ?? '') ?>"
                                           placeholder="John" required minlength="2">
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Last Name</label>
                                    <input type="text" name="last_name" class="form-control"
                                           value="<?= clean($data['last_name'] ?? '') ?>"
                                           placeholder="Doe" required minlength="2">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Email Address</label>
                                    <input type="email" name="email" class="form-control"
                                           value="<?= clean($data['email'] ?? '') ?>"
                                           placeholder="you@example.com" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Phone Number <span class="text-muted fw-normal">(Optional)</span></label>
                                    <input type="tel" name="phone" class="form-control"
                                           value="<?= clean($data['phone'] ?? '') ?>"
                                           placeholder="+63 9XX XXX XXXX">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Password</label>
                                    <input type="password" name="password" class="form-control"
                                           placeholder="Min 8 chars, 1 uppercase, 1 number" required minlength="8">
                                    <div class="form-text">
                                        Must be at least 8 characters with 1 uppercase letter and 1 number.
                                    </div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Confirm Password</label>
                                    <input type="password" name="password2" class="form-control"
                                           placeholder="Repeat password" required>
                                </div>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="terms" required>
                                        <label class="form-check-label small" for="terms">
                                            I agree to the <a href="#" class="text-gold">Terms of Service</a>
                                            and <a href="#" class="text-gold">Privacy Policy</a>
                                        </label>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-gold w-100 py-2">
                                        <i class="bi bi-person-plus me-2"></i>Create Account
                                    </button>
                                </div>
                            </div>
                        </form>

                        <p class="text-center text-muted small mt-3 mb-0">
                            Already have an account?
                            <a href="<?= APP_URL ?>/pages/login.php" class="text-gold">Sign in</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
