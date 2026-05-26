<?php
// modules/activity_logs.php
// This file should be placed in the modules/ directory

// Admin-only check (additional security)
if ($role !== 'admin') {
    echo "<div class='alert alert-error'><i class='fas fa-exclamation-circle'></i> Access Denied. Admin privileges required.</div>";
    exit;
}

// Initialize variables
$success_message = '';
$error_message = '';

// Handle actions (clear logs, export, etc.)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'clear_logs':
                    // Validate form submission
                    $validation_errors = TokenHelper::validateSubmission();
                    
                    if (!empty($validation_errors)) {
                        $error_message = "Clear operation failed: " . implode('<br>', $validation_errors);
                        break;
                    }
                    
                    if (isset($_POST['log_type'])) {
                        try {
                            $clearedCount = 0;
                            
                            switch ($_POST['log_type']) {
                                case 'all':
                                    $stmt = $pdo->query("SELECT COUNT(*) FROM activity_logs");
                                    $clearedCount = $stmt->fetchColumn();
                                    $pdo->exec("DELETE FROM activity_logs");
                                    logActivity($pdo, $username, 'CLEAR_ALL_LOGS', 'Activity Logs', "Cleared all {$clearedCount} activity logs");
                                    $success_message = "All activity logs cleared successfully! ({$clearedCount} logs removed)";
                                    break;
                                    
                                case 'older_than_30':
                                    $stmt = $pdo->query("SELECT COUNT(*) FROM activity_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
                                    $clearedCount = $stmt->fetchColumn();
                                    $stmt = $pdo->prepare("DELETE FROM activity_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
                                    $stmt->execute();
                                    logActivity($pdo, $username, 'CLEAR_OLD_LOGS', 'Activity Logs', "Cleared {$clearedCount} logs older than 30 days");
                                    $success_message = "Logs older than 30 days cleared successfully! ({$clearedCount} logs removed)";
                                    break;
                                    
                                case 'older_than_90':
                                    $stmt = $pdo->query("SELECT COUNT(*) FROM activity_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)");
                                    $clearedCount = $stmt->fetchColumn();
                                    $stmt = $pdo->prepare("DELETE FROM activity_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)");
                                    $stmt->execute();
                                    logActivity($pdo, $username, 'CLEAR_OLD_LOGS', 'Activity Logs', "Cleared {$clearedCount} logs older than 90 days");
                                    $success_message = "Logs older than 90 days cleared successfully! ({$clearedCount} logs removed)";
                                    break;
                            }
                        } catch (Exception $e) {
                            $error_message = "Clear operation failed: " . $e->getMessage();
                        }
                    }
                    break;
                    
                case 'export_logs':
                    // Validate form submission
                    $validation_errors = TokenHelper::validateSubmission();
                    
                    if (!empty($validation_errors)) {
                        $error_message = "Export failed: " . implode('<br>', $validation_errors);
                        break;
                    }
                    
                    $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
                    $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
                    
                    // Prepare query with date filters
                    $where_clause = "";
                    $params = [];
                    
                    if ($start_date && $end_date) {
                        $where_clause = "WHERE DATE(created_at) BETWEEN ? AND ?";
                        $params = [$start_date, $end_date];
                    } elseif ($start_date) {
                        $where_clause = "WHERE DATE(created_at) >= ?";
                        $params = [$start_date];
                    } elseif ($end_date) {
                        $where_clause = "WHERE DATE(created_at) <= ?";
                        $params = [$end_date];
                    }
                    
                    try {
                        $stmt = $pdo->prepare("SELECT * FROM activity_logs $where_clause ORDER BY created_at DESC");
                        $stmt->execute($params);
                        $export_logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        
                        // Check if there are logs to export
                        if (empty($export_logs)) {
                            $error_message = "No activity logs found for the selected date range.";
                            break;
                        }
                        
                        // Log the export activity
                        logActivity($pdo, $username, 'EXPORT', 'Activity Logs', 
                                  "Exported " . count($export_logs) . " activity logs" . 
                                  ($start_date || $end_date ? " (Date filter: {$start_date} to {$end_date})" : ""));
                        
                        // Clear any previous output
                        if (ob_get_level()) {
                            ob_end_clean();
                        }
                        
                        // Generate CSV
                        $filename = 'barangay_abugon_activity_logs_' . date('Y-m-d_H-i-s') . '.csv';
                        
                        header('Content-Type: text/csv; charset=utf-8');
                        header('Content-Disposition: attachment; filename="' . $filename . '"');
                        header('Pragma: no-cache');
                        header('Expires: 0');
                        
                        $output = fopen('php://output', 'w');
                        
                        // Add BOM for UTF-8
                        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
                        
                        // Headers
                        fputcsv($output, ['ID', 'User', 'Action', 'Module', 'Details', 'Record ID', 'IP Address', 'User Agent', 'Date/Time']);
                        
                        foreach ($export_logs as $log) {
                            fputcsv($output, [
                                $log['id'] ?? '',
                                $log['username'] ?? '',
                                $log['action'] ?? '',
                                $log['module'] ?? '',
                                $log['details'] ?? '',
                                $log['record_id'] ?? '',
                                $log['ip_address'] ?? '',
                                $log['user_agent'] ?? '',
                                $log['created_at'] ?? ''
                            ]);
                        }
                        
                        fclose($output);
                        exit;
                        
                    } catch (Exception $e) {
                        $error_message = "Export failed: " . $e->getMessage();
                    }
                    break;
            }
        }
    } catch (PDOException $e) {
        $error_message = "Database error: " . $e->getMessage();
    } catch (Exception $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}

