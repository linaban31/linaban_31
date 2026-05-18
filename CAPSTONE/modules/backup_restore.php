<?php
// Security check - prevent direct access
if (!defined('DASHBOARD_ACCESS')) {
    define('DASHBOARD_ACCESS', true);
}

// Admin only access check
if ($role !== 'admin') {
    echo "<div class='alert alert-danger'>Access denied. Admin privileges required.</div>";
    exit;
}

// Handle form submissions
if (isset($_POST['action'])) {
    switch ($_POST['action']) {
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
                    $_SESSION['success_message'] = 'Backup created successfully!';
                } else {
                    $_SESSION['error_message'] = 'Backup creation failed: ' . implode("\n", $output);
                }
                
            } catch (Exception $e) {
                $_SESSION['error_message'] = 'Error creating backup: ' . $e->getMessage();
            }
            header('Location: ?module=backup_restore');
            exit;
            
        case 'delete_backup':
            try {
                $filename = $_POST['filename'] ?? '';
                $backup_path = 'backups/' . basename($filename);
                
                if (file_exists($backup_path)) {
                    if (unlink($backup_path)) {
                        $_SESSION['success_message'] = 'Backup deleted successfully!';
                    } else {
                        $_SESSION['error_message'] = 'Failed to delete backup file';
                    }
                } else {
                    $_SESSION['error_message'] = 'Backup file not found';
                }
            } catch (Exception $e) {
                $_SESSION['error_message'] = 'Error deleting backup: ' . $e->getMessage();
            }
            header('Location: ?module=backup_restore');
            exit;
            
        case 'restore_backup':
            try {
                $filename = $_POST['filename'] ?? '';
                $backup_path = 'backups/' . basename($filename);
                
                if (!file_exists($backup_path)) {
                    $_SESSION['error_message'] = 'Backup file not found';
                    header('Location: ?module=backup_restore');
                    exit;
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
                    $_SESSION['success_message'] = 'Database restored successfully!';
                } else {
                    $_SESSION['error_message'] = 'Restore failed: ' . implode("\n", $output);
                }
                
            } catch (Exception $e) {
                $_SESSION['error_message'] = 'Error restoring backup: ' . $e->getMessage();
            }
            header('Location: ?module=backup_restore');
            exit;
    }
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
.backup-container {
    max-width: 1200px;
    margin: 0 auto;
}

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

.section-title {
    font-size: 20px;
    font-weight: bold;
    color: #2c3e50;
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 2px solid #ecf0f1;
}

.action-buttons {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 20px;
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

.backup-list {
    background: white;
    border-radius: 10px;
    padding: 25px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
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

.btn-sm {
    padding: 6px 12px;
    font-size: 12px;
}

.alert {
    padding: 15px;
    margin-bottom: 20px;
    border: 1px solid transparent;
    border-radius: 5px;
    display: none;
}

.alert-success {
    color: #155724;
    background-color: #d4edda;
    border-color: #c3e6cb;
}

.alert-danger {
    color: #721c24;
    background-color: #f8d7da;
    border-color: #f5c6cb;
}

.alert-info {
    color: #0c5460;
    background-color: #d1ecf1;
    border-color: #bee5eb;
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

@media (max-width: 768px) {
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

<div class="backup-container">
    <!-- Page Header -->
    <div class="section-title">
        <i class="fas fa-database"></i> Backup & Restore Management
    </div>

    <!-- Alert Messages -->
    <div id="alert-container">
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success" style="display: block;">
                <?= htmlspecialchars($_SESSION['success_message']) ?>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger" style="display: block;">
                <?= htmlspecialchars($_SESSION['error_message']) ?>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>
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
        <h3 class="section-title">
            <i class="fas fa-tools"></i> Backup Operations
        </h3>
        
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
        <h3 class="section-title">
            <i class="fas fa-list"></i> Available Backups
        </h3>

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

<script>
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