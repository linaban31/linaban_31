<?php
/**
 * Database Update Script for Archive System
 * Run this to update the database schema
 * 
 * IMPORTANT: Run this only once! After successful update, delete this file for security.
 */

// Require database connection
require_once 'db.php';

// Simple security check
$allowed_ips = ['127.0.0.1', '::1', 'localhost'];
$client_ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

if (!in_array($client_ip, $allowed_ips)) {
    die('Access denied. This script can only be run from localhost.');
}

// Check if already updated
$check_column = false;
try {
    $stmt = $pdo->query("SHOW COLUMNS FROM residents LIKE 'archived_at'");
    $check_column = $stmt->rowCount() > 0;
} catch (Exception $e) {
    // Continue with update
}

if ($check_column && !isset($_GET['force'])) {
    echo "<h2>Database appears to already be updated!</h2>";
    echo "<p>If you want to run the update again, <a href='?force=1'>click here</a></p>";
    echo "<p><strong>Warning:</strong> Running updates multiple times may cause errors.</p>";
    exit;
}

$updates = [
    // 1. Add archive columns sa residents table
    "ALTER TABLE residents 
     ADD COLUMN IF NOT EXISTS archived_at DATETIME NULL DEFAULT NULL,
     ADD COLUMN IF NOT EXISTS archived_by VARCHAR(100) NULL DEFAULT NULL,
     ADD COLUMN IF NOT EXISTS created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
     ADD COLUMN IF NOT EXISTS updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",

    // 2. Update activity_logs table
    "ALTER TABLE activity_logs 
     ADD COLUMN IF NOT EXISTS record_id INT NULL DEFAULT NULL",

    // 3. Add indexes for performance
    "ALTER TABLE residents 
     ADD INDEX IF NOT EXISTS idx_archived_at (archived_at)",

    "ALTER TABLE residents 
     ADD INDEX IF NOT EXISTS idx_status (archived_at, created_at)",

    "ALTER TABLE activity_logs 
     ADD INDEX IF NOT EXISTS idx_username (username)",

    "ALTER TABLE activity_logs 
     ADD INDEX IF NOT EXISTS idx_action (action)",

    "ALTER TABLE activity_logs 
     ADD INDEX IF NOT EXISTS idx_module (module)",

    "ALTER TABLE activity_logs 
     ADD INDEX IF NOT EXISTS idx_created_at (created_at)",

    "ALTER TABLE activity_logs 
     ADD INDEX IF NOT EXISTS idx_record_id (record_id)",

    // 4. Create view for active residents
    "CREATE OR REPLACE VIEW active_residents AS
     SELECT * FROM residents 
     WHERE archived_at IS NULL
     ORDER BY last_name, first_name",

    // 5. Create view for archived residents
    "CREATE OR REPLACE VIEW archived_residents AS
     SELECT *, 
            DATEDIFF(CURRENT_DATE, DATE(archived_at)) AS days_archived
     FROM residents 
     WHERE archived_at IS NOT NULL
     ORDER BY archived_at DESC",

    // 6. Create failed login attempts table
    "CREATE TABLE IF NOT EXISTS failed_login_attempts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) NOT NULL,
        ip_address VARCHAR(45) NOT NULL,
        user_agent TEXT,
        attempt_time DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_username_ip (username, ip_address),
        INDEX idx_attempt_time (attempt_time)
    )",

    // 7. Create active sessions table
    "CREATE TABLE IF NOT EXISTS active_sessions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        session_id VARCHAR(128) NOT NULL UNIQUE,
        username VARCHAR(100) NOT NULL,
        ip_address VARCHAR(45) NOT NULL,
        user_agent TEXT,
        login_time DATETIME DEFAULT CURRENT_TIMESTAMP,
        last_activity DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_session_id (session_id),
        INDEX idx_username (username),
        INDEX idx_last_activity (last_activity)
    )"
];

