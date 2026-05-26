<?php
// modules/settings.php
// This file should be placed in the modules/ directory

// Security check - prevent direct access
if (!defined('DASHBOARD_ACCESS')) {
    define('DASHBOARD_ACCESS', true);
}

// Admin only access check
if ($role !== 'admin') {
    echo "<div class='alert alert-error'>Access denied. Admin privileges required.</div>";
    exit;
}

// Initialize variables
$success_message = '';
$error_message = '';

// Handle form submissions for all settings sections
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'update_barangay_info':
                    $stmt = $pdo->prepare("
                        UPDATE barangay_settings 
                        SET barangay_name = ?, municipality = ?, province = ?, region = ?, 
                            zip_code = ?, contact_number = ?, email_address = ?, 
                            barangay_logo = ?, description = ?
                        WHERE id = 1
                    ");
                    
                    // Handle logo upload
                    $logo_path = $_POST['existing_logo'];
                    if (isset($_FILES['barangay_logo']) && $_FILES['barangay_logo']['error'] === UPLOAD_ERR_OK) {
                        $upload_dir = 'uploads/settings/';
                        if (!file_exists($upload_dir)) {
                            mkdir($upload_dir, 0777, true);
                        }
                        
                        // Delete old logo if exists
                        if ($logo_path && file_exists($logo_path)) {
                            unlink($logo_path);
                        }
                        
                        $file_extension = pathinfo($_FILES['barangay_logo']['name'], PATHINFO_EXTENSION);
                        $logo_filename = 'barangay_logo.' . $file_extension;
                        $logo_path = $upload_dir . $logo_filename;
                        
                        move_uploaded_file($_FILES['barangay_logo']['tmp_name'], $logo_path);
                    }
                    
                    $stmt->execute([
                        $_POST['barangay_name'],
                        $_POST['municipality'],
                        $_POST['province'],
                        $_POST['region'],
                        $_POST['zip_code'],
                        $_POST['contact_number'],
                        $_POST['email_address'],
                        $logo_path,
                        $_POST['description']
                    ]);
                    
                    $success_message = "Barangay information updated successfully!";
                    break;
                    
                case 'update_system_settings':
                    $stmt = $pdo->prepare("
                        UPDATE system_settings 
                        SET session_timeout = ?, max_login_attempts = ?, lockout_duration = ?, 
                            password_min_length = ?, require_password_uppercase = ?, 
                            require_password_numbers = ?, require_password_symbols = ?,
                            backup_frequency = ?, maintenance_mode = ?
                        WHERE id = 1
                    ");
                    
                    $stmt->execute([
                        $_POST['session_timeout'],
                        $_POST['max_login_attempts'],
                        $_POST['lockout_duration'],
                        $_POST['password_min_length'],
                        isset($_POST['require_password_uppercase']) ? 1 : 0,
                        isset($_POST['require_password_numbers']) ? 1 : 0,
                        isset($_POST['require_password_symbols']) ? 1 : 0,
                        $_POST['backup_frequency'],
                        isset($_POST['maintenance_mode']) ? 1 : 0
                    ]);
                    
                    $success_message = "System settings updated successfully!";
                    break;
                    
                case 'change_password':
                    // Verify current password
                    $stmt = $pdo->prepare("SELECT password FROM users WHERE username = ?");
                    $stmt->execute([$username]);
                    $user = $stmt->fetch();
                    
                    if (!$user || !password_verify($_POST['current_password'], $user['password'])) {
                        $error_message = "Current password is incorrect.";
                    } elseif ($_POST['new_password'] !== $_POST['confirm_password']) {
                        $error_message = "New passwords do not match.";
                    } elseif (strlen($_POST['new_password']) < 6) {
                        $error_message = "Password must be at least 6 characters long.";
                    } else {
                        // Update password
                        $hashed_password = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = ?");
                        $stmt->execute([$hashed_password, $username]);
                        
                        $success_message = "Password changed successfully!";
                    }
                    break;
                    
                case 'update_notification_settings':
                    // Check if user notification settings exist
                    $stmt = $pdo->prepare("SELECT id FROM user_notification_settings WHERE user_id = (SELECT id FROM users WHERE username = ?)");
                    $stmt->execute([$username]);
                    $exists = $stmt->fetch();
                    
                    if ($exists) {
                        $stmt = $pdo->prepare("
                            UPDATE user_notification_settings 
                            SET email_notifications = ?, sms_notifications = ?, 
                                browser_notifications = ?, daily_reports = ?
                            WHERE user_id = (SELECT id FROM users WHERE username = ?)
                        ");
                    } else {
                        $stmt = $pdo->prepare("
                            INSERT INTO user_notification_settings 
                            (user_id, email_notifications, sms_notifications, browser_notifications, daily_reports) 
                            VALUES ((SELECT id FROM users WHERE username = ?), ?, ?, ?, ?)
                        ");
                    }
                    
                    if ($exists) {
                        $stmt->execute([
                            isset($_POST['email_notifications']) ? 1 : 0,
                            isset($_POST['sms_notifications']) ? 1 : 0,
                            isset($_POST['browser_notifications']) ? 1 : 0,
                            isset($_POST['daily_reports']) ? 1 : 0,
                            $username
                        ]);
                    } else {
                        $stmt->execute([
                            $username,
                            isset($_POST['email_notifications']) ? 1 : 0,
                            isset($_POST['sms_notifications']) ? 1 : 0,
                            isset($_POST['browser_notifications']) ? 1 : 0,
                            isset($_POST['daily_reports']) ? 1 : 0
                        ]);
                    }
                    
                    $success_message = "Notification settings updated successfully!";
                    break;
                    
                case 'create_backup':
                    try {
                        $backup_name = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
                        $backup_path = 'backups/' . $backup_name;
                        
                        // Create backups directory if it doesn't exist
                        if (!is_dir('backups')) {
                            mkdir('backups', 0755, true);
                        }
                        
                        // Get database configuration
                        $host = 'localhost';
                        $dbname = 'user';
                        $db_username = 'root';
                        $db_password = '';
                        
                        // Create backup using mysqldump (use full XAMPP path)
                        $mysqldump_path = 'C:\\xampp\\mysql\\bin\\mysqldump.exe';
                        $command = "\"$mysqldump_path\" --host=$host --user=$db_username --single-transaction --routines --triggers $dbname > $backup_path 2>&1";
                        
                        $output = [];
                        $return_code = 0;
                        exec($command, $output, $return_code);
                        
                        if ($return_code === 0 && file_exists($backup_path)) {
                            $success_message = 'Backup created successfully!';
                        } else {
                            $error_message = 'Backup creation failed: ' . implode("\n", $output);
                        }
                        
                    } catch (Exception $e) {
                        $error_message = 'Error creating backup: ' . $e->getMessage();
                    }
                    break;
                    
                case 'delete_backup':
                    try {
                        $filename = $_POST['filename'] ?? '';
                        $backup_path = 'backups/' . basename($filename);
                        
                        if (file_exists($backup_path)) {
                            if (unlink($backup_path)) {
                                $success_message = 'Backup deleted successfully!';
                            } else {
                                $error_message = 'Failed to delete backup file';
                            }
                        } else {
                            $error_message = 'Backup file not found';
                        }
                    } catch (Exception $e) {
                        $error_message = 'Error deleting backup: ' . $e->getMessage();
                    }
                    break;
                    
                case 'restore_backup':
                    try {
                        $filename = $_POST['filename'] ?? '';
                        $backup_path = 'backups/' . basename($filename);
                        
                        if (!file_exists($backup_path)) {
                            $error_message = 'Backup file not found';
                            break;
                        }
                        
                        // Database configuration
                        $host = 'localhost';
                        $dbname = 'user';
                        $db_username = 'root';
                        $db_password = '';
                        
                        // Restore database (use full XAMPP path)
                        $mysql_path = 'C:\\xampp\\mysql\\bin\\mysql.exe';
                        $command = "\"$mysql_path\" --host=$host --user=$db_username $dbname < $backup_path 2>&1";
                        
                        $output = [];
                        $return_code = 0;
                        exec($command, $output, $return_code);
                        
                        if ($return_code === 0) {
                            $success_message = 'Database restored successfully!';
                        } else {
                            $error_message = 'Restore failed: ' . implode("\n", $output);
                        }
                        
                    } catch (Exception $e) {
                        $error_message = 'Error restoring backup: ' . $e->getMessage();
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

// Get current settings
try {
    // Get barangay information
    $stmt = $pdo->query("SELECT * FROM barangay_settings WHERE id = 1");
    $barangay_info = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get system settings
    $stmt = $pdo->query("SELECT * FROM system_settings WHERE id = 1");
    $system_settings = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get user notification settings
    $stmt = $pdo->prepare("
        SELECT * FROM user_notification_settings 
        WHERE user_id = (SELECT id FROM users WHERE username = ?)
    ");
    $stmt->execute([$username]);
    $notification_settings = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // If no settings exist, create default ones
    if (!$barangay_info) {
        $stmt = $pdo->prepare("
            INSERT INTO barangay_settings (id, barangay_name, municipality, province, region) 
            VALUES (1, 'Barangay Abugon', 'Municipality Name', 'Province Name', 'Region Name')
        ");
        $stmt->execute();
        
        $stmt = $pdo->query("SELECT * FROM barangay_settings WHERE id = 1");
        $barangay_info = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    if (!$system_settings) {
        $stmt = $pdo->prepare("
            INSERT INTO system_settings (id, session_timeout, max_login_attempts, lockout_duration, password_min_length) 
            VALUES (1, 1800, 3, 300, 6)
        ");
        $stmt->execute();
        
        $stmt = $pdo->query("SELECT * FROM system_settings WHERE id = 1");
        $system_settings = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
    $barangay_info = [];
    $system_settings = [];
    $notification_settings = [];
}

// Helper function to format file sizes
function formatBytes($size, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    $base = log($size, 1024);
    return round(pow(1024, $base - floor($base)), $precision) . ' ' . $units[floor($base)];
}

// Get existing backup files
$backup_files = [];
if (is_dir('backups')) {
    $files = glob('backups/*.sql');
    foreach ($files as $file) {
        $backup_files[] = [
            'name' => basename($file),
            'size' => formatBytes(filesize($file)),
            'date' => date('Y-m-d H:i:s', filemtime($file)),
            'path' => $file
        ];
    }
    // Sort by date (newest first)
    usort($backup_files, function($a, $b) {
        return strcmp($b['date'], $a['date']);
    });
}

// Get database statistics
try {
    $stmt = $pdo->query("SELECT COUNT(*) as table_count FROM information_schema.tables WHERE table_schema = 'user'");
    $table_count = $stmt->fetch()['table_count'] ?? 0;
    
    $stmt = $pdo->query("SELECT SUM(data_length + index_length) as db_size FROM information_schema.tables WHERE table_schema = 'user'");
    $db_size = $stmt->fetch()['db_size'] ?? 0;
    
} catch (Exception $e) {
    $table_count = 0;
    $db_size = 0;
}
?>

<style>
.settings-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 2px solid #ecf0f1;
}

.settings-title {
    font-size: 28px;
    font-weight: bold;
    color: #2c3e50;
    margin: 0;
}

.settings-container {
    display: grid;
    grid-template-columns: 1fr;
    gap: 30px;
}

.settings-section {
    background: white;
    border-radius: 15px;
    padding: 30px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    border: 1px solid #ecf0f1;
}

.section-header {
    display: flex;
    align-items: center;
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 2px solid #ecf0f1;
}

.section-icon {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 15px;
    font-size: 20px;
    color: white;
}

.section-icon.barangay { background: linear-gradient(135deg, #667eea, #764ba2); }
.section-icon.system { background: linear-gradient(135deg, #f093fb, #f5576c); }
.section-icon.security { background: linear-gradient(135deg, #4facfe, #00f2fe); }
.section-icon.notifications { background: linear-gradient(135deg, #43e97b, #38f9d7); }
.section-icon.backup { background: linear-gradient(135deg, #f6d365, #fda085); }

.section-info h3 {
    margin: 0 0 5px 0;
    font-size: 20px;
    font-weight: bold;
    color: #2c3e50;
}

.section-info p {
    margin: 0;
    color: #7f8c8d;
    font-size: 14px;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group.full-width {
    grid-column: 1 / -1;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #2c3e50;
    font-size: 14px;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #ecf0f1;
    border-radius: 8px;
    font-size: 14px;
    transition: all 0.3s ease;
    background: #f8f9fa;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #3498db;
    background: white;
    box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
}

.form-group textarea {
    resize: vertical;
    min-height: 100px;
}

.checkbox-group {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    margin-top: 10px;
}

.checkbox-item {
    display: flex;
    align-items: center;
    gap: 8px;
}

.checkbox-item input[type="checkbox"] {
    width: auto;
    margin: 0;
}

.checkbox-item label {
    margin: 0;
    font-weight: 500;
    color: #555;
    font-size: 14px;
}

.btn-save {
    background: linear-gradient(135deg, #3498db, #2980b9);
    color: white;
    border: none;
    padding: 12px 30px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 600;
    font-size: 14px;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-top: 10px;
}

.btn-save:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(52, 152, 219, 0.4);
}

.btn {
    padding: 12px 24px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s ease;
    text-decoration: none;
}

.btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
}

.btn-primary {
    background: #3498db;
    color: white;
}

.btn-primary:hover {
    background: #2980b9;
}

.btn-success {
    background: #2ecc71;
    color: white;
}

.btn-success:hover {
    background: #27ae60;
}

.btn-danger {
    background: #e74c3c;
    color: white;
}

.btn-danger:hover {
    background: #c0392b;
}

.btn-warning {
    background: #f39c12;
    color: white;
}

.btn-warning:hover {
    background: #d68910;
}

.btn-sm {
    padding: 6px 12px;
    font-size: 12px;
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

.current-logo {
    max-width: 100px;
    max-height: 100px;
    border-radius: 8px;
    border: 2px solid #ecf0f1;
    margin-top: 10px;
}

.info-card {
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 15px;
    margin-top: 10px;
}

.info-card h4 {
    margin: 0 0 10px 0;
    color: #2c3e50;
    font-size: 16px;
}

.info-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.info-list li {
    padding: 5px 0;
    color: #555;
    font-size: 14px;
}

.info-list li strong {
    color: #2c3e50;
}

.security-info {
    background: linear-gradient(135deg, #ffecd2, #fcb69f);
    border: none;
    color: #d35400;
}

.password-requirements {
    background: #e8f4f8;
    border: 1px solid #bee5eb;
    border-radius: 6px;
    padding: 15px;
    margin-top: 10px;
}

.password-requirements h5 {
    margin: 0 0 10px 0;
    color: #0c5460;
}

.password-requirements ul {
    margin: 0;
    padding-left: 20px;
    color: #0c5460;
    font-size: 13px;
}

/* Backup specific styles */
.backup-stats {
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

.stat-card.database { border-left-color: #3498db; }
.stat-card.backups { border-left-color: #2ecc71; }
.stat-card.size { border-left-color: #f39c12; }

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

.stat-icon.database { color: #3498db; }
.stat-icon.backups { color: #2ecc71; }
.stat-icon.size { color: #f39c12; }

.stat-number {
    font-size: 36px;
    font-weight: bold;
    color: #2c3e50;
    line-height: 1;
}

.backup-actions {
    background: white;
    border-radius: 10px;
    padding: 25px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    margin-bottom: 30px;
}

.action-buttons {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

.backup-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
}

.backup-table th,
.backup-table td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #ecf0f1;
}

.backup-table th {
    background: #f8f9fa;
    font-weight: 600;
    color: #2c3e50;
}

.backup-table tr:hover {
    background: #f8f9fa;
}

.backup-actions-cell {
    display: flex;
    gap: 8px;
}

.no-backups {
    text-align: center;
    color: #95a5a6;
    font-style: italic;
    padding: 40px;
}

.backup-info {
    background: #e8f4fd;
    border-left: 4px solid #3498db;
    padding: 15px;
    margin-bottom: 20px;
    border-radius: 5px;
}

.backup-warning {
    background: #fff3cd;
    border-left: 4px solid #ffc107;
    padding: 15px;
    margin-bottom: 20px;
    border-radius: 5px;
    color: #856404;
}

.loading {
    opacity: 0.6;
    pointer-events: none;
}

.spinner {
    display: inline-block;
    width: 16px;
    height: 16px;
    border: 2px solid #f3f3f3;
    border-top: 2px solid #3498db;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

@media (max-width: 768px) {
    .settings-header {
        flex-direction: column;
        gap: 15px;
        text-align: center;
    }
    
    .form-grid {
        grid-template-columns: 1fr;
    }
    
    .checkbox-group {
        flex-direction: column;
        gap: 10px;
    }
    
    .section-header {
        flex-direction: column;
        text-align: center;
        gap: 15px;
    }
    
    .section-icon {
        margin-right: 0;
    }
    
    .backup-stats {
        grid-template-columns: 1fr;
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .backup-table {
        font-size: 14px;
    }
    
    .backup-actions-cell {
        flex-direction: column;
    }
}
</style>

<div class="settings-container-wrapper">
    <!-- Header -->
    <div class="settings-header">
        <h2 class="settings-title">
            <i class="fas fa-cog"></i> System Settings
        </h2>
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

    <div class="settings-container">
        <!-- Barangay Information Settings -->
        <div class="settings-section">
            <div class="section-header">
                <div class="section-icon barangay">
                    <i class="fas fa-map-marker-alt"></i>
                </div>
                <div class="section-info">
                    <h3>Barangay Information</h3>
                    <p>Update your barangay's basic information and contact details</p>
                </div>
            </div>
            
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update_barangay_info">
                <input type="hidden" name="existing_logo" value="<?= htmlspecialchars($barangay_info['barangay_logo'] ?? '') ?>">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="barangay_name">Barangay Name *</label>
                        <input type="text" name="barangay_name" id="barangay_name" required 
                               value="<?= htmlspecialchars($barangay_info['barangay_name'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="municipality">Municipality *</label>
                        <input type="text" name="municipality" id="municipality" required 
                               value="<?= htmlspecialchars($barangay_info['municipality'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="province">Province *</label>
                        <input type="text" name="province" id="province" required 
                               value="<?= htmlspecialchars($barangay_info['province'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="region">Region *</label>
                        <input type="text" name="region" id="region" required 
                               value="<?= htmlspecialchars($barangay_info['region'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="zip_code">ZIP Code</label>
                        <input type="text" name="zip_code" id="zip_code" 
                               value="<?= htmlspecialchars($barangay_info['zip_code'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="contact_number">Contact Number</label>
                        <input type="text" name="contact_number" id="contact_number" 
                               value="<?= htmlspecialchars($barangay_info['contact_number'] ?? '') ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="email_address">Email Address</label>
                    <input type="email" name="email_address" id="email_address" 
                           value="<?= htmlspecialchars($barangay_info['email_address'] ?? '') ?>">
                </div>
                
                <div class="form-group">
                    <label for="barangay_logo">Barangay Logo</label>
                    <input type="file" name="barangay_logo" id="barangay_logo" accept="image/*">
                    <?php if (!empty($barangay_info['barangay_logo']) && file_exists($barangay_info['barangay_logo'])): ?>
                        <img src="<?= htmlspecialchars($barangay_info['barangay_logo']) ?>" alt="Current Logo" class="current-logo">
                    <?php endif; ?>
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea name="description" id="description" rows="4" 
                              placeholder="Brief description of the barangay..."><?= htmlspecialchars($barangay_info['description'] ?? '') ?></textarea>
                </div>
                
                <button type="submit" class="btn-save">
                    <i class="fas fa-save"></i> Save Barangay Information
                </button>
            </form>
        </div>

        <!-- System Settings -->
        <div class="settings-section">
            <div class="section-header">
                <div class="section-icon system">
                    <i class="fas fa-server"></i>
                </div>
                <div class="section-info">
                    <h3>System Configuration</h3>
                    <p>Configure system security and operational settings</p>
                </div>
            </div>
            
            <form method="POST">
                <input type="hidden" name="action" value="update_system_settings">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="session_timeout">Session Timeout (seconds)</label>
                        <input type="number" name="session_timeout" id="session_timeout" min="300" max="7200"
                               value="<?= htmlspecialchars($system_settings['session_timeout'] ?? '1800') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="max_login_attempts">Max Login Attempts</label>
                        <input type="number" name="max_login_attempts" id="max_login_attempts" min="1" max="10"
                               value="<?= htmlspecialchars($system_settings['max_login_attempts'] ?? '3') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="lockout_duration">Lockout Duration (seconds)</label>
                        <input type="number" name="lockout_duration" id="lockout_duration" min="60" max="3600"
                               value="<?= htmlspecialchars($system_settings['lockout_duration'] ?? '300') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="password_min_length">Minimum Password Length</label>
                        <input type="number" name="password_min_length" id="password_min_length" min="4" max="50"
                               value="<?= htmlspecialchars($system_settings['password_min_length'] ?? '6') ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Password Requirements</label>
                    <div class="checkbox-group">
                        <div class="checkbox-item">
                            <input type="checkbox" name="require_password_uppercase" id="require_uppercase"
                                   <?= !empty($system_settings['require_password_uppercase']) ? 'checked' : '' ?>>
                            <label for="require_uppercase">Require uppercase letters</label>
                        </div>
                        <div class="checkbox-item">
                            <input type="checkbox" name="require_password_numbers" id="require_numbers"
                                   <?= !empty($system_settings['require_password_numbers']) ? 'checked' : '' ?>>
                            <label for="require_numbers">Require numbers</label>
                        </div>
                        <div class="checkbox-item">
                            <input type="checkbox" name="require_password_symbols" id="require_symbols"
                                   <?= !empty($system_settings['require_password_symbols']) ? 'checked' : '' ?>>
                            <label for="require_symbols">Require special characters</label>
                        </div>
                    </div>
                </div>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="backup_frequency">Backup Frequency</label>
                        <select name="backup_frequency" id="backup_frequency">
                            <option value="daily" <?= ($system_settings['backup_frequency'] ?? '') === 'daily' ? 'selected' : '' ?>>Daily</option>
                            <option value="weekly" <?= ($system_settings['backup_frequency'] ?? '') === 'weekly' ? 'selected' : '' ?>>Weekly</option>
                            <option value="monthly" <?= ($system_settings['backup_frequency'] ?? '') === 'monthly' ? 'selected' : '' ?>>Monthly</option>
                            <option value="manual" <?= ($system_settings['backup_frequency'] ?? '') === 'manual' ? 'selected' : '' ?>>Manual Only</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>&nbsp;</label>
                        <div class="checkbox-item" style="margin-top: 12px;">
                            <input type="checkbox" name="maintenance_mode" id="maintenance_mode"
                                   <?= !empty($system_settings['maintenance_mode']) ? 'checked' : '' ?>>
                            <label for="maintenance_mode">Enable maintenance mode</label>
                        </div>
                    </div>
                </div>
                
                <div class="info-card">
                    <h4>System Information</h4>
                    <ul class="info-list">
                        <li><strong>Current Time:</strong> <?= date('F j, Y g:i A') ?></li>
                        <li><strong>PHP Version:</strong> <?= phpversion() ?></li>
                        <li><strong>Database:</strong> MySQL <?= $pdo->query('SELECT VERSION()')->fetchColumn() ?></li>
                        <li><strong>Server:</strong> <?= $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown' ?></li>
                    </ul>
                </div>
                
                <button type="submit" class="btn-save">
                    <i class="fas fa-save"></i> Save System Settings
                </button>
            </form>
        </div>

        <!-- Backup & Restore Settings -->
        <div class="settings-section">
            <div class="section-header">
                <div class="section-icon backup">
                    <i class="fas fa-database"></i>
                </div>
                <div class="section-info">
                    <h3>Backup & Restore</h3>
                    <p>Manage database backups and restore operations</p>
                </div>
            </div>
            
            <!-- Database Statistics -->
            <div class="backup-stats">
                <div class="stat-card database">
                    <div class="stat-header">
                        <div class="stat-title">Database Tables</div>
                        <i class="fas fa-table stat-icon database"></i>
                    </div>
                    <div class="stat-number"><?= $table_count ?></div>
                </div>

                <div class="stat-card backups">
                    <div class="stat-header">
                        <div class="stat-title">Available Backups</div>
                        <i class="fas fa-archive stat-icon backups"></i>
                    </div>
                    <div class="stat-number"><?= count($backup_files) ?></div>
                </div>

                <div class="stat-card size">
                    <div class="stat-header">
                        <div class="stat-title">Database Size</div>
                        <i class="fas fa-hdd stat-icon size"></i>
                    </div>
                    <div class="stat-number"><?= formatBytes($db_size) ?></div>
                </div>
            </div>
            
            <!-- Backup Actions -->
            <div class="backup-actions">
                <div class="backup-info">
                    <strong><i class="fas fa-info-circle"></i> Information:</strong>
                    Database backups include all tables, data, and structure. Backups are stored in the 'backups' directory and can be downloaded or restored as needed.
                </div>

                <div class="backup-warning">
                    <strong><i class="fas fa-exclamation-triangle"></i> Warning:</strong>
                    Restoring a backup will overwrite all current data. Make sure to create a current backup before restoring an older one.
                </div>

                <div class="action-buttons">
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="action" value="create_backup">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-plus"></i>
                            <span>Create New Backup</span>
                        </button>
                    </form>
                    
                    <button class="btn btn-success" onclick="location.reload()">
                        <i class="fas fa-sync-alt"></i>
                        <span>Refresh List</span>
                    </button>
                </div>
            </div>
            
            <!-- Backup List -->
            <div class="backup-list">
                <h4 style="margin-bottom: 15px; color: #2c3e50;">
                    <i class="fas fa-list"></i> Available Backups
                </h4>

                <?php if (empty($backup_files)): ?>
                    <div class="no-backups">
                        <i class="fas fa-archive" style="font-size: 48px; color: #bdc3c7; margin-bottom: 15px;"></i>
                        <p>No backup files found. Create your first backup to get started.</p>
                    </div>
                <?php else: ?>
                    <table class="backup-table">
                        <thead>
                            <tr>
                                <th><i class="fas fa-file"></i> Filename</th>
                                <th><i class="fas fa-weight"></i> Size</th>
                                <th><i class="fas fa-calendar"></i> Created</th>
                                <th><i class="fas fa-cogs"></i> Actions</th>
                            </tr>
                        </thead>
                        <tbody id="backup-table-body">
                            <?php foreach ($backup_files as $backup): ?>
                                <tr data-filename="<?= htmlspecialchars($backup['name']) ?>">
                                    <td>
                                        <i class="fas fa-database text-primary"></i>
                                        <?= htmlspecialchars($backup['name']) ?>
                                    </td>
                                    <td><?= htmlspecialchars($backup['size']) ?></td>
                                    <td><?= htmlspecialchars($backup['date']) ?></td>
                                    <td>
                                        <div class="backup-actions-cell">
                                            <a href="<?= htmlspecialchars($backup['path']) ?>" 
                                               class="btn btn-success btn-sm" 
                                               download
                                               title="Download backup">
                                                <i class="fas fa-download"></i> Download
                                            </a>
                                            
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to restore from &quot;<?= htmlspecialchars($backup['name']) ?>&quot;? This will overwrite all current data.');">
                                                <input type="hidden" name="action" value="restore_backup">
                                                <input type="hidden" name="filename" value="<?= htmlspecialchars($backup['name']) ?>">
                                                <button type="submit" class="btn btn-warning btn-sm" title="Restore backup">
                                                    <i class="fas fa-undo"></i> Restore
                                                </button>
                                            </form>
                                            
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete the backup &quot;<?= htmlspecialchars($backup['name']) ?>&quot;? This action cannot be undone.');">
                                                <input type="hidden" name="action" value="delete_backup">
                                                <input type="hidden" name="filename" value="<?= htmlspecialchars($backup['name']) ?>">
                                                <button type="submit" class="btn btn-danger btn-sm" title="Delete backup">
                                                    <i class="fas fa-trash"></i> Delete
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- Security Settings -->
        <div class="settings-section">
            <div class="section-header">
                <div class="section-icon security">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <div class="section-info">
                    <h3>Security Settings</h3>
                    <p>Change your password and security preferences</p>
                </div>
            </div>
            
            <form method="POST">
                <input type="hidden" name="action" value="change_password">
                
                <div class="form-group">
                    <label for="current_password">Current Password *</label>
                    <input type="password" name="current_password" id="current_password" required>
                </div>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="new_password">New Password *</label>
                        <input type="password" name="new_password" id="new_password" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password *</label>
                        <input type="password" name="confirm_password" id="confirm_password" required>
                    </div>
                </div>
                
                <div class="password-requirements">
                    <h5>Password Requirements:</h5>
                    <ul>
                        <li>At least <?= $system_settings['password_min_length'] ?? 6 ?> characters long</li>
                        <?php if (!empty($system_settings['require_password_uppercase'])): ?>
                            <li>Must contain uppercase letters</li>
                        <?php endif; ?>
                        <?php if (!empty($system_settings['require_password_numbers'])): ?>
                            <li>Must contain numbers</li>
                        <?php endif; ?>
                        <?php if (!empty($system_settings['require_password_symbols'])): ?>
                            <li>Must contain special characters</li>
                        <?php endif; ?>
                    </ul>
                </div>
                
                <div class="info-card security-info">
                    <h4><i class="fas fa-exclamation-triangle"></i> Security Tips</h4>
                    <ul class="info-list">
                        <li>Use a strong, unique password</li>
                        <li>Don't share your login credentials</li>
                        <li>Log out when finished using the system</li>
                        <li>Report any suspicious activity immediately</li>
                    </ul>
                </div>
                
                <button type="submit" class="btn-save">
                    <i class="fas fa-key"></i> Change Password
                </button>
            </form>
        </div>

        <!-- Notification Settings -->
        <div class="settings-section">
            <div class="section-header">
                <div class="section-icon notifications">
                    <i class="fas fa-bell"></i>
                </div>
                <div class="section-info">
                    <h3>Notification Preferences</h3>
                    <p>Manage how you receive system notifications and alerts</p>
                </div>
            </div>
            
            <form method="POST">
                <input type="hidden" name="action" value="update_notification_settings">
                
                <div class="form-group">
                    <label>Notification Types</label>
                    <div class="checkbox-group">
                        <div class="checkbox-item">
                            <input type="checkbox" name="email_notifications" id="email_notifications"
                                   <?= !empty($notification_settings['email_notifications']) ? 'checked' : '' ?>>
                            <label for="email_notifications">Email notifications</label>
                        </div>
                        <div class="checkbox-item">
                            <input type="checkbox" name="sms_notifications" id="sms_notifications"
                                   <?= !empty($notification_settings['sms_notifications']) ? 'checked' : '' ?>>
                            <label for="sms_notifications">SMS notifications</label>
                        </div>
                        <div class="checkbox-item">
                            <input type="checkbox" name="browser_notifications" id="browser_notifications"
                                   <?= !empty($notification_settings['browser_notifications']) ? 'checked' : '' ?>>
                            <label for="browser_notifications">Browser notifications</label>
                        </div>
                        <div class="checkbox-item">
                            <input type="checkbox" name="daily_reports" id="daily_reports"
                                   <?= !empty($notification_settings['daily_reports']) ? 'checked' : '' ?>>
                            <label for="daily_reports">Daily summary reports</label>
                        </div>
                    </div>
                </div>
                
                <div class="info-card">
                    <h4>Notification Information</h4>
                    <ul class="info-list">
                        <li><strong>Email notifications:</strong> Receive alerts via email for important system events</li>
                        <li><strong>SMS notifications:</strong> Get text messages for urgent matters (requires SMS gateway)</li>
                        <li><strong>Browser notifications:</strong> Show desktop notifications when using the system</li>
                        <li><strong>Daily reports:</strong> Receive daily summary of activities and statistics</li>
                    </ul>
                </div>
                
                <button type="submit" class="btn-save">
                    <i class="fas fa-save"></i> Save Notification Settings
                </button>
            </form>
        </div>
    </div>
</div>

<script>
// Password strength validation
document.getElementById('new_password').addEventListener('input', function() {
    const password = this.value;
    const minLength = <?= $system_settings['password_min_length'] ?? 6 ?>;
    const requireUppercase = <?= !empty($system_settings['require_password_uppercase']) ? 'true' : 'false' ?>;
    const requireNumbers = <?= !empty($system_settings['require_password_numbers']) ? 'true' : 'false' ?>;
    const requireSymbols = <?= !empty($system_settings['require_password_symbols']) ? 'true' : 'false' ?>;
    
    let isValid = password.length >= minLength;
    
    if (requireUppercase && !/[A-Z]/.test(password)) {
        isValid = false;
    }
    
    if (requireNumbers && !/[0-9]/.test(password)) {
        isValid = false;
    }
    
    if (requireSymbols && !/[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/.test(password)) {
        isValid = false;
    }
    
    // Visual feedback for password strength
    if (password.length > 0) {
        if (isValid) {
            this.style.borderColor = '#27ae60';
            this.style.backgroundColor = '#d5f4e6';
        } else {
            this.style.borderColor = '#e74c3c';
            this.style.backgroundColor = '#fadbd8';
        }
    } else {
        this.style.borderColor = '#ecf0f1';
        this.style.backgroundColor = '#f8f9fa';
    }
});

// Confirm password validation
document.getElementById('confirm_password').addEventListener('input', function() {
    const password = document.getElementById('new_password').value;
    const confirmPassword = this.value;
    
    if (confirmPassword.length > 0) {
        if (password === confirmPassword) {
            this.style.borderColor = '#27ae60';
            this.style.backgroundColor = '#d5f4e6';
        } else {
            this.style.borderColor = '#e74c3c';
            this.style.backgroundColor = '#fadbd8';
        }
    } else {
        this.style.borderColor = '#ecf0f1';
        this.style.backgroundColor = '#f8f9fa';
    }
});

// File upload preview for logo
document.getElementById('barangay_logo').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            // Remove existing preview if any
            const existingPreview = document.querySelector('.logo-preview');
            if (existingPreview) {
                existingPreview.remove();
            }
            
            // Create new preview
            const preview = document.createElement('img');
            preview.src = e.target.result;
            preview.className = 'current-logo logo-preview';
            preview.style.marginLeft = '10px';
            
            // Insert after file input
            document.getElementById('barangay_logo').parentNode.appendChild(preview);
        };
        reader.readAsDataURL(file);
    }
});

// Session timeout warning
let sessionTimeout = <?= ($system_settings['session_timeout'] ?? 1800) * 1000 ?>;
let warningShown = false;

setInterval(function() {
    sessionTimeout -= 60000; // Decrease by 1 minute
    
    // Show warning when 5 minutes left
    if (sessionTimeout <= 300000 && !warningShown) {
        warningShown = true;
        if (confirm('Your session will expire in 5 minutes. Do you want to continue working?')) {
            // Reset session by making a request
            fetch(window.location.href)
                .then(() => {
                    sessionTimeout = <?= ($system_settings['session_timeout'] ?? 1800) * 1000 ?>;
                    warningShown = false;
                });
        }
    }
}, 60000); // Check every minute

// Form validation before submit
document.querySelectorAll('form').forEach(function(form) {
    form.addEventListener('submit', function(e) {
        const action = this.querySelector('input[name="action"]').value;
        
        if (action === 'change_password') {
            const currentPassword = this.querySelector('input[name="current_password"]').value;
            const newPassword = this.querySelector('input[name="new_password"]').value;
            const confirmPassword = this.querySelector('input[name="confirm_password"]').value;
            
            if (newPassword !== confirmPassword) {
                e.preventDefault();
                alert('New passwords do not match.');
                return false;
            }
            
            if (newPassword.length < <?= $system_settings['password_min_length'] ?? 6 ?>) {
                e.preventDefault();
                alert('Password must be at least <?= $system_settings['password_min_length'] ?? 6 ?> characters long.');
                return false;
            }
        }
    });
});

// Auto-save draft (for large forms)
let autoSaveTimer;
document.querySelectorAll('input, textarea, select').forEach(function(element) {
    element.addEventListener('input', function() {
        clearTimeout(autoSaveTimer);
        autoSaveTimer = setTimeout(function() {
            // Save form data to localStorage as draft
            const formData = new FormData(element.closest('form'));
            const formObject = {};
            formData.forEach((value, key) => {
                formObject[key] = value;
            });
            localStorage.setItem('settings_draft', JSON.stringify(formObject));
        }, 2000); // Save after 2 seconds of inactivity
    });
});

// Load draft on page load
window.addEventListener('load', function() {
    const draft = localStorage.getItem('settings_draft');
    if (draft && confirm('Would you like to restore your unsaved changes?')) {
        const formData = JSON.parse(draft);
        Object.keys(formData).forEach(key => {
            const element = document.querySelector(`[name="${key}"]`);
            if (element) {
                element.value = formData[key];
            }
        });
    }
});

// Clear draft on successful form submission
document.querySelectorAll('form').forEach(function(form) {
    form.addEventListener('submit', function() {
        localStorage.removeItem('settings_draft');
    });
});

// Auto-hide alert messages after 5 seconds
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.display = 'none';
        }, 5000);
    });
});
</script>