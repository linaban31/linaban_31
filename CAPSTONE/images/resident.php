<?php
// Make $pdo available in this scope
global $pdo;

// Include token helper for form protection
require_once 'token_helper.php';

// Ensure session is started so we can use flash messages
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Read and clear any flash message set by previous POST-Redirect-GET actions
if (isset($_SESSION['resident_flash'])) {
    $flash = $_SESSION['resident_flash'];
    if (isset($flash['type']) && $flash['type'] === 'success') {
        $success_message = $flash['message'];
    } else {
        $error_message = $flash['message'];
    }
    unset($_SESSION['resident_flash']);
}

// Check if database connection exists
if (!isset($pdo)) {
    echo "<div class='alert alert-danger'>Database connection not available.</div>";
    return;
}

// Check if archived_at column exists (for backward compatibility)
// This needs to be at the top to be used in CRUD operations
$hasArchiveColumns = false;
try {
    $stmt = $pdo->query("SHOW COLUMNS FROM residents LIKE 'archived_at'");
    $hasArchiveColumns = $stmt->rowCount() > 0;
} catch (Exception $e) {
    $hasArchiveColumns = false;
}

// Check if created_at column exists (used to show newest entries first)
$hasCreatedAt = false;
try {
    $stmt = $pdo->query("SHOW COLUMNS FROM residents LIKE 'created_at'");
    $hasCreatedAt = $stmt->rowCount() > 0;
} catch (Exception $e) {
    $hasCreatedAt = false;
}

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate form submission to prevent duplicate submissions
        $validation_errors = TokenHelper::validateSubmission();
        
        if (!empty($validation_errors)) {
            $error_message = implode('<br>', $validation_errors);
        } elseif (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'add':
                    // Add new resident
                    $stmt = $pdo->prepare("
                        INSERT INTO residents (
                            first_name, middle_name, last_name, suffix, gender, dob, birthplace,
                            civil_status, religion, nationality, income, pwd, single_parent,
                            house_number, street, address, municipality, zip, barangay, purok,
                            contact_number, email, father_name, mother_name, guardian_name, guardian_contact,
                            created_at, updated_at
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
                    ");
                    
                    $stmt->execute([
                        $_POST['first_name'], $_POST['middle_name'], $_POST['last_name'], $_POST['suffix'],
                        $_POST['gender'], $_POST['dob'], $_POST['birthplace'], $_POST['civil_status'],
                        $_POST['religion'], $_POST['nationality'], $_POST['income'], $_POST['pwd'],
                        $_POST['single_parent'], $_POST['house_number'], $_POST['street'],
                        $_POST['address'], $_POST['municipality'], $_POST['zip'], $_POST['barangay'],
                        $_POST['purok'], $_POST['contact_number'], $_POST['email'], $_POST['father_name'],
                        $_POST['mother_name'], $_POST['guardian_name'], $_POST['guardian_contact']
                    ]);
                    
                    $resident_id = $pdo->lastInsertId();
                    $fullName = trim($_POST['first_name'] . ' ' . ($_POST['middle_name'] ? $_POST['middle_name'] . ' ' : '') . $_POST['last_name']);
                    
                    // Use POST-Redirect-GET to avoid form re-submission and auto-open of edit modal
                    $_SESSION['resident_flash'] = ['type' => 'success', 'message' => "New resident added successfully!"];
                    // Preserve GET filters if any
                    $redirectParams = ['module' => 'resident'];
                    if (isset($_GET['show_archived'])) $redirectParams['show_archived'] = $_GET['show_archived'];
                    if (isset($_GET['search'])) $redirectParams['search'] = $_GET['search'];
                    if (isset($_GET['page'])) $redirectParams['page'] = $_GET['page'];
                    header('Location: ?' . http_build_query($redirectParams));
                    exit;
                    break;
                    
                case 'edit':
                    // Update resident
                    $stmt = $pdo->prepare("
                        UPDATE residents SET
                            first_name = ?, middle_name = ?, last_name = ?, suffix = ?, gender = ?,
                            dob = ?, birthplace = ?, civil_status = ?, religion = ?, nationality = ?,
                            income = ?, pwd = ?, single_parent = ?, house_number = ?, street = ?,
                            address = ?, municipality = ?, zip = ?, barangay = ?, purok = ?,
                            contact_number = ?, email = ?, father_name = ?, mother_name = ?,
                            guardian_name = ?, guardian_contact = ?, updated_at = NOW()
                        WHERE resident_id = ?
                    ");
                    
                    $stmt->execute([
                        $_POST['first_name'], $_POST['middle_name'], $_POST['last_name'], $_POST['suffix'],
                        $_POST['gender'], $_POST['dob'], $_POST['birthplace'], $_POST['civil_status'],
                        $_POST['religion'], $_POST['nationality'], $_POST['income'], $_POST['pwd'],
                        $_POST['single_parent'], $_POST['house_number'], $_POST['street'],
                        $_POST['address'], $_POST['municipality'], $_POST['zip'], $_POST['barangay'],
                        $_POST['purok'], $_POST['contact_number'], $_POST['email'], $_POST['father_name'],
                        $_POST['mother_name'], $_POST['guardian_name'], $_POST['guardian_contact'],
                        $_POST['resident_id']
                    ]);
                    
                    $fullName = trim($_POST['first_name'] . ' ' . ($_POST['middle_name'] ? $_POST['middle_name'] . ' ' : '') . $_POST['last_name']);
                    
                    // Use POST-Redirect-GET to avoid re-opening the modal
                    $_SESSION['resident_flash'] = ['type' => 'success', 'message' => "Resident updated successfully!"];
                    $redirectParams = ['module' => 'resident'];
                    if (isset($_GET['show_archived'])) $redirectParams['show_archived'] = $_GET['show_archived'];
                    if (isset($_GET['search'])) $redirectParams['search'] = $_GET['search'];
                    if (isset($_GET['page'])) $redirectParams['page'] = $_GET['page'];
                    header('Location: ?' . http_build_query($redirectParams));
                    exit;
                    break;
                    
                case 'archive':
                    // Archive resident instead of delete (for transparency)
                    if ($hasArchiveColumns) {
                        $stmt = $pdo->prepare("UPDATE residents SET archived_at = NOW(), archived_by = ? WHERE resident_id = ?");
                        $stmt->execute([$username, $_POST['resident_id']]);
                        
                        // Get resident name for log
                        $stmt = $pdo->prepare("SELECT CONCAT(first_name, ' ', COALESCE(middle_name, ''), ' ', last_name) as name FROM residents WHERE resident_id = ?");
                        $stmt->execute([$_POST['resident_id']]);
                        $residentName = $stmt->fetchColumn();
                        
                        $_SESSION['resident_flash'] = ['type' => 'success', 'message' => "Resident archived successfully! (For transparency, this will not be deleted permanently)"];
                        $redirectParams = ['module' => 'resident'];
                        if (isset($_GET['show_archived'])) $redirectParams['show_archived'] = $_GET['show_archived'];
                        if (isset($_GET['search'])) $redirectParams['search'] = $_GET['search'];
                        if (isset($_GET['page'])) $redirectParams['page'] = $_GET['page'];
                        header('Location: ?' . http_build_query($redirectParams));
                        exit;
                    } else {
                        $error_message = "Archive functionality is not available. Please run the database update script first.";
                    }
                    break;
                    
                case 'restore':
                    // Restore archived resident
                    if ($hasArchiveColumns) {
                        $stmt = $pdo->prepare("UPDATE residents SET archived_at = NULL, archived_by = NULL WHERE resident_id = ?");
                        $stmt->execute([$_POST['resident_id']]);
                        
                        // Get resident name for log
                        $stmt = $pdo->prepare("SELECT CONCAT(first_name, ' ', COALESCE(middle_name, ''), ' ', last_name) as name FROM residents WHERE resident_id = ?");
                        $stmt->execute([$_POST['resident_id']]);
                        $residentName = $stmt->fetchColumn();
                        
                        // Log activity
                        
                        $_SESSION['resident_flash'] = ['type' => 'success', 'message' => "Resident restored successfully!"];
                        $redirectParams = ['module' => 'resident'];
                        if (isset($_GET['show_archived'])) $redirectParams['show_archived'] = $_GET['show_archived'];
                        if (isset($_GET['search'])) $redirectParams['search'] = $_GET['search'];
                        if (isset($_GET['page'])) $redirectParams['page'] = $_GET['page'];
                        header('Location: ?' . http_build_query($redirectParams));
                        exit;
                    } else {
                        $error_message = "Restore functionality is not available. Please run the database update script first.";
                    }
                    break;
                    
                case 'delete':
                    // Traditional delete (fallback when archive system is not enabled)
                    if (!$hasArchiveColumns) {
                        // Get resident name for log before deleting
                        $stmt = $pdo->prepare("SELECT CONCAT(first_name, ' ', COALESCE(middle_name, ''), ' ', last_name) as name FROM residents WHERE resident_id = ?");
                        $stmt->execute([$_POST['resident_id']]);
                        $residentName = $stmt->fetchColumn();
                        
                        $stmt = $pdo->prepare("DELETE FROM residents WHERE resident_id = ?");
                        $stmt->execute([$_POST['resident_id']]);
                        
                        $_SESSION['resident_flash'] = ['type' => 'success', 'message' => "Resident deleted successfully! Note: For better transparency, consider enabling the archive system."];
                        $redirectParams = ['module' => 'resident'];
                        if (isset($_GET['show_archived'])) $redirectParams['show_archived'] = $_GET['show_archived'];
                        if (isset($_GET['search'])) $redirectParams['search'] = $_GET['search'];
                        if (isset($_GET['page'])) $redirectParams['page'] = $_GET['page'];
                        header('Location: ?' . http_build_query($redirectParams));
                        exit;
                    } else {
                        $error_message = "Delete operation not allowed when archive system is enabled. Use archive instead.";
                    }
                    break;
            }
        }
    } catch (PDOException $e) {
        $error_message = "Database error: " . $e->getMessage();
    }
}

