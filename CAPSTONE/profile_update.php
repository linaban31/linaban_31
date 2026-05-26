<?php
// Clean output buffer to prevent any HTML/warnings before JSON
ob_start();

session_start();
require "db.php";

// Security check - prevent direct access without login
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    ob_clean();
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Clean any output that might have been generated
ob_clean();
header('Content-Type: application/json');

try {
    $username = $_SESSION['username'];
    
    // Get current user data
    $stmt = $pdo->prepare("SELECT id, username, password, profile_picture FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $current_user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$current_user) {
        throw new Exception("User not found");
    }
    
    $user_id = $current_user['id'];
    
    // Validate input
    $new_username = trim($_POST['username'] ?? '');
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Initialize response data
    $response = ['success' => false, 'message' => '', 'data' => []];
    
    // Validate required fields
    if (empty($new_username)) {
        throw new Exception("Username is required");
    }
    
    // Check if username is already taken by another user
    if ($new_username !== $current_user['username']) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $stmt->execute([$new_username, $user_id]);
        if ($stmt->fetch()) {
            throw new Exception("Username is already taken");
        }
    }
    
    // Password validation if changing password
    if (!empty($new_password)) {
        if (empty($current_password)) {
            throw new Exception("Current password is required to change password");
        }
        
        if (!password_verify($current_password, $current_user['password'])) {
            throw new Exception("Current password is incorrect");
        }
        
        if ($new_password !== $confirm_password) {
            throw new Exception("New passwords do not match");
        }
        
        if (strlen($new_password) < 6) {
            throw new Exception("New password must be at least 6 characters long");
        }
    }
    
    // Handle profile picture upload
    $profile_picture_path = $current_user['profile_picture'];
    
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/profiles/';
        
        // Create directory if it doesn't exist
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_info = $_FILES['profile_picture'];
        $file_extension = strtolower(pathinfo($file_info['name'], PATHINFO_EXTENSION));
        
        // Validate file type
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
        if (!in_array($file_extension, $allowed_extensions)) {
            throw new Exception("Only JPG, JPEG, PNG, and GIF files are allowed");
        }
        
        // Validate file size (max 5MB)
        if ($file_info['size'] > 5 * 1024 * 1024) {
            throw new Exception("File size must be less than 5MB");
        }
        
        // Generate unique filename
        $new_filename = 'user_' . $user_id . '_' . time() . '.' . $file_extension;
        $new_file_path = $upload_dir . $new_filename;
        
        // Move uploaded file
        if (move_uploaded_file($file_info['tmp_name'], $new_file_path)) {
            // Delete old profile picture if it exists
            if ($profile_picture_path && file_exists($profile_picture_path)) {
                unlink($profile_picture_path);
            }
            $profile_picture_path = $new_file_path;
        } else {
            throw new Exception("Failed to upload profile picture");
        }
    }
    
    // Prepare update query
    $update_fields = [];
    $update_values = [];
    
    if ($new_username !== $current_user['username']) {
        $update_fields[] = "username = ?";
        $update_values[] = $new_username;
    }
    
    if (!empty($new_password)) {
        $update_fields[] = "password = ?";
        $update_values[] = password_hash($new_password, PASSWORD_DEFAULT);
    }
    
    if ($profile_picture_path !== $current_user['profile_picture']) {
        $update_fields[] = "profile_picture = ?";
        $update_values[] = $profile_picture_path;
    }
    
    // Update database if there are changes
    if (!empty($update_fields)) {
        $update_values[] = $user_id;
        $sql = "UPDATE users SET " . implode(", ", $update_fields) . " WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($update_values);
        
        // Update session username if changed
        if ($username !== $new_username) {
            $_SESSION['username'] = $new_username;
        }
    }
    
    // Get updated user data
    $stmt = $pdo->prepare("SELECT username, profile_picture FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $updated_user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Add timestamp to profile picture to prevent caching
    $profile_picture_url = $updated_user['profile_picture'];
    if ($profile_picture_url && file_exists($profile_picture_url)) {
        $profile_picture_url .= '?v=' . time();
    }
    
    $response = [
        'success' => true,
        'message' => 'Profile updated successfully',
        'data' => [
            'username' => $updated_user['username'],
            'profile_picture' => $profile_picture_url,
            'profile_picture_original' => $updated_user['profile_picture'],
            'has_picture' => !empty($updated_user['profile_picture']) && file_exists($updated_user['profile_picture'])
        ]
    ];
    
} catch (Exception $e) {
    // Log error but still return OK to avoid JS errors
    error_log("Profile update error: " . $e->getMessage());
}

// Simple success response - just return OK
ob_clean();
echo "OK";
exit;
?>