-- Database Schema Updates para sa Archive System at Security Features
-- Barangay Abugon System Enhancement
-- Run kini nga SQL statements para ma-update ang database

-- 1. Add archive columns sa residents table
ALTER TABLE residents
ADD COLUMN income VARCHAR(255) NULL DEFAULT NULL AFTER nationality;
ADD COLUMN is_archived TINYINT(1) NOT NULL DEFAULT 0 AFTER updated_at; 
ADD COLUMN IF NOT EXISTS is_archived TINYINT(1) NOT NULL DEFAULT 0 AFTER updated_at;
UPDATE residents SET is_archived = 1 WHERE archived_at IS NOT NULL;
ADD COLUMN archived_at DATETIME NULL DEFAULT NULL,
ADD COLUMN archived_by VARCHAR(100) NULL DEFAULT NULL,
ADD COLUMN created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
ADD COLUMN updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- 2. Add archive columns sa households table (if exists)
ALTER TABLE households 
ADD COLUMN archived_at DATETIME NULL DEFAULT NULL,
ADD COLUMN archived_by VARCHAR(100) NULL DEFAULT NULL,
ADD COLUMN created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
ADD COLUMN updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- 3. Add archive columns sa barangay_officials table (if exists)
ALTER TABLE barangay_officials 
ADD COLUMN archived_at DATETIME NULL DEFAULT NULL,
ADD COLUMN archived_by VARCHAR(100) NULL DEFAULT NULL,
ADD COLUMN created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
ADD COLUMN updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- 4. Add archive columns sa blotter_records table (if exists)
ALTER TABLE blotter_records 
ADD COLUMN archived_at DATETIME NULL DEFAULT NULL,
ADD COLUMN archived_by VARCHAR(100) NULL DEFAULT NULL,
ADD COLUMN created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
ADD COLUMN updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- 5. Update activity_logs table para ma-enhance ang logging
ALTER TABLE activity_logs 
ADD COLUMN record_id INT NULL DEFAULT NULL,
ADD INDEX idx_username (username),
ADD INDEX idx_action (action),
ADD INDEX idx_module (module),
ADD INDEX idx_created_at (created_at),
ADD INDEX idx_record_id (record_id);

-- 6. Create indexes para sa performance sa archive queries
ALTER TABLE residents 
ADD INDEX idx_archived_at (archived_at),
ADD INDEX idx_status (archived_at, created_at);

ALTER TABLE households 
ADD INDEX idx_archived_at (archived_at),
ADD INDEX idx_status (archived_at, created_at);

ALTER TABLE barangay_officials 
ADD INDEX idx_archived_at (archived_at),
ADD INDEX idx_status (archived_at, created_at);

ALTER TABLE blotter_records 
ADD INDEX idx_archived_at (archived_at),
ADD INDEX idx_status (archived_at, created_at);

-- 7. Create view para sa active residents (para sa easy querying)
CREATE OR REPLACE VIEW active_residents AS
SELECT * FROM residents 
WHERE archived_at IS NULL
ORDER BY last_name, first_name;

-- 8. Create view para sa archived residents
CREATE OR REPLACE VIEW archived_residents AS
SELECT *, 
       DATEDIFF(CURRENT_DATE, DATE(archived_at)) AS days_archived
FROM residents 
WHERE archived_at IS NOT NULL
ORDER BY archived_at DESC;

-- 9. Create trigger para sa automatic logging sa residents table
DELIMITER //
CREATE TRIGGER residents_after_insert
AFTER INSERT ON residents
FOR EACH ROW
BEGIN
    INSERT INTO activity_logs (username, action, module, details, record_id, ip_address, created_at)
    VALUES (
        @current_user, 
        'CREATE', 
        'Resident', 
        CONCAT('Added resident: ', NEW.first_name, ' ', COALESCE(NEW.middle_name, ''), ' ', NEW.last_name),
        NEW.resident_id,
        @current_ip,
        NOW()
    );
END//

CREATE TRIGGER residents_after_update
AFTER UPDATE ON residents
FOR EACH ROW
BEGIN
    DECLARE log_details TEXT DEFAULT '';
    
    -- Check kung na-archive
    IF OLD.archived_at IS NULL AND NEW.archived_at IS NOT NULL THEN
        SET log_details = CONCAT('Archived resident: ', NEW.first_name, ' ', COALESCE(NEW.middle_name, ''), ' ', NEW.last_name);
        INSERT INTO activity_logs (username, action, module, details, record_id, ip_address, created_at)
        VALUES (@current_user, 'ARCHIVE', 'Resident', log_details, NEW.resident_id, @current_ip, NOW());
        
    -- Check kung na-restore
    ELSEIF OLD.archived_at IS NOT NULL AND NEW.archived_at IS NULL THEN
        SET log_details = CONCAT('Restored resident: ', NEW.first_name, ' ', COALESCE(NEW.middle_name, ''), ' ', NEW.last_name);
        INSERT INTO activity_logs (username, action, module, details, record_id, ip_address, created_at)
        VALUES (@current_user, 'RESTORE', 'Resident', log_details, NEW.resident_id, @current_ip, NOW());
        
    -- Regular update
    ELSE
        SET log_details = CONCAT('Updated resident: ', NEW.first_name, ' ', COALESCE(NEW.middle_name, ''), ' ', NEW.last_name);
        INSERT INTO activity_logs (username, action, module, details, record_id, ip_address, created_at)
        VALUES (@current_user, 'UPDATE', 'Resident', log_details, NEW.resident_id, @current_ip, NOW());
    END IF;
