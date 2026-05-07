<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth/auth.php';
startSession();
if (isLoggedIn()) {
    header('Location: ' . APP_URL . '/dashboard.php');
} else {
    header('Location: ' . APP_URL . '/login.php');
}
exit;