// Get search parameters
$search = isset($_GET['search']) ? $_GET['search'] : '';
$show_archived = isset($_GET['show_archived']) ? $_GET['show_archived'] : 'active';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Build search query based on archive status
$whereClause = "";
$params = [];

// Filter by archive status (only if archive columns exist)
if ($hasArchiveColumns) {
    if ($show_archived === 'active') {
        $whereClause = "WHERE archived_at IS NULL";
    } elseif ($show_archived === 'archived') {
        $whereClause = "WHERE archived_at IS NOT NULL";
    } else {
        // Show all (both active and archived)
        $whereClause = "";
    }
}

// Add search filter
if (!empty($search)) {
    $searchCondition = "CONCAT(first_name, ' ', COALESCE(middle_name, ''), ' ', last_name) LIKE ?";
    if ($whereClause) {
        $whereClause .= " AND " . $searchCondition;
    } else {
        $whereClause = "WHERE " . $searchCondition;
    }
    $params[] = "%$search%";
}

// Get total count for pagination
$countSql = "SELECT COUNT(*) as total FROM residents $whereClause";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalRecords = $countStmt->fetchColumn();
$totalPages = ceil($totalRecords / $limit);

// Get counts for different statuses
if ($hasArchiveColumns) {
    $activeCountStmt = $pdo->query("SELECT COUNT(*) FROM residents WHERE archived_at IS NULL");
    $activeCount = $activeCountStmt->fetchColumn();

    $archivedCountStmt = $pdo->query("SELECT COUNT(*) FROM residents WHERE archived_at IS NOT NULL");
    $archivedCount = $archivedCountStmt->fetchColumn();
} else {
    // If no archive columns, all records are considered active
    $activeCount = $totalRecords;
    $archivedCount = 0;
}

// Get residents with pagination
// Show newest entries first by ordering with created_at DESC if available.
// If created_at is not available, use resident_id DESC as fallback.
if ($hasArchiveColumns) {
    if ($hasCreatedAt) {
        $orderBy = "ORDER BY archived_at IS NULL DESC, created_at DESC, last_name, first_name";
    } else {
        $orderBy = "ORDER BY archived_at IS NULL DESC, resident_id DESC, last_name, first_name";
    }

    $sql = "SELECT *, 
            CASE WHEN archived_at IS NOT NULL THEN 'archived' ELSE 'active' END as status 
            FROM residents $whereClause 
            $orderBy 
            LIMIT $limit OFFSET $offset";
} else {
    // Fallback query when archive columns don't exist
    if ($hasCreatedAt) {
        $orderBy = "ORDER BY created_at DESC, last_name, first_name";
    } else {
        $orderBy = "ORDER BY resident_id DESC, last_name, first_name";
    }

    $sql = "SELECT *, 'active' as status 
            FROM residents $whereClause 
            $orderBy 
            LIMIT $limit OFFSET $offset";
}
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$residents = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get resident for editing if requested
$editResident = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM residents WHERE resident_id = ?");
    $stmt->execute([$_GET['edit']]);
    $editResident = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<style>
.resident-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid #ecf0f1;
}

.resident-title {
    font-size: 24px;
    font-weight: bold;
    color: #2c3e50;
}

.resident-stats {
    display: flex;
    gap: 15px;
}

