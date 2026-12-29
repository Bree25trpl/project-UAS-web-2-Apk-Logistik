<?php

declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/session.php';

if (!empty($_SESSION['user'])) {
    header('Location: ' . BASE_URL . '/modules/dashboard/index.php');
    exit;
}

header('Location: ' . BASE_URL . '/auth/login.php');
exit;
