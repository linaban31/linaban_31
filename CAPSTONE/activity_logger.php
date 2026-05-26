<?php
// activity_logger.php
// Helper file to log user activities across the system
// Include this file in modules that need activity logging

/**
 * Log user activity to the database
 * 
 * @param PDO $pdo Database connection
 * @param string $username Username of the person performing the action
 * @param string $action Type of action (VIEW, CREATE, UPDATE, DELETE, LOGIN, LOGOUT, etc.)
 * @param string $module Module/section where action occurred
 * @param string $details Additional details about the action
 * @param string $ip_address IP address (optional, will auto-detect if not provided)
 * @param string $user_agent User agent (optional, will auto-detect if not provided)
 * @return bool Success status
 */
function logActivity($pdo, $username, $action, $module, $details = '', $ip_address = null, $user_agent = null) {
    try {
        // Auto-detect IP address if not provided
        if ($ip_address === null) {
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? 
                         $_SERVER['HTTP_X_FORWARDED_FOR'] ?? 
                         $_SERVER['HTTP_X_REAL_IP'] ?? 
                         'Unknown';
        }
        
        // Auto-detect user agent if not provided
        if ($user_agent === null) {
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        }
        
        // Prepare and execute the insert statement
        $stmt = $pdo->prepare("
            INSERT INTO activity_logs (username, action, module, details, ip_address, user_agent) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        $result = $stmt->execute([
            $username,
            strtoupper($action),
            $module,
            $details,
            $ip_address,
            $user_agent
        ]);
        
        return $result;
        
    } catch (Exception $e) {
        // Silently fail to avoid breaking the main functionality
        // You can optionally log this error to a separate error log
        error_log("Activity logging failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Log authentication events (login, logout, failed attempts)
 * 
 * @param PDO $pdo Database connection
 * @param string $username Username
 * @param string $event Type of auth event (LOGIN, LOGOUT, FAILED_LOGIN)
 * @param string $details Additional details
 * @return bool Success status
 */
function logAuthActivity($pdo, $username, $event, $details = '') {
    return logActivity($pdo, $username, $event, 'Authentication', $details);
}

/**
 * Log system administration activities
 * 
 * @param PDO $pdo Database connection
 * @param string $username Username of admin
 * @param string $action Action performed
 * @param string $details Details of the action
 * @return bool Success status
 */
function logSystemActivity($pdo, $username, $action, $details = '') {
    return logActivity($pdo, $username, $action, 'System Administration', $details);
}

/**
 * Log data modification activities (Create, Update, Delete)
 * 
 * @param PDO $pdo Database connection
 * @param string $username Username
 * @param string $action Action (CREATE, UPDATE, DELETE)
 * @param string $module Module name
 * @param string $record_type Type of record (resident, official, etc.)
 * @param mixed $record_id ID of the record
 * @param string $additional_info Additional information
 * @return bool Success status
 */
function logDataActivity($pdo, $username, $action, $module, $record_type, $record_id = null, $additional_info = '') {
    $details = ucfirst(strtolower($action)) . 'd ' . $record_type;
    if ($record_id) {
        $details .= ' (ID: ' . $record_id . ')';
    }
    if ($additional_info) {
        $details .= ' - ' . $additional_info;
    }
    
    return logActivity($pdo, $username, $action, $module, $details);
}

/**
 * Log page/module access
 * 
 * @param PDO $pdo Database connection
 * @param string $username Username
 * @param string $module Module accessed
 * @param string $additional_info Additional information
 * @return bool Success status
 */
function logPageAccess($pdo, $username, $module, $additional_info = '') {
    $details = 'Accessed ' . $module . ' module';
    if ($additional_info) {
        $details .= ' - ' . $additional_info;
    }
    
    return logActivity($pdo, $username, 'VIEW', $module, $details);
}

/**
 * Log security-related events
 * 
 * @param PDO $pdo Database connection
 * @param string $username Username
 * @param string $event Security event type
 * @param string $details Event details
 * @return bool Success status
 */
function logSecurityEvent($pdo, $username, $event, $details = '') {
    return logActivity($pdo, $username, $event, 'Security', $details);
}

/**
 * Get recent activities for a specific user
 * 
 * @param PDO $pdo Database connection
 * @param string $username Username
 * @param int $limit Number of records to return
 * @return array Recent activities
 */
function getUserRecentActivities($pdo, $username, $limit = 10) {
    try {
        $stmt = $pdo->prepare("
            SELECT action, module, details, created_at 
            FROM activity_logs 
            WHERE username = ? 
            ORDER BY created_at DESC 
            LIMIT ?
        ");
        $stmt->execute([$username, $limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

/**
 * Clean old activity logs
 * 
 * @param PDO $pdo Database connection
 * @param int $days_to_keep Number of days to keep logs
 * @return bool Success status
 */
function cleanOldActivityLogs($pdo, $days_to_keep = 90) {
    try {
        $stmt = $pdo->prepare("
            DELETE FROM activity_logs 
            WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)
        ");
        return $stmt->execute([$days_to_keep]);
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Get activity statistics
 * 
 * @param PDO $pdo Database connection
 * @return array Statistics array
 */
function getActivityStats($pdo) {
    try {
        $stats = [];
        
        // Total logs
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM activity_logs");
        $stats['total_logs'] = $stmt->fetch()['total'] ?? 0;
        
        // Today's logs
        $stmt = $pdo->query("SELECT COUNT(*) as today FROM activity_logs WHERE DATE(created_at) = CURDATE()");
        $stats['today_logs'] = $stmt->fetch()['today'] ?? 0;
        
        // This week's logs
        $stmt = $pdo->query("SELECT COUNT(*) as week FROM activity_logs WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
        $stats['week_logs'] = $stmt->fetch()['week'] ?? 0;
        
        // Active users today
        $stmt = $pdo->query("SELECT COUNT(DISTINCT username) as users FROM activity_logs WHERE DATE(created_at) = CURDATE()");
        $stats['active_users_today'] = $stmt->fetch()['users'] ?? 0;
        
        // Most active user today
        $stmt = $pdo->query("
            SELECT username, COUNT(*) as activity_count 
            FROM activity_logs 
            WHERE DATE(created_at) = CURDATE() 
            GROUP BY username 
            ORDER BY activity_count DESC 
            LIMIT 1
        ");
        $most_active = $stmt->fetch();
        $stats['most_active_user'] = $most_active['username'] ?? 'None';
        $stats['most_active_count'] = $most_active['activity_count'] ?? 0;
        
        return $stats;
        
    } catch (Exception $e) {
        return [
            'total_logs' => 0,
            'today_logs' => 0,
            'week_logs' => 0,
            'active_users_today' => 0,
            'most_active_user' => 'None',
            'most_active_count' => 0
        ];
    }
}

// Example usage in other modules:
/*
// At the top of your module files, include this helper:
require_once 'activity_logger.php';

// Log when user accesses a module:
logPageAccess($pdo, $username, 'Residents');

// Log when user creates a record:
logDataActivity($pdo, $username, 'CREATE', 'Residents', 'resident', $resident_id, $resident_name);

// Log when user updates settings:
logSystemActivity($pdo, $username, 'SYSTEM_CHANGE', 'Updated session timeout settings');

// Log authentication events: