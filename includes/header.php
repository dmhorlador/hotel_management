<?php
// Load config if not already loaded
if (!defined('APP_NAME')) {
    require_once __DIR__ . '/config.php';
    require_once __DIR__ . '/database.php';
    require_once __DIR__ . '/helpers.php';
}
$flash = get_flash();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= APP_NAME ?> - Luxury Hotel Reservations">
    <title><?= isset($pageTitle) ? clean($pageTitle) . ' | ' : '' ?><?= APP_NAME ?></title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="<?= APP_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>

<!-- Navigation -->
<nav class="navbar navbar-expand-lg navbar-dark ghh-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand ghh-brand" href="<?= APP_URL ?>/index.php">
            <span class="brand-icon"><i class="bi bi-building"></i></span>
            <span class="brand-text"><?= APP_NAME ?></span>
        </a>

        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'index' ? 'active' : '' ?>"
                       href="<?= APP_URL ?>/index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'rooms' ? 'active' : '' ?>"
                       href="<?= APP_URL ?>/pages/rooms.php">Rooms</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'about' ? 'active' : '' ?>"
                       href="<?= APP_URL ?>/pages/about.php">About</a>
                </li>
            </ul>

            <ul class="navbar-nav align-items-center gap-2">
                <?php if (is_logged_in()): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle user-menu" href="#" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle me-1"></i>
                            <?= clean($_SESSION['user_name']) ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end ghh-dropdown">
                            <li><a class="dropdown-item" href="<?= APP_URL ?>/pages/dashboard.php">
                                <i class="bi bi-grid me-2"></i>My Dashboard</a></li>
                            <li><a class="dropdown-item" href="<?= APP_URL ?>/pages/my_reservations.php">
                                <i class="bi bi-calendar-check me-2"></i>My Reservations</a></li>
                            <li><a class="dropdown-item" href="<?= APP_URL ?>/pages/profile.php">
                                <i class="bi bi-person me-2"></i>Profile</a></li>
                            <?php if (is_admin()): ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-warning" href="<?= APP_URL ?>/admin/index.php">
                                    <i class="bi bi-shield-lock me-2"></i>Admin Panel</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?= APP_URL ?>/pages/logout.php">
                                <i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= APP_URL ?>/pages/login.php">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn ghh-btn-primary btn-sm px-3" href="<?= APP_URL ?>/pages/register.php">
                            Book Now
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<?php if ($flash): ?>
<div class="container mt-3">
    <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : clean($flash['type']) ?> alert-dismissible fade show shadow-sm" role="alert">
        <i class="bi bi-<?= $flash['type'] === 'success' ? 'check-circle' : ($flash['type'] === 'error' ? 'exclamation-triangle' : 'info-circle') ?> me-2"></i>
        <?= clean($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
</div>
<?php endif; ?>
