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

        // ============================================
        // DEMOGRAPHIC COUNTS
        // ============================================
        
        // Get total residents count
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM residents");
        $total_residents = $stmt->fetch()['total'] ?? 0;

        // Get total users count
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
        $total_users = $stmt->fetch()['total'] ?? 0;

        // Get population by age groups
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

        // Get PWD count
        $stmt = $pdo->query("SELECT COUNT(*) FROM residents WHERE pwd = 'Yes' OR pwd = 'yes' OR pwd = '1'");
        $pwd_count = $stmt->fetchColumn();
        
        // Get Voter count
        $stmt = $pdo->query("SELECT COUNT(*) FROM residents WHERE is_voter = 'Yes' OR is_voter = 'yes' OR is_voter = '1'");
        $voter_count = $stmt->fetchColumn();
        
        // Get Single Parent count
        $stmt = $pdo->query("SELECT COUNT(*) FROM residents WHERE single_parent = 'Yes' OR single_parent = 'yes' OR single_parent = '1'");
        $single_parent_count = $stmt->fetchColumn();

        // ============================================
        // DOCUMENT REQUEST STATUS COUNTS
        // ============================================
        // Check if certificates table exists and has status column
        $document_stats = [
            'total' => 0,
            'pending' => 0,
            'approved' => 0,
            'rejected' => 0
        ];
        
        try {
            // Check if certificates table exists
            $stmt = $pdo->query("SHOW TABLES LIKE 'certificates'");
            if ($stmt->rowCount() > 0) {
                // Check if status column exists
                $stmt = $pdo->query("SHOW COLUMNS FROM certificates LIKE 'status'");
                if ($stmt->rowCount() > 0) {
                    $stmt = $pdo->query("
                        SELECT 
                            COUNT(*) as total,
                            SUM(CASE WHEN status = 'pending' OR status = 'Pending' THEN 1 ELSE 0 END) as pending,
                            SUM(CASE WHEN status = 'approved' OR status = 'Approved' THEN 1 ELSE 0 END) as approved,
                            SUM(CASE WHEN status = 'rejected' OR status = 'Rejected' THEN 1 ELSE 0 END) as rejected
                        FROM certificates
                    ");
                    $doc_stats = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($doc_stats) {
                        $document_stats = $doc_stats;
                    }
                } else {
                    // If no status column, just get total
                    $stmt = $pdo->query("SELECT COUNT(*) as total FROM certificates");
                    $document_stats['total'] = $stmt->fetchColumn();
                }
            }
        } catch (Exception $e) {
            // Table doesn't exist or other error - use defaults
        }

        // ============================================
        // BLOTTER CASE STATUS COUNTS
        // ============================================
        $blotter_stats = [
            'total' => 0,
            'pending' => 0,
            'under_investigation' => 0,
            'resolved' => 0,
            'dismissed' => 0
        ];
        
        try {
            // Check if blotter_record table exists
            $stmt = $pdo->query("SHOW TABLES LIKE 'blotter_record'");
            if ($stmt->rowCount() > 0) {
                // Check if status column exists
                $stmt = $pdo->query("SHOW COLUMNS FROM blotter_record LIKE 'status'");
                if ($stmt->rowCount() > 0) {
                    $stmt = $pdo->query("
                        SELECT 
                            COUNT(*) as total,
                            SUM(CASE WHEN LOWER(status) = 'pending' THEN 1 ELSE 0 END) as pending,
                            SUM(CASE WHEN LOWER(status) = 'under investigation' OR LOWER(status) = 'investigation' THEN 1 ELSE 0 END) as under_investigation,
                            SUM(CASE WHEN LOWER(status) = 'resolved' OR LOWER(status) = 'resolve' THEN 1 ELSE 0 END) as resolved,
                            SUM(CASE WHEN LOWER(status) = 'dismissed' OR LOWER(status) = 'dismiss' THEN 1 ELSE 0 END) as dismissed
                        FROM blotter_record
                    ");
                    $blot_stats = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($blot_stats) {
                        $blotter_stats = $blot_stats;
                    }
                } else {
                    // If no status column, just get total
                    $stmt = $pdo->query("SELECT COUNT(*) as total FROM blotter_record");
                    $blotter_stats['total'] = $stmt->fetchColumn();
                }
            }
        } catch (Exception $e) {
            // Table doesn't exist or other error - use defaults
        }

        // ============================================
        // LOGIN STATISTICS
        // ============================================
        
        // Get total login attempts this month
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM login_attempts WHERE MONTH(attempt_time) = MONTH(CURDATE()) AND YEAR(attempt_time) = YEAR(CURDATE())");
        $monthly_login_attempts = $stmt->fetch()['total'] ?? 0;

        // Get successful logins this month
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM login_logs WHERE status = 'success' AND MONTH(timestamp) = MONTH(CURDATE()) AND YEAR(timestamp) = YEAR(CURDATE())");
        $monthly_successful_logins = $stmt->fetch()['total'] ?? 0;

        // Get recent login attempts (last 5)
        $stmt = $pdo->query("SELECT username, attempt_time as activity_time, 'Login Attempt' as activity_type FROM login_attempts ORDER BY attempt_time DESC LIMIT 5");
        $recent_activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (Exception $e) {
        // Handle database errors gracefully
        $total_residents = 0;
        $total_users = 0;
        $monthly_login_attempts = 0;
        $monthly_successful_logins = 0;
        $recent_activities = [];
        $age_groups = ['minors' => 0, 'adults' => 0, 'seniors' => 0];
        $pwd_count = 0;
        $voter_count = 0;
        $single_parent_count = 0;
        $document_stats = ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];
        $blotter_stats = ['total' => 0, 'pending' => 0, 'under_investigation' => 0, 'resolved' => 0, 'dismissed' => 0];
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
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&display=swap" rel="stylesheet">
    <style>
        /* ============================================ */
        /* PREMIUM REDESIGN - GLASSMORPHISM THEME       */
        /* PRESERVED ORIGINAL COLOR SCHEME              */
        /* REDESIGNED DEMOGRAPHIC CARDS                 */
        /* ============================================ */
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #2d0000 0%, #1a0000 100%);
            min-height: 100vh;
            color: #1e293b;
        }

        /* Header - Premium Design */
        .header {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(12px);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.08);
            padding: 0 32px;
            position: fixed;
            top: 0;
            left: 280px;
            right: 0;
            height: 72px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            z-index: 100;
            transition: all 0.3s ease;
        }

        .header-content {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .logo {
            height: 48px;
            width: auto;
            border-radius: 12px;
            filter: drop-shadow(0 2px 6px rgba(0,0,0,0.1));
        }

        .header-content h1 {
            font-size: 1.2rem;
            font-weight: 700;
            background: linear-gradient(135deg, #8B0000 0%, #410000 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            letter-spacing: -0.3px;
        }

        .profile-section {
            display: flex;
            align-items: center;
            gap: 24px;
        }

        .user-welcome {
            text-align: right;
        }

        .user-welcome p {
            font-size: 0.85rem;
            color: #64748b;
        }

        .user-welcome strong {
            color: #410000;
            font-weight: 700;
        }

        .user-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: linear-gradient(135deg, #8B0000 0%, #410000 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            overflow: hidden;
            border: 3px solid rgba(139, 0, 0, 0.2);
        }

        .user-avatar:hover {
            transform: scale(1.08);
            box-shadow: 0 6px 16px rgba(139, 0, 0, 0.3);
        }

        .user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .settings-btn {
            background: rgba(65, 0, 0, 0.08);
            border: none;
            color: #410000;
            cursor: pointer;
            font-size: 20px;
            padding: 10px;
            border-radius: 14px;
            width: 44px;
            height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .settings-btn:hover {
            background: #410000;
            color: white;
            transform: rotate(90deg);
        }

        /* Sidebar - Premium Dark Gradient */
        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, #0f0f1a 0%, #1a1a2e 100%);
            position: fixed;
            left: 0;
            top: 0;
            bottom: 0;
            overflow-y: auto;
            z-index: 200;
            transition: all 0.3s ease;
            box-shadow: 4px 0 30px rgba(0, 0, 0, 0.3);
            border-right: 1px solid rgba(255, 255, 255, 0.08);
        }

        .sidebar::-webkit-scrollbar {
            width: 5px;
        }

        .sidebar::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.05);
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(139, 0, 0, 0.5);
            border-radius: 10px;
        }

        .sidebar-menu {
            list-style: none;
            padding: 24px 0 20px;
            margin: 0;
        }

        .menu-item {
            margin: 6px 16px;
        }

        .menu-link {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 14px 20px;
            color: #a0a0c0;
            text-decoration: none;
            border-radius: 14px;
            font-weight: 500;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            position: relative;
        }

        .menu-link::before {
            content: '';
            position: absolute;
            left: 0;
            top: 50%;
            transform: translateY(-50%) scaleY(0);
            width: 4px;
            height: 50%;
            background: #8B0000;
            border-radius: 0 4px 4px 0;
            transition: transform 0.3s ease;
        }

        .menu-link:hover::before {
            transform: translateY(-50%) scaleY(1);
        }

        .menu-link:hover {
            background: rgba(139, 0, 0, 0.12);
            color: white;
            transform: translateX(6px);
        }

        .menu-link.active {
            background: linear-gradient(135deg, rgba(139, 0, 0, 0.2), rgba(65, 0, 0, 0.15));
            color: white;
        }

        .menu-link.active::before {
            transform: translateY(-50%) scaleY(1);
        }

        .menu-link i {
            width: 24px;
            font-size: 1.2rem;
        }

        /* Sidebar Bottom */
        .sidebar-bottom {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 20px 16px 30px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
        }

        .logout-btn {
            width: 100%;
            padding: 14px 20px;
            background: rgba(239, 68, 68, 0.12);
            border: none;
            border-radius: 14px;
            color: #fca5a5;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }

        .logout-btn:hover {
            background: #ef4444;
            color: white;
            transform: translateX(6px);
        }

        /* Main Container */
        .main-container {
            margin-left: 280px;
            margin-top: 72px;
            padding: 32px;
            min-height: calc(100vh - 72px);
        }

        /* Content Area - Glass Effect */
        .content {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 32px;
            padding: 32px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.15);
            animation: fadeInUp 0.5s ease;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Welcome Banner - Premium */
        .welcome-message {
            background: linear-gradient(135deg, #8B0000 0%, #410000 100%);
            border-radius: 28px;
            padding: 48px;
            margin-bottom: 36px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .welcome-message::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.15) 0%, transparent 70%);
            animation: shimmer 12s infinite linear;
        }

        @keyframes shimmer {
            0% { transform: translate(-30%, -30%) rotate(0deg); }
            100% { transform: translate(30%, 30%) rotate(360deg); }
        }

        .welcome-message h2 {
            font-size: 2.2rem;
            margin-bottom: 16px;
            font-weight: 800;
            color: white;
            letter-spacing: -0.5px;
        }

        .welcome-message p {
            font-size: 1.1rem;
            opacity: 0.95;
            color: rgba(255,255,255,0.9);
        }

        /* ============================================ */
        /* SECTION TITLES                               */
        /* ============================================ */
        
        .section-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            padding-bottom: 12px;
            border-bottom: 3px solid #8B0000;
            width: fit-content;
        }
        
        .section-title i {
            color: #8B0000;
            font-size: 24px;
        }

        /* ============================================ */
        /* REDESIGNED DEMOGRAPHIC CARDS - PREMIUM       */
        /* ============================================ */
        
        .demographic-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 28px;
            margin-bottom: 48px;
        }
        
        .demographic-card {
            background: white;
            border-radius: 28px;
            padding: 28px 24px;
            display: flex;
            align-items: center;
            gap: 20px;
            transition: all 0.4s cubic-bezier(0.2, 0.9, 0.4, 1.1);
            position: relative;
            overflow: hidden;
            cursor: pointer;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.08);
        }
        
        .demographic-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, #8B0000, #ff4444, #8B0000);
            transform: scaleX(0);
            transition: transform 0.4s ease;
        }
        
        .demographic-card:hover::before {
            transform: scaleX(1);
        }
        
        .demographic-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 24px 40px rgba(0, 0, 0, 0.15);
        }
        
        /* Card Icon Styling */
        .demographic-icon {
            width: 70px;
            height: 70px;
            border-radius: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            color: white;
            transition: all 0.3s ease;
        }
        
        .demographic-card:hover .demographic-icon {
            transform: scale(1.05) rotate(5deg);
        }
        
        .demographic-icon.total { 
            background: linear-gradient(135deg, #1e3c72, #2a5298);
            box-shadow: 0 8px 20px rgba(30, 60, 114, 0.3);
        }
        .demographic-icon.senior { 
            background: linear-gradient(135deg, #f093fb, #f5576c);
            box-shadow: 0 8px 20px rgba(240, 147, 251, 0.3);
        }
        .demographic-icon.pwd { 
            background: linear-gradient(135deg, #4facfe, #00f2fe);
            box-shadow: 0 8px 20px rgba(79, 172, 254, 0.3);
        }
        .demographic-icon.voter { 
            background: linear-gradient(135deg, #43e97b, #38f9d7);
            box-shadow: 0 8px 20px rgba(67, 233, 123, 0.3);
        }
        .demographic-icon.single-parent { 
            background: linear-gradient(135deg, #f2994a, #f2c94c);
            box-shadow: 0 8px 20px rgba(242, 153, 74, 0.3);
        }
        
        .demographic-info {
            flex: 1;
        }
        
        .demographic-number {
            font-size: 38px;
            font-weight: 800;
            color: #1e293b;
            line-height: 1.1;
            letter-spacing: -1px;
        }
        
        .demographic-label {
            font-size: 13px;
            color: #64748b;
            font-weight: 600;
            margin-top: 6px;
            letter-spacing: 0.3px;
        }

        /* ============================================ */
        /* STATUS CARDS GRID (Document & Blotter)       */
        /* ============================================ */
        
        .status-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 28px;
            margin-bottom: 48px;
        }
        
        .status-card {
            background: white;
            border-radius: 28px;
            padding: 24px;
            transition: all 0.3s ease;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .status-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.12);
        }
        
        .status-card-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 2px solid #f1f5f9;
        }
        
        .status-card-header i {
            font-size: 28px;
            color: #8B0000;
        }
        
        .status-card-header h3 {
            font-size: 1.1rem;
            font-weight: 700;
            color: #1e293b;
        }
        
        .status-stats {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        
        .status-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 16px;
            background: #f8fafc;
            border-radius: 16px;
            transition: all 0.3s ease;
        }
        
        .status-item:hover {
            background: #f1f5f9;
            transform: translateX(5px);
        }
        
        .status-label {
            font-weight: 600;
            color: #475569;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .status-label i {
            font-size: 14px;
            width: 20px;
        }
        
        .status-label.pending i { color: #f59e0b; }
        .status-label.approved i { color: #10b981; }
        .status-label.rejected i { color: #ef4444; }
        .status-label.investigation i { color: #3b82f6; }
        .status-label.resolved i { color: #10b981; }
        .status-label.dismissed i { color: #6b7280; }
        
        .status-count {
            font-size: 24px;
            font-weight: 800;
            color: #1e293b;
        }
        
        .status-count.pending { color: #f59e0b; }
        .status-count.approved { color: #10b981; }
        .status-count.rejected { color: #ef4444; }
        .status-count.investigation { color: #3b82f6; }
        .status-count.resolved { color: #10b981; }
        .status-count.dismissed { color: #6b7280; }
        
        .status-total {
            margin-top: 16px;
            padding-top: 12px;
            border-top: 1px dashed #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 700;
        }
        
        .status-total span:first-child {
            color: #64748b;
        }
        
        .status-total span:last-child {
            font-size: 20px;
            color: #8B0000;
        }

        /* ============================================ */
        /* SYSTEM STATS GRID                            */
        /* ============================================ */
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 28px;
            margin-bottom: 48px;
        }
        
        .stat-card {
            background: white;
            border-radius: 24px;
            padding: 24px;
            display: flex;
            align-items: center;
            gap: 18px;
            transition: all 0.3s ease;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.06);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 16px 30px rgba(0, 0, 0, 0.12);
        }
        
        .stat-icon-wrapper {
            width: 60px;
            height: 60px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            color: white;
        }
        
        .stat-icon-wrapper.residents { background: linear-gradient(135deg, #8B0000, #410000); }
        .stat-icon-wrapper.users { background: linear-gradient(135deg, #1e3c72, #2a5298); }
        .stat-icon-wrapper.attempts { background: linear-gradient(135deg, #e65c00, #F9D423); }
        .stat-icon-wrapper.success { background: linear-gradient(135deg, #11998e, #38ef7d); }
        
        .stat-info {
            flex: 1;
        }
        
        .stat-number {
            font-size: 32px;
            font-weight: 800;
            color: #1e293b;
            line-height: 1.2;
        }
        
        .stat-label {
            font-size: 13px;
            color: #64748b;
            font-weight: 500;
            margin-top: 4px;
        }

        /* ============================================ */
        /* POPULATION DEMOGRAPHICS SECTION              */
        /* ============================================ */
        
        .demographics-section {
            background: white;
            border-radius: 28px;
            padding: 28px;
            margin-bottom: 48px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.06);
        }
        
        .section-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 28px;
            padding-bottom: 16px;
            border-bottom: 2px solid #f1f5f9;
        }
        
        .section-header i {
            font-size: 28px;
            color: #8B0000;
        }
        
        .section-header h3 {
            font-size: 1.4rem;
            font-weight: 700;
            color: #1e293b;
        }
        
        .demographics-wrapper {
            display: flex;
            flex-wrap: wrap;
            gap: 32px;
            justify-content: center;
        }
        
        /* Modern Donut Chart */
        .donut-container {
            flex: 1;
            min-width: 280px;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        
        .donut-chart {
            width: 260px;
            height: 260px;
            border-radius: 50%;
            position: relative;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }
        
        .donut-chart:hover {
            transform: scale(1.02);
        }
        
        .donut-center {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 160px;
            height: 160px;
            background: white;
            border-radius: 50%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }
        
        .total-population {
            font-size: 38px;
            font-weight: 800;
            color: #8B0000;
        }
        
        .total-label {
            font-size: 11px;
            color: #64748b;
            margin-top: 6px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        /* Age Legend Cards */
        .age-legend {
            flex: 1.5;
            min-width: 280px;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }
        
        .legend-card {
            background: #f8fafc;
            border-radius: 20px;
            padding: 16px 20px;
            display: flex;
            align-items: center;
            gap: 18px;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .legend-card:hover {
            transform: translateX(8px);
            background: #f1f5f9;
        }
        
        .legend-color {
            width: 52px;
            height: 52px;
            border-radius: 18px;
        }
        
        .legend-color.minors { background: linear-gradient(135deg, #667eea, #764ba2); }
        .legend-color.adults { background: linear-gradient(135deg, #f093fb, #f5576c); }
        .legend-color.seniors { background: linear-gradient(135deg, #4facfe, #00f2fe); }
        
        .legend-details {
            flex: 1;
        }
        
        .legend-value {
            font-size: 26px;
            font-weight: 800;
            color: #1e293b;
        }
        
        .legend-label {
            font-size: 13px;
            color: #64748b;
            font-weight: 500;
        }
        
        .legend-percent {
            font-size: 15px;
            font-weight: 700;
            color: #8B0000;
        }
        
        /* Dashboard Grid for Recent Activities */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 28px;
            margin-bottom: 32px;
        }
        
        .info-card {
            background: white;
            border-radius: 24px;
            padding: 28px;
            transition: all 0.3s ease;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.06);
        }
        
        .info-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 16px 32px rgba(0, 0, 0, 0.1);
        }
        
        .card-title {
            font-size: 1.2rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .card-title i {
            color: #8B0000;
            font-size: 22px;
        }
        
        /* Activity List */
        .activity-list {
            list-style: none;
        }
        
        .activity-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 0;
            border-bottom: 1px solid #f1f5f9;
            transition: all 0.3s ease;
        }
        
        .activity-item:hover {
            background: #faf5f5;
            padding-left: 12px;
            margin-left: -12px;
            border-radius: 12px;
        }
        
        .activity-info .activity-type {
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 4px;
        }
        
        .activity-info .username {
            font-size: 0.8rem;
            color: #64748b;
        }
        
        .activity-time {
            font-size: 0.75rem;
            color: #94a3b8;
            font-weight: 500;
        }
        
        .no-data {
            text-align: center;
            padding: 40px;
            color: #94a3b8;
            font-style: italic;
        }
        
        /* Quick Stats Overview */
        .quick-stats-card {
            background: white;
            border-radius: 24px;
            padding: 28px;
            transition: all 0.3s ease;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.06);
        }
        
        .quick-stats-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 16px 32px rgba(0, 0, 0, 0.1);
        }
        
        .quick-stat-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 14px;
            background: #f8fafc;
            border-radius: 16px;
            margin-bottom: 12px;
        }
        
        .quick-stat-item:last-child {
            margin-bottom: 0;
        }
        
        .quick-stat-label {
            font-weight: 600;
            color: #475569;
        }
        
        .quick-stat-value {
            font-size: 24px;
            font-weight: 800;
            color: #8B0000;
        }
        
        /* Modal - Premium */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(8px);
            animation: fadeIn 0.3s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .modal-content {
            background: white;
            margin: 5% auto;
            padding: 36px;
            border-radius: 36px;
            width: 90%;
            max-width: 560px;
            max-height: 85vh;
            overflow-y: auto;
            box-shadow: 0 30px 50px rgba(0, 0, 0, 0.3);
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .modal-content h2 {
            margin: 0 0 28px 0;
            color: #1e293b;
            font-size: 1.8rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .modal-content h2 i {
            color: #8B0000;
        }
        
        .close {
            color: #94a3b8;
            float: right;
            font-size: 30px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            line-height: 1;
        }
        
        .close:hover {
            color: #8B0000;
            transform: rotate(90deg);
        }
        
        /* Form Elements */
        .form-group {
            margin-bottom: 24px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 10px;
            color: #1e293b;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .form-group input[type="text"],
        .form-group input[type="password"] {
            width: 100%;
            padding: 14px 18px;
            border: 2px solid #e2e8f0;
            border-radius: 16px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            font-family: 'Inter', sans-serif;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #8B0000;
            box-shadow: 0 0 0 4px rgba(139, 0, 0, 0.1);
        }
        
        .profile-picture-upload {
            display: flex;
            align-items: center;
            gap: 24px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .current-picture {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            overflow: hidden;
            border: 4px solid #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #f1f5f9, #e2e8f0);
        }
        
        .current-picture img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .default-avatar {
            font-size: 38px;
            font-weight: bold;
            color: #8B0000;
        }
        
        .password-input {
            position: relative;
        }
        
        .toggle-password {
            position: absolute;
            right: 18px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #94a3b8;
            transition: color 0.3s ease;
        }
        
        .toggle-password:hover {
            color: #8B0000;
        }
        
        .form-actions {
            display: flex;
            gap: 14px;
            justify-content: flex-end;
            margin-top: 36px;
            padding-top: 28px;
            border-top: 1px solid #e2e8f0;
        }
        
        /* Buttons */
        .btn {
            padding: 12px 28px;
            border: none;
            border-radius: 14px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 600;
            transition: all 0.3s ease;
            font-family: 'Inter', sans-serif;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #8B0000 0%, #410000 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(139, 0, 0, 0.3);
        }
        
        .btn-secondary {
            background: #e2e8f0;
            color: #475569;
        }
        
        .btn-secondary:hover {
            background: #cbd5e1;
        }
        
        .btn-danger {
            background: #ef4444;
            color: white;
        }
        
        .btn-danger:hover {
            background: #dc2626;
            transform: translateY(-2px);
        }
        
        /* Responsive */
        @media (max-width: 1024px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .header {
                left: 0;
            }
            
            .main-container {
                margin-left: 0;
            }
            
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 768px) {
            .header {
                padding: 0 20px;
            }
            
            .header-content h1 {
                font-size: 0.85rem;
            }
            
            .main-container {
                padding: 20px;
            }
            
            .content {
                padding: 20px;
            }
            
            .welcome-message {
                padding: 32px 20px;
            }
            
            .welcome-message h2 {
                font-size: 1.5rem;
            }
            
            .demographic-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .status-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .modal-content {
                margin: 10% auto;
                width: 95%;
                padding: 24px;
            }
            
            .demographics-wrapper {
                flex-direction: column;
                align-items: center;
            }
        }
        
        @media (max-width: 480px) {
            .demographic-number {
                font-size: 28px;
            }
            
            .demographic-icon {
                width: 55px;
                height: 55px;
                font-size: 24px;
            }
        }
        
        /* Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 10px;
        }
        
        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 10px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: #8B0000;
        }
        
        /* Mobile Toggle */
        .mobile-toggle {
            position: fixed;
            bottom: 24px;
            right: 24px;
            z-index: 1000;
            background: linear-gradient(135deg, #8B0000 0%, #410000 100%);
            color: white;
            border: none;
            border-radius: 50%;
            width: 56px;
            height: 56px;
            cursor: pointer;
            box-shadow: 0 6px 20px rgba(139, 0, 0, 0.4);
            display: none;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            transition: all 0.3s ease;
        }
        
        .mobile-toggle:hover {
            transform: scale(1.05);
        }
        
        @media (max-width: 1024px) {
            .mobile-toggle {
                display: flex;
            }
        }
        
        .alert {
            padding: 16px 20px;
            border-radius: 16px;
            margin-bottom: 20px;
        }
        
        .alert-info {
            background: #e0f2fe;
            color: #0369a1;
            border-left: 4px solid #0ea5e9;
        }
        
        .donut-segment {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border-radius: 50%;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-content">
            <img src="images/logo2.png" alt="System Logo" class="logo">
            <h1>BARANGAY BAHAY DOCUMENT ISSUANCE AND INFORMATION SYSTEM</h1>
        </div>
        <div class="profile-section">
            <div class="user-welcome">
                <p>Role: <strong><?= ucfirst($role) ?></strong></p>
            </div>
            <div class="user-avatar" id="profileTrigger" style="cursor: pointer;" title="Click to edit profile">
                <?php if ($current_user && $current_user['profile_picture'] && file_exists($current_user['profile_picture'])): ?>
                    <img src="<?= htmlspecialchars($current_user['profile_picture']) ?>" alt="Profile Picture">
                <?php else: ?>
                    <?= strtoupper(substr($username, 0, 1)) ?>
                <?php endif; ?>
            </div>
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
                <li class="menu-item">
                    <a href="?module=certificate" class="menu-link <?= $module === 'certificate' ? 'active' : '' ?>">
                        <i class="fas fa-file"></i> DOCUMENT ISSUANCE SERVICE
                    </a>
                </li>
                <li class="menu-item">
                    <a href="?module=id_generation" class="menu-link <?= $module === 'id_generation' ? 'active' : '' ?>">
                        <i class="fas fa-user-tie"></i> ID GENERATION
                    </a>
                </li>
                <li class="menu-item <?= $module === 'resident' ? 'active' : '' ?>">
                    <a href="?module=resident" class="menu-link <?= $module === 'resident' ? 'active' : '' ?>">
                        <i class="fas fa-users"></i> COMMUNITY PROFILE MANAGEMENT
                    </a>
                </li>
                <li class="menu-item <?= $module === 'household' ? 'active' : '' ?>">
                    <a href="?module=household" class="menu-link <?= $module === 'household' ? 'active' : '' ?>">
                        <i class="fas fa-home"></i> FAMILY AND HOUSEHOLD REGISTRY
                    </a>
                </li>
                <li class="menu-item <?= $module === 'blotter_record' ? 'active' : '' ?>">
                    <a href="?module=blotter_record" class="menu-link <?= $module === 'blotter_record' ? 'active' : '' ?>">
                        <i class="fas fa-clipboard-list"></i> BLOTTER AND INCIDENT MANAGEMENT 
                    </a>
                </li>
                <?php if ($role === 'admin'): ?>
                <li class="menu-item">
                    <a href="?module=usermanagement" class="menu-link <?= $module === 'usermanagement' ? 'active' : '' ?>">
                        <i class="fas fa-user-cog"></i> USER MANAGEMENT
                    </a>
                </li>
                <?php endif; ?>
            </ul>

            <div class="sidebar-bottom">
                <form method="POST" action="logout.php" style="margin: 0;">
                    <button type="submit" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i> LOGOUT
                    </button>
                </form>
            </div>
        </aside>

        <!-- Content Area -->
        <main class="content">
            <div class="module-content">
                <?php if ($module === 'dashboard'): ?>
    <!-- Dashboard Content -->
    <div class="welcome-message">
        <h2>Welcome to Barangay Bahay System</h2>
        <p>Manage residents, households, certificates, and barangay records efficiently</p>
    </div>

    <!-- ============================================ -->
    <!-- DEMOGRAPHIC CARDS                            -->
    <!-- ============================================ -->
    <div class="demographic-grid">
        <div class="demographic-card">
            <div class="demographic-icon total"><i class="fas fa-users"></i></div>
            <div class="demographic-info">
                <div class="demographic-number"><?= number_format($total_residents) ?></div>
                <div class="demographic-label">Total Residents</div>
            </div>
        </div>
        <div class="demographic-card">
            <div class="demographic-icon senior"><i class="fas fa-user-graduate"></i></div>
            <div class="demographic-info">
                <div class="demographic-number"><?= number_format($age_groups['seniors']) ?></div>
                <div class="demographic-label">Senior Citizens</div>
            </div>
        </div>
        <div class="demographic-card">
            <div class="demographic-icon pwd"><i class="fas fa-wheelchair"></i></div>
            <div class="demographic-info">
                <div class="demographic-number"><?= number_format($pwd_count) ?></div>
                <div class="demographic-label">PWDs</div>
            </div>
        </div>
        <div class="demographic-card">
            <div class="demographic-icon voter"><i class="fas fa-check-circle"></i></div>
            <div class="demographic-info">
                <div class="demographic-number"><?= number_format($voter_count) ?></div>
                <div class="demographic-label">Registered Voters</div>
            </div>
        </div>
        <div class="demographic-card">
            <div class="demographic-icon single-parent"><i class="fas fa-hand-holding-heart"></i></div>
            <div class="demographic-info">
                <div class="demographic-number"><?= number_format($single_parent_count) ?></div>
                <div class="demographic-label">Single Parents</div>
            </div>
        </div>
    </div>

    <!-- ============================================ -->
    <!-- DOCUMENT REQUEST & BLOTTER STATUS CARDS      -->
    <!-- ============================================ -->
    <div class="status-grid">
        <!-- Document Request Status Card -->
        <div class="status-card">
            <div class="status-card-header">
                <i class="fas fa-file-alt"></i>
                <h3>DOCUMENT REQUEST STATUS</h3>
            </div>
            <div class="status-stats">
                <div class="status-item">
                    <span class="status-label pending"><i class="fas fa-clock"></i> Pending</span>
                    <span class="status-count pending"><?= number_format($document_stats['pending']) ?></span>
                </div>
                <div class="status-item">
                    <span class="status-label approved"><i class="fas fa-check-circle"></i> Approved</span>
                    <span class="status-count approved"><?= number_format($document_stats['approved']) ?></span>
                </div>
                <div class="status-item">
                    <span class="status-label rejected"><i class="fas fa-times-circle"></i> Rejected</span>
                    <span class="status-count rejected"><?= number_format($document_stats['rejected']) ?></span>
                </div>
                <div class="status-total">
                    <span>Total Requests</span>
                    <span><?= number_format($document_stats['total']) ?></span>
                </div>
            </div>
        </div>

        <!-- Blotter Case Status Card -->
        <div class="status-card">
            <div class="status-card-header">
                <i class="fas fa-gavel"></i>
                <h3>BLOTTER CASE STATUS</h3>
            </div>
            <div class="status-stats">
                <div class="status-item">
                    <span class="status-label pending"><i class="fas fa-hourglass-half"></i> Pending Cases</span>
                    <span class="status-count pending"><?= number_format($blotter_stats['pending']) ?></span>
                </div>
                <div class="status-item">
                    <span class="status-label investigation"><i class="fas fa-search"></i> Under Investigation</span>
                    <span class="status-count investigation"><?= number_format($blotter_stats['under_investigation']) ?></span>
                </div>
                <div class="status-item">
                    <span class="status-label resolved"><i class="fas fa-check-double"></i> Resolved</span>
                    <span class="status-count resolved"><?= number_format($blotter_stats['resolved']) ?></span>
                </div>
                <div class="status-item">
                    <span class="status-label dismissed"><i class="fas fa-ban"></i> Dismissed</span>
                    <span class="status-count dismissed"><?= number_format($blotter_stats['dismissed']) ?></span>
                </div>
                <div class="status-total">
                    <span>Total Cases</span>
                    <span><?= number_format($blotter_stats['total']) ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================ -->
    <!-- SYSTEM STATS GRID                            -->
    <!-- ============================================ -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon-wrapper users">
                <i class="fas fa-database"></i>
            </div>
            <div class="stat-info">
                <div class="stat-number"><?= number_format($total_users) ?></div>
                <div class="stat-label">System Users</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper attempts">
                <i class="fas fa-sign-in-alt"></i>
            </div>
            <div class="stat-info">
                <div class="stat-number"><?= number_format($monthly_login_attempts) ?></div>
                <div class="stat-label">Login Attempts (This Month)</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrapper success">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-info"> 
                <div class="stat-number"><?= number_format($monthly_successful_logins) ?></div>
                <div class="stat-label">Successful Logins (This Month)</div>
            </div>
        </div>
    </div>

        <!-- Quick Stats Overview -->
        <div class="quick-stats-card">
            <div class="card-title">
                <i class="fas fa-chart-line"></i>
                <span>System Overview</span>
            </div>
            <div class="quick-stat-item">
                <span class="quick-stat-label"><i class="fas fa-home"></i> Estimated Households</span>
                <span class="quick-stat-value"><?= number_format($total_residents > 0 ? ceil($total_residents / 4.5) : 0) ?></span>
            </div>
            <div class="quick-stat-item">
                <span class="quick-stat-label"><i class="fas fa-users"></i> Average Household Size</span>
                <span class="quick-stat-value">4.5</span>
            </div>
            <div class="quick-stat-item">
                <span class="quick-stat-label"><i class="fas fa-code-branch"></i> System Version</span>
                <span class="quick-stat-value">v3.0</span>
            </div>
            <div class="quick-stat-item">
                <span class="quick-stat-label"><i class="fas fa-calendar-alt"></i> Current Year</span>
                <span class="quick-stat-value"><?= date('Y') ?></span>
            </div>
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
                        <img id="previewImg" src="" alt="Preview" style="max-width: 200px; border-radius: 16px;">
                    </div>
                </div>

                <div class="form-group">
                    <label for="newUsername">Username</label>
                    <input type="text" id="newUsername" name="username" value="<?= htmlspecialchars($current_user['username'] ?? $username) ?>" required>
                </div>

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
        // Password toggle function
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

            if (profileTrigger) {
                profileTrigger.addEventListener('click', function() {
                    profileModal.style.display = 'block';
                });
            }

            function closeProfileModal() {
                profileModal.style.display = 'none';
                if (profilePicture) profilePicture.value = '';
                if (imagePreview) imagePreview.style.display = 'none';
                if (previewImg) previewImg.src = '';
                if (removeBtn) removeBtn.style.display = 'none';
            }

            if (closeModal) closeModal.addEventListener('click', closeProfileModal);
            if (cancelBtn) cancelBtn.addEventListener('click', closeProfileModal);

            window.addEventListener('click', function(event) {
                if (event.target === profileModal) {
                    closeProfileModal();
                }
            });

            if (uploadBtn) {
                uploadBtn.addEventListener('click', function() {
                    profilePicture.click();
                });
            }

            if (profilePicture) {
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
            }

            if (removeBtn) {
                removeBtn.addEventListener('click', function() {
                    profilePicture.value = '';
                    imagePreview.style.display = 'none';
                    previewImg.src = '';
                    this.style.display = 'none';
                });
            }

            const profileForm = document.getElementById('profileForm');
            if (profileForm) {
                profileForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    alert('Profile update functionality to be implemented with AJAX');
                });
            }
        });
        
        // Donut Chart Generation
        function createDonutChart() {
            const minors = <?= $age_groups['minors'] ?>;
            const adults = <?= $age_groups['adults'] ?>;
            const seniors = <?= $age_groups['seniors'] ?>;
            const total = minors + adults + seniors;
            
            if (total === 0) return;
            
            const minorsPercent = (minors / total) * 100;
            const adultsPercent = (adults / total) * 100;
            const seniorsPercent = (seniors / total) * 100;
            
            const minorsDeg = (minorsPercent / 100) * 360;
            const adultsDeg = (adultsPercent / 100) * 360;
            const seniorsDeg = (seniorsPercent / 100) * 360;
            
            const donutChart = document.getElementById('donutChart');
            if (!donutChart) return;
            
            const existingSegments = donutChart.querySelectorAll('.donut-segment');
            existingSegments.forEach(segment => segment.remove());
            
            let currentAngle = 0;
            
            if (minors > 0) {
                const segment = document.createElement('div');
                segment.className = 'donut-segment';
                segment.style.background = `conic-gradient(from ${currentAngle}deg, #667eea 0deg, #667eea ${minorsDeg}deg, transparent ${minorsDeg}deg)`;
                donutChart.appendChild(segment);
                currentAngle += minorsDeg;
            }
            
            if (adults > 0) {
                const segment = document.createElement('div');
                segment.className = 'donut-segment';
                segment.style.background = `conic-gradient(from ${currentAngle}deg, #f093fb 0deg, #f093fb ${adultsDeg}deg, transparent ${adultsDeg}deg)`;
                donutChart.appendChild(segment);
                currentAngle += adultsDeg;
            }
            
            if (seniors > 0) {
                const segment = document.createElement('div');
                segment.className = 'donut-segment';
                segment.style.background = `conic-gradient(from ${currentAngle}deg, #4facfe 0deg, #4facfe ${seniorsDeg}deg, transparent ${seniorsDeg}deg)`;
                donutChart.appendChild(segment);
            }
        }
        
        // Animate numbers on load
        document.addEventListener('DOMContentLoaded', function() {
            createDonutChart();
            
            // Animate demographic numbers
            const demoNumbers = document.querySelectorAll('.demographic-number');
            demoNumbers.forEach(elem => {
                const finalValue = parseInt(elem.innerText.replace(/,/g, ''));
                if (!isNaN(finalValue)) {
                    let current = 0;
                    const duration = 1000;
                    const increment = finalValue / (duration / 16);
                    const timer = setInterval(() => {
                        current += increment;
                        if (current >= finalValue) {
                            elem.innerText = finalValue.toLocaleString();
                            clearInterval(timer);
                        } else {
                            elem.innerText = Math.floor(current).toLocaleString();
                        }
                    }, 16);
                }
            });
            
            // Animate stat numbers
            const statNumbers = document.querySelectorAll('.stat-number');
            statNumbers.forEach(stat => {
                const finalValue = parseInt(stat.innerText.replace(/,/g, ''));
                if (!isNaN(finalValue)) {
                    let currentValue = 0;
                    const duration = 800;
                    const increment = finalValue / (duration / 16);
                    const timer = setInterval(() => {
                        currentValue += increment;
                        if (currentValue >= finalValue) {
                            stat.innerText = finalValue.toLocaleString();
                            clearInterval(timer);
                        } else {
                            stat.innerText = Math.floor(currentValue).toLocaleString();
                        }
                    }, 16);
                }
            });
            
            // Animate status counts
            const statusCounts = document.querySelectorAll('.status-count');
            statusCounts.forEach(count => {
                const finalValue = parseInt(count.innerText.replace(/,/g, ''));
                if (!isNaN(finalValue)) {
                    let currentValue = 0;
                    const duration = 600;
                    const increment = finalValue / (duration / 16);
                    const timer = setInterval(() => {
                        currentValue += increment;
                        if (currentValue >= finalValue) {
                            count.innerText = finalValue.toLocaleString();
                            clearInterval(timer);
                        } else {
                            count.innerText = Math.floor(currentValue).toLocaleString();
                        }
                    }, 16);
                }
            });
        });
        
        // Mobile sidebar toggle
        const addMobileToggle = () => {
            if (window.innerWidth <= 1024) {
                const sidebar = document.querySelector('.sidebar');
                if (sidebar && !document.querySelector('.mobile-toggle')) {
                    const toggleBtn = document.createElement('button');
                    toggleBtn.className = 'mobile-toggle';
                    toggleBtn.innerHTML = '<i class="fas fa-bars"></i>';
                    toggleBtn.addEventListener('click', () => {
                        sidebar.classList.toggle('active');
                    });
                    document.body.appendChild(toggleBtn);
                }
            } else {
                const existingToggle = document.querySelector('.mobile-toggle');
                if (existingToggle) existingToggle.remove();
            }
        };
        
        addMobileToggle();
        window.addEventListener('resize', addMobileToggle);
    </script>
</body>
</html>
<?php
ob_end_flush();
?>