.stat-item {
    text-align: center;
    background: white;
    padding: 15px;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.stat-number {
    font-size: 20px;
    font-weight: bold;
    color: #3498db;
}

.stat-label {
    font-size: 12px;
    color: #7f8c8d;
}

.search-add-bar {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 25px;
    gap: 20px;
    background: white;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    border: 1px solid #e9ecef;
}

.search-container {
    flex: 1;
    max-width: none;
}

.search-form {
    width: 100%;
}

.search-form-row {
    display: flex;
    gap: 20px;
    align-items: flex-end;
    flex-wrap: wrap;
}

.filter-group, .search-input-group, .clear-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.filter-group {
    min-width: 160px;
}

.search-input-group {
    flex: 1;
    min-width: 250px;
}

.clear-group {
    align-self: flex-end;
}

.filter-label, .search-label {
    font-size: 13px;
    font-weight: 600;
    color: #495057;
    display: flex;
    align-items: center;
    gap: 6px;
    margin-bottom: 5px;
}

.form-select {
    padding: 12px 15px;
    border: 2px solid #e9ecef;
    border-radius: 8px;
    font-size: 14px;
    background: white;
    color: #495057;
    transition: all 0.3s ease;
    cursor: pointer;
}

.form-select:focus {
    outline: none;
    border-color: #3498db;
    box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
}

.input-with-button {
    display: flex;
    gap: 0;
    border: 2px solid #e9ecef;
    border-radius: 8px;
    overflow: hidden;
    transition: all 0.3s ease;
}

.input-with-button:focus-within {
    border-color: #3498db;
    box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
}

.search-input-field {
    flex: 1;
    padding: 12px 15px;
    border: none;
    font-size: 14px;
    background: white;
    color: #495057;
}

.search-input-field:focus {
    outline: none;
}

.search-input-field::placeholder {
    color: #6c757d;
    font-style: italic;
}

.search-btn {
    border: none;
    border-radius: 0;
    padding: 12px 18px;
    white-space: nowrap;
    display: flex;
    align-items: center;
    gap: 8px;
}

.btn-outline-warning {
    background: transparent;
    border: 2px solid #f39c12;
    color: #f39c12;
    padding: 12px 16px;
    border-radius: 8px;
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 14px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.btn-outline-warning:hover {
    background: #f39c12;
    color: white;
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(243, 156, 18, 0.3);
}

.clear-btn {
    white-space: nowrap;
}

.btn {
    padding: 10px 20px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
    font-size: 14px;
    transition: background-color 0.3s;
}

.btn-primary {
    background-color: #3498db;
    color: white;
}

.btn-primary:hover {
    background-color: #2980b9;
}

.btn-success {
    background-color: #27ae60;
    color: white;
}

.btn-success:hover {
    background-color: #229954;
}

.btn-warning {
    background-color: #f39c12;
    color: white;
}

.btn-warning:hover {
    background-color: #e67e22;
}

.btn-danger {
    background-color: #e74c3c;
    color: white;
}

.btn-danger:hover {
    background-color: #c0392b;
}

.btn-info {
    background-color: #17a2b8;
    color: white;
}

.btn-info:hover {
    background-color: #138496;
}

.btn-sm {
    padding: 5px 10px;
    font-size: 12px;
}

.btn i {
    margin-right: 5px;
}

.form-actions .btn {
    margin-left: 10px;
    min-width: 120px;
}

.residents-table {
    background: white;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.table {
    width: 100%;
    border-collapse: collapse;
}

.table th,
.table td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #ecf0f1;
}

.table th {
    background-color: #f8f9fa;
    font-weight: 600;
    color: #2c3e50;
}

.table tbody tr:hover {
    background-color: #f8f9fa;
}

.pagination {
    display: flex;
    justify-content: center;
    gap: 5px;
    margin-top: 20px;
}

.pagination a,
.pagination span {
    padding: 8px 12px;
    text-decoration: none;
    border: 1px solid #ddd;
    color: #3498db;
}

.pagination .current {
    background-color: #3498db;
    color: white;
}

.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
    z-index: 1000;
}

.modal-content {
    background: white;
    margin: 2% auto;
    padding: 0;
    width: 95%;
    max-width: 900px;
    border-radius: 12px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 10px 30px rgba(0,0,0,0.3);
}

.modal-header {
    padding: 20px;
    border-bottom: 1px solid #ecf0f1;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-title {
    font-size: 18px;
    font-weight: bold;
    color: #2c3e50;
}

.close {
    font-size: 24px;
    cursor: pointer;
    color: #7f8c8d;
}

.close:hover {
    color: #2c3e50;
}

.modal-body {
    padding: 20px;
    padding-bottom: 80px; /* Extra space for sticky buttons */
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-bottom: 20px;
}

.form-grid-2 {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
    margin-bottom: 20px;
}

.form-section {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 25px;
    border-left: 4px solid #3498db;
}

.form-section h4 {
    margin: 0 0 20px 0;
    color: #2c3e50;
    font-size: 16px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.form-section-icon {
    margin-right: 8px;
    color: #3498db;
}

.form-group {
    margin-bottom: 0;
}

.form-label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #2c3e50;
    font-size: 13px;
}

.form-label .required {
    color: #e74c3c;
    margin-left: 3px;
}

.form-control {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #e9ecef;
    border-radius: 6px;
    font-size: 14px;
    transition: all 0.3s ease;
    box-sizing: border-box;
}

.form-control:focus {
    outline: none;
    border-color: #3498db;
    box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
}

.form-control:invalid {
    border-color: #e74c3c;
}

.form-actions {
    background: #f8f9fa;
    margin: 30px -20px 0 -20px;
    padding: 20px;
    text-align: right;
    border-top: 1px solid #dee2e6;
    position: sticky;
    bottom: 0;
    z-index: 10;
}

.alert {
    padding: 15px;
    margin-bottom: 20px;
    border-radius: 4px;
}

.alert-success {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.alert-danger {
    background-color: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.no-residents {
    text-align: center;
    color: #7f8c8d;
    font-style: italic;
    padding: 40px;
}

/* View Modal Styles */
.view-details-container {
    max-height: 70vh;
    overflow-y: auto;
    padding-right: 5px;
}

.view-section {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    border-left: 4px solid #3498db;
}

.view-section h4 {
    margin: 0 0 15px 0;
    color: #2c3e50;
    font-size: 16px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: flex;
    align-items: center;
}

.view-section-icon {
    margin-right: 8px;
    color: #3498db;
}

.view-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
}

.view-item {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.view-item-full {
    grid-column: 1 / -1;
}

.view-label {
    font-weight: 600;
    color: #495057;
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.view-value {
    padding: 8px 12px;
    background: white;
    border: 1px solid #dee2e6;
    border-radius: 4px;
    color: #2c3e50;
    font-size: 14px;
    word-wrap: break-word;
}

.view-actions {
    background: #f8f9fa;
    margin: 20px -20px 0 -20px;
    padding: 15px 20px;
    text-align: right;
    border-top: 1px solid #dee2e6;
    position: sticky;
    bottom: 0;
    z-index: 10;
}

.btn-secondary {
    background-color: #6c757d;
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 5px;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
    font-size: 14px;
    transition: background-color 0.3s;
}

.btn-secondary:hover {
    background-color: #545b62;
}

/* Print Modal Styles - FIXED with larger logos */
#printResidentModal .modal-content {
    max-width: 800px;
    max-height: 95vh;
}

.print-header {
    text-align: center;
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 2px solid #2c3e50;
    position: relative;
}

.print-header-content {
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 15px;
    position: relative;
    min-height: 120px;
}

.print-logo-left, .print-logo-right {
    width: 100px;
    height: 100px;
    object-fit: contain;
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
}

.print-logo-left {
    left: 20px;
}

.print-logo-right {
    right: 20px;
}

.print-title-container {
    flex: 1;
    text-align: center;
    padding: 0 20px;
    max-width: 60%;
    margin: 0 auto;
}

.print-title-container h1 {
    color: #000;
    margin: 0;
    font-size: 16px;
    font-weight: bold;
    line-height: 1.2;
}

.print-title-container h2 {
    color: #000;
    margin: 3px 0;
    font-size: 14px;
    font-weight: bold;
    line-height: 1.2;
}

.print-title-container h3 {
    color: #000;
    margin: 5px 0;
    font-size: 18px;
    font-weight: bold;
    line-height: 1.2;
    text-transform: uppercase;
}

.print-title-container h4 {
    color: #000;
    margin: 5px 0;
    font-size: 16px;
    font-weight: bold;
    line-height: 1.2;
    text-transform: uppercase;
}

.print-title-container h5 {
    color: #000;
    margin: 3px 0;
    font-size: 12px;
    font-weight: normal;
    line-height: 1.2;
}

.print-document-title {
    color: #000;
    font-size: 20px;
    font-weight: bold;
    margin: 15px 0 10px 0;
    text-transform: uppercase;
    letter-spacing: 1px;
    text-decoration: underline;
}

.print-body {
    padding: 20px;
}

.print-section {
    margin-bottom: 20px;
    page-break-inside: avoid;
}

.print-section h3 {
    color: #000;
    border-bottom: 1px solid #000;
    padding-bottom: 5px;
    margin-bottom: 15px;
    font-size: 16px;
    font-weight: bold;
    text-transform: uppercase;
}

.print-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
}

.print-item {
    display: flex;
    flex-direction: column;
    gap: 3px;
}

.print-item-full {
    grid-column: 1 / -1;
}

.print-label {
    font-weight: bold;
    color: #000;
    font-size: 12px;
}

.print-value {
    padding: 5px 8px;
    border: 1px solid #ccc;
    border-radius: 2px;
    color: #000;
    font-size: 12px;
    word-wrap: break-word;
    min-height: 25px;
}

.print-footer {
    text-align: center;
    margin-top: 30px;
    padding-top: 15px;
    border-top: 1px solid #ccc;
    color: #000;
    font-size: 11px;
}

.print-actions {
    background: #f8f9fa;
    margin: 20px -20px 0 -20px;
    padding: 15px 20px;
    text-align: right;
    border-top: 1px solid #dee2e6;
    position: sticky;
    bottom: 0;
    z-index: 10;
}

/* Print-specific styles - FIXED */
@media print {
    body * {
        visibility: hidden;
    }
    
    #printContent, #printContent * {
        visibility: visible;
    }
    
    #printContent {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        padding: 0;
        margin: 0;
        font-family: "Times New Roman", Times, serif;
    }
    
    .print-header {
        margin-top: 0;
        padding-top: 0;
    }
    
    .print-header-content {
        display: flex !important;
        align-items: center;
        justify-content: center;
        min-height: 120px;
    }
    
    .print-logo-left {
        position: absolute;
        left: 20px;
        top: 50%;
        transform: translateY(-50%);
        width: 100px;
        height: 100px;
    }
    
    .print-logo-right {
        position: absolute;
        right: 20px;
        top: 50%;
        transform: translateY(-50%);
        width: 100px;
        height: 100px;
    }
    
    .print-title-container {
        text-align: center;
        margin: 0 auto;
        padding: 0 20px;
        max-width: 60%;
    }
    
    .print-actions,
    .modal-header,
    .modal-header .close,
    .btn,
    .close {
        display: none !important;
    }
    
    .print-section {
        page-break-inside: avoid;
    }
    
    @page {
        margin: 0.5in;
    }
    
    .print-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }
}

@media (max-width: 768px) {
    .search-add-bar {
        flex-direction: column;
        align-items: stretch;
        padding: 15px;
        gap: 15px;
    }
    
    .search-container {
        max-width: none;
    }
    
    .search-form-row {
        flex-direction: column;
        gap: 15px;
        align-items: stretch;
    }
    
    .filter-group, .search-input-group, .clear-group {
        min-width: auto;
        width: 100%;
    }
    
    .clear-group {
        align-self: stretch;
    }
    
    .search-btn .btn-text,
    .clear-btn .btn-text {
        display: none;
    }
    
    .search-btn, .clear-btn {
        padding: 12px;
        justify-content: center;
    }
    
    .table-responsive {
        overflow-x: auto;
    }
    
    .form-grid {
        grid-template-columns: 1fr;
    }
    
    .form-grid-2 {
        grid-template-columns: 1fr;
    }
    
    .modal-content {
        width: 98%;
        margin: 1% auto;
        max-height: 95vh;
    }
    
    .form-actions {
        position: static;
        margin: 20px -20px 0 -20px;
    }
    
    .modal-body {
        padding-bottom: 20px;
    }
    
    .print-grid {
        grid-template-columns: 1fr;
    }
    
    .print-header-content {
        flex-direction: column;
        text-align: center;
        min-height: auto;
    }
    
    .print-logo-left, .print-logo-right {
        position: relative;
        width: 80px;
        height: 80px;
        margin: 10px auto;
        transform: none;
        top: auto;
        left: auto;
        right: auto;
    }
    
    .print-title-container {
        max-width: 100%;
        padding: 0 10px;
    }
}

@media (min-width: 769px) and (max-width: 1024px) {
    .form-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .search-form-row {
        gap: 15px;
    }
    
    .filter-group {
        min-width: 140px;
    }
    
    .search-input-group {
        min-width: 200px;
    }
}

@media (max-width: 480px) {
    .search-add-bar {
        padding: 12px;
        margin-bottom: 15px;
    }
    
    .filter-label, .search-label {
        font-size: 12px;
    }
    
    .form-select, .search-input-field {
        font-size: 13px;
        padding: 10px 12px;
    }
    
    .search-btn, .clear-btn {
        padding: 10px;
        font-size: 13px;
    }
    
    .view-grid, .print-grid {
        grid-template-columns: 1fr;
    }
    
    .view-section, .print-section {
        padding: 15px;
    }
    
    .view-section h4, .print-section h3 {
        font-size: 14px;
    }
    
    .view-label, .print-label {
        font-size: 12px;
    }
    
    .view-value, .print-value {
        padding: 6px 10px;
        font-size: 13px;
    }
    
    .print-title-container h1 {
        font-size: 14px;
    }
    
    .print-title-container h2 {
        font-size: 12px;
    }
    
    .print-title-container h3 {
        font-size: 16px;
    }
    
    .print-title-container h4 {
        font-size: 14px;
    }
    
    .print-document-title {
        font-size: 18px;
    }
}
</style>

<!-- Header Section -->
<div class="resident-header">
    <h2 class="resident-title">Resident Management</h2>
    <div class="resident-stats">
        <div class="stat-item">
            <div class="stat-number"><?= number_format($activeCount) ?></div>
            <div class="stat-label"><?= $hasArchiveColumns ? 'Active Residents' : 'Total Residents' ?></div>
        </div>
        <?php if ($hasArchiveColumns): ?>
        <div class="stat-item" style="background: #fff3cd; border-left: 3px solid #ffc107;">
            <div class="stat-number" style="color: #856404;"><?= number_format($archivedCount) ?></div>
            <div class="stat-label" style="color: #856404;">Archived</div>
        </div>
        <div class="stat-item" style="background: #e3f2fd; border-left: 3px solid #2196f3;">
            <div class="stat-number" style="color: #1565c0;"><?= number_format($totalRecords) ?></div>
            <div class="stat-label" style="color: #1565c0;">Currently Viewing</div>
        </div>
        <?php else: ?>
        <div class="stat-item" style="background: #fff3cd; border-left: 3px solid #ffc107;">
            <div class="stat-number" style="color: #856404;">0</div>
            <div class="stat-label" style="color: #856404;">Archive System Not Active</div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php if (!$hasArchiveColumns): ?>

<?php endif; ?>

<!-- Success/Error Messages -->
<?php if (isset($success_message)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success_message) ?></div>
<?php endif; ?>

<?php if (isset($error_message)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error_message) ?></div>
<?php endif; ?>

<!-- Search and Add Bar -->
<div class="search-add-bar">
    <div class="search-container">
        <form method="GET" class="search-form">
            <input type="hidden" name="module" value="resident">
            
            <div class="search-form-row">
                <?php if ($hasArchiveColumns): ?>
                <!-- Archive Status Filter -->
                <div class="filter-group">
                    <label for="show_archived" class="filter-label">
                        <i class="fas fa-filter"></i> Status
                    </label>
                    <select name="show_archived" id="show_archived" class="form-select" onchange="autoSubmitForm()">
                        <option value="active" <?= $show_archived === 'active' ? 'selected' : '' ?>>
                            <i class="fas fa-user-check"></i> Active Only
                        </option>
                        <option value="archived" <?= $show_archived === 'archived' ? 'selected' : '' ?>>
                            <i class="fas fa-archive"></i> Archived Only
                        </option>
                        <option value="all" <?= $show_archived === 'all' ? 'selected' : '' ?>>
                            <i class="fas fa-users"></i> Show All
                        </option>
                    </select>
                </div>
                <?php endif; ?>
                
                <!-- Search Input Group -->
                <div class="search-input-group">
                    <label for="search" class="search-label">
                        <i class="fas fa-search"></i> Search Residents
                    </label>
                    <div class="input-with-button">
                        <input type="text" 
                               name="search" 
                               id="search"
                               class="search-input-field" 
                               placeholder="Enter name to search..." 
                               value="<?= htmlspecialchars($search) ?>">
                        <button type="submit" class="btn btn-primary search-btn">
                            <i class="fas fa-search"></i>
                            <span class="btn-text">Search</span>
                        </button>
                    </div>
                </div>
                
                <!-- Clear Filters -->
                <?php if (!empty($search) || ($hasArchiveColumns && $show_archived !== 'active')): ?>
                <div class="clear-group">
                    <a href="?module=resident" class="btn btn-outline-warning clear-btn">
                        <i class="fas fa-times-circle"></i>
                        <span class="btn-text">Clear Filters</span>
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </form>
    </div>
    
    <div style="display: flex; gap: 10px;">
        <?php if ($hasArchiveColumns && $show_archived === 'archived'): ?>
            <span style="background: #fff3cd; color: #856404; padding: 8px 12px; border-radius: 4px; font-size: 12px; font-weight: bold;">
                <i class="fas fa-archive"></i> Viewing Archived Records
            </span>
        <?php endif; ?>
        
        <button type="button" class="btn btn-success" onclick="openModal()">
            <i class="fas fa-plus"></i> Add Resident
        </button>
    </div>
</div>

<!-- Residents Table -->
<div class="residents-table">
    <?php if (!empty($residents)): ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Gender</th>
                        <th>Age</th>
                        <th>Civil Status</th>
                        <th>Address</th>
                        <th>Contact</th>
                        <?php if ($hasArchiveColumns): ?>
                        <th>Status</th>
                        <?php endif; ?>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($residents as $resident): ?>
                        <?php
                        $fullName = trim($resident['first_name'] . ' ' . ($resident['middle_name'] ? $resident['middle_name'] . ' ' : '') . $resident['last_name'] . ($resident['suffix'] ? ' ' . $resident['suffix'] : ''));
                        $age = date_diff(date_create($resident['dob']), date_create('now'))->y;
                        ?>
                        <tr <?= ($hasArchiveColumns && $resident['status'] === 'archived') ? 'style="background-color: #f8f9fa; opacity: 0.8;"' : '' ?>>
                            <td><?= $resident['resident_id'] ?></td>
                            <td>
                                <?= htmlspecialchars($fullName) ?>
                                <?php if ($hasArchiveColumns && $resident['status'] === 'archived'): ?>
                                    <small style="color: #6c757d; display: block; font-style: italic;">
                                        Archived: <?= date('M d, Y', strtotime($resident['archived_at'])) ?>
                                    </small>
                                <?php endif; ?>
                            </td>
                            <td><?= $resident['gender'] ?></td>
                            <td><?= $age ?></td>
                            <td><?= $resident['civil_status'] ?></td>
                            <td><?= htmlspecialchars($resident['address']) ?></td>
                            <td><?= htmlspecialchars($resident['contact_number']) ?></td>
                            
                            <?php if ($hasArchiveColumns): ?>
                            <td>
                                <?php if ($resident['status'] === 'active'): ?>
                                    <span class="btn" style="background: #d4edda; color: #155724; font-size: 11px; padding: 4px 8px;">
                                        <i class="fas fa-check-circle"></i> Active
                                    </span>
                                <?php else: ?>
                                    <span class="btn" style="background: #fff3cd; color: #856404; font-size: 11px; padding: 4px 8px;">
                                        <i class="fas fa-archive"></i> Archived
                                    </span>
                                <?php endif; ?>
                            </td>
                            <?php endif; ?>
                            
                            <td>
                                <?php if ($hasArchiveColumns && $resident['status'] === 'archived'): ?>
                                    <!-- Archived resident actions -->
                                    <button type="button" class="btn btn-success btn-sm" onclick="restoreResident(<?= $resident['resident_id'] ?>, '<?= htmlspecialchars($fullName) ?>')" title="Restore Resident">
                                        <i class="fas fa-undo"></i>
                                    </button>
                                    <button type="button" class="btn btn-info btn-sm" onclick="viewResident(<?= $resident['resident_id'] ?>)" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button type="button" class="btn btn-primary btn-sm" onclick="printResident(<?= $resident['resident_id'] ?>)" title="Print Information">
                                        <i class="fas fa-print"></i>
                                    </button>
                                <?php else: ?>
                                    <!-- Active resident actions (or fallback when no archive system) -->
                                    <a href="?module=resident&edit=<?= $resident['resident_id'] ?>" class="btn btn-warning btn-sm" onclick="editResident(<?= $resident['resident_id'] ?>)" title="Edit Resident">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    
                                    <button type="button" class="btn btn-info btn-sm" onclick="viewResident(<?= $resident['resident_id'] ?>)" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    
                                    <button type="button" class="btn btn-primary btn-sm" onclick="printResident(<?= $resident['resident_id'] ?>)" title="Print Information">
                                        <i class="fas fa-print"></i>
                                    </button>
                                    
                                    <?php if ($hasArchiveColumns): ?>
                                        <!-- Archive button (only if archive system is enabled) -->
                                        <button type="button" class="btn btn-danger btn-sm" onclick="archiveResident(<?= $resident['resident_id'] ?>, '<?= htmlspecialchars($fullName) ?>')" title="Archive Resident">
                                            <i class="fas fa-archive"></i>
                                        </button>
                                    <?php else: ?>
                                        <!-- Old delete button (fallback when archive system not enabled) -->
                                        <button type="button" class="btn btn-danger btn-sm" onclick="deleteResident(<?= $resident['resident_id'] ?>, '<?= htmlspecialchars($fullName) ?>')" title="Delete Resident">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php 
                $pagination_params = [
                    'module' => 'resident',
                    'show_archived' => $show_archived
                ];
                if (!empty($search)) {
                    $pagination_params['search'] = $search;
                }
                $base_url = '?' . http_build_query($pagination_params) . '&page=';
                ?>
                
                <?php if ($page > 1): ?>
                    <a href="<?= $base_url . ($page - 1) ?>" class="btn btn-secondary btn-sm">
                        <i class="fas fa-chevron-left"></i> Previous
                    </a>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <?php if ($i == $page): ?>
                        <span class="current btn btn-primary btn-sm"><?= $i ?></span>
                    <?php else: ?>
                        <a href="<?= $base_url . $i ?>" class="btn btn-secondary btn-sm"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <?php if ($page < $totalPages): ?>
                    <a href="<?= $base_url . ($page + 1) ?>" class="btn btn-secondary btn-sm">
                        Next <i class="fas fa-chevron-right"></i>
                    </a>
                <?php endif; ?>
            </div>
            
            <div style="text-align: center; margin-top: 10px; color: #6c757d; font-size: 14px;">
                Showing <?= (($page - 1) * $limit) + 1 ?> to <?= min($page * $limit, $totalRecords) ?> of <?= number_format($totalRecords) ?> residents
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="no-residents">
            <?php if (!empty($search)): ?>
                No residents found matching "<?= htmlspecialchars($search) ?>"
            <?php else: ?>
                No residents registered yet. Click "Add Resident" to get started.
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Add/Edit Resident Modal -->
<div id="residentModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title" id="modalTitle">Add New Resident</h3>
            <span class="close" onclick="closeModal()">&times;</span>
        </div>
        <div class="modal-body">
            <form id="residentForm" method="POST">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="resident_id" id="residentId" value="">
                <?= TokenHelper::generateHiddenFields('resident_form') ?>
                
                <!-- Personal Information Section -->
                <div class="form-section">
                    <h4><i class="fas fa-user form-section-icon"></i>Personal Information</h4>
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">First Name<span class="required">*</span></label>
                            <input type="text" name="first_name" id="firstName" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Middle Name</label>
                            <input type="text" name="middle_name" id="middleName" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Last Name<span class="required">*</span></label>
                            <input type="text" name="last_name" id="lastName" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Suffix</label>
                            <input type="text" name="suffix" id="suffix" class="form-control" placeholder="Jr., Sr., III, etc.">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Gender<span class="required">*</span></label>
                            <select name="gender" id="gender" class="form-control" required>
                                <option value="">Select Gender</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Date of Birth<span class="required">*</span></label>
                            <input type="date" name="dob" id="dob" class="form-control" required>
                        </div>
                    </div>
                </div>

                <!-- Personal Details Section -->
                <div class="form-section">
                    <h4><i class="fas fa-id-card form-section-icon"></i>Personal Details</h4>
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Birth Place<span class="required">*</span></label>
                            <input type="text" name="birthplace" id="birthplace" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Civil Status<span class="required">*</span></label>
                            <select name="civil_status" id="civilStatus" class="form-control" required>
                                <option value="">Select Status</option>
                                <option value="Single">Single</option>
                                <option value="Married">Married</option>
                                <option value="Widowed">Widowed</option>
                                <option value="Separated">Separated</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Religion</label>
                            <input type="text" name="religion" id="religion" class="form-control" placeholder="e.g., Catholic, Protestant">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Nationality</label>
                            <input type="text" name="nationality" id="nationality" class="form-control" value="Filipino">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Income <span class="required">*</span></label>
                            <select name="income" id="income" class="form-control" required>
                                <option value="">Select Income Range</option>
                                <option value="Below 5,000">Below ₱5,000</option>
                                <option value="5,000 - 10,000">₱5,000 - ₱10,000</option>
                                <option value="10,001 - 15,000">₱10,001 - ₱15,000</option>
                                <option value="15,001 - 20,000">₱15,001 - ₱20,000</option>
                                <option value="20,001 - 30,000">₱20,001 - ₱30,000</option>
                                <option value="30,001 - 50,000">₱30,001 - ₱50,000</option>
                                <option value="Above 50,000">Above ₱50,000</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Person with Disability (PWD)<span class="required">*</span></label>
                            <select name="pwd" id="pwd" class="form-control" required>
                                <option value="">Select Option</option>
                                <option value="Yes">Yes</option>
                                <option value="No">No</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-grid-2" style="margin-top: 15px;">
                        <div class="form-group">
                            <label class="form-label">Single Parent<span class="required">*</span></label>
                            <select name="single_parent" id="singleParent" class="form-control" required>
                                <option value="">Select Option</option>
                                <option value="Yes">Yes</option>
                                <option value="No">No</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <!-- Address Information Section -->
                <div class="form-section">
                    <h4><i class="fas fa-map-marker-alt form-section-icon"></i>Address Information</h4>
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">House Number</label>
                            <input type="text" name="house_number" id="houseNumber" class="form-control" placeholder="e.g., 123">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Street</label>
                            <input type="text" name="street" id="street" class="form-control" placeholder="e.g., Main Street">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Complete Address<span class="required">*</span></label>
                            <input type="text" name="address" id="address" class="form-control" required placeholder="Full address">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Municipality<span class="required">*</span></label>
                            <input type="text" name="municipality" id="municipality" class="form-control" required value="Sibonga">
                        </div>
                        <div class="form-group">
                            <label class="form-label">ZIP Code</label>
                            <input type="text" name="zip" id="zip" class="form-control" placeholder="e.g., 6020">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Barangay<span class="required">*</span></label>
                            <input type="text" name="barangay" id="barangay" class="form-control" required value="Abugon" readonly>
                        </div>
                    </div>
                    <div class="form-grid-2" style="margin-top: 15px;">
                        <div class="form-group">
                            <label class="form-label">Purok/Sitio</label>
                            <input type="text" name="purok" id="purok" class="form-control" placeholder="e.g., Purok 1">
                        </div>
                    </div>
                </div>
                
                <!-- Contact & Family Information Section -->
                <div class="form-section">
                    <h4><i class="fas fa-phone form-section-icon"></i>Contact Information</h4>
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label">Contact Number</label>
                            <input type="text" name="contact_number" id="contactNumber" class="form-control" placeholder="e.g., 09171234567">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="email" id="email" class="form-control" placeholder="e.g., resident@email.com">
                        </div>
                    </div>
                </div>

                <!-- Family Information Section -->
                <div class="form-section">
                    <h4><i class="fas fa-users form-section-icon"></i>Family Information</h4>
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label">Father's Full Name</label>
                            <input type="text" name="father_name" id="fatherName" class="form-control" placeholder="Father's complete name">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Mother's Full Name</label>
                            <input type="text" name="mother_name" id="motherName" class="form-control" placeholder="Mother's complete name">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Guardian Name (if applicable)</label>
                            <input type="text" name="guardian_name" id="guardianName" class="form-control" placeholder="Guardian's complete name">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Guardian Contact</label>
                            <input type="text" name="guardian_contact" id="guardianContact" class="form-control" placeholder="Guardian's contact number">
                        </div>
                    </div>
                </div>
                
                <!-- Form Actions -->
                <div class="form-actions">
                    <button type="button" class="btn btn-warning" onclick="closeModal()">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save"></i> Save Resident
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Resident Details Modal -->
<div id="viewResidentModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">
                <i class="fas fa-user"></i> Resident Details
            </h3>
            <span class="close" onclick="closeViewModal()">&times;</span>
        </div>
        <div class="modal-body">
            <div class="view-details-container">
                
                <!-- Basic Information Section -->
                <div class="view-section">
                    <h4><i class="fas fa-id-card view-section-icon"></i>Basic Information</h4>
                    <div class="view-grid">
                        <div class="view-item">
                            <label class="view-label">Resident ID:</label>
                            <span class="view-value" id="viewResidentId">-</span>
                        </div>
                        <div class="view-item">
                            <label class="view-label">Full Name:</label>
                            <span class="view-value" id="viewFullName">-</span>
                        </div>
                        <div class="view-item">
                            <label class="view-label">Gender:</label>
                            <span class="view-value" id="viewGender">-</span>
                        </div>
                        <div class="view-item">
                            <label class="view-label">Age:</label>
                            <span class="view-value" id="viewAge">-</span>
                        </div>
                        <div class="view-item">
                            <label class="view-label">Date of Birth:</label>
                            <span class="view-value" id="viewDob">-</span>
                        </div>
                        <div class="view-item">
                            <label class="view-label">Birth Place:</label>
                            <span class="view-value" id="viewBirthplace">-</span>
                        </div>
                    </div>
                </div>

                <!-- Personal Details Section -->
                <div class="view-section">
                    <h4><i class="fas fa-user-check view-section-icon"></i>Personal Details</h4>
                    <div class="view-grid">
                        <div class="view-item">
                            <label class="view-label">Civil Status:</label>
                            <span class="view-value" id="viewCivilStatus">-</span>
                        </div>
                        <div class="view-item">
                            <label class="view-label">Religion:</label>
                            <span class="view-value" id="viewReligion">-</span>
                        </div>
                        <div class="view-item">
                            <label class="view-label">Nationality:</label>
                            <span class="view-value" id="viewNationality">-</span>
                        </div>
                        <div class="view-item">
                            <label class="view-label">Income:</label>
                            <span class="view-value" id="viewIncome">-</span>
                        </div>
                        <div class="view-item">
                            <label class="view-label">PWD:</label>
                            <span class="view-value" id="viewPwd">-</span>
                        </div>
                        <div class="view-item">
                            <label class="view-label">Single Parent:</label>
                            <span class="view-value" id="viewSingleParent">-</span>
                        </div>
                    </div>
                </div>

                <!-- Address Information Section -->
                <div class="view-section">
                    <h4><i class="fas fa-map-marker-alt view-section-icon"></i>Address Information</h4>
                    <div class="view-grid">
                        <div class="view-item view-item-full">
                            <label class="view-label">Complete Address:</label>
                            <span class="view-value" id="viewAddress">-</span>
                        </div>
                        <div class="view-item">
                            <label class="view-label">House Number:</label>
                            <span class="view-value" id="viewHouseNumber">-</span>
                        </div>
                        <div class="view-item">
                            <label class="view-label">Street:</label>
                            <span class="view-value" id="viewStreet">-</span>
                        </div>
                        <div class="view-item">
                            <label class="view-label">Purok/Sitio:</label>
                            <span class="view-value" id="viewPurok">-</span>
                        </div>
                        <div class="view-item">
                            <label class="view-label">Barangay:</label>
                            <span class="view-value" id="viewBarangay">-</span>
                        </div>
                        <div class="view-item">
                            <label class="view-label">Municipality:</label>
                            <span class="view-value" id="viewMunicipality">-</span>
                        </div>
                        <div class="view-item">
                            <label class="view-label">ZIP Code:</label>
                            <span class="view-value" id="viewZip">-</span>
                        </div>
                    </div>
                </div>

                <!-- Contact Information Section -->
                <div class="view-section">
                    <h4><i class="fas fa-phone view-section-icon"></i>Contact Information</h4>
                    <div class="view-grid">
                        <div class="view-item">
                            <label class="view-label">Contact Number:</label>
                            <span class="view-value" id="viewContactNumber">-</span>
                        </div>
                        <div class="view-item">
                            <label class="view-label">Email Address:</label>
                            <span class="view-value" id="viewEmail">-</span>
                        </div>
                    </div>
                </div>

                <!-- Family Information Section -->
                <div class="view-section">
                    <h4><i class="fas fa-users view-section-icon"></i>Family Information</h4>
                    <div class="view-grid">
                        <div class="view-item">
                            <label class="view-label">Father's Name:</label>
                            <span class="view-value" id="viewFatherName">-</span>
                        </div>
                        <div class="view-item">
                            <label class="view-label">Mother's Name:</label>
                            <span class="view-value" id="viewMotherName">-</span>
                        </div>
                        <div class="view-item">
                            <label class="view-label">Guardian Name:</label>
                            <span class="view-value" id="viewGuardianName">-</span>
                        </div>
                        <div class="view-item">
                            <label class="view-label">Guardian Contact:</label>
                            <span class="view-value" id="viewGuardianContact">-</span>
                        </div>
                    </div>
                </div>

                <!-- Archive Information Section (shown only for archived residents) -->
                <div class="view-section" id="archiveInfo" style="display: none; background: #fff3cd; border-left: 4px solid #ffc107;">
                    <h4><i class="fas fa-archive view-section-icon" style="color: #856404;"></i>Archive Information</h4>
                    <div class="view-grid">
                        <div class="view-item">
                            <label class="view-label">Archived Date:</label>
                            <span class="view-value" id="viewArchivedAt">-</span>
                        </div>
                        <div class="view-item">
                            <label class="view-label">Archived By:</label>
                            <span class="view-value" id="viewArchivedBy">-</span>
                        </div>
                    </div>
                </div>

                <!-- Record Timestamps Section -->
                <div class="view-section" style="background: #f8f9fa; border-left: 4px solid #6c757d;">
                    <h4><i class="fas fa-clock view-section-icon" style="color: #6c757d;"></i>Record Information</h4>
                    <div class="view-grid">
                        <div class="view-item">
                            <label class="view-label">Created:</label>
                            <span class="view-value" id="viewCreatedAt">-</span>
                        </div>
                        <div class="view-item">
                            <label class="view-label">Last Updated:</label>
                            <span class="view-value" id="viewUpdatedAt">-</span>
                        </div>
                    </div>
                </div>

            </div>
            
            <!-- Modal Actions -->
            <div class="view-actions">
                <button type="button" class="btn btn-secondary" onclick="closeViewModal()">
                    <i class="fas fa-times"></i> Close
                </button>
                <button type="button" class="btn btn-primary" onclick="printCurrentResident()">
                    <i class="fas fa-print"></i> Print
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Print Resident Modal - FIXED with larger logos -->
<div id="printResidentModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">
                <i class="fas fa-print"></i> Print Resident Information
            </h3>
            <span class="close" onclick="closePrintModal()">&times;</span>
        </div>
        <div class="modal-body">
            <div id="printContent">
                <!-- Print Header - FIXED -->
                <div class="print-header">
                    <div class="print-header-content">
                        <!-- Left Logo -->
                        <img src="images/logo1.jpg" alt="Logo 1" class="print-logo-left" onerror="this.style.display='none'">
                        
                        <!-- Center Titles -->
                        <div class="print-title-container">
                            <h1>Republic of the Philippines</h1>
                            <h2>Province of Cebu</h2>
                            <h3>MUNICIPALITY OF SIBONGA</h3>
                            <h4>BARANGAY ABUGON</h4>
                            <h5>Sibonga, Cebu, Philippines 6020</h5>
                        </div>
                        
                        <!-- Right Logo -->
                        <img src="images/logo2.jpg" alt="Logo 2" class="print-logo-right" onerror="this.style.display='none'">
                    </div>
                    
                    <div style="clear: both;"></div>
                    
                    <div class="print-document-title">
                        RESIDENT INFORMATION
                    </div>
                </div>
                
                <!-- Print Body -->
                <div class="print-body">
                    <!-- Basic Information Section -->
                    <div class="print-section">
                        <h3>Basic Information</h3>
                        <div class="print-grid">
                            <div class="print-item">
                                <label class="print-label">Resident ID:</label>
                                <span class="print-value" id="printResidentId">-</span>
                            </div>
                            <div class="print-item">
                                <label class="print-label">Full Name:</label>
                                <span class="print-value" id="printFullName">-</span>
                            </div>
                            <div class="print-item">
                                <label class="print-label">Gender:</label>
                                <span class="print-value" id="printGender">-</span>
                            </div>
                            <div class="print-item">
                                <label class="print-label">Age:</label>
                                <span class="print-value" id="printAge">-</span>
                            </div>
                            <div class="print-item">
                                <label class="print-label">Date of Birth:</label>
                                <span class="print-value" id="printDob">-</span>
                            </div>
                            <div class="print-item">
                                <label class="print-label">Birth Place:</label>
                                <span class="print-value" id="printBirthplace">-</span>
                            </div>
                        </div>
                    </div>

                    <!-- Personal Details Section -->
                    <div class="print-section">
                        <h3>Personal Details</h3>
                        <div class="print-grid">
                            <div class="print-item">
                                <label class="print-label">Civil Status:</label>
                                <span class="print-value" id="printCivilStatus">-</span>
                            </div>
                            <div class="print-item">
                                <label class="print-label">Religion:</label>
                                <span class="print-value" id="printReligion">-</span>
                            </div>
                            <div class="print-item">
                                <label class="print-label">Nationality:</label>
                                <span class="print-value" id="printNationality">-</span>
                            </div>
                            <div class="print-item">
                                <label class="print-label">Income:</label>
                                <span class="print-value" id="printIncome">-</span>
                            </div>
                            <div class="print-item">
                                <label class="print-label">PWD:</label>
                                <span class="print-value" id="printPwd">-</span>
                            </div>
                            <div class="print-item">
                                <label class="print-label">Single Parent:</label>
                                <span class="print-value" id="printSingleParent">-</span>
                            </div>
                        </div>
                    </div>

                    <!-- Address Information Section -->
                    <div class="print-section">
                        <h3>Address Information</h3>
                        <div class="print-grid">
                            <div class="print-item print-item-full">
                                <label class="print-label">Complete Address:</label>
                                <span class="print-value" id="printAddress">-</span>
                            </div>
                            <div class="print-item">
                                <label class="print-label">House Number:</label>
                                <span class="print-value" id="printHouseNumber">-</span>
                            </div>
                            <div class="print-item">
                                <label class="print-label">Street:</label>
                                <span class="print-value" id="printStreet">-</span>
                            </div>
                            <div class="print-item">
                                <label class="print-label">Purok/Sitio:</label>
                                <span class="print-value" id="printPurok">-</span>
                            </div>
                            <div class="print-item">
                                <label class="print-label">Barangay:</label>
                                <span class="print-value" id="printBarangay">-</span>
                            </div>
                            <div class="print-item">
                                <label class="print-label">Municipality:</label>
                                <span class="print-value" id="printMunicipality">-</span>
                            </div>
                            <div class="print-item">
                                <label class="print-label">ZIP Code:</label>
                                <span class="print-value" id="printZip">-</span>
                            </div>
                        </div>
                    </div>

                    <!-- Contact Information Section -->
                    <div class="print-section">
                        <h3>Contact Information</h3>
                        <div class="print-grid">
                            <div class="print-item">
                                <label class="print-label">Contact Number:</label>
                                <span class="print-value" id="printContactNumber">-</span>
                            </div>
                            <div class="print-item">
                                <label class="print-label">Email Address:</label>
                                <span class="print-value" id="printEmail">-</span>
                            </div>
                        </div>
                    </div>

                    <!-- Family Information Section -->
                    <div class="print-section">
                        <h3>Family Information</h3>
                        <div class="print-grid">
                            <div class="print-item">
                                <label class="print-label">Father's Name:</label>
                                <span class="print-value" id="printFatherName">-</span>
                            </div>
                            <div class="print-item">
                                <label class="print-label">Mother's Name:</label>
                                <span class="print-value" id="printMotherName">-</span>
                            </div>
                            <div class="print-item">
                                <label class="print-label">Guardian Name:</label>
                                <span class="print-value" id="printGuardianName">-</span>
                            </div>
                            <div class="print-item">
                                <label class="print-label">Guardian Contact:</label>
                                <span class="print-value" id="printGuardianContact">-</span>
                            </div>
                        </div>
                    </div>

                    <!-- Print Footer -->
                    <div class="print-footer">
                        <p>Generated on: <span id="printDate"><?= date('F d, Y h:i A') ?></span></p>
                        <p>This is an official document from Barangay Abugon Resident Management System</p>
                    </div>
                </div>
            </div>
            
            <!-- Print Actions -->
            <div class="print-actions">
                <button type="button" class="btn btn-secondary" onclick="closePrintModal()">
                    <i class="fas fa-times"></i> Close
                </button>
                <button type="button" class="btn btn-primary" onclick="printDocument()">
                    <i class="fas fa-print"></i> Print Document
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function openModal() {
    document.getElementById('residentModal').style.display = 'block';
    document.getElementById('modalTitle').textContent = 'Add New Resident';
    document.getElementById('formAction').value = 'add';
    document.getElementById('residentId').value = '';
    document.getElementById('residentForm').reset();
    
    // Set default values
    document.getElementById('barangay').value = 'Abugon';
    document.getElementById('nationality').value = 'Filipino';
    document.getElementById('municipality').value = 'Sibonga';
    document.getElementById('zip').value = '6020';
}

