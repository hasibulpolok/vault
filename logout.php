<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth/auth.php';
logout();
header('Location: ' . APP_URL . '/login.php');
exit;
