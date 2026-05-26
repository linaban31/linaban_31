<?php
// Make $pdo available in this scope
global $pdo;

// Ensure session is started so we can use flash messages
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Read and clear any flash message set by previous POST-Redirect-GET actions
if (isset($_SESSION['household_flash'])) {
    $flash = $_SESSION['household_flash'];
    if (isset($flash['type']) && $flash['type'] === 'success') {
        $success_message = $flash['message'];
    } else {
        $error_message = $flash['message'];
    }
    unset($_SESSION['household_flash']);
}

// Check if database connection exists
if (!isset($pdo)) {
    echo "<div class='alert alert-danger'>Database connection not available.</div>";
    return;
}

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'add':
                    // Add new household
                    $stmt = $pdo->prepare("
                        INSERT INTO households (
                            household_head_id, household_number, address, purok, barangay, municipality, zip,
                            house_type, electricity, water_source, toilet_facility, garbage_disposal,
                            monthly_income, status
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    
                    $stmt->execute([
                        $_POST['household_head_id'] ?: null, $_POST['household_number'], $_POST['address'],
                        $_POST['purok'], $_POST['barangay'], $_POST['municipality'], $_POST['zip'],
                        $_POST['house_type'], $_POST['electricity'], $_POST['water_source'],
                        $_POST['toilet_facility'], $_POST['garbage_disposal'], $_POST['monthly_income'], 'active'
                    ]);
                    
                    $household_id = $pdo->lastInsertId();
                    
                    // Update household head's household_id if selected
                    if (!empty($_POST['household_head_id'])) {
                        $updateHead = $pdo->prepare("UPDATE residents SET household_id = ? WHERE resident_id = ?");
                        $updateHead->execute([$household_id, $_POST['household_head_id']]);
                    }
                    
                    // Use POST-Redirect-GET to avoid form re-submission and auto-open modal
                    $_SESSION['household_flash'] = ['type' => 'success', 'message' => "Household added successfully!"];
                    $redirectParams = ['module' => 'household'];
                    if (isset($_GET['status'])) $redirectParams['status'] = $_GET['status'];
                    if (isset($_GET['search'])) $redirectParams['search'] = $_GET['search'];
                    if (isset($_GET['page'])) $redirectParams['page'] = $_GET['page'];
                    header('Location: ?' . http_build_query($redirectParams));
                    exit;
                    break;
                    
                case 'edit':
                    // Update household
                    $stmt = $pdo->prepare("
                        UPDATE households SET
                            household_head_id = ?, household_number = ?, address = ?, purok = ?,
                            barangay = ?, municipality = ?, zip = ?, house_type = ?, electricity = ?,
                            water_source = ?, toilet_facility = ?, garbage_disposal = ?, monthly_income = ?
                        WHERE household_id = ?
                    ");
                    
                    $stmt->execute([
                        $_POST['household_head_id'] ?: null, $_POST['household_number'], $_POST['address'],
                        $_POST['purok'], $_POST['barangay'], $_POST['municipality'], $_POST['zip'],
                        $_POST['house_type'], $_POST['electricity'], $_POST['water_source'],
                        $_POST['toilet_facility'], $_POST['garbage_disposal'], $_POST['monthly_income'],
                        $_POST['household_id']
                    ]);
                    
                    // Use POST-Redirect-GET to avoid re-opening the modal
                    $_SESSION['household_flash'] = ['type' => 'success', 'message' => "Household updated successfully!"];
                    $redirectParams = ['module' => 'household'];
                    if (isset($_GET['status'])) $redirectParams['status'] = $_GET['status'];
                    if (isset($_GET['search'])) $redirectParams['search'] = $_GET['search'];
                    if (isset($_GET['page'])) $redirectParams['page'] = $_GET['page'];
                    header('Location: ?' . http_build_query($redirectParams));
                    exit;
                    break;
                    
                case 'archive':
                    // Archive household (set residents' household_id to null first)
                    $updateResidents = $pdo->prepare("UPDATE residents SET household_id = NULL WHERE household_id = ?");
                    $updateResidents->execute([$_POST['household_id']]);
                    
                    $stmt = $pdo->prepare("UPDATE households SET archived_at = NOW(), archived_by = ? WHERE household_id = ?");
                    $stmt->execute([
                        $_SESSION['username'] ?? 'System',
                        $_POST['household_id']
                    ]);
                    $_SESSION['household_flash'] = ['type' => 'success', 'message' => "Household archived successfully!"];
                    $redirectParams = ['module' => 'household'];
                    if (isset($_GET['status'])) $redirectParams['status'] = $_GET['status'];
                    if (isset($_GET['search'])) $redirectParams['search'] = $_GET['search'];
                    if (isset($_GET['page'])) $redirectParams['page'] = $_GET['page'];
                    header('Location: ?' . http_build_query($redirectParams));
                    exit;
                    break;
                    
                case 'restore':
                    // Restore archived household
                    $stmt = $pdo->prepare("UPDATE households SET archived_at = NULL, archived_by = NULL WHERE household_id = ?");
                    $stmt->execute([$_POST['household_id']]);
                    $_SESSION['household_flash'] = ['type' => 'success', 'message' => "Household restored successfully!"];
                    $redirectParams = ['module' => 'household'];
                    if (isset($_GET['status'])) $redirectParams['status'] = $_GET['status'];
                    if (isset($_GET['search'])) $redirectParams['search'] = $_GET['search'];
                    if (isset($_GET['page'])) $redirectParams['page'] = $_GET['page'];
                    header('Location: ?' . http_build_query($redirectParams));
                    exit;
                    break;
                    
                case 'assign_member':
                    // Assign resident to household
                    $stmt = $pdo->prepare("UPDATE residents SET household_id = ? WHERE resident_id = ?");
                    $stmt->execute([$_POST['household_id'], $_POST['resident_id']]);
                    // After assigning a member, redirect back to the household view if present
                    $_SESSION['household_flash'] = ['type' => 'success', 'message' => "Resident assigned to household successfully!"];
                    $redirectParams = ['module' => 'household'];
                    if (!empty($_POST['household_id'])) {
                        $redirectParams['view'] = $_POST['household_id'];
                    } else {
                        if (isset($_GET['status'])) $redirectParams['status'] = $_GET['status'];
                        if (isset($_GET['search'])) $redirectParams['search'] = $_GET['search'];
                        if (isset($_GET['page'])) $redirectParams['page'] = $_GET['page'];
                    }
                    header('Location: ?' . http_build_query($redirectParams));
                    exit;
                    break;
                    
                case 'remove_member':
                    // Remove resident from household
                    $stmt = $pdo->prepare("UPDATE residents SET household_id = NULL WHERE resident_id = ?");
                    $stmt->execute([$_POST['resident_id']]);
                    // After removing member, return to household view if possible
                    $_SESSION['household_flash'] = ['type' => 'success', 'message' => "Resident removed from household successfully!"];
                    $redirectParams = ['module' => 'household'];
                    if (!empty($_POST['household_id'])) {
                        $redirectParams['view'] = $_POST['household_id'];
                    } elseif (isset($_GET['view'])) {
                        $redirectParams['view'] = $_GET['view'];
                    } else {
                        if (isset($_GET['status'])) $redirectParams['status'] = $_GET['status'];
                        if (isset($_GET['search'])) $redirectParams['search'] = $_GET['search'];
                        if (isset($_GET['page'])) $redirectParams['page'] = $_GET['page'];
                    }
                    header('Location: ?' . http_build_query($redirectParams));
                    exit;
                    break;
            }
        }
    } catch (PDOException $e) {
        $error_message = "Database error: " . $e->getMessage();
    }
}