function closeModal() {
    document.getElementById('residentModal').style.display = 'none';
}

function editResident(id) {
    // This would be populated with the edit data from PHP
    document.getElementById('residentModal').style.display = 'block';
    document.getElementById('modalTitle').textContent = 'Edit Resident';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('residentId').value = id;

    <?php if ($editResident): ?>
        document.getElementById('firstName').value = '<?= addslashes($editResident['first_name']) ?>';
        document.getElementById('middleName').value = '<?= addslashes($editResident['middle_name']) ?>';
        document.getElementById('lastName').value = '<?= addslashes($editResident['last_name']) ?>';
        document.getElementById('suffix').value = '<?= addslashes($editResident['suffix']) ?>';
        document.getElementById('gender').value = '<?= $editResident['gender'] ?>';
        document.getElementById('dob').value = '<?= $editResident['dob'] ?>';
        document.getElementById('birthplace').value = '<?= addslashes($editResident['birthplace']) ?>';
        document.getElementById('civilStatus').value = '<?= $editResident['civil_status'] ?>';
        document.getElementById('religion').value = '<?= addslashes($editResident['religion']) ?>';
        document.getElementById('nationality').value = '<?= addslashes($editResident['nationality']) ?>';
        document.getElementById('income').value = '<?= addslashes($editResident['income']) ?>';
        document.getElementById('pwd').value = '<?= $editResident['pwd'] ?>';
        document.getElementById('singleParent').value = '<?= $editResident['single_parent'] ?>';
        document.getElementById('houseNumber').value = '<?= addslashes($editResident['house_number']) ?>';
        document.getElementById('street').value = '<?= addslashes($editResident['street']) ?>';
        document.getElementById('address').value = '<?= addslashes($editResident['address']) ?>';
        document.getElementById('municipality').value = '<?= addslashes($editResident['municipality']) ?>';
        document.getElementById('zip').value = '<?= addslashes($editResident['zip']) ?>';
        document.getElementById('barangay').value = '<?= addslashes($editResident['barangay']) ?>';
        document.getElementById('purok').value = '<?= addslashes($editResident['purok']) ?>';
        document.getElementById('contactNumber').value = '<?= addslashes($editResident['contact_number']) ?>';
        document.getElementById('email').value = '<?= addslashes($editResident['email']) ?>';
        document.getElementById('fatherName').value = '<?= addslashes($editResident['father_name']) ?>';
        document.getElementById('motherName').value = '<?= addslashes($editResident['mother_name']) ?>';
        document.getElementById('guardianName').value = '<?= addslashes($editResident['guardian_name']) ?>';
        document.getElementById('guardianContact').value = '<?= addslashes($editResident['guardian_contact']) ?>';
    <?php endif; ?>
}

