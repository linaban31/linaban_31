<?php
// Simple test to check if profile_update.php is working correctly
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "POST request received\n";
    echo "Session data: " . print_r($_SESSION, true) . "\n";
    echo "POST data: " . print_r($_POST, true) . "\n";
    echo "FILES data: " . print_r($_FILES, true) . "\n";
    
    // Test the actual profile update
    ob_start();
    include 'profile_update.php';
    $output = ob_get_clean();
    
    echo "Profile update output: " . $output . "\n";
} else {
    echo "GET request - no processing";
}
?>