// Get search parameters
$search = isset($_GET['search']) ? $_GET['search'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'active';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Build search query
$whereClause = "";
$params = [];

// Status filtering
if ($status_filter === 'active') {
    $whereClause = "WHERE h.archived_at IS NULL";
} elseif ($status_filter === 'archived') {
    $whereClause = "WHERE h.archived_at IS NOT NULL";
} else {
    $whereClause = "WHERE 1=1"; // Show all
}

if (!empty($search)) {
    $whereClause .= " AND (h.household_number LIKE ? OR h.address LIKE ? OR CONCAT(r.first_name, ' ', COALESCE(r.middle_name, ''), ' ', r.last_name) LIKE ?)";
    $params = ["%$search%", "%$search%", "%$search%"];
}

// Get total count for pagination
$countSql = "SELECT COUNT(*) FROM households h LEFT JOIN residents r ON h.household_head_id = r.resident_id $whereClause";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalRecords = $countStmt->fetchColumn();
$totalPages = ceil($totalRecords / $limit);

// Get households with pagination and household head info
$sql = "
    SELECT h.*, 
           CONCAT(r.first_name, ' ', COALESCE(r.middle_name, ''), ' ', r.last_name) as household_head_name,
           (SELECT COUNT(*) FROM residents WHERE household_id = h.household_id) as member_count,
           h.archived_at,
           h.archived_by
    FROM households h 
    LEFT JOIN residents r ON h.household_head_id = r.resident_id 
    $whereClause 
    ORDER BY " . ($status_filter === 'archived' ? 'h.archived_at DESC' : 'h.household_number') . "
    LIMIT $limit OFFSET $offset
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$households = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all residents for dropdown (those not assigned to any household or the current household head)
$residentsStmt = $pdo->query("
    SELECT resident_id, CONCAT(first_name, ' ', COALESCE(middle_name, ''), ' ', last_name) as full_name 
    FROM residents 
    ORDER BY last_name, first_name
");
$allResidents = $residentsStmt->fetchAll(PDO::FETCH_ASSOC);

// Get household for editing if requested
$editHousehold = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM households WHERE household_id = ?");
    $stmt->execute([$_GET['edit']]);
    $editHousehold = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get household members if viewing details
$householdMembers = [];
if (isset($_GET['view'])) {
    $stmt = $pdo->prepare("
        SELECT resident_id, CONCAT(first_name, ' ', COALESCE(middle_name, ''), ' ', last_name) as full_name,
               gender, dob, civil_status, contact_number
        FROM residents 
        WHERE household_id = ?
        ORDER BY dob
    ");
    $stmt->execute([$_GET['view']]);
    $householdMembers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get household details
    $householdDetails = $pdo->prepare("
        SELECT h.*, CONCAT(r.first_name, ' ', COALESCE(r.middle_name, ''), ' ', r.last_name) as household_head_name
        FROM households h 
        LEFT JOIN residents r ON h.household_head_id = r.resident_id 
        WHERE h.household_id = ?
    ");
    $householdDetails->execute([$_GET['view']]);
    $householdInfo = $householdDetails->fetch(PDO::FETCH_ASSOC);
}
?>

<style>
.household-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid #ecf0f1;
}

.household-title {
    font-size: 24px;
    font-weight: bold;
    color: #2c3e50;
}

.household-stats {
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

.households-table {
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

.form-actions .btn {
    margin-left: 10px;
    min-width: 120px;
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

.no-households {
    text-align: center;
    color: #7f8c8d;
    font-style: italic;
    padding: 40px;
}

.members-list {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 5px;
    margin-top: 20px;
}

.member-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px;
    background: white;
    margin-bottom: 10px;
    border-radius: 4px;
    border-left: 3px solid #3498db;
}

.member-info {
    flex: 1;
}

.member-name {
    font-weight: 600;
    color: #2c3e50;
}

.member-details {
    font-size: 12px;
    color: #7f8c8d;
}

/* Print Household Modal Styles - FIXED with larger logos */
#printHouseholdModal .modal-content {
    max-width: 900px;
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
<div class="household-header">
    <h2 class="household-title">Household Management</h2>
    <div class="household-stats">
        <div class="stat-item">
            <div class="stat-number"><?= number_format($totalRecords) ?></div>
            <div class="stat-label">Total Households</div>
        </div>
    </div>
</div>

<!-- Success/Error Messages -->
<?php if (isset($success_message)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success_message) ?></div>
<?php endif; ?>

<?php if (isset($error_message)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error_message) ?></div>
<?php endif; ?>

<?php if (isset($_GET['view']) && $householdInfo): ?>
    <!-- Household Details View -->
    <div style="background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3>Household Details: <?= htmlspecialchars($householdInfo['household_number']) ?></h3>
            <div>
                <button type="button" class="btn btn-primary" onclick="printHouseholdDetails(<?= $_GET['view'] ?>)">
                    <i class="fas fa-print"></i> Print Household
                </button>
                <a href="?module=household" class="btn btn-warning">Back to List</a>
            </div>
        </div>
        
        <div class="form-grid" style="margin-bottom: 20px;">
            <div><strong>Household Head:</strong> <?= htmlspecialchars($householdInfo['household_head_name'] ?: 'Not assigned') ?></div>
            <div><strong>Address:</strong> <?= htmlspecialchars($householdInfo['address']) ?></div>
            <div><strong>Purok:</strong> <?= htmlspecialchars($householdInfo['purok'] ?: 'N/A') ?></div>
            <div><strong>House Type:</strong> <?= htmlspecialchars($householdInfo['house_type']) ?></div>
            <div><strong>Electricity:</strong> <?= htmlspecialchars($householdInfo['electricity']) ?></div>
            <div><strong>Water Source:</strong> <?= htmlspecialchars($householdInfo['water_source']) ?></div>
            <div><strong>Monthly Income:</strong> ₱<?= number_format($householdInfo['monthly_income'], 2) ?></div>
        </div>
        
        <h4>Household Members (<?= count($householdMembers) ?>)</h4>
        <?php if (!empty($householdMembers)): ?>
            <div class="members-list">
                <?php foreach ($householdMembers as $member): ?>
                    <div class="member-item">
                        <div class="member-info">
                            <div class="member-name"><?= htmlspecialchars($member['full_name']) ?></div>
                            <div class="member-details">
                                <?= $member['gender'] ?> | Age: <?= date_diff(date_create($member['dob']), date_create('now'))->y ?> | 
                                <?= $member['civil_status'] ?> | Contact: <?= htmlspecialchars($member['contact_number'] ?: 'N/A') ?>
                            </div>
                        </div>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="remove_member">
                            <input type="hidden" name="resident_id" value="<?= $member['resident_id'] ?>">
                            <input type="hidden" name="household_id" value="<?= $_GET['view'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Remove this member from household?')">Remove</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p style="color: #7f8c8d; font-style: italic;">No members assigned to this household yet.</p>
        <?php endif; ?>
        
        <!-- Add Member Section -->
        <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
            <h5>Add Member to Household</h5>
            <form method="POST" style="display: flex; gap: 10px; align-items: end;">
                <input type="hidden" name="action" value="assign_member">
                <input type="hidden" name="household_id" value="<?= $_GET['view'] ?>">
                <div style="flex: 1;">
                    <label class="form-label">Select Resident</label>
                    <select name="resident_id" class="form-control" required>
                        <option value="">Choose a resident...</option>
                        <?php foreach ($allResidents as $resident): ?>
                            <option value="<?= $resident['resident_id'] ?>"><?= htmlspecialchars($resident['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-success">Add Member</button>
            </form>
        </div>
    </div>
<?php else: ?>
    <!-- Main Household List View -->
    <!-- Search and Add Bar -->
    <div class="search-add-bar">
        <div class="search-container">
            <form method="GET" class="search-form">
                <input type="hidden" name="module" value="household">
                
                <div class="search-form-row">
                    <!-- Status Filter -->
                    <div class="filter-group">
                        <label for="status" class="filter-label">
                            <i class="fas fa-filter"></i> Status
                        </label>
                        <select name="status" id="status" class="form-select" onchange="autoSubmitForm()">
                            <option value="active" <?= $status_filter === 'active' ? 'selected' : '' ?>>
                                <i class="fas fa-home"></i> Active Only
                            </option>
                            <option value="archived" <?= $status_filter === 'archived' ? 'selected' : '' ?>>
                                <i class="fas fa-archive"></i> Archived Only
                            </option>
                            <option value="all" <?= $status_filter === 'all' ? 'selected' : '' ?>>
                                <i class="fas fa-list"></i> All Households
                            </option>
                        </select>
                    </div>
                    
                    <!-- Search Input Group -->
                    <div class="search-input-group">
                        <label for="search" class="search-label">
                            <i class="fas fa-search"></i> Search Households
                        </label>
                        <div class="input-with-button">
                            <input type="text" 
                                   name="search" 
                                   id="search"
                                   class="search-input-field" 
                                   placeholder="Enter household number, address, or head name..." 
                                   value="<?= htmlspecialchars($search) ?>">
                            <button type="submit" class="btn btn-primary search-btn">
                                <i class="fas fa-search"></i>
                                <span class="btn-text">Search</span>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Clear Filters -->
                    <?php if (!empty($search) || $status_filter !== 'active'): ?>
                    <div class="clear-group">
                        <a href="?module=household" class="btn btn-outline-warning clear-btn">
                            <i class="fas fa-times-circle"></i>
                            <span class="btn-text">Clear Filters</span>
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <div style="display: flex; gap: 10px;">
            <?php if ($status_filter === 'archived'): ?>
                <span style="background: #fff3cd; color: #856404; padding: 8px 12px; border-radius: 4px; font-size: 12px; font-weight: bold;">
                    <i class="fas fa-archive"></i> Viewing Archived Records
                </span>
            <?php endif; ?>
            
            <?php if ($status_filter !== 'archived'): ?>
            <button type="button" class="btn btn-success" onclick="openModal()">
                <i class="fas fa-plus"></i> Add Household
            </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Households Table -->
    <div class="households-table">
        <?php if (!empty($households)): ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Household #</th>
                            <th>Household Head</th>
                            <th>Address</th>
                            <th>Purok</th>
                            <th>House Type</th> 
                            <th>Income</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($households as $household): ?>
                            <tr>
                                <td><?= htmlspecialchars($household['household_number']) ?></td>
                                <td><?= htmlspecialchars($household['household_head_name'] ?: 'Not assigned') ?></td>
                                <td><?= htmlspecialchars($household['address']) ?></td>
                                <td><?= htmlspecialchars($household['purok'] ?: 'N/A') ?></td>
                                <td><?= $household['house_type'] ?></td>
                                <td><?= $household['member_count'] ?></td>
                                <td>₱<?= number_format($household['monthly_income'], 2) ?></td>
                                <td>
                                    <?php if ($household['archived_at']): ?>
                                        <span style="color: #e74c3c; font-weight: 600;">Archived</span>
                                        <div style="font-size: 11px; color: #7f8c8d;">
                                            <?= date('M d, Y', strtotime($household['archived_at'])) ?>
                                            <?php if ($household['archived_by']): ?>
                                                by <?= htmlspecialchars($household['archived_by']) ?>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <span style="color: #27ae60; font-weight: 600;">Active</span>
                                    <?php endif; ?>
                                </td>
                                <!-- In the Actions column of the households table -->
<td>
    <button type="button" class="btn btn-info btn-sm" onclick="viewHousehold(<?= $household['household_id'] ?>)" title="View Details">
        <i class="fas fa-eye"></i>
    </button>
    <!-- ADD THIS PRINT BUTTON -->
    <button type="button" class="btn btn-secondary btn-sm" onclick="printHouseholdDetails(<?= $household['household_id'] ?>)" title="Print">
        <i class="fas fa-print"></i>
    </button>
    <?php if (!$household['archived_at']): ?>
        <a href="?module=household&edit=<?= $household['household_id'] ?>" class="btn btn-warning btn-sm" onclick="editHousehold(<?= $household['household_id'] ?>)" title="Edit">
            <i class="fas fa-edit"></i>
        </a>
        <button type="button" class="btn btn-danger btn-sm" onclick="archiveHousehold(<?= $household['household_id'] ?>, '<?= htmlspecialchars($household['household_number']) ?>')" title="Archive">
            <i class="fas fa-archive"></i>
        </button>
    <?php else: ?>
        <button type="button" class="btn btn-success btn-sm" onclick="restoreHousehold(<?= $household['household_id'] ?>, '<?= htmlspecialchars($household['household_number']) ?>')" title="Restore">
            <i class="fas fa-undo"></i>
        </button>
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
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="current"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?module=household&page=<?= $i ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?><?= $status_filter !== 'active' ? '&status=' . urlencode($status_filter) : '' ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="no-households">
                <?php if (!empty($search)): ?>
                    No households found matching "<?= htmlspecialchars($search) ?>"
                <?php else: ?>
                    No households registered yet. Click "Add Household" to get started.
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<!-- Add/Edit Household Modal -->
<div id="householdModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title" id="modalTitle">Add New Household</h3>
            <span class="close" onclick="closeModal()">&times;</span>
        </div>
        <div class="modal-body">
            <form id="householdForm" method="POST">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="household_id" id="householdId" value="">
                
                <!-- Basic Information Section -->
                <div class="form-section">
                    <h4><i class="fas fa-home form-section-icon"></i>Basic Information</h4>
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Household Number<span class="required">*</span></label>
                            <input type="text" name="household_number" id="householdNumber" class="form-control" required placeholder="e.g., HH-001">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Household Head</label>
                            <select name="household_head_id" id="householdHeadId" class="form-control">
                                <option value="">Select household head...</option>
                                <?php foreach ($allResidents as $resident): ?>
                                    <option value="<?= $resident['resident_id'] ?>"><?= htmlspecialchars($resident['full_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Monthly Income (₱)</label>
                            <input type="number" name="monthly_income" id="monthlyIncome" class="form-control" min="0" step="0.01" placeholder="0.00">
                        </div>
                    </div>
                </div>
                
                <!-- Address Information Section -->
                <div class="form-section">
                    <h4><i class="fas fa-map-marker-alt form-section-icon"></i>Address Information</h4>
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Complete Address<span class="required">*</span></label>
                            <input type="text" name="address" id="address" class="form-control" required placeholder="House No., Street, Subdivision">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Purok/Sitio</label>
                            <input type="text" name="purok" id="purok" class="form-control" placeholder="e.g., Purok 1">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Barangay<span class="required">*</span></label>
                            <input type="text" name="barangay" id="barangay" class="form-control" required value="Bahay" readonly>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Municipality<span class="required">*</span></label>
                            <input type="text" name="municipality" id="municipality" class="form-control" required value="Sibonga"readonly>
                        </div>
                        <div class="form-group">
                            <label class="form-label">ZIP Code</label>
                            <input type="text" name="zip" id="zip" class="form-control" placeholder="e.g., 6020">
                        </div>
                    </div>
                </div>
                
                <!-- Housing & Utilities Section -->
                <div class="form-section">
                    <h4><i class="fas fa-building form-section-icon"></i>Housing & Utilities</h4>
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">House Type<span class="required">*</span></label>
                            <select name="house_type" id="houseType" class="form-control" required>
                                <option value="">Select house type...</option>
                                <option value="Owned">Owned</option>
                                <option value="Rented">Rented</option>
                                <option value="Shared">Shared</option>
                                <option value="Government Housing">Government Housing</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Electricity<span class="required">*</span></label>
                            <select name="electricity" id="electricity" class="form-control" required>
                                <option value="">Select option...</option>
                                <option value="Yes">Yes</option>
                                <option value="No">No</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Water Source<span class="required">*</span></label>
                            <select name="water_source" id="waterSource" class="form-control" required>
                                <option value="">Select water source...</option>
                                <option value="LWUA">LWUA</option>
                                <option value="Deep Well">Deep Well</option>
                                <option value="Artesian Well">Artesian Well</option>
                                <option value="Spring">Spring</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Toilet Facility<span class="required">*</span></label>
                            <select name="toilet_facility" id="toiletFacility" class="form-control" required>
                                <option value="">Select toilet facility...</option>
                                <option value="Water Sealed">Water Sealed</option>
                                <option value="Pit Latrine">Pit Latrine</option>
                                <option value="None">None</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Garbage Disposal<span class="required">*</span></label>
                            <select name="garbage_disposal" id="garbageDisposal" class="form-control" required>
                                <option value="">Select disposal method...</option>
                                <option value="Collected">Collected</option>
                                <option value="Burned">Burned</option>
                                <option value="Buried">Buried</option>
                                <option value="Thrown Away">Thrown Away</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <!-- Form Actions -->
                <div class="form-actions">
                    <button type="button" class="btn btn-warning" onclick="closeModal()">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save"></i> Save Household
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Household Modal -->
<div id="viewHouseholdModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">View Household Details</h3>
            <span class="close" onclick="closeViewModal()">&times;</span>
        </div>
        <div class="modal-body" id="viewHouseholdContent">
            <!-- Content will be loaded dynamically -->
        </div>
    </div>
</div>

<!-- Print Household Modal - FIXED with larger logos -->
<div id="printHouseholdModal" class="modal">
    <div class="modal-content" style="max-width: 1000px;">
        <div class="modal-header">
            <h3 class="modal-title">
                <i class="fas fa-print"></i> Print Household Information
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
                        
                        <!-- Title Section -->
                        <div class="print-title-container">
                            <h1>Republic of the Philippines</h1>
                            <h2>Province of Cebu</h2>
                            <h3>MUNICIPALITY OF SIBONGA</h3>
                            <h4>BARANGAY BAHAY</h4>
                            <h5>Sibonga, Cebu, Philippines 6020</h5>
                        </div>
                        
                        <!-- Right Logo -->
                        <img src="images/logo3.PNG" alt="Logo 2" class="print-logo-right" onerror="this.style.display='none'">
                    </div>
                    
                    <div class="print-document-title">
                        HOUSEHOLD INFORMATION
                    </div>
                </div>
                
                <!-- Household Information -->
                <div id="printHouseholdData">
                    <!-- Content will be loaded dynamically -->
                </div>
            </div>
            
            <div class="form-actions">
                <button type="button" class="btn btn-warning" onclick="closePrintModal()">
                    <i class="fas fa-times"></i> Close
                </button>
                <button type="button" class="btn btn-success" onclick="printHousehold()">
                    <i class="fas fa-print"></i> Print
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function openModal() {
    document.getElementById('householdModal').style.display = 'block';
    document.getElementById('modalTitle').textContent = 'Add New Household';
    document.getElementById('formAction').value = 'add';
    document.getElementById('householdForm').reset();
    document.getElementById('barangay').value = 'Bahay';
}

function closeModal() {
    document.getElementById('householdModal').style.display = 'none';
}

function closeViewModal() {
    document.getElementById('viewHouseholdModal').style.display = 'none';
}

function closePrintModal() {
    document.getElementById('printHouseholdModal').style.display = 'none';
}

function editHousehold(id) {
    document.getElementById('householdModal').style.display = 'block';
    document.getElementById('modalTitle').textContent = 'Edit Household';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('householdId').value = id;
    
    <?php if ($editHousehold): ?>
        document.getElementById('householdNumber').value = '<?= addslashes($editHousehold['household_number']) ?>';
        document.getElementById('householdHeadId').value = '<?= $editHousehold['household_head_id'] ?>';
        document.getElementById('address').value = '<?= addslashes($editHousehold['address']) ?>';
        document.getElementById('purok').value = '<?= addslashes($editHousehold['purok']) ?>';
        document.getElementById('barangay').value = '<?= addslashes($editHousehold['barangay']) ?>';
        document.getElementById('municipality').value = '<?= addslashes($editHousehold['municipality']) ?>';
        document.getElementById('zip').value = '<?= addslashes($editHousehold['zip']) ?>';
        document.getElementById('houseType').value = '<?= $editHousehold['house_type'] ?>';
        document.getElementById('electricity').value = '<?= $editHousehold['electricity'] ?>';
        document.getElementById('waterSource').value = '<?= $editHousehold['water_source'] ?>';
        document.getElementById('toiletFacility').value = '<?= $editHousehold['toilet_facility'] ?>';
        document.getElementById('garbageDisposal').value = '<?= $editHousehold['garbage_disposal'] ?>';
        document.getElementById('monthlyIncome').value = '<?= $editHousehold['monthly_income'] ?>';
    <?php endif; ?>
}

function archiveHousehold(id, householdNumber) {
    if (confirm('Are you sure you want to archive household "' + householdNumber + '"? All members will be unassigned from this household. This can be undone later.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = '<input type="hidden" name="action" value="archive"><input type="hidden" name="household_id" value="' + id + '">';
        document.body.appendChild(form);
        form.submit();
    }
}

function restoreHousehold(id, householdNumber) {
    if (confirm('Are you sure you want to restore household "' + householdNumber + '"?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = '<input type="hidden" name="action" value="restore"><input type="hidden" name="household_id" value="' + id + '">';
        document.body.appendChild(form);
        form.submit();
    }
}

function viewHousehold(id) {
    document.getElementById('viewHouseholdModal').style.display = 'block';
    
    // Get household data from PHP
    const households = <?= json_encode($households) ?>;
    const household = households.find(h => h.household_id == id);
    
    if (household) {
        let content = `
            <div class="form-section">
                <h4><i class="fas fa-home form-section-icon"></i>Basic Information</h4>
                <div class="form-grid">
                    <div><strong>Household Number:</strong> ${household.household_number}</div>
                    <div><strong>Household Head:</strong> ${household.household_head_name || 'Not assigned'}</div>
                    <div><strong>Monthly Income:</strong> ₱${parseFloat(household.monthly_income).toLocaleString('en-US', {minimumFractionDigits: 2})}</div>
                </div>
            </div>
            
            <div class="form-section">
                <h4><i class="fas fa-map-marker-alt form-section-icon"></i>Address Information</h4>
                <div class="form-grid">
                    <div><strong>Complete Address:</strong> ${household.address}</div>
                    <div><strong>Purok/Sitio:</strong> ${household.purok || 'N/A'}</div>
                    <div><strong>Barangay:</strong> ${household.barangay}</div>
                    <div><strong>Municipality:</strong> ${household.municipality}</div>
                    <div><strong>ZIP Code:</strong> ${household.zip || 'N/A'}</div>
                </div>
            </div>
            
            <div class="form-section">
                <h4><i class="fas fa-building form-section-icon"></i>Housing & Utilities</h4>
                <div class="form-grid">
                    <div><strong>House Type:</strong> ${household.house_type}</div>
                    <div><strong>Electricity:</strong> ${household.electricity}</div>
                    <div><strong>Water Source:</strong> ${household.water_source}</div>
                    <div><strong>Toilet Facility:</strong> ${household.toilet_facility}</div>
                    <div><strong>Garbage Disposal:</strong> ${household.garbage_disposal}</div>
                    <div><strong>Total Members:</strong> ${household.member_count}</div>
                </div>
            </div>
        `;
        
        // Add archive information if archived
        if (household.archived_at) {
            content += `
                <div class="form-section" style="border-left-color: #e74c3c;">
                    <h4><i class="fas fa-archive form-section-icon" style="color: #e74c3c;"></i>Archive Information</h4>
                    <div class="form-grid-2">
                        <div><strong>Archived Date:</strong> ${new Date(household.archived_at).toLocaleDateString('en-US', {year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit'})}</div>
                        <div><strong>Archived By:</strong> ${household.archived_by || 'System'}</div>
                    </div>
                </div>
            `;
        }
        
        // Add record timestamps
        if (household.created_at || household.updated_at) {
            content += `
                <div class="form-section">
                    <h4><i class="fas fa-clock form-section-icon"></i>Record Information</h4>
                    <div class="form-grid-2">
                        ${household.created_at ? `<div><strong>Created:</strong> ${new Date(household.created_at).toLocaleDateString('en-US', {year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit'})}</div>` : ''}
                        ${household.updated_at ? `<div><strong>Last Updated:</strong> ${new Date(household.updated_at).toLocaleDateString('en-US', {year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit'})}</div>` : ''}
                    </div>
                </div>
            `;
        }
        
        document.getElementById('viewHouseholdContent').innerHTML = content;
    }
}

function printHouseholdDetails(householdId) {
    document.getElementById('printHouseholdModal').style.display = 'block';
    
    // Get household data
    const households = <?= json_encode($households) ?>;
    const household = households.find(h => h.household_id == householdId);
    
    if (household) {
        // Get members for this household
        const membersData = <?= json_encode($householdMembers) ?>;
        const currentHouseholdId = <?= isset($_GET['view']) ? $_GET['view'] : 0 ?>;
        let members = [];
        
        // If we're viewing this household, use the current members data
        if (currentHouseholdId == householdId && membersData) {
            members = membersData;
        } else {
            // Otherwise, we need to fetch members via AJAX
            // For now, show a loading message
            members = []; // This would need AJAX implementation
        }
        
        const currentDate = new Date().toLocaleDateString('en-US', { 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric' 
        });
        
        let membersTable = '';
        if (members.length > 0) {
            membersTable = `
                <div class="print-section">
                    <h3>Household Members (${members.length})</h3>
                    <table style="width: 100%; border-collapse: collapse; margin-top: 10px;">
                        <thead>
                            <tr style="background-color: #f2f2f2;">
                                <th style="border: 1px solid #000; padding: 8px; text-align: left; font-size: 10pt; font-weight: bold;">#</th>
                                <th style="border: 1px solid #000; padding: 8px; text-align: left; font-size: 10pt; font-weight: bold;">Full Name</th>
                                <th style="border: 1px solid #000; padding: 8px; text-align: left; font-size: 10pt; font-weight: bold;">Gender</th>
                                <th style="border: 1px solid #000; padding: 8px; text-align: left; font-size: 10pt; font-weight: bold;">Age</th>
                                <th style="border: 1px solid #000; padding: 8px; text-align: left; font-size: 10pt; font-weight: bold;">Civil Status</th>
                                <th style="border: 1px solid #000; padding: 8px; text-align: left; font-size: 10pt; font-weight: bold;">Contact Number</th>
                            </tr>
                        </thead>
                        <tbody>
            `;
            
            members.forEach((member, index) => {
                const age = member.dob ? Math.floor((new Date() - new Date(member.dob)) / (365.25 * 24 * 60 * 60 * 1000)) : 'N/A';
                membersTable += `
                    <tr>
                        <td style="border: 1px solid #000; padding: 8px; font-size: 10pt;">${index + 1}</td>
                        <td style="border: 1px solid #000; padding: 8px; font-size: 10pt;">${member.full_name}</td>
                        <td style="border: 1px solid #000; padding: 8px; font-size: 10pt;">${member.gender || 'N/A'}</td>
                        <td style="border: 1px solid #000; padding: 8px; font-size: 10pt;">${age}</td>
                        <td style="border: 1px solid #000; padding: 8px; font-size: 10pt;">${member.civil_status || 'N/A'}</td>
                        <td style="border: 1px solid #000; padding: 8px; font-size: 10pt;">${member.contact_number || 'N/A'}</td>
                    </tr>
                `;
            });
            
            membersTable += `
                        </tbody>
                    </table>
                </div>
            `;
        } else {
            membersTable = '<div class="print-section"><p><em>.</em></p></div>';
        }
        
        const printContent = `
            <div style="margin-bottom: 30px;">
                <div class="print-section">
                    <h3>Basic Information</h3>
                    <div class="print-grid">
                        <div class="print-item">
                            <label class="print-label">Household Number:</label>
                            <span class="print-value">${household.household_number}</span>
                        </div>
                        <div class="print-item">
                            <label class="print-label">Household Head:</label>
                            <span class="print-value">${household.household_head_name || 'Not assigned'}</span>
                        </div>
                        <div class="print-item">
                            <label class="print-label">Date Generated:</label>
                            <span class="print-value">${currentDate}</span>
                        </div>
                        <div class="print-item">
                            <label class="print-label">Total Members:</label>
                            <span class="print-value">${members.length}</span>
                        </div>
                    </div>
                </div>
                
                <div class="print-section">
                    <h3>Address Information</h3>
                    <div class="print-grid">
                        <div class="print-item print-item-full">
                            <label class="print-label">Complete Address:</label>
                            <span class="print-value">${household.address}</span>
                        </div>
                        <div class="print-item">
                            <label class="print-label">Purok/Sitio:</label>
                            <span class="print-value">${household.purok || 'N/A'}</span>
                        </div>
                        <div class="print-item">
                            <label class="print-label">Barangay:</label>
                            <span class="print-value">${household.barangay}</span>
                        </div>
                        <div class="print-item">
                            <label class="print-label">Municipality:</label>
                            <span class="print-value">${household.municipality}</span>
                        </div>
                        <div class="print-item">
                            <label class="print-label">ZIP Code:</label>
                            <span class="print-value">${household.zip || 'N/A'}</span>
                        </div>
                    </div>
                </div>
                
                <div class="print-section">
                    <h3>Housing & Utilities</h3>
                    <div class="print-grid">
                        <div class="print-item">
                            <label class="print-label">House Type:</label>
                            <span class="print-value">${household.house_type}</span>
                        </div>
                        <div class="print-item">
                            <label class="print-label">Electricity:</label>
                            <span class="print-value">${household.electricity}</span>
                        </div>
                        <div class="print-item">
                            <label class="print-label">Water Source:</label>
                            <span class="print-value">${household.water_source}</span>
                        </div>
                        <div class="print-item">
                            <label class="print-label">Toilet Facility:</label>
                            <span class="print-value">${household.toilet_facility}</span>
                        </div>
                        <div class="print-item">
                            <label class="print-label">Garbage Disposal:</label>
                            <span class="print-value">${household.garbage_disposal}</span>
                        </div>
                        <div class="print-item">
                            <label class="print-label">Monthly Income:</label>
                            <span class="print-value">₱${parseFloat(household.monthly_income).toLocaleString('en-US', {minimumFractionDigits: 2})}</span>
                        </div>
                    </div>
                </div>
                
                ${membersTable}
                
                <div class="print-footer">
                    <p>Generated on: <span>${new Date().toLocaleString('en-US', { 
                        year: 'numeric', 
                        month: 'long', 
                        day: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit'
                    })}</span></p>
                    <p>This is an official document from Barangay Bahay Household Management System</p>
                </div>
            </div>
        `;
        
        document.getElementById('printHouseholdData').innerHTML = printContent;
    }
}

function printHousehold() {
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
            .print-actions,
            .modal-header,
            .modal-header .close,
            .btn,
            .close {
                display: none !important;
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

function autoSubmitForm() {
    const form = document.querySelector('.search-form');
    form.submit();
}

// Close modal when clicking outside of it
window.onclick = function(event) {
    const modal = document.getElementById('householdModal');
    const viewModal = document.getElementById('viewHouseholdModal');
    const printModal = document.getElementById('printHouseholdModal');
    
    if (event.target == modal) {
        closeModal();
    }
    if (event.target == viewModal) {
        closeViewModal();
    }
    if (event.target == printModal) {
        closePrintModal();
    }
}

<?php if (isset($_GET['edit'])): ?>
    // Auto-open modal for editing
    editHousehold(<?= $_GET['edit'] ?>);
<?php endif; ?>
</script>