function viewResident(id) {
    // Find the resident data from the table
    const residents = <?= json_encode($residents) ?>;
    const resident = residents.find(r => r.resident_id == id);
    
    if (resident) {
        // Populate view modal with resident data
        document.getElementById('viewResidentId').textContent = resident.resident_id;
        document.getElementById('viewFullName').textContent = getFullName(resident);
        document.getElementById('viewGender').textContent = resident.gender;
        document.getElementById('viewAge').textContent = calculateAge(resident.dob);
        document.getElementById('viewDob').textContent = formatDate(resident.dob);
        document.getElementById('viewBirthplace').textContent = resident.birthplace || 'N/A';
        document.getElementById('viewCivilStatus').textContent = resident.civil_status;
        document.getElementById('viewReligion').textContent = resident.religion || 'N/A';
        document.getElementById('viewNationality').textContent = resident.nationality || 'N/A';
        document.getElementById('viewIncome').textContent = resident.income || 'N/A';
        document.getElementById('viewPwd').textContent = resident.pwd || 'N/A';
        document.getElementById('viewSingleParent').textContent = resident.single_parent || 'N/A';
        
        // Address information
        document.getElementById('viewAddress').textContent = resident.address || 'N/A';
        document.getElementById('viewHouseNumber').textContent = resident.house_number || 'N/A';
        document.getElementById('viewStreet').textContent = resident.street || 'N/A';
        document.getElementById('viewPurok').textContent = resident.purok || 'N/A';
        document.getElementById('viewBarangay').textContent = resident.barangay || 'N/A';
        document.getElementById('viewMunicipality').textContent = resident.municipality || 'N/A';
        document.getElementById('viewZip').textContent = resident.zip || 'N/A';
        
        // Contact information
        document.getElementById('viewContactNumber').textContent = resident.contact_number || 'N/A';
        document.getElementById('viewEmail').textContent = resident.email || 'N/A';
        
        // Family information
        document.getElementById('viewFatherName').textContent = resident.father_name || 'N/A';
        document.getElementById('viewMotherName').textContent = resident.mother_name || 'N/A';
        document.getElementById('viewGuardianName').textContent = resident.guardian_name || 'N/A';
        document.getElementById('viewGuardianContact').textContent = resident.guardian_contact || 'N/A';
        
        // Archive information (if archived)
        if (resident.status === 'archived') {
            document.getElementById('viewArchivedAt').textContent = formatDate(resident.archived_at);
            document.getElementById('viewArchivedBy').textContent = resident.archived_by || 'N/A';
            document.getElementById('archiveInfo').style.display = 'block';
        } else {
            document.getElementById('archiveInfo').style.display = 'none';
        }
        
        // Record timestamps
        document.getElementById('viewCreatedAt').textContent = formatDate(resident.created_at);
        document.getElementById('viewUpdatedAt').textContent = formatDate(resident.updated_at);
        
        // Show the modal
        document.getElementById('viewResidentModal').style.display = 'block';
    }
}