END//
DELIMITER ;

-- 10. Sample data para sa testing (optional)
-- INSERT INTO residents (first_name, last_name, gender, dob, address, barangay) 
-- VALUES ('Juan', 'Dela Cruz', 'Male', '1990-01-01', 'Sample Address', 'Abugon');

-- 11. Create stored procedure para sa bulk archive operations
DELIMITER //
CREATE PROCEDURE BulkArchiveResidents(
    IN archive_user VARCHAR(100),
    IN archive_reason TEXT
)
BEGIN
    DECLARE done INT DEFAULT FALSE;
    DECLARE res_id INT;
    DECLARE res_name VARCHAR(255);
    
    DECLARE cur CURSOR FOR 
        SELECT resident_id, CONCAT(first_name, ' ', COALESCE(middle_name, ''), ' ', last_name) 
        FROM residents 
        WHERE archived_at IS NULL;
        
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = TRUE;
    
    OPEN cur;
    
    read_loop: LOOP
        FETCH cur INTO res_id, res_name;
        IF done THEN
            LEAVE read_loop;
        END IF;
        
        UPDATE residents 
        SET archived_at = NOW(), archived_by = archive_user 
        WHERE resident_id = res_id;
        
        INSERT INTO activity_logs (username, action, module, details, record_id, ip_address, created_at)
        VALUES (archive_user, 'BULK_ARCHIVE', 'Resident', 
                CONCAT(archive_reason, ' - Archived: ', res_name), 
                res_id, '127.0.0.1', NOW());
    END LOOP;
    
    CLOSE cur;
END//
DELIMITER ;

-- 12. Create stored procedure para sa cleanup ng old archived records
DELIMITER //
CREATE PROCEDURE CleanupOldArchivedRecords(
    IN days_old INT DEFAULT 365
)
BEGIN
    DECLARE affected_rows INT DEFAULT 0;
    
    -- Get count first
    SELECT COUNT(*) INTO affected_rows
    FROM residents 
    WHERE archived_at IS NOT NULL 
    AND DATEDIFF(CURRENT_DATE, DATE(archived_at)) > days_old;
    
    -- Log the cleanup activity
    INSERT INTO activity_logs (username, action, module, details, ip_address, created_at)
    VALUES ('SYSTEM', 'CLEANUP', 'Resident', 
            CONCAT('Cleaned up ', affected_rows, ' archived records older than ', days_old, ' days'), 
            '127.0.0.1', NOW());
    
    -- Delete old archived records
    DELETE FROM residents 
    WHERE archived_at IS NOT NULL 
    AND DATEDIFF(CURRENT_DATE, DATE(archived_at)) > days_old;
    
END//
DELIMITER ;

-- 13. Security enhancement - create table para sa failed login attempts tracking
CREATE TABLE IF NOT EXISTS failed_login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    user_agent TEXT,
    attempt_time DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_username_ip (username, ip_address),
    INDEX idx_attempt_time (attempt_time)
);

-- 14. Create table para sa active sessions tracking
CREATE TABLE IF NOT EXISTS active_sessions (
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
);

-- 15. Create cleanup event para sa automatic maintenance
SET GLOBAL event_scheduler = ON;

CREATE EVENT IF NOT EXISTS cleanup_old_logs
ON SCHEDULE EVERY 1 DAY
STARTS CURRENT_TIMESTAMP
DO
BEGIN
    -- Clean old activity logs (older than 1 year)
    DELETE FROM activity_logs 
    WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 YEAR);
    
    -- Clean old failed login attempts (older than 30 days)
    DELETE FROM failed_login_attempts 
    WHERE attempt_time < DATE_SUB(NOW(), INTERVAL 30 DAY);
    
    -- Clean inactive sessions (older than 24 hours)
    DELETE FROM active_sessions 
    WHERE last_activity < DATE_SUB(NOW(), INTERVAL 24 HOUR);
END;

-- 16. Final verification queries (run these para ma-check if successful ang updates)
-- SELECT 'residents' as table_name, 
--        COUNT(*) as total_records,
--        COUNT(archived_at) as archived_count,
--        COUNT(*) - COUNT(archived_at) as active_count
-- FROM residents
-- UNION ALL
-- SELECT 'activity_logs', COUNT(*), 0, COUNT(*)
-- FROM activity_logs;

COMMIT;

-- Success message
SELECT 'Database schema updated successfully! Archive system and security features are now active.' as status;