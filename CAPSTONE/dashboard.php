<?php
// Start output buffering to allow header() calls from included modules
ob_start();

session_start();
require "db.php";

// Security check - prevent direct access without login
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: index.php");
    exit;
}

// Check session expiration (30 minutes)
if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time'] > 1800)) {
    session_unset();
    session_destroy();
    header("Location: index.php?expired=1");
    exit;
}

// Update session time on activity
$_SESSION['login_time'] = time();

// Get user info
$username = $_SESSION['username'];
$role = $_SESSION['role']; // 'admin' or 'staff'

// Get current user profile data
$current_user = null;
try {
    $stmt = $pdo->prepare("SELECT id, username, profile_picture FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $current_user = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Handle error gracefully
    $current_user = ['id' => 0, 'username' => $username, 'profile_picture' => null];
}

// Default module
$module = isset($_GET['module']) ? $_GET['module'] : 'dashboard';

// Define allowed modules
$allowed_modules = [
    'dashboard',      // dashboard.php
    'resident',      // resident.php
    'household',      // household.php
    'usermanagement', // usermanagement.php (Admin Only)
    'certificate',    // certificate.php
    'id_generation',  // id_generation.php
    'barangay_officials', // barangay_officials.php
    'blotter_record', // blotter_record.php
    'settings',       // settings.php
    'backup_restore'  // backup_restore.php (Admin Only)
];

// Validate requested module
if (!in_array($module, $allowed_modules)) {
    $module = 'dashboard';
}

// Restrict admin-only modules
$admin_only_modules = ['usermanagement', 'backup_restore'];
if (in_array($module, $admin_only_modules) && $role !== 'admin') {
    $module = 'dashboard';
}

// Check if current module is in information dropdown
$info_modules = ['resident', 'household', 'blotter_record'];
$is_info_active = in_array($module, $info_modules);

// Dashboard Statistics (only load when on dashboard module)
if ($module === 'dashboard') {
    try {
        // Check if database connection exists
        if (!isset($pdo)) {
            throw new Exception("Database connection not available");
        }

        // Get total residents count
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM residents");
        $total_residents = $stmt->fetch()['total'] ?? 0;

        // Get total users count
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
        $total_users = $stmt->fetch()['total'] ?? 0;

        // Get total login attempts this month
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM login_attempts WHERE MONTH(attempt_time) = MONTH(CURDATE()) AND YEAR(attempt_time) = YEAR(CURDATE())");
        $monthly_login_attempts = $stmt->fetch()['total'] ?? 0;

        // Get successful logins this month
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM login_logs WHERE status = 'success' AND MONTH(timestamp) = MONTH(CURDATE()) AND YEAR(timestamp) = YEAR(CURDATE())");
        $monthly_successful_logins = $stmt->fetch()['total'] ?? 0;

        // Get recent login attempts (last 5)
        $stmt = $pdo->query("SELECT username, attempt_time as activity_time, 'Login Attempt' as activity_type FROM login_attempts ORDER BY attempt_time DESC LIMIT 5");
        $recent_activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get population by age groups (based on your residents table structure)
        $stmt = $pdo->query("
            SELECT 
                SUM(CASE WHEN TIMESTAMPDIFF(YEAR, dob, CURDATE()) < 18 THEN 1 ELSE 0 END) as minors,
                SUM(CASE WHEN TIMESTAMPDIFF(YEAR, dob, CURDATE()) BETWEEN 18 AND 59 THEN 1 ELSE 0 END) as adults,
                SUM(CASE WHEN TIMESTAMPDIFF(YEAR, dob, CURDATE()) >= 60 THEN 1 ELSE 0 END) as seniors
            FROM residents
        ");
        $age_groups = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Handle null values
        if (!$age_groups || ($age_groups['minors'] === null && $age_groups['adults'] === null && $age_groups['seniors'] === null)) {
            $age_groups = ['minors' => 0, 'adults' => 0, 'seniors' => 0];
        }

    } catch (Exception $e) {
        // Handle database errors gracefully
        $total_residents = 0;
        $total_users = 0;
        $monthly_login_attempts = 0;
        $monthly_successful_logins = 0;
        $recent_activities = [];
        $age_groups = ['minors' => 0, 'adults' => 0, 'seniors' => 0];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= ucfirst(str_replace('_', ' ', $module)); ?> - Barangay Bahay System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="dashboard.css">
    <style>
        /* Dashboard specific styles */
        .dashboard-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-left: 4px solid;
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card.residents { border-left-color: #3498db; }
        .stat-card.users { border-left-color: #e74c3c; }
        .stat-card.login-attempts { border-left-color: #2ecc71; }
        .stat-card.successful-logins { border-left-color: #f39c12; }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .stat-title {
            color: #7f8c8d;
            font-size: 14px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .stat-icon {
            font-size: 24px;
            opacity: 0.8;
        }

        .stat-icon.residents { color: #3498db; }
        .stat-icon.users { color: #e74c3c; }
        .stat-icon.login-attempts { color: #2ecc71; }
        .stat-icon.successful-logins { color: #f39c12; }

        .stat-number {
            font-size: 36px;
            font-weight: bold;
            color: #2c3e50;
            line-height: 1;
        }

        .dashboard-content {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
            margin-top: 30px;
        }

        .dashboard-section {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .section-title {
            font-size: 18px;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #ecf0f1;
        }

        .age-group-stats {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
        }

        .age-group {
            text-align: center;
            flex: 1;
        }

        .age-number {
            font-size: 28px;
            font-weight: bold;
            color: #3498db;
        }

        .age-label {
            color: #7f8c8d;
            font-size: 14px;
            margin-top: 5px;
        }

        .recent-list {
            list-style: none;
            padding: 0;
        }

        .recent-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #ecf0f1;
        }

        .recent-item:last-child {
            border-bottom: none;
        }

        .activity-type {
            font-weight: 600;
            color: #2c3e50;
        }

        .username {
            color: #7f8c8d;
            font-size: 14px;
        }

        .activity-time {
            color: #95a5a6;
            font-size: 12px;
        }

        .welcome-message {
            background: linear-gradient(135deg, #44528d 0%, #d35ec4 100%);
            color: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            text-align: center;
        }

        .welcome-message h2 {
            margin: 0 0 10px 0;
            font-size: 28px;
        }

        .welcome-message p {
            margin: 0;
            opacity: 0.9;
        }

        .no-data {
            text-align: center;
            color: #95a5a6;
            font-style: italic;
            padding: 20px;
        }

        @media (max-width: 768px) {
            .dashboard-content {
                grid-template-columns: 1fr;
            }
            
            .dashboard-stats {
                grid-template-columns: 1fr;
            }
        }

        /* Profile Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.5);
            animation: fadeIn 0.3s;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal-content {
            background-color: #fefefe;
            margin: 5% auto;
            padding: 30px;
            border: none;
            border-radius: 10px;
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 4px 20px rgba(0,0,0,0.3);
            animation: slideIn 0.3s;
        }

        @keyframes slideIn {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .modal-content h2 {
            margin: 0 0 25px 0;
            color: #2c3e50;
            font-size: 24px;
            border-bottom: 2px solid #ecf0f1;
            padding-bottom: 10px;
        }

        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            line-height: 1;
            margin-top: -5px;
        }

        .close:hover,
        .close:focus {
            color: #e74c3c;
            text-decoration: none;
            cursor: pointer;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #2c3e50;
            font-weight: 600;
        }

        .form-group input[type="text"],
        .form-group input[type="password"] {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s ease;
            box-sizing: border-box;
        }

        .form-group input[type="text"]:focus,
        .form-group input[type="password"]:focus {
            outline: none;
            border-color: #3498db;
        }

        .profile-picture-upload {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 15px;
        }

        .current-picture {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            overflow: hidden;
            border: 3px solid #e0e0e0;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #f8f9fa;
        }

        .current-picture img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .default-avatar {
            font-size: 24px;
            font-weight: bold;
            color: #7f8c8d;
        }

        .upload-controls {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .image-preview {
            margin-top: 15px;
            text-align: center;
        }

        .image-preview img {
            max-width: 200px;
            max-height: 200px;
            border-radius: 8px;
            border: 2px solid #e0e0e0;
        }

        .password-input {
            position: relative;
        }

        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #7f8c8d;
            transition: color 0.3s ease;
        }

        .toggle-password:hover {
            color: #2c3e50;
        }

        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e0e0e0;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background-color: #3498db;
            color: white;
        }

        .btn-primary:hover {
            background-color: #2980b9;
            transform: translateY(-1px);
        }

        .btn-secondary {
            background-color: #95a5a6;
            color: white;
        }

        .btn-secondary:hover {
            background-color: #7f8c8d;
        }

        .btn-danger {
            background-color: #e74c3c;
            color: white;
        }

        .btn-danger:hover {
            background-color: #c0392b;
        }

        /* Loading and success states */
        .loading {
            opacity: 0.7;
            pointer-events: none;
        }

        .success-message {
            background-color: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
        }

        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
        }

        /* Dropdown Menu Styles */
        .dropdown {
            position: relative;
        }

        .dropdown-toggle {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .dropdown-icon {
            font-size: 12px;
            transition: transform 0.3s ease;
        }

        .dropdown.active .dropdown-icon {
            transform: rotate(180deg);
        }

        .dropdown-menu {
            display: none;
            position: static;
            list-style: none;
            padding: 0;
            margin: 5px 0 5px 20px;
            background: rgba(0, 0, 0, 0.02);
            border-radius: 8px;
            overflow: hidden;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .dropdown.active .dropdown-menu {
            display: block;
        }

        .dropdown-item {
            margin: 0;
        }

        .dropdown-link {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 20px;
            color: #5d6d7e;
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
            font-size: 14px;
        }

        .dropdown-link:hover {
            background: rgba(52, 152, 219, 0.1);
            color: #3498db;
            padding-left: 25px;
        }

        .dropdown-link.active {
            background: rgba(52, 152, 219, 0.15);
            color: #3498db;
            border-left-color: #3498db;
            font-weight: 600;
        }

        .dropdown-link i {
            width: 20px;
            text-align: center;
            font-size: 14px;
        }

        /* Adjust main menu items when dropdown is active */
        .dropdown.active > .menu-link {
            background: rgba(52, 152, 219, 0.1);
            color: #3498db;
            border-left-color: #3498db;
        }

        /* Sidebar bottom section styles */
        .sidebar-bottom {
            margin-top: auto;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-bottom .menu-item {
            margin: 5px 0;
        }

        .sidebar-bottom .menu-link {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 20px;
            color: #fff;
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }

        .sidebar-bottom .menu-link:hover {
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
        }

        .sidebar-bottom .menu-link.active {
            background: rgba(255, 255, 255, 0.15);
            color: #fff;
            border-left-color: #3498db;
        }

        .sidebar-bottom .logout-btn {
            width: 100%;
            text-align: left;
            padding: 12px 20px;
            background: transparent;
            border: none;
            color: #fff;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }

        .sidebar-bottom .logout-btn:hover {
            background: rgba(231, 76, 60, 0.2);
            color: #e74c3c;
        }

        /* Header settings button */
        .settings-btn {
            background: transparent;
            border: none;
            color: #fff;
            cursor: pointer;
            font-size: 18px;
            padding: 8px;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .settings-btn:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: rotate(30deg);
        }

        @media (max-width: 600px) {
            .modal-content {
                margin: 10px;
                width: calc(100% - 20px);
                padding: 20px;
            }

            .profile-picture-upload {
                flex-direction: column;
                text-align: center;
            }

            .form-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-content">
            <img src="images/logo2.png" alt="System Logo" class="logo">
            <h1>BARANGAY BAHAY DOCUMENT ISSUANCE AND INFORMATION SYSTEM</h2>
</h1>
        </div>
        <div class="profile-section">
            <div class="user-welcome">
                <p>Welcome, <strong><?= htmlspecialchars($username) ?></strong></p>
                <p>Role: <strong><?= ucfirst($role) ?></strong></p>
            </div>
            <div class="user-avatar" id="profileTrigger" style="cursor: pointer;" title="Click to edit profile">
                <?php if ($current_user && $current_user['profile_picture'] && file_exists($current_user['profile_picture'])): ?>
                    <img src="<?= htmlspecialchars($current_user['profile_picture']) ?>" alt="Profile Picture" style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover;">
                <?php else: ?>
                    <?= strtoupper(substr($username, 0, 1)) ?>
                <?php endif; ?>
            </div>
            <!-- Settings button (icon only) in header -->
            <a href="?module=settings" class="settings-btn" title="Settings">
                <i class="fas fa-cog"></i>
            </a>
        </div>
    </header>

    <!-- Main Container -->
    <div class="main-container">
        <!-- Sidebar Navigation -->
        <aside class="sidebar">
            <ul class="sidebar-menu">
                <li class="menu-item">
                    <a href="?module=dashboard" class="menu-link <?= $module === 'dashboard' ? 'active' : '' ?>">
                        <i class="fas fa-tachometer-alt"></i> DASHBOARD
                    </a>
                </li>
                
                <!-- Information Dropdown Menu -->
                <li class="menu-item dropdown <?= $is_info_active ? 'active' : '' ?>">
                    <a href="#" class="menu-link dropdown-toggle <?= $is_info_active ? 'active' : '' ?>">
                        <i class="fas fa-info-circle"></i> INFORMATION <i class="fas fa-chevron-down dropdown-icon"></i>
                    </a>
                    <ul class="dropdown-menu">
                        <li class="dropdown-item">
                            <a href="?module=resident" class="dropdown-link <?= $module === 'resident' ? 'active' : '' ?>">
                                <i class="fas fa-users"></i> RESIDENT
                            </a>
                        </li>
                        <li class="dropdown-item">
                            <a href="?module=household" class="dropdown-link <?= $module === 'household' ? 'active' : '' ?>">
                                <i class="fas fa-home"></i> HOUSEHOLD
                            </a>
                        </li>
                        <li class="dropdown-item">
                            <a href="?module=blotter_record" class="dropdown-link <?= $module === 'blotter_record' ? 'active' : '' ?>">
                                <i class="fas fa-clipboard-list"></i> BLOTTER RECORD
                            </a>
                        </li>
                    </ul>
                </li>
                
                <li class="menu-item">
                    <a href="?module=certificate" class="menu-link <?= $module === 'certificate' ? 'active' : '' ?>">
                        <i class="fas fa-file"></i> ISSUANCE
                    </a>
                </li>
                <li class="menu-item">
                    <a href="?module=id_generation" class="menu-link <?= $module === 'id_generation' ? 'active' : '' ?>">
                        <i class="fas fa-user-tie"></i> ID GENERATION
                    </a>
                </li>
                
                <?php if ($role === 'admin'): ?>
                <li class="menu-item">
                    <a href="?module=usermanagement" class="menu-link <?= $module === 'usermanagement' ? 'active' : '' ?>">
                        <i class="fas fa-user-cog"></i> USER
                    </a>
                </li>
                <?php endif; ?>
            </ul>

            <!-- Bottom section of sidebar -->
            <div class="sidebar-bottom">
                <!-- Logout button at the bottom of sidebar -->
                <form method="POST" action="logout.php" style="margin: 0;">
                    <button type="submit" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i> LOGOUT
                    </button>
                </form>
            </div>
        </aside>

        <!-- Content Area -->
        <main class="content">
            <div class="module-header">
            </div>

            <!-- Load module content dynamically -->
            <div class="module-content">
                <?php if ($module === 'dashboard'): ?>
                    <!-- Dashboard Content -->
                    <div class="welcome-message">
                        <h2>Welcome to Barangay Bahay System</h2>
                        <p>Manage residents, households, certificates, and barangay records efficiently</p>
                    </div>

                    <!-- Statistics Cards -->
                    <div class="dashboard-stats">
                        <div class="stat-card residents">
                            <div class="stat-header">
                                <div class="stat-title">Total Residents</div>
                                <i class="fas fa-users stat-icon residents"></i>
                            </div>
                            <div class="stat-number"><?= number_format($total_residents) ?></div>
                        </div>

                        <div class="stat-card users">
                            <div class="stat-header">
                                <div class="stat-title">Total Users</div>
                                <i class="fas fa-user-cog stat-icon users"></i>
                            </div>
                            <div class="stat-number"><?= number_format($total_users) ?></div>
                        </div>

                        <div class="stat-card login-attempts">
                            <div class="stat-header">
                                <div class="stat-title">Login Attempts (This Month)</div>
                                <i class="fas fa-sign-in-alt stat-icon login-attempts"></i>
                            </div>
                            <div class="stat-number"><?= number_format($monthly_login_attempts) ?></div>
                        </div>

                        <div class="stat-card successful-logins">
                            <div class="stat-header">
                                <div class="stat-title">Successful Logins (This Month)</div>
                                <i class="fas fa-check-circle stat-icon successful-logins"></i>
                            </div>
                            <div class="stat-number"><?= number_format($monthly_successful_logins) ?></div>
                        </div>
                    </div>

                    <!-- Dashboard Content Sections -->
                    <div class="dashboard-content">
                        <!-- Population Demographics -->
                        <div class="dashboard-section">
                            <h3 class="section-title">Population Demographics</h3>
                            <p>Breakdown of residents by age groups</p>
                            
                            <div class="age-group-stats">
                                <div class="age-group">
                                    <div class="age-number"><?= number_format($age_groups['minors']) ?></div>
                                    <div class="age-label">Minors (0-17)</div>
                                </div>
                                <div class="age-group">
                                    <div class="age-number"><?= number_format($age_groups['adults']) ?></div>
                                    <div class="age-label">Adults (18-59)</div>
                                </div>
                                <div class="age-group">
                                    <div class="age-number"><?= number_format($age_groups['seniors']) ?></div>
                                    <div class="age-label">Seniors (60+)</div>
                                </div>
                            </div>
                        </div>

                        <!-- Recent Activities -->
                        <div class="dashboard-section">
                            <h3 class="section-title">Recent Login Activities</h3>
                            
                            <?php if (!empty($recent_activities)): ?>
                                <ul class="recent-list">
                                    <?php foreach ($recent_activities as $activity): ?>
                                        <li class="recent-item">
                                            <div>
                                                <div class="activity-type"><?= htmlspecialchars($activity['activity_type']) ?></div>
                                                <div class="username">User: <?= htmlspecialchars($activity['username']) ?></div>
                                            </div>
                                            <div class="activity-time"><?= date('M d, Y H:i', strtotime($activity['activity_time'])) ?></div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <div class="no-data">No recent login activities</div>
                            <?php endif; ?>
                        </div>
                    </div>

                <?php else: ?>
                    <!-- Other modules -->
                    <?php
                    $module_file = "modules/" . $module . ".php";

                    if (file_exists($module_file)) {
                        include($module_file);
                    } else {
                        echo "<div class='alert alert-info'>Module content is being developed.</div>";
                    }
                    ?>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Profile Modal -->
    <div id="profileModal" class="modal">
        <div class="modal-content">
            <span class="close" id="closeProfileModal">&times;</span>
            <h2><i class="fas fa-user-edit"></i> Edit Profile</h2>
            
            <form id="profileForm" enctype="multipart/form-data">
                <!-- Profile Picture Section -->
                <div class="form-group">
                    <label for="profilePicture">Profile Picture</label>
                    <div class="profile-picture-upload">
                        <div class="current-picture">
                            <?php if ($current_user && $current_user['profile_picture'] && file_exists($current_user['profile_picture'])): ?>
                                <img id="currentProfilePic" src="<?= htmlspecialchars($current_user['profile_picture']) ?>" alt="Current Profile Picture">
                            <?php else: ?>
                                <div id="currentProfilePic" class="default-avatar"><?= strtoupper(substr($username, 0, 1)) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="upload-controls">
                            <input type="file" id="profilePicture" name="profile_picture" accept="image/*" style="display: none;">
                            <button type="button" id="uploadBtn" class="btn btn-secondary">
                                <i class="fas fa-camera"></i> Change Picture
                            </button>
                            <button type="button" id="removeBtn" class="btn btn-danger" style="display: none;">
                                <i class="fas fa-trash"></i> Remove
                            </button>
                        </div>
                    </div>
                    <div class="image-preview" id="imagePreview" style="display: none;">
                        <img id="previewImg" src="" alt="Preview">
                    </div>
                </div>

                <!-- Username Section -->
                <div class="form-group">
                    <label for="newUsername">Username</label>
                    <input type="text" id="newUsername" name="username" value="<?= htmlspecialchars($current_user['username'] ?? $username) ?>" required>
                </div>

                <!-- Password Section -->
                <div class="form-group">
                    <label for="currentPassword">Current Password</label>
                    <div class="password-input">
                        <input type="password" id="currentPassword" name="current_password" placeholder="Enter current password to change">
                        <span class="toggle-password" onclick="togglePassword('currentPassword')">
                            <i class="fas fa-eye"></i>
                        </span>
                    </div>
                </div>

                <div class="form-group">
                    <label for="newPassword">New Password</label>
                    <div class="password-input">
                        <input type="password" id="newPassword" name="new_password" placeholder="Leave blank to keep current password">
                        <span class="toggle-password" onclick="togglePassword('newPassword')">
                            <i class="fas fa-eye"></i>
                        </span>
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirmPassword">Confirm New Password</label>
                    <div class="password-input">
                        <input type="password" id="confirmPassword" name="confirm_password" placeholder="Confirm new password">
                        <span class="toggle-password" onclick="togglePassword('confirmPassword')">
                            <i class="fas fa-eye"></i>
                        </span>
                    </div>
                </div>

                <!-- Form Actions -->
                <div class="form-actions">
                    <button type="button" id="cancelBtn" class="btn btn-secondary">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="dashboard.js"></script>
    <script>
        // Dropdown functionality
        document.addEventListener('DOMContentLoaded', function() {
            const dropdowns = document.querySelectorAll('.dropdown');
            
            dropdowns.forEach(dropdown => {
                const toggle = dropdown.querySelector('.dropdown-toggle');
                
                toggle.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    
                    // Close other dropdowns
                    dropdowns.forEach(other => {
                        if (other !== dropdown) {
                            other.classList.remove('active');
                        }
                    });
                    
                    // Toggle current dropdown
                    dropdown.classList.toggle('active');
                });
            });
            
            // Close dropdowns when clicking outside
            document.addEventListener('click', function(e) {
                if (!e.target.closest('.dropdown')) {
                    dropdowns.forEach(dropdown => {
                        dropdown.classList.remove('active');
                    });
                }
            });
            
            // Close dropdowns when clicking on a dropdown item
            document.querySelectorAll('.dropdown-link').forEach(link => {
                link.addEventListener('click', function() {
                    dropdowns.forEach(dropdown => {
                        dropdown.classList.remove('active');
                    });
                });
            });
        });

        // Password toggle function (if not already in dashboard.js)
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const icon = input.nextElementSibling.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        // Profile modal functionality
        document.addEventListener('DOMContentLoaded', function() {
            const profileTrigger = document.getElementById('profileTrigger');
            const profileModal = document.getElementById('profileModal');
            const closeModal = document.getElementById('closeProfileModal');
            const cancelBtn = document.getElementById('cancelBtn');
            const uploadBtn = document.getElementById('uploadBtn');
            const profilePicture = document.getElementById('profilePicture');
            const removeBtn = document.getElementById('removeBtn');
            const imagePreview = document.getElementById('imagePreview');
            const previewImg = document.getElementById('previewImg');
            const currentProfilePic = document.getElementById('currentProfilePic');

            // Open modal
            profileTrigger.addEventListener('click', function() {
                profileModal.style.display = 'block';
            });

            // Close modal
            function closeProfileModal() {
                profileModal.style.display = 'none';
                // Reset form preview
                profilePicture.value = '';
                imagePreview.style.display = 'none';
                previewImg.src = '';
                removeBtn.style.display = 'none';
            }

            closeModal.addEventListener('click', closeProfileModal);
            cancelBtn.addEventListener('click', closeProfileModal);

            // Close modal when clicking outside
            window.addEventListener('click', function(event) {
                if (event.target === profileModal) {
                    closeProfileModal();
                }
            });

            // Trigger file input click
            uploadBtn.addEventListener('click', function() {
                profilePicture.click();
            });

            // Handle file selection
            profilePicture.addEventListener('change', function() {
                const file = this.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        previewImg.src = e.target.result;
                        imagePreview.style.display = 'block';
                        removeBtn.style.display = 'inline-flex';
                    }
                    reader.readAsDataURL(file);
                }
            });

            // Remove picture
            removeBtn.addEventListener('click', function() {
                profilePicture.value = '';
                imagePreview.style.display = 'none';
                previewImg.src = '';
                this.style.display = 'none';
            });

            // Form submission (you'll need to implement AJAX for this)
            document.getElementById('profileForm').addEventListener('submit', function(e) {
                e.preventDefault();
                // Implement AJAX call to update profile
                alert('Profile update functionality to be implemented with AJAX');
                // closeProfileModal();
            });
        });
    </script>
</body>
</html>
<?php
// Flush output buffer at the end
ob_end_flush();
?>