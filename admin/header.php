<?php
$adminPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? clean($pageTitle) . ' | Admin — ' : 'Admin — ' ?><?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link href="<?= APP_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body style="background: var(--cream);">

<div class="d-flex">
    <!-- Sidebar -->
    <div class="admin-sidebar d-none d-lg-flex flex-column">
        <div class="admin-logo">
            <i class="bi bi-building me-2"></i><?= APP_NAME ?>
            <div style="font-size: .7rem; color: rgba(255,255,255,.35); font-family: var(--font-sans); margin-top: .2rem;">
                Admin Panel
            </div>
        </div>

        <nav class="flex-grow-1 py-3">
            <?php
            $navItems = [
                ['index',        'bi-grid',           'Dashboard'],
                ['reservations', 'bi-calendar-check', 'Reservations'],
                ['rooms',        'bi-building',       'Rooms'],
                ['room_types',   'bi-collection',     'Room Types'],
                ['guests',       'bi-people',         'Guests'],
                ['payments',     'bi-credit-card',    'Payments'],
                ['reports',      'bi-bar-chart',      'Reports'],
            ];
            foreach ($navItems as $n): ?>
            <div class="admin-nav-item">
                <a href="<?= APP_URL ?>/admin/<?= $n[0] ?>.php"
                   class="<?= $adminPage === $n[0] ? 'active' : '' ?>">
                    <i class="bi <?= $n[1] ?>"></i><?= $n[2] ?>
                </a>
            </div>
            <?php endforeach; ?>
        </nav>

        <div class="p-3" style="border-top: 1px solid rgba(201,168,76,.12);">
            <a href="<?= APP_URL ?>/index.php"
               class="d-flex align-items-center gap-2 text-decoration-none"
               style="color: rgba(255,255,255,.4); font-size:.82rem;">
                <i class="bi bi-box-arrow-left"></i> Back to Site
            </a>
            <a href="<?= APP_URL ?>/pages/logout.php"
               class="d-flex align-items-center gap-2 mt-2 text-decoration-none"
               style="color: rgba(255,255,255,.4); font-size:.82rem;">
                <i class="bi bi-power"></i> Logout
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="admin-content flex-grow-1">
        <!-- Top Bar -->
        <div class="d-flex align-items-center justify-content-between mb-4 pb-3"
             style="border-bottom: 1px solid var(--cream-dark);">
            <div>
                <h5 class="mb-0" style="font-family: var(--font-serif); color: var(--navy);">
                    <?= $pageTitle ?? 'Admin Panel' ?>
                </h5>
                <p class="text-muted small mb-0"><?= date('l, F j, Y') ?></p>
            </div>
            <div class="d-flex align-items-center gap-3">
                <span class="small text-muted">
                    <i class="bi bi-person-circle me-1 text-gold"></i>
                    <?= clean($_SESSION['user_name']) ?>
                </span>
                <a href="<?= APP_URL ?>/pages/logout.php" class="btn btn-sm btn-outline-danger">
                    <i class="bi bi-box-arrow-right me-1"></i>Logout
                </a>
            </div>
        </div>

        <?php $flash = get_flash();
        if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : clean($flash['type']) ?> alert-dismissible fade show mb-4">
            <i class="bi bi-info-circle me-2"></i><?= clean($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
