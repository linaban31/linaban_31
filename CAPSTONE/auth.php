<?php
session_start();
require "db.php";

// Handle different actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'signin':
            handleSignIn();
            break;
        case 'signup':
            handleSignUp();
            break;
        case 'forgot':
            handleForgotPassword();
            break;
        case 'verify_questions':
            handleVerifyQuestions();
            break;
    }
}

function handleSignIn() {
    global $pdo;
    
    $username = $_POST['username'];
    $password = $_POST['password'];
    $role     = $_POST['role'];

    // Check if username is temporarily blocked in login_attempts table
    $blockCheck = $pdo->prepare("SELECT * FROM login_attempts WHERE username=? AND block_until > NOW()");
    $blockCheck->execute([$username]);
    $blockResult = $blockCheck->fetch();
    
    if ($blockResult) {
        $remaining = strtotime($blockResult['block_until']) - time();
        $minutes = floor($remaining / 60);
        $seconds = $remaining % 60;
        $_SESSION['message'] = "Username is temporarily blocked. Please wait {$minutes} minute(s) and {$seconds} second(s) before trying again.";
        header("Location: index.php");
        exit;
    }
    
    // Fetch user data including attempts and lockout time
    $sql = $pdo->prepare("SELECT * FROM users WHERE username=? AND role=?");
    $sql->execute([$username, $role]);
    $user = $sql->fetch();

    if ($user) {
        // Check if account is locked in users table
        if ($user['lockout_time'] !== NULL && strtotime($user['lockout_time']) > time()) {
            $remaining = strtotime($user['lockout_time']) - time();
            $minutes = floor($remaining / 60);
            $seconds = $remaining % 60;
            $_SESSION['message'] = "Account is locked. Please wait {$minutes} minute(s) and {$seconds} second(s) before trying again.";
            header("Location: index.php");
            exit;
        }
        
        // Reset lock if time has passed
        if ($user['lockout_time'] !== NULL && strtotime($user['lockout_time']) <= time()) {
            $reset = $pdo->prepare("UPDATE users SET login_attempts=0, lockout_time=NULL WHERE id=?");
            $reset->execute([$user['id']]);
            $user['login_attempts'] = 0;
        }

        // Validate password
        if (password_verify($password, $user['password'])) {
            // Successful login - reset all attempts
            $update = $pdo->prepare("UPDATE users SET login_attempts=0, lockout_time=NULL WHERE id=?");
            $update->execute([$user['id']]);
            
            // Clear login attempts record
            $clearAttempts = $pdo->prepare("DELETE FROM login_attempts WHERE username=?");
            $clearAttempts->execute([$username]);

            // Log successful login
            $logLogin = $pdo->prepare("INSERT INTO login_logs (username, role, status) VALUES (?, ?, 'success')");
            $logLogin->execute([$username, $role]);

            // Set session variables
            $_SESSION['username'] = $username;
            $_SESSION['role'] = $role;
            $_SESSION['logged_in'] = true;
            $_SESSION['login_time'] = time();
            
            // Regenerate session ID to prevent session fixation
            session_regenerate_id(true);
            
            header("Location: dashboard.php");
            exit;
        } else {
            // Log failed login
            $logLogin = $pdo->prepare("INSERT INTO login_logs (username, role, status) VALUES (?, ?, 'failed')");
            $logLogin->execute([$username, $role]);
            
            // Failed login attempt - record in login_attempts table
            $recordAttempt = $pdo->prepare("INSERT INTO login_attempts (username, attempt_time) VALUES (?, NOW())");
            $recordAttempt->execute([$username]);
            
            // Count recent failed attempts for this username
            $countAttempts = $pdo->prepare("SELECT COUNT(*) as attempt_count FROM login_attempts 
                                            WHERE username=? AND attempt_time > DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
            $countAttempts->execute([$username]);
            $attemptData = $countAttempts->fetch();
            $attemptCount = $attemptData['attempt_count'];
            
            if ($attemptCount >= 3) {
                // Block this username for 5 minutes
                $blockUntil = date("Y-m-d H:i:s", strtotime("+5 minutes"));
                $blockUser = $pdo->prepare("INSERT INTO login_attempts (username, attempt_time, block_until) VALUES (?, NOW(), ?)");
                $blockUser->execute([$username, $blockUntil]);
                
                $_SESSION['message'] = "Too many failed attempts. Username blocked for 5 minutes.";
            } else {
                // Also update the legacy system for backward compatibility
                $attempts = $user['login_attempts'] + 1;
                $update = $pdo->prepare("UPDATE users SET login_attempts=? WHERE id=?");
                $update->execute([$attempts, $user['id']]);
                
                $_SESSION['message'] = "Invalid password. {$attemptCount} of 3 attempts used.";
            }
        }
    } else {
        // Log failed login attempt
        $logLogin = $pdo->prepare("INSERT INTO login_logs (username, role, status) VALUES (?, ?, 'failed')");
        $logLogin->execute([$username, $role]);
        
        // Invalid username/role combination - still record the attempt
        $recordAttempt = $pdo->prepare("INSERT INTO login_attempts (username, attempt_time) VALUES (?, NOW())");
        $recordAttempt->execute([$username]);
        
        // Count recent failed attempts for this username
        $countAttempts = $pdo->prepare("SELECT COUNT(*) as attempt_count FROM login_attempts 
                                        WHERE username=? AND attempt_time > DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
        $countAttempts->execute([$username]);
        $attemptData = $countAttempts->fetch();
        $attemptCount = $attemptData['attempt_count'];
        
        if ($attemptCount >= 3) {
            // Block this username for 5 minutes
            $blockUntil = date("Y-m-d H:i:s", strtotime("+5 minutes"));
            $blockUser = $pdo->prepare("INSERT INTO login_attempts (username, attempt_time, block_until) VALUES (?, NOW(), ?)");
            $blockUser->execute([$username, $blockUntil]);
            
            $_SESSION['message'] = "Too many failed attempts. Username blocked for 5 minutes.";
        } else {
            $_SESSION['message'] = "Invalid username or role. {$attemptCount} of 3 attempts used.";
        }
    }
    
    // Redirect to prevent form resubmission on refresh
    header("Location: index.php");
    exit;
}

function handleSignUp() {
    global $pdo;
    
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role     = $_POST['role'];

    $q1 = $_POST['q1'];
    $q2 = $_POST['q2'];
    $q3 = $_POST['q3'];
    $q4 = $_POST['q4'];
    $q5 = $_POST['q5'];

    // Check if username already exists
    $check = $pdo->prepare("SELECT * FROM users WHERE username=?");
    $check->execute([$username]);
    $result = $check->fetch();
    
    if ($result) {
        $_SESSION['message'] = "Error: Username already exists.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO users (username, password, role, q1, q2, q3, q4, q5) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        
        if ($stmt->execute([$username, $password, $role, $q1, $q2, $q3, $q4, $q5])) {
            $_SESSION['message'] = "Account created successfully. You may login now.";
        } else {
            $_SESSION['message'] = "Error: Could not create account. Please try again.";
        }
    }
    
    // Redirect to prevent form resubmission on refresh
    header("Location: index.php");
    exit;
}

function handleForgotPassword() {
    global $pdo;
    
    $username = $_POST['username'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username=?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user) {
        if (
            strtolower(trim($_POST['q1'])) == strtolower(trim($user['q1'])) &&
            strtolower(trim($_POST['q2'])) == strtolower(trim($user['q2'])) &&
            strtolower(trim($_POST['q3'])) == strtolower(trim($user['q3'])) &&
            strtolower(trim($_POST['q4'])) == strtolower(trim($user['q4'])) &&
            strtolower(trim($_POST['q5'])) == strtolower(trim($user['q5']))
        ) {
            $newPassword = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
            $update = $pdo->prepare("UPDATE users SET password=? WHERE username=?");
            
            if ($update->execute([$newPassword, $username])) {
                $_SESSION['message'] = "Password reset successfully!";
            } else {
                $_SESSION['message'] = "Error: Could not reset password. Please try again.";
            }
        } else {
            $_SESSION['message'] = "Security answers do not match.";
        }   
    } else {
        $_SESSION['message'] = "Username not found.";
    }
    
    // Redirect to prevent form resubmission on refresh
    header("Location: index.php");
    exit;
}

function handleVerifyQuestions() {
    global $pdo;
    
    $q1 = strtolower(trim($_POST['q1']));
    $q2 = strtolower(trim($_POST['q2']));
    $q3 = strtolower(trim($_POST['q3']));
    $q4 = strtolower(trim($_POST['q4']));
    $q5 = strtolower(trim($_POST['q5']));
    
    // Find all users with matching security answers
    $stmt = $pdo->prepare("SELECT username, role FROM users WHERE LOWER(TRIM(q1)) = ? AND LOWER(TRIM(q2)) = ? AND LOWER(TRIM(q3)) = ? AND LOWER(TRIM(q4)) = ? AND LOWER(TRIM(q5)) = ?");
    $stmt->execute([$q1, $q2, $q3, $q4, $q5]);
    $accounts = $stmt->fetchAll();
    
    if (count($accounts) > 0) {
        echo json_encode([
            'success' => true,
            'accounts' => $accounts
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'No accounts found with these security answers.'
        ]);
    }
    exit;
}
?>