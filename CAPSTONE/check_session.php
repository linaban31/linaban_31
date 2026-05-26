<?php
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(['valid' => false]);
    exit;
}

// Check session expiration (30 minutes)
$time_left = 1800 - (time() - $_SESSION['login_time']);
$valid = $time_left > 0;

echo json_encode([
    'valid' => $valid,
    'time_left' => $time_left
]);
?>