// Optional tables (these might not exist yet)
$optional_updates = [
    "households" => [
        "ALTER TABLE households 
         ADD COLUMN IF NOT EXISTS archived_at DATETIME NULL DEFAULT NULL,
         ADD COLUMN IF NOT EXISTS archived_by VARCHAR(100) NULL DEFAULT NULL,
         ADD COLUMN IF NOT EXISTS created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
         ADD COLUMN IF NOT EXISTS updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
         
        "ALTER TABLE households 
         ADD INDEX IF NOT EXISTS idx_archived_at (archived_at)"
    ],
    
    "barangay_officials" => [
        "ALTER TABLE barangay_officials 
         ADD COLUMN IF NOT EXISTS archived_at DATETIME NULL DEFAULT NULL,
         ADD COLUMN IF NOT EXISTS archived_by VARCHAR(100) NULL DEFAULT NULL,
         ADD COLUMN IF NOT EXISTS created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
         ADD COLUMN IF NOT EXISTS updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
         
        "ALTER TABLE barangay_officials 
         ADD INDEX IF NOT EXISTS idx_archived_at (archived_at)"
    ],
    
    "blotter_records" => [
        "ALTER TABLE blotter_records 
         ADD COLUMN IF NOT EXISTS archived_at DATETIME NULL DEFAULT NULL,
         ADD COLUMN IF NOT EXISTS archived_by VARCHAR(100) NULL DEFAULT NULL,
         ADD COLUMN IF NOT EXISTS created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
         ADD COLUMN IF NOT EXISTS updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
         
        "ALTER TABLE blotter_records 
         ADD INDEX IF NOT EXISTS idx_archived_at (archived_at)"
    ]
];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Update - Barangay Bahay System</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #2c3e50;
            border-bottom: 2px solid #3498db;
            padding-bottom: 10px;
        }
        .success {
            background: #d4edda;
            color: #155724;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
            border-left: 4px solid #28a745;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
            border-left: 4px solid #dc3545;
        }
        .warning {
            background: #fff3cd;
            color: #856404;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
            border-left: 4px solid #ffc107;
        }
        .info {
            background: #d1ecf1;
            color: #0c5460;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
            border-left: 4px solid #17a2b8;
        }
        code {
            background: #f8f9fa;
            padding: 2px 5px;
            border-radius: 3px;
            font-family: monospace;
        }
        .sql-query {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
            font-family: monospace;
            font-size: 12px;
            margin: 5px 0;
            white-space: pre-wrap;
            border-left: 3px solid #6c757d;
        }
        .btn {
            background: #dc3545;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin-top: 20px;
        }
        .btn:hover {
            background: #c82333;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🏛️ Barangay Bahay System - Database Update</h1>
        
        <div class="info">
            <strong>Archive System Enhancement</strong><br>
            This update will add archive functionality to the system for transparency.
            Records will no longer be permanently deleted, they will be archived instead.
        </div>

        <?php
        echo "<h2>🔄 Running Database Updates...</h2>";
        
        $success_count = 0;
        $error_count = 0;
        $errors = [];

        // Run required updates
        foreach ($updates as $index => $sql) {
            try {
                $pdo->exec($sql);
                echo "<div class='success'>✅ Update " . ($index + 1) . " successful</div>";
                $success_count++;
            } catch (PDOException $e) {
                echo "<div class='error'>❌ Update " . ($index + 1) . " failed: " . htmlspecialchars($e->getMessage()) . "</div>";
                echo "<div class='sql-query'>" . htmlspecialchars($sql) . "</div>";
                $errors[] = $e->getMessage();
                $error_count++;
            }
        }

        // Run optional updates (for tables that might not exist)
        echo "<h3>📋 Optional Table Updates</h3>";
        foreach ($optional_updates as $table_name => $table_updates) {
            echo "<h4>Table: {$table_name}</h4>";
            
            // Check if table exists
            try {
                $stmt = $pdo->query("SHOW TABLES LIKE '{$table_name}'");
                $table_exists = $stmt->rowCount() > 0;
                
                if ($table_exists) {
                    foreach ($table_updates as $sql) {
                        try {
                            $pdo->exec($sql);
                            echo "<div class='success'>✅ {$table_name} update successful</div>";
                            $success_count++;
                        } catch (PDOException $e) {
                            echo "<div class='error'>❌ {$table_name} update failed: " . htmlspecialchars($e->getMessage()) . "</div>";
                            $error_count++;
                        }
                    }
                } else {
                    echo "<div class='warning'>⚠️ Table '{$table_name}' does not exist - skipping</div>";
                }
            } catch (Exception $e) {
                echo "<div class='error'>❌ Error checking table '{$table_name}': " . htmlspecialchars($e->getMessage()) . "</div>";
            }
        }

        // Summary
        echo "<h2>📊 Update Summary</h2>";
        echo "<div class='info'>";
        echo "<strong>✅ Successful updates:</strong> {$success_count}<br>";
        echo "<strong>❌ Failed updates:</strong> {$error_count}<br>";
        echo "<strong>📅 Update time:</strong> " . date('Y-m-d H:i:s') . "<br>";
        echo "</div>";

        if ($error_count == 0) {
            echo "<div class='success'>";
            echo "<strong>🎉 All updates completed successfully!</strong><br>";
            echo "Archive system is now active. Available features:<br>";
            echo "• Archive/Restore residents instead of delete<br>";
            echo "• Activity logging with record tracking<br>";
            echo "• Enhanced security features<br>";
            echo "• Performance improvements with indexes<br>";
            echo "</div>";
            
            echo "<div class='warning'>";
            echo "<strong>⚠️ IMPORTANT SECURITY NOTICE:</strong><br>";
            echo "Please delete this file (<code>database_update.php</code>) after successful update for security!";
            echo "</div>";
            
        } else {
            echo "<div class='error'>";
            echo "<strong>⚠️ Some updates failed.</strong><br>";
            echo "You may need to run these manually or check your database permissions.";
            echo "</div>";
        }

        // Test the updates
        echo "<h2>🧪 Testing Updates</h2>";
        try {
            // Test if archived_at column exists
            $stmt = $pdo->query("SHOW COLUMNS FROM residents LIKE 'archived_at'");
            if ($stmt->rowCount() > 0) {
                echo "<div class='success'>✅ Archive columns added successfully</div>";
            } else {
                echo "<div class='error'>❌ Archive columns not found</div>";
            }

            // Test views
            $stmt = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'VIEW'");
            $views = $stmt->fetchAll(PDO::FETCH_COLUMN);
            if (in_array('active_residents', $views)) {
                echo "<div class='success'>✅ active_residents view created</div>";
            }
            if (in_array('archived_residents', $views)) {
                echo "<div class='success'>✅ archived_residents view created</div>";
            }

            // Test record counts
            $stmt = $pdo->query("SELECT COUNT(*) as total FROM residents");
            $total_residents = $stmt->fetchColumn();
            
            $stmt = $pdo->query("SELECT COUNT(*) as active FROM residents WHERE archived_at IS NULL");
            $active_residents = $stmt->fetchColumn();
            
            echo "<div class='info'>";
            echo "<strong>📊 Current Data:</strong><br>";
            echo "Total residents: {$total_residents}<br>";
            echo "Active residents: {$active_residents}<br>";
            echo "Archived residents: " . ($total_residents - $active_residents) . "<br>";
            echo "</div>";

        } catch (Exception $e) {
            echo "<div class='error'>❌ Testing failed: " . htmlspecialchars($e->getMessage()) . "</div>";
        }
        ?>

        <div class="warning">
            <strong>📝 What to do next:</strong><br>
            1. Test the archive functionality sa resident module<br>
            2. Check if the activity logs have records<br>
            3. Delete this file for security<br>
            4. Test the form submission protection<br>
        </div>

        <a href="dashboard.php" class="btn">🏠 Go to Dashboard</a>
        
        <?php if ($error_count == 0): ?>
        <div style="margin-top: 20px; text-align: center;">
            <strong style="color: #28a745;">
                🎉 Update completed successfully! You can now use the enhanced archive system.
            </strong>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>