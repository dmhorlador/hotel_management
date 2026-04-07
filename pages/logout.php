<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/helpers.php';

logout_user();
redirect(APP_URL . '/pages/login.php', 'success', 'You have been logged out successfully.');