function printResident(id) {
    // Find the resident data from the table
    const residents = <?= json_encode($residents) ?>;
    const resident = residents.find(r => r.resident_id == id);
    
    if (resident) {
        // Populate print modal with resident data
        document.getElementById('printResidentId').textContent = resident.resident_id;
        document.getElementById('printFullName').textContent = getFullName(resident);
        document.getElementById('printGender').textContent = resident.gender;
        document.getElementById('printAge').textContent = calculateAge(resident.dob);
        document.getElementById('printDob').textContent = formatDate(resident.dob);
        document.getElementById('printBirthplace').textContent = resident.birthplace || 'N/A';
        document.getElementById('printCivilStatus').textContent = resident.civil_status;
        document.getElementById('printReligion').textContent = resident.religion || 'N/A';
        document.getElementById('printNationality').textContent = resident.nationality || 'N/A';
        document.getElementById('printIncome').textContent = resident.income || 'N/A';
        document.getElementById('printPwd').textContent = resident.pwd || 'N/A';
        document.getElementById('printSingleParent').textContent = resident.single_parent || 'N/A';
        
        // Address information
        document.getElementById('printAddress').textContent = resident.address || 'N/A';
        document.getElementById('printHouseNumber').textContent = resident.house_number || 'N/A';
        document.getElementById('printStreet').textContent = resident.street || 'N/A';
        document.getElementById('printPurok').textContent = resident.purok || 'N/A';
        document.getElementById('printBarangay').textContent = resident.barangay || 'N/A';
        document.getElementById('printMunicipality').textContent = resident.municipality || 'N/A';
        document.getElementById('printZip').textContent = resident.zip || 'N/A';
        
        // Contact information
        document.getElementById('printContactNumber').textContent = resident.contact_number || 'N/A';
        document.getElementById('printEmail').textContent = resident.email || 'N/A';
        
        // Family information
        document.getElementById('printFatherName').textContent = resident.father_name || 'N/A';
        document.getElementById('printMotherName').textContent = resident.mother_name || 'N/A';
        document.getElementById('printGuardianName').textContent = resident.guardian_name || 'N/A';
        document.getElementById('printGuardianContact').textContent = resident.guardian_contact || 'N/A';
        
        // Update print date
        document.getElementById('printDate').textContent = new Date().toLocaleString('en-US', {
            year: 'numeric',
            month: 'long',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
        
        // Show the print modal
        document.getElementById('printResidentModal').style.display = 'block';
    }
}

function printCurrentResident() {
    // Get data from view modal
    const residentId = document.getElementById('viewResidentId').textContent;
    printResident(residentId);
}

function closeViewModal() {
    document.getElementById('viewResidentModal').style.display = 'none';
}

function closePrintModal() {
    document.getElementById('printResidentModal').style.display = 'none';
}

function printDocument() {
    // Add page margins for better print layout
    const style = document.createElement('style');
    style.innerHTML = `
        @media print {
            body { margin: 0; }
            #printContent { 
                margin: 0.5in;
                font-family: "Times New Roman", Times, serif;
            }
            .print-header { 
                margin-top: 0; 
                padding-top: 0;
            }
            .print-header-content {
                display: flex !important;
                align-items: center;
                justify-content: center;
                min-height: 120px;
            }
            .print-logo-left {
                position: absolute !important;
                left: 20px !important;
                top: 50% !important;
                transform: translateY(-50%) !important;
                width: 100px !important;
                height: 100px !important;
            }
            .print-logo-right {
                position: absolute !important;
                right: 20px !important;
                top: 50% !important;
                transform: translateY(-50%) !important;
                width: 100px !important;
                height: 100px !important;
            }
            .print-title-container {
                text-align: center !important;
                margin: 0 auto !important;
                padding: 0 20px !important;
                max-width: 60% !important;
            }
        }
    `;
    document.head.appendChild(style);
    
    // Trigger print
    window.print();
    
    // Remove the style after printing
    setTimeout(() => {
        document.head.removeChild(style);
    }, 100);
}

function getFullName(resident) {
    return resident.first_name + ' ' + (resident.middle_name ? resident.middle_name + ' ' : '') + resident.last_name + (resident.suffix ? ' ' + resident.suffix : '');
}

function calculateAge(dob) {
    const birthDate = new Date(dob);
    const today = new Date();
    let age = today.getFullYear() - birthDate.getFullYear();
    const monthDiff = today.getMonth() - birthDate.getMonth();
    
    if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
        age--;
    }
    
    return age;
}

function formatDate(dateString) {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric'
    });
}

// Archive system functions (only if archive columns exist)
<?php if ($hasArchiveColumns): ?>
function archiveResident(id, name) {
    if (confirm('Archive this resident "' + name + '"?\n\nNote: This will not be deleted permanently. It will be archived for transparency. It can be restored later.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = '<input type="hidden" name="action" value="archive">' +
                        '<input type="hidden" name="resident_id" value="' + id + '">' +
                        '<?= TokenHelper::generateHiddenFields("archive_form") ?>';
        document.body.appendChild(form);
        form.submit();
    }
}

function restoreResident(id, name) {
    if (confirm('Restore this resident "' + name + '"?\n\nThis resident will become active again.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = '<input type="hidden" name="action" value="restore">' +
                        '<input type="hidden" name="resident_id" value="' + id + '">' +
                        '<?= TokenHelper::generateHiddenFields("restore_form") ?>';
        document.body.appendChild(form);
        form.submit();
    }
}
<?php else: ?>
// Fallback delete function (when archive system is not enabled)
function deleteResident(id, name) {
    if (confirm('Are you sure you want to delete resident "' + name + '"?\n\nNote: To enable the archive system instead of permanent delete, please run the database update script.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = '<input type="hidden" name="action" value="delete">' +
                        '<input type="hidden" name="resident_id" value="' + id + '">' +
                        '<?= TokenHelper::generateHiddenFields("delete_form") ?>';
        document.body.appendChild(form);
        form.submit();
    }
}
<?php endif; ?>

<?php if (isset($_GET['edit'])): ?>
    // Auto-open modal for editing
    editResident(<?= $_GET['edit'] ?>);
<?php endif; ?>

// Auto-submit form when archive status filter changes
function autoSubmitForm() {
    const form = document.querySelector('.search-form');
    form.submit();
}
</script>