// Get filter parameters
$user_filter = isset($_GET['user']) ? $_GET['user'] : '';
$action_filter = isset($_GET['action']) ? $_GET['action'] : '';
$module_filter = isset($_GET['module']) ? $_GET['module'] : '';
$date_filter = isset($_GET['date_range']) ? $_GET['date_range'] : '';
$search_query = isset($_GET['search']) ? $_GET['search'] : '';

// Build WHERE clause for filtering
$where_conditions = [];
$params = [];

if ($user_filter) {
    $where_conditions[] = "al.username = ?";
    $params[] = $user_filter;
}

if ($action_filter) {
    $where_conditions[] = "al.action = ?";
    $params[] = $action_filter;
}

if ($module_filter) {
    $where_conditions[] = "al.module = ?";
    $params[] = $module_filter;
}

if ($date_filter) {
    switch ($date_filter) {
        case 'today':
            $where_conditions[] = "DATE(al.created_at) = CURDATE()";
            break;
        case 'yesterday':
            $where_conditions[] = "DATE(al.created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
            break;
        case 'week':
            $where_conditions[] = "al.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
            break;
        case 'month':
            $where_conditions[] = "al.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
            break;
    }
}

if ($search_query) {
    $where_conditions[] = "(al.username LIKE ? OR al.action LIKE ? OR al.module LIKE ? OR al.details LIKE ?)";
    $search_param = '%' . $search_query . '%';
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 50;
$offset = ($page - 1) * $per_page;

try {
    // Get total count for pagination
    $count_stmt = $pdo->prepare("SELECT COUNT(*) as total FROM activity_logs al $where_clause");
    $count_stmt->execute($params);
    $total_logs = $count_stmt->fetch()['total'] ?? 0;
    $total_pages = ceil($total_logs / $per_page);
    
    // Get activity logs with filtering and pagination
    $stmt = $pdo->prepare("
        SELECT al.* FROM activity_logs al
        $where_clause 
        ORDER BY al.created_at DESC 
        LIMIT $per_page OFFSET $offset
    ");
    $stmt->execute($params);
    $activity_logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get statistics
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM activity_logs");
    $total_all_logs = $stmt->fetch()['total'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as today FROM activity_logs WHERE DATE(created_at) = CURDATE()");
    $today_logs = $stmt->fetch()['today'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as week FROM activity_logs WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
    $week_logs = $stmt->fetch()['week'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(DISTINCT username) as users FROM activity_logs WHERE DATE(created_at) = CURDATE()");
    $active_users_today = $stmt->fetch()['users'] ?? 0;
    
    // Get filter options
    $stmt = $pdo->query("SELECT DISTINCT username FROM activity_logs ORDER BY username");
    $users = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $stmt = $pdo->query("SELECT DISTINCT action FROM activity_logs ORDER BY action");
    $actions = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $stmt = $pdo->query("SELECT DISTINCT module FROM activity_logs ORDER BY module");
    $modules = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Get recent critical activities
    $stmt = $pdo->query("
        SELECT * FROM activity_logs 
        WHERE action IN ('DELETE', 'SYSTEM_CHANGE', 'PASSWORD_CHANGE', 'USER_CREATE', 'USER_DELETE') 
        ORDER BY created_at DESC 
        LIMIT 10
    ");
    $critical_activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
    $activity_logs = [];
    $total_logs = 0;
    $total_pages = 0;
    $total_all_logs = 0;
    $today_logs = 0;
    $week_logs = 0;
    $active_users_today = 0;
    $users = [];
    $actions = [];
    $modules = [];
    $critical_activities = [];
}

// Function to log current activity
function logActivity($pdo, $username, $action, $module, $details = '') {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO activity_logs (username, action, module, details, ip_address, user_agent) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $username,
            $action,
            $module,
            $details,
            $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
            $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
        ]);
    } catch (Exception $e) {
        // Silently fail to avoid breaking the main functionality
    }
}

// Log this page access
logActivity($pdo, $username, 'VIEW', 'Activity Logs', 'Accessed activity logs dashboard');
?>

<style>
.activity-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 2px solid #ecf0f1;
}

.activity-title {
    font-size: 28px;
    font-weight: bold;
    color: #2c3e50;
    margin: 0;
}

.admin-badge {
    background: linear-gradient(135deg, #e74c3c, #c0392b);
    color: white;
    padding: 8px 15px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    display: flex;
    align-items: center;
    gap: 5px;
}

.activity-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    border-radius: 10px;
    padding: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    text-align: center;
    border-left: 4px solid;
}

.stat-card.total { border-left-color: #3498db; }
.stat-card.today { border-left-color: #2ecc71; }
.stat-card.week { border-left-color: #f39c12; }
.stat-card.users { border-left-color: #9b59b6; }

.stat-number {
    font-size: 32px;
    font-weight: bold;
    margin-bottom: 5px;
}

.stat-card.total .stat-number { color: #3498db; }
.stat-card.today .stat-number { color: #2ecc71; }
.stat-card.week .stat-number { color: #f39c12; }
.stat-card.users .stat-number { color: #9b59b6; }

.stat-label {
    color: #7f8c8d;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 14px;
}

.controls-section {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 25px;
    margin-bottom: 30px;
    align-items: start;
}

.filters-panel,
.actions-panel {
    background: white;
    border-radius: 10px;
    padding: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    height: fit-content;
}

.filters-panel {
    min-height: 300px;
}

.actions-panel {
    position: sticky;
    top: 20px;
}

.panel-title {
    font-size: 16px;
    font-weight: bold;
    color: #2c3e50;
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.filters-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 15px;
    margin-bottom: 15px;
}

.filter-group {
    display: flex;
    flex-direction: column;
}

.filter-group label {
    font-weight: 600;
    color: #2c3e50;
    margin-bottom: 5px;
    font-size: 12px;
    text-transform: uppercase;
}

.filter-group select,
.filter-group input {
    padding: 8px 10px;
    border: 2px solid #ecf0f1;
    border-radius: 6px;
    font-size: 14px;
}

.filter-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.btn {
    padding: 8px 16px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.btn-primary {
    background: #3498db;
    color: white;
}

.btn-secondary {
    background: #95a5a6;
    color: white;
}

.btn-warning {
    background: #f39c12;
    color: white;
}

.btn-danger {
    background: #e74c3c;
    color: white;
}

.btn:hover {
    opacity: 0.9;
    transform: translateY(-1px);
}

.action-btn {
    padding: 10px 20px;
    margin-bottom: 10px;
    width: 100%;
    justify-content: center;
}

.logs-table {
    background: white;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    margin-bottom: 20px;
}

.table {
    width: 100%;
    border-collapse: collapse;
}

.table th {
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: white;
    padding: 15px;
    text-align: left;
    font-weight: 600;
    font-size: 14px;
}

.table td {
    padding: 15px;
    border-bottom: 1px solid #ecf0f1;
    font-size: 14px;
}

.table tbody tr:hover {
    background-color: #f8f9fa;
}

.log-id {
    font-weight: bold;
    color: #7f8c8d;
    font-size: 12px;
}

.username {
    font-weight: 600;
    color: #2c3e50;
}

.action-badge {
    display: inline-block;
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
}

.action-view { background: #e3f2fd; color: #1976d2; }
.action-create { background: #e8f5e8; color: #388e3c; }
.action-update { background: #fff3e0; color: #f57c00; }
.action-delete { background: #ffebee; color: #d32f2f; }
.action-login { background: #f3e5f5; color: #7b1fa2; }
.action-logout { background: #fce4ec; color: #c2185b; }
.action-system { background: #fff8e1; color: #fbc02d; }

.module-tag {
    background: #f5f5f5;
    color: #666;
    padding: 2px 6px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 600;
}

.log-details {
    max-width: 200px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    color: #555;
    font-size: 13px;
}

.log-time {
    color: #7f8c8d;
    font-size: 12px;
}

.pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 10px;
    margin-top: 20px;
}

.pagination .btn {
    padding: 8px 12px;
    font-size: 14px;
}

.pagination .current {
    background: #2c3e50;
    color: white;
}

.no-logs {
    text-align: center;
    padding: 60px 20px;
    color: #7f8c8d;
}

.no-logs i {
    font-size: 64px;
    margin-bottom: 20px;
    opacity: 0.5;
}

.critical-activities {
    background: white;
    border-radius: 10px;
    padding: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    margin-bottom: 20px;
}

.critical-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 0;
    border-bottom: 1px solid #ecf0f1;
}

.critical-item:last-child {
    border-bottom: none;
}

.critical-info {
    flex: 1;
}

.critical-user {
    font-weight: 600;
    color: #2c3e50;
}

.critical-action {
    color: #e74c3c;
    font-size: 12px;
    margin-top: 2px;
}

.critical-time {
    color: #7f8c8d;
    font-size: 12px;
    text-align: right;
}

.alert {
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 10px;
}

.alert-success {
    background: #d5f4e6;
    color: #27ae60;
    border-left: 4px solid #27ae60;
}

.alert-error {
    background: #fadbd8;
    color: #e74c3c;
    border-left: 4px solid #e74c3c;
}

.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: -140px;
    width: 100%;
    height: 140%;
    background-color: rgba(0,0,0,0.5);
}

.modal-content {
    background-color: white;
    margin: 2% auto;
    padding: 0;
    border-radius: 15px;
    width: 90%;
    max-width: 500px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 10px 30px rgba(0,0,0,0.3);
}

.modal-header {
    background: linear-gradient(135deg, #e74c3c, #c0392b);
    color: white;
    padding: 20px 30px;
    border-radius: 15px 15px 0 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-title {
    font-size: 18px;
    font-weight: bold;
    margin: 0;
}

.close-btn {
    background: none;
    border: none;
    color: white;
    font-size: 24px;
    cursor: pointer;
    padding: 0;
    line-height: 1;
}

.modal-body {
    padding: 30px;
}

.modal-footer {
    padding: 20px 30px;
    border-top: 1px solid #ecf0f1;
    display: flex;
    gap: 15px;
    justify-content: flex-end;
}

@media (max-width: 768px) {
    .activity-header {
        flex-direction: column;
        gap: 15px;
        text-align: center;
    }
    
    .activity-stats {
        grid-template-columns: repeat(2, 1fr);
        gap: 15px;
    }
    
    .controls-section {
        grid-template-columns: 1fr;
        gap: 20px;
    }
    
    .filters-grid {
        grid-template-columns: 1fr;
        gap: 10px;
    }
    
    .filter-actions {
        flex-direction: column;
        gap: 8px;
    }
    
    .filter-actions .btn {
        width: 100%;
        justify-content: center;
    }
    
    .actions-panel {
        position: static;
        order: -1;
    }
    
    .action-btn {
        padding: 12px 16px;
        font-size: 14px;
    }
    
    .table-responsive {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    
    .table {
        min-width: 800px;
    }
    
    .log-details {
        max-width: 120px;
    }
    
    .modal-content {
        margin: 5% 10px;
        width: calc(100% - 20px);
    }
    
    .modal-body {
        padding: 20px;
    }
    
    .pagination {
        flex-wrap: wrap;
        gap: 5px;
    }
}

@media (max-width: 480px) {
    .activity-stats {
        grid-template-columns: 1fr;
    }
    
    .stat-card {
        padding: 15px;
    }
    
    .stat-number {
        font-size: 24px;
    }
    
    .modal-header {
        padding: 15px 20px;
    }
    
    .modal-body {
        padding: 15px;
    }
    
    .modal-footer {
        padding: 15px 20px;
        flex-direction: column;
        gap: 10px;
    }
    
    .modal-footer .btn {
        width: 100%;
        justify-content: center;
    }
}
</style>

<div class="activity-container">
    <!-- Header -->
    <div class="activity-header">
        <h2 class="activity-title">
            <i class="fas fa-history"></i> Activity Logs
        </h2>
        <div class="admin-badge">
            <i class="fas fa-shield-alt"></i> Admin Only
        </div>
    </div>

    <!-- Success/Error Messages -->
    <?php if ($success_message): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success_message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error_message): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error_message) ?>
        </div>
    <?php endif; ?>

    <!-- Statistics -->
    <div class="activity-stats">
        <div class="stat-card total">
            <div class="stat-number"><?= number_format($total_all_logs) ?></div>
            <div class="stat-label">Total Logs</div>
        </div>
        <div class="stat-card today">
            <div class="stat-number"><?= number_format($today_logs) ?></div>
            <div class="stat-label">Today's Activities</div>
        </div>
        <div class="stat-card week">
            <div class="stat-number"><?= number_format($week_logs) ?></div>
            <div class="stat-label">This Week</div>
        </div>
        <div class="stat-card users">
            <div class="stat-number"><?= number_format($active_users_today) ?></div>
            <div class="stat-label">Active Users Today</div>
        </div>
    </div>

    <!-- Controls Section -->
    <div class="controls-section">
        <!-- Filters Panel -->
        <div class="filters-panel">
            <h3 class="panel-title">
                <i class="fas fa-filter"></i> Filters & Search
            </h3>
            
            <form method="GET">
                <input type="hidden" name="module" value="activity_logs">
                
                <div class="filters-grid">
                    <div class="filter-group">
                        <label for="user">User</label>
                        <select name="user" id="user">
                            <option value="">All Users</option>
                            <?php foreach ($users as $user): ?>
                                <option value="<?= htmlspecialchars($user) ?>" <?= $user_filter === $user ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($user) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="action">Action</label>
                        <select name="action" id="action">
                            <option value="">All Actions</option>
                            <?php foreach ($actions as $action): ?>
                                <option value="<?= htmlspecialchars($action) ?>" <?= $action_filter === $action ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($action) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="module">Module</label>
                        <select name="module_filter" id="module_filter">
                            <option value="">All Modules</option>
                            <?php foreach ($modules as $mod): ?>
                                <option value="<?= htmlspecialchars($mod) ?>" <?= $module_filter === $mod ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($mod) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="date_range">Date Range</label>
                        <select name="date_range" id="date_range">
                            <option value="">All Time</option>
                            <option value="today" <?= $date_filter === 'today' ? 'selected' : '' ?>>Today</option>
                            <option value="yesterday" <?= $date_filter === 'yesterday' ? 'selected' : '' ?>>Yesterday</option>
                            <option value="week" <?= $date_filter === 'week' ? 'selected' : '' ?>>Last 7 Days</option>
                            <option value="month" <?= $date_filter === 'month' ? 'selected' : '' ?>>Last 30 Days</option>
                        </select>
                    </div>
                </div>
                
                <div class="filter-group" style="margin-bottom: 15px;">
                    <label for="search">Search</label>
                    <input type="text" name="search" id="search" placeholder="Search in logs..." value="<?= htmlspecialchars($search_query) ?>">
                </div>
                
                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Apply Filters
                    </button>
                    <a href="?module=activity_logs" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Clear
                    </a>
                </div>
            </form>
        </div>

        <!-- Actions Panel -->
        <div class="actions-panel">
            <h3 class="panel-title">
                <i class="fas fa-tools"></i> Actions
            </h3>
            
            <button onclick="openExportModal()" class="btn btn-warning action-btn">
                <i class="fas fa-download"></i> Export Logs
            </button>
            
            <button onclick="openClearModal()" class="btn btn-danger action-btn">
                <i class="fas fa-trash"></i> Clear Logs
            </button>
            
            <button onclick="location.reload()" class="btn btn-primary action-btn">
                <i class="fas fa-refresh"></i> Refresh
            </button>
        </div>
    </div>

    <!-- Critical Activities -->
    <?php if (!empty($critical_activities)): ?>
        <div class="critical-activities">
            <h3 class="panel-title">
                <i class="fas fa-exclamation-triangle"></i> Recent Critical Activities
            </h3>
            
            <?php foreach (array_slice($critical_activities, 0, 5) as $critical): ?>
                <div class="critical-item">
                    <div class="critical-info">
                        <div class="critical-user"><?= htmlspecialchars($critical['username']) ?></div>
                        <div class="critical-action"><?= htmlspecialchars($critical['action']) ?> - <?= htmlspecialchars($critical['module']) ?></div>
                    </div>
                    <div class="critical-time">
                        <?= date('M d, H:i', strtotime($critical['created_at'])) ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Activity Logs Table -->
    <div class="logs-table">
        <?php if (empty($activity_logs)): ?>
            <div class="no-logs">
                <i class="fas fa-history"></i>
                <h3>No Activity Logs Found</h3>
                <p>No activities match your current filters or the system hasn't logged any activities yet.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Action</th>
                            <th>Module</th>
                            <th>Details</th>
                            <th>IP Address</th>
                            <th>Date/Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($activity_logs as $log): ?>
                            <tr>
                                <td class="log-id">#<?= $log['id'] ?></td>
                                <td class="username"><?= htmlspecialchars($log['username']) ?></td>
                                <td>
                                    <span class="action-badge action-<?= strtolower($log['action']) ?>">
                                        <?= htmlspecialchars($log['action']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="module-tag"><?= htmlspecialchars($log['module']) ?></span>
                                </td>
                                <td class="log-details" title="<?= htmlspecialchars($log['details']) ?>">
                                    <?= htmlspecialchars($log['details']) ?>
                                </td>
                                <td><?= htmlspecialchars($log['ip_address']) ?></td>
                                <td class="log-time">
                                    <?= date('M d, Y', strtotime($log['created_at'])) ?><br>
                                    <small><?= date('h:i A', strtotime($log['created_at'])) ?></small>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?module=activity_logs&page=<?= $page - 1 ?>&<?= http_build_query(array_filter($_GET, fn($k) => $k !== 'module' && $k !== 'page', ARRAY_FILTER_USE_KEY)) ?>" class="btn btn-secondary">
                            <i class="fas fa-chevron-left"></i> Previous
                        </a>
                    <?php endif; ?>

                    <?php
                    $start = max(1, $page - 2);
                    $end = min($total_pages, $page + 2);
                    ?>

                    <?php for ($i = $start; $i <= $end; $i++): ?>
                        <a href="?module=activity_logs&page=<?= $i ?>&<?= http_build_query(array_filter($_GET, fn($k) => $k !== 'module' && $k !== 'page', ARRAY_FILTER_USE_KEY)) ?>" 
                           class="btn <?= $i === $page ? 'current' : 'btn-secondary' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($page < $total_pages): ?>
                        <a href="?module=activity_logs&page=<?= $page + 1 ?>&<?= http_build_query(array_filter($_GET, fn($k) => $k !== 'module' && $k !== 'page', ARRAY_FILTER_USE_KEY)) ?>" class="btn btn-secondary">
                            Next <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>

                <div style="text-align: center; margin-top: 10px; color: #7f8c8d; font-size: 14px;">
                    Showing <?= (($page - 1) * $per_page) + 1 ?> to <?= min($page * $per_page, $total_logs) ?> of <?= number_format($total_logs) ?> logs
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Export Modal -->
<div id="exportModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Export Activity Logs</h3>
            <button class="close-btn" onclick="closeExportModal()">&times;</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="action" value="export_logs">
                <?= TokenHelper::generateHiddenFields('export_logs_form') ?>
                
                <div class="form-group">
                    <label for="start_date">Start Date (Optional)</label>
                    <input type="date" name="start_date" id="start_date">
                </div>
                
                <div class="form-group">
                    <label for="end_date">End Date (Optional)</label>
                    <input type="date" name="end_date" id="end_date">
                </div>
                
                <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-top: 15px;">
                    <h4 style="margin: 0 0 10px 0; color: #2c3e50;">Export Information</h4>
                    <ul style="margin: 0; padding-left: 20px; color: #555; font-size: 14px;">
                        <li>Export format: CSV</li>
                        <li>If no dates selected, all logs will be exported</li>
                        <li>Large exports may take some time to process</li>
                        <li>File will be downloaded automatically</li>
                    </ul>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeExportModal()">Cancel</button>
                <button type="submit" class="btn btn-warning">
                    <i class="fas fa-download"></i> Export CSV
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Clear Logs Modal -->
<div id="clearModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Clear Activity Logs</h3>
            <button class="close-btn" onclick="closeClearModal()">&times;</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="action" value="clear_logs">
                <?= TokenHelper::generateHiddenFields('clear_logs_form') ?>
                
                <div style="background: #fadbd8; border: 1px solid #f5c6cb; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                    <h4 style="margin: 0 0 10px 0; color: #721c24;">
                        <i class="fas fa-exclamation-triangle"></i> Warning
                    </h4>
                    <p style="margin: 0; color: #721c24;">This action cannot be undone. Please select carefully which logs to clear.</p>
                </div>
                
                <div class="form-group">
                    <label>Select logs to clear:</label>
                    <div style="margin-top: 10px;">
                        <div style="margin-bottom: 10px;">
                            <input type="radio" name="log_type" id="older_30" value="older_than_30" checked>
                            <label for="older_30" style="margin-left: 8px;">Clear logs older than 30 days</label>
                        </div>
                        <div style="margin-bottom: 10px;">
                            <input type="radio" name="log_type" id="older_90" value="older_than_90">
                            <label for="older_90" style="margin-left: 8px;">Clear logs older than 90 days</label>
                        </div>
                        <div style="margin-bottom: 10px;">
                            <input type="radio" name="log_type" id="all_logs" value="all">
                            <label for="all_logs" style="margin-left: 8px; color: #e74c3c; font-weight: bold;">Clear ALL logs (Dangerous!)</label>
                        </div>
                    </div>
                </div>
                
                <div style="background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 8px; margin-top: 15px;">
                    <h4 style="margin: 0 0 10px 0; color: #856404;">
                        <i class="fas fa-info-circle"></i> Recommendation
                    </h4>
                    <p style="margin: 0; color: #856404; font-size: 14px;">For compliance and security purposes, it's recommended to keep logs for at least 90 days. Export logs before clearing if needed for records.</p>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeClearModal()">Cancel</button>
                <button type="submit" class="btn btn-danger" onclick="return confirm('Are you sure you want to clear the selected logs? This action cannot be undone.')">
                    <i class="fas fa-trash"></i> Clear Logs
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Auto-refresh every 30 seconds
setInterval(function() {
    // Only refresh if no modals are open
    if (!document.getElementById('exportModal').style.display && 
        !document.getElementById('clearModal').style.display) {
        location.reload();
    }
}, 30000);

// Modal functions
function openExportModal() {
    document.getElementById('exportModal').style.display = 'block';
}

function closeExportModal() {
    document.getElementById('exportModal').style.display = 'none';
}

function openClearModal() {
    document.getElementById('clearModal').style.display = 'block';
}

function closeClearModal() {
    document.getElementById('clearModal').style.display = 'none';
}

// Close modals when clicking outside
window.onclick = function(event) {
    const exportModal = document.getElementById('exportModal');
    const clearModal = document.getElementById('clearModal');
    
    if (event.target === exportModal) {
        closeExportModal();
    }
    if (event.target === clearModal) {
        closeClearModal();
    }
}

// Real-time search (debounced)
let searchTimeout;
document.getElementById('search').addEventListener('input', function() {
    clearTimeout(searchTimeout);
    const searchValue = this.value;
    
    searchTimeout = setTimeout(function() {
        if (searchValue.length >= 3 || searchValue.length === 0) {
            // Update URL with search parameter
            const url = new URL(window.location);
            if (searchValue.length === 0) {
                url.searchParams.delete('search');
            } else {
                url.searchParams.set('search', searchValue);
            }
            url.searchParams.set('page', '1'); // Reset to first page
            window.location.href = url.toString();
        }
    }, 500);
});

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Ctrl+E for export
    if (e.ctrlKey && e.key === 'e') {
        e.preventDefault();
        openExportModal();
    }
    
    // Ctrl+R for refresh
    if (e.ctrlKey && e.key === 'r') {
        e.preventDefault();
        location.reload();
    }
    
    // Escape to close modals
    if (e.key === 'Escape') {
        closeExportModal();
        closeClearModal();
    }
});

// Highlight current filters
document.addEventListener('DOMContentLoaded', function() {
    const activeFilters = [];
    
    // Check which filters are active
    const filters = ['user', 'action', 'module_filter', 'date_range', 'search'];
    filters.forEach(function(filterId) {
        const element = document.getElementById(filterId);
        if (element && element.value) {
            activeFilters.push(element);
            element.style.borderColor = '#3498db';
            element.style.backgroundColor = '#e3f2fd';
        }
    });
    
    // Show active filter count
    if (activeFilters.length > 0) {
        const filterTitle = document.querySelector('.filters-panel .panel-title');
        const badge = document.createElement('span');
        badge.textContent = activeFilters.length;
        badge.style.background = '#e74c3c';
        badge.style.color = 'white';
        badge.style.borderRadius = '50%';
        badge.style.padding = '2px 6px';
        badge.style.fontSize = '11px';
        badge.style.marginLeft = '8px';
        filterTitle.appendChild(badge);
    }
});

// Table row click to show details
document.querySelectorAll('.table tbody tr').forEach(function(row) {
    row.addEventListener('click', function() {
        const details = this.querySelector('.log-details').title;
        if (details && details.length > 50) {
            alert('Full Details:\n\n' + details);
        }
    });
});

// Auto-set today's date in export form
document.getElementById('end_date').value = new Date().toISOString().split('T')[0];

// Live statistics update
function updateStats() {
    fetch('?module=activity_logs&ajax=stats')
        .then(response => response.json())
        .then(data => {
            if (data.today_logs !== undefined) {
                document.querySelector('.stat-card.today .stat-number').textContent = data.today_logs.toLocaleString();
            }
            if (data.active_users_today !== undefined) {
                document.querySelector('.stat-card.users .stat-number').textContent = data.active_users_today.toLocaleString();
            }
        })
        .catch(error => console.log('Stats update failed:', error));
}

// Update stats every minute
setInterval(updateStats, 60000);
</script>