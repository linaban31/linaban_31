<?php
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(['success' => false]);
    exit;
}

// Update session time
$_SESSION['login_time'] = time();

echo json_encode(['success' => true]);
?>