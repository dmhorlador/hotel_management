<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/helpers.php';

require_login();

$uid    = (int)$_SESSION['user_id'];
$errors = [];
$success = false;

$user = db()->prepare("SELECT * FROM users WHERE id = ?");
$user->execute([$uid]);
$profile = $user->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = $_POST['action'] ?? 'profile';

    if ($action === 'profile') {
        $firstName = clean($_POST['first_name'] ?? '');
        $lastName  = clean($_POST['last_name']  ?? '');
        $phone     = clean($_POST['phone']       ?? '');
        $address   = clean($_POST['address']     ?? '');

        if (strlen($firstName) < 2) $errors[] = 'First name too short.';
        if (strlen($lastName)  < 2) $errors[] = 'Last name too short.';

        if (empty($errors)) {
            $stmt = db()->prepare("
                UPDATE users SET first_name=?, last_name=?, phone=?, address=?, updated_at=NOW()
                WHERE id=?
            ");
            $stmt->execute([$firstName, $lastName, $phone, $address, $uid]);
            $_SESSION['user_name'] = $firstName . ' ' . $lastName;
            $success = 'Profile updated successfully.';
            // Refresh
            $user->execute([$uid]);
            $profile = $user->fetch();
        }

    } elseif ($action === 'password') {
        $current  = $_POST['current_password']  ?? '';
        $newPass  = $_POST['new_password']       ?? '';
        $confirm  = $_POST['confirm_password']   ?? '';

        if (!password_verify($current, $profile['password_hash'])) {
            $errors[] = 'Current password is incorrect.';
        }
        if (strlen($newPass) < 8)                   $errors[] = 'New password must be at least 8 characters.';
        if (!preg_match('/[A-Z]/', $newPass))        $errors[] = 'New password must contain an uppercase letter.';
        if (!preg_match('/[0-9]/', $newPass))        $errors[] = 'New password must contain a number.';
        if ($newPass !== $confirm)                   $errors[] = 'Passwords do not match.';

        if (empty($errors)) {
            $hash = password_hash($newPass, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
            db()->prepare("UPDATE users SET password_hash=?, updated_at=NOW() WHERE id=?")
               ->execute([$hash, $uid]);
            $success = 'Password changed successfully.';
        }
    }
}

$pageTitle = 'My Profile';
include __DIR__ . '/../includes/header.php';
?>

<section class="py-5" style="background: var(--cream); min-height: 80vh;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="mb-4">
                    <p class="section-eyebrow mb-1">Account Settings</p>
                    <h2 class="section-title mb-0">My Profile</h2>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success fade-in-up">
                        <i class="bi bi-check-circle me-2"></i><?= clean($success) ?>
                    </div>
                <?php endif; ?>

                <?php if ($errors): ?>
                    <div class="alert alert-danger fade-in-up">
                        <?php foreach ($errors as $e): ?><div><i class="bi bi-x-circle me-2"></i><?= clean($e) ?></div><?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Profile Info Card -->
                <div class="ghh-card mb-4 overflow-hidden">
                    <div class="card-header" style="background: var(--navy); border: none; padding: 1.25rem 1.5rem;">
                        <span style="color: var(--gold-light); font-family: var(--font-serif); font-size: 1.1rem;">
                            <i class="bi bi-person me-2"></i>Personal Information
                        </span>
                    </div>
                    <div class="card-body p-4">
                        <form method="POST" data-validate>
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="profile">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">First Name</label>
                                    <input type="text" name="first_name" class="form-control"
                                           value="<?= clean($profile['first_name']) ?>" required minlength="2">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Last Name</label>
                                    <input type="text" name="last_name" class="form-control"
                                           value="<?= clean($profile['last_name']) ?>" required minlength="2">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email Address</label>
                                    <input type="email" class="form-control"
                                           value="<?= clean($profile['email']) ?>" disabled>
                                    <div class="form-text">Email cannot be changed.</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Phone Number</label>
                                    <input type="tel" name="phone" class="form-control"
                                           value="<?= clean($profile['phone'] ?? '') ?>"
                                           placeholder="+63 9XX XXX XXXX">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Address <span class="text-muted fw-normal">(Optional)</span></label>
                                    <textarea name="address" class="form-control" rows="2"
                                              placeholder="Your address"><?= clean($profile['address'] ?? '') ?></textarea>
                                </div>
                                <div class="col-12">
                                    <div class="d-flex gap-2 justify-content-end">
                                        <button type="submit" class="btn btn-gold px-4">
                                            <i class="bi bi-check-lg me-2"></i>Save Changes
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Change Password Card -->
                <div class="ghh-card overflow-hidden">
                    <div class="card-header" style="background: var(--navy); border: none; padding: 1.25rem 1.5rem;">
                        <span style="color: var(--gold-light); font-family: var(--font-serif); font-size: 1.1rem;">
                            <i class="bi bi-lock me-2"></i>Change Password
                        </span>
                    </div>
                    <div class="card-body p-4">
                        <form method="POST" data-validate>
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="password">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label">Current Password</label>
                                    <input type="password" name="current_password" class="form-control"
                                           placeholder="Your current password" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">New Password</label>
                                    <input type="password" name="new_password" class="form-control"
                                           placeholder="Min 8 chars, 1 upper, 1 number" required minlength="8">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Confirm New Password</label>
                                    <input type="password" name="confirm_password" class="form-control"
                                           placeholder="Repeat new password" required>
                                </div>
                                <div class="col-12 text-end">
                                    <button type="submit" class="btn btn-gold px-4">
                                        <i class="bi bi-shield-check me-2"></i>Update Password
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Account Info -->
                <div class="mt-3 p-3 rounded-3 small text-muted"
                     style="background: var(--white); border: 1px solid var(--cream-dark);">
                    <i class="bi bi-info-circle me-2"></i>
                    Member since <?= date('F Y', strtotime($profile['created_at'])) ?>
                    &nbsp;·&nbsp;
                    <span class="text-success"><i class="bi bi-shield-check me-1"></i>Verified Account</span>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
