<?php
// Start output buffering to prevent any accidental output
ob_start();

// Handle AJAX requests first to avoid HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'get_details') {
    // Make $pdo available in this scope
    global $pdo;
    
    // Start clean output
    ob_clean();
    
    // Get user role and username
    $userRole = $_SESSION['role'] ?? '';
    $currentUser = $_SESSION['username'] ?? '';
    
    try {
        if ($userRole === 'admin') {
            $stmt = $pdo->prepare("SELECT * FROM certificate_requests WHERE id = ?");
            $stmt->execute([$_POST['request_id']]);
        } else if ($userRole === 'staff') {
            // Staff can only view their own requests
            $stmt = $pdo->prepare("SELECT * FROM certificate_requests WHERE id = ? AND requested_by = ?");
            $stmt->execute([$_POST['request_id'], $currentUser]);
        } else {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Unauthorized access']);
            exit;
        }
        
        $request_details = $stmt->fetch(PDO::FETCH_ASSOC);
        
        header('Content-Type: application/json');
        echo json_encode($request_details ?: ['error' => 'Request not found or access denied']);
        exit;
        
    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

// Make $pdo available in this scope
global $pdo;

// Check if database connection exists
if (!isset($pdo)) {
    echo "<div class='alert alert-danger'>Database connection not available.</div>";
    return;
}

// Create certificate_requests table if it doesn't exist
try {
    $createTableSQL = "
    CREATE TABLE IF NOT EXISTS certificate_requests (
        id INT PRIMARY KEY AUTO_INCREMENT,
        request_type ENUM('Barangay Clearance', 'Certificate of Residency', 'Certificate of Indigency', 'Business Permit Clearance', 'Certificate of Good Moral', 'Certificate of Employment') NOT NULL,
        resident_id INT,
        resident_name VARCHAR(255) NOT NULL,
        purpose TEXT NOT NULL,
        requested_by VARCHAR(100) NOT NULL,
        requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
        processed_by VARCHAR(100) NULL,
        processed_at TIMESTAMP NULL,
        admin_remarks TEXT NULL,
        amount DECIMAL(10,2) DEFAULT 0.00,
        or_number VARCHAR(50) NULL,
        archived_at DATETIME NULL DEFAULT NULL,
        archived_by VARCHAR(100) NULL DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (resident_id) REFERENCES residents(resident_id) ON DELETE SET NULL
    )";
    $pdo->exec($createTableSQL);
    
    // Add archive columns if they don't exist (for existing tables)
    try {
        $pdo->exec("ALTER TABLE certificate_requests ADD COLUMN archived_at DATETIME NULL DEFAULT NULL");
    } catch (PDOException $e) {
        // Column might already exist
    }
    
    try {
        $pdo->exec("ALTER TABLE certificate_requests ADD COLUMN archived_by VARCHAR(100) NULL DEFAULT NULL");
    } catch (PDOException $e) {
        // Column might already exist
    }
    
    try {
        $pdo->exec("ALTER TABLE certificate_requests ADD COLUMN created_at DATETIME DEFAULT CURRENT_TIMESTAMP");
    } catch (PDOException $e) {
        // Column might already exist
    }
    
    try {
        $pdo->exec("ALTER TABLE certificate_requests ADD COLUMN updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
    } catch (PDOException $e) {
        // Column might already exist
    }
    
} catch (PDOException $e) {
    // Table might already exist or other error
}

// Get user role and username
$userRole = $_SESSION['role'];
$currentUser = $_SESSION['username'];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'request':
                    // Staff requesting a certificate
                    if ($userRole === 'staff') {
                        $stmt = $pdo->prepare("
                            INSERT INTO certificate_requests (request_type, resident_id, resident_name, purpose, requested_by, amount)
                            VALUES (?, ?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([
                            $_POST['request_type'],
                            !empty($_POST['resident_id']) ? $_POST['resident_id'] : null,
                            $_POST['resident_name'],
                            $_POST['purpose'],
                            $currentUser,
                            $_POST['amount'] ?? 0.00
                        ]);
                        $success_message = "Certificate request submitted successfully!";
                    }
                    break;
                    
                case 'approve':
                    // Admin approving a request
                    if ($userRole === 'admin') {
                        $stmt = $pdo->prepare("
                            UPDATE certificate_requests 
                            SET status = 'approved', processed_by = ?, processed_at = NOW(), admin_remarks = ?, or_number = ?
                            WHERE id = ?
                        ");
                        $stmt->execute([
                            $currentUser,
                            $_POST['admin_remarks'],
                            $_POST['or_number'],
                            $_POST['request_id']
                        ]);
                        $success_message = "Certificate request approved successfully!";
                    }
                    break;
                    
                case 'reject':
                    // Admin rejecting a request
                    if ($userRole === 'admin') {
                        $stmt = $pdo->prepare("
                            UPDATE certificate_requests 
                            SET status = 'rejected', processed_by = ?, processed_at = NOW(), admin_remarks = ?
                            WHERE id = ?
                        ");
                        $stmt->execute([
                            $currentUser,
                            $_POST['admin_remarks'],
                            $_POST['request_id']
                        ]);
                        $success_message = "Certificate request rejected.";
                    }
                    break;
                    
                case 'archive':
                    // Archive request (admin only)
                    if ($userRole === 'admin') {
                        $stmt = $pdo->prepare("UPDATE certificate_requests SET archived_at = NOW(), archived_by = ? WHERE id = ?");
                        $stmt->execute([
                            $currentUser,
                            $_POST['request_id']
                        ]);
                        $success_message = "Certificate request archived successfully!";
                    }
                    break;
                    
                case 'restore':
                    // Restore archived request (admin only)
                    if ($userRole === 'admin') {
                        $stmt = $pdo->prepare("UPDATE certificate_requests SET archived_at = NULL, archived_by = NULL WHERE id = ?");
                        $stmt->execute([$_POST['request_id']]);
                        $success_message = "Certificate request restored successfully!";
                    }
                    break;
                    

            }
        }
    } catch (PDOException $e) {
        $error_message = "Database error: " . $e->getMessage();
    }
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$type_filter = isset($_GET['type']) ? $_GET['type'] : '';
$archive_filter = isset($_GET['archive_status']) ? $_GET['archive_status'] : 'active';
$search = isset($_GET['search']) ? $_GET['search'] : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Build WHERE clause
$whereClause = "WHERE 1=1";
$params = [];

// Archive status filtering
if ($archive_filter === 'active') {
    $whereClause .= " AND archived_at IS NULL";
} elseif ($archive_filter === 'archived') {
    $whereClause .= " AND archived_at IS NOT NULL";
} else {
    // Show all (no additional filter for archive status)
}

if (!empty($status_filter)) {
    $whereClause .= " AND status = ?";
    $params[] = $status_filter;
}

if (!empty($type_filter)) {
    $whereClause .= " AND request_type = ?";
    $params[] = $type_filter;
}

if (!empty($search)) {
    $whereClause .= " AND (resident_name LIKE ? OR requested_by LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Staff can only see their own requests
if ($userRole === 'staff') {
    $whereClause .= " AND requested_by = ?";
    $params[] = $currentUser;
}

// Get total count for pagination
$countSql = "SELECT COUNT(*) FROM certificate_requests $whereClause";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalRecords = $countStmt->fetchColumn();
$totalPages = ceil($totalRecords / $limit);

// Get certificate requests
$sql = "SELECT *, archived_at, archived_by FROM certificate_requests $whereClause ORDER BY " . 
       ($archive_filter === 'archived' ? 'archived_at DESC' : 'requested_at DESC') . 
       " LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$statsStmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_requests,
        SUM(CASE WHEN status = 'pending' AND archived_at IS NULL THEN 1 ELSE 0 END) as pending_count,
        SUM(CASE WHEN status = 'approved' AND archived_at IS NULL THEN 1 ELSE 0 END) as approved_count,
        SUM(CASE WHEN status = 'rejected' AND archived_at IS NULL THEN 1 ELSE 0 END) as rejected_count
    FROM certificate_requests
    WHERE archived_at IS NULL
    " . ($userRole === 'staff' ? "AND requested_by = ?" : ""));

if ($userRole === 'staff') {
    $statsStmt->execute([$currentUser]);
} else {
    $statsStmt->execute();
}
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

// Get residents for dropdown (for new requests)
$residentsStmt = $pdo->query("SELECT resident_id, first_name, last_name FROM residents ORDER BY last_name, first_name");
$residents = $residentsStmt->fetchAll(PDO::FETCH_ASSOC);

// Certificate types
$certificate_types = [
    'Barangay Clearance',
    'Certificate of Residency', 
    'Certificate of Indigency',
    'Business Permit Clearance',
    'Certificate of Good Moral',
    'Certificate of Employment'
];
?>

<style>
/* Header Section */
.certificate-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid #ecf0f1;
}

.certificate-title {
    font-size: 24px;
    font-weight: bold;
    color: #2c3e50;
}

.certificate-subtitle {
    font-size: 14px;
    color: #7f8c8d;
    margin-top: 5px;
}

.role-badge {
    border-radius: 15px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
}

.role-admin { background-color: #e74c3c; color: white; }
.role-staff { background-color: #27ae60; color: white; }

/* Statistics Cards */
.certificate-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 15px;
    margin-bottom: 20px;
}

.stat-card {
    text-align: center;
    background: white;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    border-left: 4px solid;
}

.stat-card.total { border-left-color: #3498db; }
.stat-card.pending { border-left-color: #f39c12; }
.stat-card.approved { border-left-color: #27ae60; }
.stat-card.rejected { border-left-color: #e74c3c; }

.stat-number {
    font-size: 24px;
    font-weight: bold;
    color: #2c3e50;
}

.stat-label {
    font-size: 12px;
    color: #7f8c8d;
    text-transform: uppercase;
    margin-top: 5px;
}

/* Filters and Search */
.filters-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    gap: 15px;
    flex-wrap: wrap;
}

.filters-left {
    display: flex;
    gap: 10px;
    flex: 1;
}

.search-input, .filter-select {
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
}

/* Buttons */
.btn {
    padding: 8px 16px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
    font-size: 14px;
    transition: all 0.3s;
    text-align: center;
}

.btn-primary { background-color: #3498db; color: white; }
.btn-primary:hover { background-color: #2980b9; }
.btn-success { background-color: #27ae60; color: white; }
.btn-success:hover { background-color: #229954; }
.btn-warning { background-color: #f39c12; color: white; }
.btn-warning:hover { background-color: #e67e22; }
.btn-danger { background-color: #e74c3c; color: white; }
.btn-danger:hover { background-color: #c0392b; }
.btn-info { background-color: #17a2b8; color: white; }
.btn-info:hover { background-color: #138496; }

.btn-sm {
    padding: 4px 8px;
    font-size: 12px;
}

/* Table Styles */
.requests-table {
    background: white;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    margin-bottom: 20px;
}

.table {
    width: 100%;
    border-collapse: collapse;
}

.table th, .table td {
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

/* Status Badges */
.status-badge {
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
}

.status-pending { background-color: #f39c12; color: white; }
.status-approved { background-color: #27ae60; color: white; }
.status-rejected { background-color: #e74c3c; color: white; }

/* Action Buttons */
.action-buttons {
    display: flex;
    gap: 5px;
}

/* Modal Styles */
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
    margin: 5% auto;
    padding: 0;
    width: 90%;
    max-width: 600px;
    border-radius: 8px;
    max-height: 85vh;
    overflow-y: auto;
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
}

/* Form Styles */
.form-group {
    margin-bottom: 15px;
}

.form-label {
    display: block;
    margin-bottom: 5px;
    font-weight: 600;
    color: #2c3e50;
}

.form-control {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
}

.form-control:focus {
    outline: none;
    border-color: #3498db;
}

/* Detail View Styles */
.detail-row {
    display: flex;
    margin-bottom: 10px;
}

.detail-label {
    font-weight: bold;
    width: 150px;
    color: #2c3e50;
}

.detail-value {
    flex: 1;
    color: #7f8c8d;
}

/* Alert Messages */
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

/* Pagination */
.pagination {
    display: flex;
    justify-content: center;
    gap: 5px;
    margin-top: 20px;
}

.pagination a, .pagination span {
    padding: 8px 12px;
    text-decoration: none;
    border: 1px solid #ddd;
    color: #3498db;
}

.pagination .current {
    background-color: #3498db;
    color: white;
}

/* No Data Message */
.no-requests {
    text-align: center;
    color: #7f8c8d;
    font-style: italic;
    padding: 40px;
}

/* Print Certificate Styles */
.certificate-document {
    background: white;
    padding: 20mm 20mm;
    font-family: 'Times New Roman', serif;
    line-height: 1.6;
    color: #000;
    max-width: 210mm;
    min-height: 297mm;
    margin: 0 auto;
    border: 1px solid #ddd;
}

.cert-header {
    text-align: center;
    margin-bottom: 30px;
    padding-bottom: 20px;
}

.cert-logo {
    width: 80px;
    height: 80px;
    margin: 0 auto 15px;
    background: #1e3a8a;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 40px;
    color: white;
    border: 2px solid #1e3a8a;
}

.cert-title {
    font-size: 16px;
    font-weight: bold;
    margin: 3px 0;
    color: #000;
    text-transform: uppercase;
}

.cert-subtitle {
    font-size: 14px;
    color: #000;
    margin: 2px 0;
}

.cert-main-title {
    font-size: 24px;
    font-weight: bold;
    text-align: center;
    margin: 40px 0 30px 0;
    color: #000;
    letter-spacing: 3px;
    text-transform: uppercase;
}

.cert-body {
    margin: 40px 0;
    font-size: 16px;
    text-align: justify;
    line-height: 1.8;
    color: #000;
}

.cert-recipient {
    font-weight: bold;
    text-decoration: underline;
    font-size: 16px;
}

.cert-purpose {
    font-style: italic;
    margin: 20px 0;
    text-align: center;
}

.cert-footer {
    margin-top: 80px;
    text-align: center;
}

.cert-signature {
    text-align: center;
    width: 250px;
    margin: 0 auto;
}

.signature-line {
    border-top: 1px solid #000;
    margin: 50px 0 5px;
    width: 200px;
    margin-left: auto;
    margin-right: auto;
}

.cert-seal {
    text-align: center;
    width: 150px;
    margin: 20px auto;
}

.seal-placeholder {
    width: 100px;
    height: 100px;
    border: 2px solid #000;
    border-radius: 50%;
    margin: 0 auto 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    color: #000;
    background: #f8f9fa;
}

.cert-date {
    font-size: 14px;
    margin-top: 30px;
    text-align: center;
    color: #000;
}

.cert-or-number {
    font-size: 12px;
    text-align: right;
    margin-top: 20px;
    color: #666;
}

/* Print-specific styles: Format Content to A4 and hide non-document content */
@page {
    size: A4 portrait;
    margin: 0mm; /* We'll set margins inside the document to control print area */
}

@media print {
    html, body {
        width: 210mm; /* A4 width */
        height: 297mm; /* A4 height */
        margin: 0;
        padding: 0;
        background: #fff;
    }

    /* Make sure only the certificate print area is visible */
    body * { visibility: hidden !important; }
    #printModal, #printModal * { visibility: visible !important; }

    /* Force the print modal to occupy the entire A4 sheet */
    #printModal {
        position: absolute !important;
        left: 0 !important;
        top: 0 !important;
        width: 210mm !important;
        height: 297mm !important;
        background: white !important;
        overflow: hidden !important;
    }

    /* Ensure modal content fills the A4 page */
    .modal-content {
        box-shadow: none !important;
        border: none !important;
        margin: 0 !important;
        padding: 0 !important;
        max-width: none !important;
        width: 210mm !important;
        height: 297mm !important;
    }

    /* Hide modal header and other interactive UI in prints */
    .modal-header, .close, .btn { display: none !important; }
    .modal-body { padding: 0 !important; }

    /* Certificate document will be forced to A4 size with inner margin and center align */
    .certificate-document {
        width: calc(210mm - 30mm) !important; /* 15mm inner margins on both sides */
        height: calc(297mm - 30mm) !important; /* 15mm top & bottom margins */
        margin: 15mm auto !important; /* center on printed page / set inner margin */
        padding: 0 !important;
        box-sizing: border-box !important;
        border: none !important;
    }

    /* Avoid background / outline reflow for printing */
    .certificate-document * { print-color-adjust: exact !important; -webkit-print-color-adjust: exact !important; }
}

/* Responsive Design */
@media (max-width: 768px) {
    .filters-bar {
        flex-direction: column;
        align-items: stretch;
    }
    
    .filters-left {
        flex-direction: column;
    }
    
    .table-responsive {
        overflow-x: auto;
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .detail-row {
        flex-direction: column;
    }
    
    .detail-label {
        width: auto;
        margin-bottom: 5px;
    }
    
    .cert-footer {
        flex-direction: column;
        align-items: center;
        gap: 30px;
    }
}
</style>

<!-- Header Section -->
<div class="certificate-header">
    <div>
        <h2 class="certificate-title">Barangay Document Issuance Services</h2>
        <span class="role-badge role-<?= $userRole ?>">
            <?= $userRole === 'admin' ? 'Administrator Access' : 'Staff Access' ?>
        </span>
    </div>
    <?php if ($userRole === 'staff' && $archive_filter !== 'archived'): ?>
        <button type="button" class="btn btn-success" onclick="openRequestModal()">
            <i class="fas fa-plus"></i> Request Certificate
        </button>
    <?php endif; ?>
</div>

<!-- Statistics Cards -->
<div class="certificate-stats">
    <div class="stat-card total">
        <div class="stat-number"><?= number_format($stats['total_requests']) ?></div>
        <div class="stat-label">Total Requests</div>
    </div>
    <div class="stat-card pending">
        <div class="stat-number"><?= number_format($stats['pending_count']) ?></div>
        <div class="stat-label">Pending</div>
    </div>
    <div class="stat-card approved">
        <div class="stat-number"><?= number_format($stats['approved_count']) ?></div>
        <div class="stat-label">Approved</div>
    </div>
    <div class="stat-card rejected">
        <div class="stat-number"><?= number_format($stats['rejected_count']) ?></div>
        <div class="stat-label">Rejected</div>
    </div>
</div>

<!-- Success/Error Messages -->
<?php if (isset($success_message)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success_message) ?></div>
<?php endif; ?>

<?php if (isset($error_message)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error_message) ?></div>
<?php endif; ?>

<!-- Filters and Search -->
<div class="filters-bar">
    <div class="filters-left">
        <form method="GET" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
            <input type="hidden" name="module" value="certificate">
            
            <!-- Search Input -->
            <div>
                <input type="text" name="search" class="search-input" placeholder="Search resident or requester..." value="<?= htmlspecialchars($search) ?>">
            </div>
            
            <!-- Archive Status Filter -->
            <div>
                <select name="archive_status" class="filter-select" onchange="this.form.submit()">
                    <option value="active" <?= $archive_filter === 'active' ? 'selected' : '' ?>>Active Only</option>
                    <option value="archived" <?= $archive_filter === 'archived' ? 'selected' : '' ?>>Archived Only</option>
                    <option value="all" <?= $archive_filter === 'all' ? 'selected' : '' ?>>All Records</option>
                </select>
            </div>
            
            <!-- Status Filter -->
            <div>
                <select name="status" class="filter-select">
                    <option value="">All Status</option>
                    <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="approved" <?= $status_filter === 'approved' ? 'selected' : '' ?>>Approved</option>
                    <option value="rejected" <?= $status_filter === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                </select>
            </div>
            
            <!-- Type Filter -->
            <div>
                <select name="type" class="filter-select">
                    <option value="">All Types</option>
                    <?php foreach ($certificate_types as $type): ?>
                        <option value="<?= $type ?>" <?= $type_filter === $type ? 'selected' : '' ?>><?= $type ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-search"></i> Filter
            </button>
            
            <?php if (!empty($search) || !empty($status_filter) || !empty($type_filter) || $archive_filter !== 'active'): ?>
                <a href="?module=certificate" class="btn btn-warning">
                    <i class="fas fa-times"></i> Clear
                </a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Certificate Requests Table -->
<div class="requests-table">
    <?php if (!empty($requests)): ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Request Type</th>
                        <th>Resident</th>
                        <th>Purpose</th>
                        <th>Requested By</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Archive Status</th>
                        <th>Amount</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $request): ?>
                        <tr>
                            <td><?= htmlspecialchars($request['request_type']) ?></td>
                            <td><?= htmlspecialchars($request['resident_name']) ?></td>
                            <td><?= htmlspecialchars(substr($request['purpose'], 0, 50)) ?>...</td>
                            <td><?= htmlspecialchars($request['requested_by']) ?></td>
                            <td><?= date('M d, Y', strtotime($request['requested_at'])) ?></td>
                            <td>
                                <span class="status-badge status-<?= $request['status'] ?>">
                                    <?= strtoupper($request['status']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($request['archived_at']): ?>
                                    <span style="color: #e74c3c; font-weight: 600;">Archived</span>
                                    <div style="font-size: 11px; color: #7f8c8d;">
                                        <?= date('M d, Y', strtotime($request['archived_at'])) ?>
                                        <?php if ($request['archived_by']): ?>
                                            by <?= htmlspecialchars($request['archived_by']) ?>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <span style="color: #27ae60; font-weight: 600;">Active</span>
                                <?php endif; ?>
                            </td>
                            <td>₱<?= number_format($request['amount'], 2) ?></td>
                            <td>
                                <div class="action-buttons">
                                    <?php if ($userRole === 'admin'): ?>
                                        <?php if (!$request['archived_at']): ?>
                                            <?php if ($request['status'] === 'pending'): ?>
                                                <button type="button" class="btn btn-success btn-sm" onclick="processRequest(<?= $request['id'] ?>, 'approve')">
                                                    <i class="fas fa-check"></i> Approve
                                                </button>
                                                <button type="button" class="btn btn-danger btn-sm" onclick="processRequest(<?= $request['id'] ?>, 'reject')">
                                                    <i class="fas fa-times"></i> Reject
                                                </button>
                                            <?php endif; ?>
                                            <button type="button" class="btn btn-warning btn-sm" onclick="archiveRequest(<?= $request['id'] ?>)">
                                                <i class="fas fa-archive"></i> Archive
                                            </button>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-success btn-sm" onclick="restoreRequest(<?= $request['id'] ?>)">
                                                <i class="fas fa-undo"></i> Restore
                                            </button>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <button type="button" class="btn btn-info btn-sm" onclick="viewDetails(<?= $request['id'] ?>)">
                                        <i class="fas fa-eye"></i> View
                                    </button>
                                </div>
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
                        <a href="?module=certificate&page=<?= $i ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?><?= !empty($status_filter) ? '&status=' . urlencode($status_filter) : '' ?><?= !empty($type_filter) ? '&type=' . urlencode($type_filter) : '' ?><?= $archive_filter !== 'active' ? '&archive_status=' . urlencode($archive_filter) : '' ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
        
    <?php else: ?>
        <div class="no-requests">
            <?php if (!empty($search) || !empty($status_filter) || !empty($type_filter)): ?>
                No certificate requests found matching your criteria.
            <?php else: ?>
                No certificate requests found.
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Request Certificate Modal (Staff Only) -->
<?php if ($userRole === 'staff'): ?>
<div id="requestModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Request Certificate</h3>
            <span class="close" onclick="closeRequestModal()">&times;</span>
        </div>
        <div class="modal-body">
            <form id="requestForm" method="POST">
                <input type="hidden" name="action" value="request">
                
                <div class="form-group">
                    <label class="form-label">Certificate Type *</label>
                    <select name="request_type" class="form-control" required>
                        <option value="">Select certificate type...</option>
                        <?php foreach ($certificate_types as $type): ?>
                            <option value="<?= $type ?>"><?= $type ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Resident</label>
                    <select name="resident_id" class="form-control" onchange="updateResidentName()">
                        <option value="">Select resident (optional)...</option>
                        <?php foreach ($residents as $resident): ?>
                            <option value="<?= $resident['resident_id'] ?>" 
                                    data-name="<?= htmlspecialchars($resident['first_name'] . ' ' . $resident['last_name']) ?>">
                                <?= htmlspecialchars($resident['first_name'] . ' ' . $resident['last_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Applicant Name *</label>
                    <input type="text" name="resident_name" id="resident_name" class="form-control" required 
                           placeholder="Enter resident's full name">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Purpose *</label>
                    <textarea name="purpose" class="form-control" rows="3" required 
                              placeholder="Enter the purpose for this certificate request"></textarea>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Amount (₱)</label>
                    <input type="number" name="amount" class="form-control" step="0.01" min="0" value="0.00">
                </div>
                
                <div style="margin-top: 30px; text-align: right;">
                    <button type="button" class="btn btn-warning" onclick="closeRequestModal()">Cancel</button>
                    <button type="submit" class="btn btn-success">Submit Request</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Process Request Modal (Admin Only) -->
<?php if ($userRole === 'admin'): ?>
<div id="processModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title" id="processModalTitle">Process Request</h3>
            <span class="close" onclick="closeProcessModal()">&times;</span>
        </div>
        <div class="modal-body">
            <form id="processForm" method="POST">
                <input type="hidden" name="action" id="processAction" value="">
                <input type="hidden" name="request_id" id="processRequestId" value="">
                
                <div class="form-group" id="orNumberGroup" style="display: none;">
                    <label class="form-label">OR Number</label>
                    <input type="text" name="or_number" id="or_number" class="form-control" 
                           placeholder="Enter Official Receipt Number">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Admin Remarks</label>
                    <textarea name="admin_remarks" id="admin_remarks" class="form-control" rows="4" 
                              placeholder="Enter your remarks or notes"></textarea>
                </div>
                
                <div style="margin-top: 30px; text-align: right;">
                    <button type="button" class="btn btn-warning" onclick="closeProcessModal()">Cancel</button>
                    <button type="submit" class="btn btn-success" id="processSubmitBtn">Process Request</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- View Details Modal (Available to both Admin and Staff) -->
<div id="detailsModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Request Details</h3>
            <div style="display: flex; gap: 10px; align-items: center;">
                <button type="button" class="btn btn-primary btn-sm" id="printCertificateBtn" onclick="printCertificate()" style="display: none;">
                    <i class="fas fa-print"></i> Print Certificate
                </button>
                <span class="close" onclick="closeDetailsModal()">&times;</span>
            </div>
        </div>
        <div class="modal-body" id="detailsContent">
            <!-- Details will be loaded here -->
        </div>
    </div>
</div>

<!-- Print Certificate Modal -->
<div id="printModal" class="modal">
    <div class="modal-content" style="max-width: 800px;">
        <div class="modal-header">
            <h3 class="modal-title">Certificate Document</h3>
            <div style="display: flex; gap: 10px; align-items: center;">
                <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
                    <i class="fas fa-print"></i> Print
                </button>
                <span class="close" onclick="closePrintModal()">&times;</span>
            </div>
        </div>
        <div class="modal-body" id="printContent">
            <!-- Certificate content will be loaded here -->
        </div>
    </div>
</div>

<script>
// Staff functions
<?php if ($userRole === 'staff'): ?>
function openRequestModal() {
    document.getElementById('requestModal').style.display = 'block';
    document.getElementById('requestForm').reset();
}

function closeRequestModal() {
    document.getElementById('requestModal').style.display = 'none';
}

function updateResidentName() {
    const select = document.querySelector('select[name="resident_id"]');
    const nameInput = document.getElementById('resident_name');
    const selectedOption = select.options[select.selectedIndex];
    
    if (selectedOption.hasAttribute('data-name')) {
        nameInput.value = selectedOption.getAttribute('data-name');
    }
}
<?php endif; ?>

// Admin functions
<?php if ($userRole === 'admin'): ?>
function processRequest(requestId, action) {
    document.getElementById('processModal').style.display = 'block';
    document.getElementById('processAction').value = action;
    document.getElementById('processRequestId').value = requestId;
    
    const title = document.getElementById('processModalTitle');
    const submitBtn = document.getElementById('processSubmitBtn');
    const orGroup = document.getElementById('orNumberGroup');
    
    if (action === 'approve') {
        title.textContent = 'Approve Request';
        submitBtn.textContent = 'Approve Request';
        submitBtn.className = 'btn btn-success';
        orGroup.style.display = 'block';
        document.getElementById('or_number').required = true;
    } else {
        title.textContent = 'Reject Request';
        submitBtn.textContent = 'Reject Request';
        submitBtn.className = 'btn btn-danger';
        orGroup.style.display = 'none';
        document.getElementById('or_number').required = false;
    }
    
    document.getElementById('processForm').reset();
    document.getElementById('processAction').value = action;
    document.getElementById('processRequestId').value = requestId;
}

function closeProcessModal() {
    document.getElementById('processModal').style.display = 'none';
}



function archiveRequest(requestId) {
    if (confirm('Are you sure you want to archive this certificate request? This can be undone later.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '';
        
        const actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'archive';
        
        const idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.name = 'request_id';
        idInput.value = requestId;
        
        form.appendChild(actionInput);
        form.appendChild(idInput);
        document.body.appendChild(form);
        form.submit();
    }
}

function restoreRequest(requestId) {
    if (confirm('Are you sure you want to restore this certificate request?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '';
        
        const actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'restore';
        
        const idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.name = 'request_id';
        idInput.value = requestId;
        
        form.appendChild(actionInput);
        form.appendChild(idInput);
        document.body.appendChild(form);
        form.submit();
    }
}
<?php endif; ?>

// View Details functions (available to both admin and staff)
function viewDetails(requestId) {
    document.getElementById('detailsModal').style.display = 'block';
    document.getElementById('detailsContent').innerHTML = '<p>Loading details...</p>';
    
    // Use the dedicated AJAX endpoint
    const xhr = new XMLHttpRequest();
    xhr.open('POST', 'modules/certificate_ajax.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    
    xhr.onload = function() {
        console.log('Response Status:', xhr.status);
        console.log('Response Text:', xhr.responseText);
        
        if (xhr.status === 200) {
            try {
                const data = JSON.parse(xhr.responseText);
                console.log('Parsed data:', data);
                
                if (data && !data.error) {
                    // Store certificate data globally for printing
                    window.currentCertificateData = data;
                    
                    const statusClass = data.status;
                    const processedInfo = data.processed_by ? `
                        <div class="detail-row">
                            <div class="detail-label">Processed By:</div>
                            <div class="detail-value">${data.processed_by}</div>
                        </div>
                            <div class="detail-row">
                            <div class="detail-label">Processed At:</div>
                            <div class="detail-value">${data.processed_at ? formatDate(data.processed_at) : 'N/A'}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">OR Number:</div>
                            <div class="detail-value">${data.or_number || 'N/A'}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Admin Remarks:</div>
                            <div class="detail-value">${data.admin_remarks || 'No remarks'}</div>
                        </div>
                    ` : '';
                    
                    // Archive information
                    const archiveInfo = data.archived_at ? `
                        <div class="detail-row">
                            <div class="detail-label">Archive Status:</div>
                            <div class="detail-value" style="color: #e74c3c; font-weight: 600;">Archived</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Archived Date:</div>
                            <div class="detail-value">${data.archived_at ? formatDate(data.archived_at) : 'N/A'}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Archived By:</div>
                            <div class="detail-value">${data.archived_by || 'System'}</div>
                        </div>
                    ` : `
                        <div class="detail-row">
                            <div class="detail-label">Archive Status:</div>
                            <div class="detail-value" style="color: #27ae60; font-weight: 600;">Active</div>
                        </div>
                    `;
                    
                    // Show print button only for approved and active certificates
                    const printBtn = document.getElementById('printCertificateBtn');
                    if (data.status === 'approved' && !data.archived_at) {
                        printBtn.style.display = 'block';
                    } else {
                        printBtn.style.display = 'none';
                    }
                    
                    document.getElementById('detailsContent').innerHTML = `
                        <div class="detail-row">
                            <div class="detail-label">Request ID:</div>
                            <div class="detail-value">#${data.id}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Certificate Type:</div>
                            <div class="detail-value">${data.request_type}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Resident Name:</div>
                            <div class="detail-value">${data.resident_name}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Purpose:</div>
                            <div class="detail-value">${data.purpose}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Amount:</div>
                            <div class="detail-value">₱${parseFloat(data.amount).toFixed(2)}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Requested By:</div>
                            <div class="detail-value">${data.requested_by}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Request Date:</div>
                            <div class="detail-value">${formatDate(data.requested_at)}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Status:</div>
                            <div class="detail-value">
                                <span class="status-badge status-${statusClass}">${data.status.toUpperCase()}</span>
                            </div>
                        </div>
                        ${processedInfo}
                        ${archiveInfo}
                    `;
                } else {
                    document.getElementById('detailsContent').innerHTML = '<p>Error: ' + (data.error || 'Request not found') + '</p>';
                }
            } catch (e) {
                console.error('JSON parse error:', e);
                document.getElementById('detailsContent').innerHTML = '<p>Error parsing response: ' + e.message + '</p>';
            }
        } else {
            document.getElementById('detailsContent').innerHTML = '<p>Error loading details. Status: ' + xhr.status + '</p>';
        }
    };
    
    xhr.onerror = function() {
        document.getElementById('detailsContent').innerHTML = '<p>Network error occurred.</p>';
    };
    
    // Send the request
    xhr.send('action=get_details&request_id=' + encodeURIComponent(requestId));
}

function closeDetailsModal() {
    document.getElementById('detailsModal').style.display = 'none';
}

// Print Certificate functions
function printCertificate() {
    if (!window.currentCertificateData) {
        alert('No certificate data available for printing.');
        return;
    }
    
    const data = window.currentCertificateData;
    const certificateHtml = generateCertificateHtml(data);
    
    // Create print-only window to ensure correct A4 sizing and centered content
    const printStyles = `
        <style>
            @page { size: A4 portrait; margin: 0mm; }
            html, body { width: 210mm; height: 297mm; margin: 0; padding: 0; }
            body { display: flex; align-items: center; justify-content: center; background: #fff; }
            .certificate-document { width: calc(210mm - 30mm); height: calc(297mm - 30mm); margin: 15mm auto; box-sizing: border-box; padding: 0; border: none; }
            .cert-header, .cert-foot, .cert-body { text-align: center; }
            /* Hide anything that is not needed on print */
            .no-print { display: none !important; }
            @media print { .no-print { display: none !important; } }
        </style>
    `;

    // Try to open a centered popup window for printing; compute centered left/top based on available screen size
    const defaultWidth = 850;
    const defaultHeight = 1100;
    const availWidth = (window.screen && (window.screen.availWidth || window.screen.width)) || defaultWidth;
    const availHeight = (window.screen && (window.screen.availHeight || window.screen.height)) || defaultHeight;
    const printWidth = Math.min(defaultWidth, availWidth - 40);
    const printHeight = Math.min(defaultHeight, availHeight - 80);
    const left = Math.max(0, Math.floor((availWidth - printWidth) / 2));
    const top = Math.max(0, Math.floor((availHeight - printHeight) / 2));
    const features = `height=${printHeight},width=${printWidth},left=${left},top=${top},resizable=yes,scrollbars=yes`;
    const printWindow = window.open('', '_blank', features);
    printWindow.document.open();
    // ensure we don't set a title so that some browsers won't print a title in header (user can still override)
    printWindow.document.title = '';
    printWindow.document.write('<!doctype html><html><head>' + printStyles + '</head><body>' + certificateHtml + '</body></html>');
    printWindow.document.close();
    printWindow.focus();
    // Print after load
    const tryCentered = function() {
        try {
            // Attempt to move/resize after opening. Some browsers restrict this based on user settings.
            if (typeof printWindow.moveTo === 'function') printWindow.moveTo(left, top);
            if (typeof printWindow.resizeTo === 'function') printWindow.resizeTo(printWidth, printHeight);
        } catch (err) {
            // silently ignore if blocked
        }
    };

    printWindow.onload = function() {
        tryCentered();
        setTimeout(function() {
            try { printWindow.print(); } catch (e) { console.error('Print error:', e); }
            // Do not close automatically in case user needs to inspect; if you want auto-close, uncomment below
            // printWindow.close();
        }, 250);
    };
}

function closePrintModal() {
    document.getElementById('printModal').style.display = 'none';
}

function generateCertificateHtml(data) {
    const currentDate = new Date().toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
    
    const processedDate = data.processed_at ? new Date(data.processed_at).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    }) : currentDate;
    
    // Get certificate type for title
    let certificateTitle = '';
    switch(data.request_type) {
        case 'Certificate of Residency':
            certificateTitle = 'BARANGAY RESIDENCY';
            break;
        case 'Certificate of Indigency':
            certificateTitle = 'BARANGAY INDIGENCY';
            break;
        case 'Business Permit Clearance':
            certificateTitle = 'BARANGAY CLEARANCE';
            break;
        case 'Certificate of Good Moral':
            certificateTitle = 'BARANGAY CLEARANCE';
            break;
        default:
            certificateTitle = 'BARANGAY CLEARANCE';
    }
    
    return `
        <div class="certificate-document">
            <div class="cert-header">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
                    <div class="cert-logo" style="width: 90px; height: 90px;">
                        <img src="images/logo1.jpg" alt="Municipality Logo" style="width: 100%; height: 100%; object-fit: contain;">
                    </div>
                    
                    <div style="text-align: center; flex: 1;">
                        <div style="font-weight: bold; font-size: 14px; margin-bottom: 2px;">Republic of the Philippines</div>
                        <div style="font-size: 13px; margin-bottom: 2px;">Republic of the Philippines</div>
                        <div style="font-size: 12px; margin-bottom: 2px;">Province of Cebu</div>
                        <div style="font-size: 12px; margin-bottom: 2px;">MUNICIPALITY OF SIBONGA</div>
                        <div style="font-weight: bold; font-size: 16px; margin-top: 5px;">BARANGAY ABUGON</div>
                    </div>
                    
                    <div class="cert-logo" style="width: 90px; height: 90px;">
                        <img src="images/logo3.jpg" alt="Barangay Logo" style="width: 100%; height: 100%; object-fit: contain;">
                    </div>
                </div>
                
                <div style="text-align: center; margin: 30px 0;">
                    <div style="font-size: 11px; margin-bottom: 5px;">OFFICE OF THE PUNONG BARANGAY</div>
                </div>
            </div>
            
            <div class="cert-main-title" style="text-align: center; font-size: 20px; font-weight: bold; margin: 30px 0; letter-spacing: 2px;">
                ${certificateTitle}
            </div>
            
            <div class="cert-body" style="margin: 30px 0; font-family: 'Times New Roman', serif; line-height: 1.8;">
                ${generateCertificateContent(data)}
            </div>
             <div class="cert-footer" style="margin-top: 80px; text-align: center;">
                
                <!-- ADDED TEXT HERE -->
                <div style="font-size: 20px; font-weight: bold; margin-bottom: 50px; text-transform: uppercase;">
                    Not valid without seal
                </div>
            <div class="cert-footer" style="margin-top: 80px; text-align: center;">
                <div style="text-align: center;">
                    <div style="margin-bottom: 60px;"></div>
                    <div style="font-weight: bold; font-size: 16px;"></div>
                    <div style="font-size: 14px; border-top: 1px solid #000; width: 200px; margin: 5px auto; padding-top: 2px;">Punong Barangay</div>
                </div>
            </div>
        </div>
    `;
}

function generateCertificateContent(data) {
    const currentDate = new Date();
    const day = currentDate.getDate();
    const month = currentDate.toLocaleString('default', { month: 'long' });
    const year = currentDate.getFullYear();
    const ordinalDay = getOrdinal(day);
    
    switch (data.request_type) {
        case 'Barangay Clearance':
            return `
                <p style="text-align: center; margin: 20px 0;">
                    <strong>TO WHOM IT MAY CONCERN:</strong>
                </p>
                <p style="text-indent: 50px; text-align: justify; line-height: 1.8; margin: 20px 0;">
                    This is to certify that <strong>${data.resident_name.toUpperCase()}</strong> a resident at 
                    ${data.address || 'Barangay Abugon, Sibonga, Cebu'} operate a business <strong>(${data.purpose.toUpperCase()})</strong> 
                    at Barangay Abugon, Sibonga, Cebu.
                </p>
                <p style="text-indent: 50px; text-align: justify; line-height: 1.8; margin: 20px 0;">
                    This certification is issued upon the request of the above mentioned 
                    name for <strong>renewal of business permit</strong> purposes.
                </p>
                <p style="text-indent: 50px; text-align: justify; line-height: 1.8; margin: 20px 0;">
                    Done and issued this <strong>${ordinalDay}</strong> day of ${month}, ${year} at Abugon, Sibonga, 
                    Cebu, Philippines.
                </p>
            `;
            
        case 'Certificate of Residency':
            return `
                <p style="text-align: center; margin: 20px 0;">
                    <strong>TO WHOM IT MAY CONCERN:</strong>
                </p>
                <p style="text-indent: 50px; text-align: justify; line-height: 1.8; margin: 20px 0;">
                    This is to certify that <strong>${data.resident_name.toUpperCase()}</strong> female single and a 
                    resident at Purok Takuri 1 Barangay Abugon, Sibonga,Cebu for <strong>36 years</strong>, a 
                    good moral character and no pending records so far this office is concerned.
                </p>
                <p style="text-indent: 50px; text-align: justify; line-height: 1.8; margin: 20px 0;">
                    This certification is issued upon the request of the above mentioned name 
                    for <strong>${data.purpose.toUpperCase()}</strong> purposes.
                </p>
                <p style="text-indent: 50px; text-align: justify; line-height: 1.8; margin: 20px 0;">
                    Done and issued this <strong>${ordinalDay}</strong> day of ${month} ${year} at Abugon, Sibonga, Cebu, 
                    Philippines.
                </p>
            `;
            
        case 'Certificate of Indigency':
            return `
                <p style="text-align: center; margin: 20px 0;">
                    <strong>TO WHOM IT MAY CONCERN:</strong>
                </p>
                <p style="text-indent: 50px; text-align: justify; line-height: 1.8; margin: 20px 0;">
                    This is to certify that <strong>${data.resident_name.toUpperCase()}</strong>, 41 of legal age, 
                    Filipino, female, married and a resident at Barangay Abugon, Sibonga, 
                    Cebu, a good moral character and no pending record so far this office is 
                    concerned.
                </p>
                <p style="text-indent: 50px; text-align: justify; line-height: 1.8; margin: 20px 0;">
                    This is to certify further that she belongs to indigent family because 
                    she has no fixed source of income to support her family.
                </p>
                <p style="text-indent: 50px; text-align: justify; line-height: 1.8; margin: 20px 0;">
                    This certification is issued upon the request of the above 
                    mentioned name for <strong>${data.purpose || 'medical assistance'}</strong> purposes.
                </p>
                <p style="text-indent: 50px; text-align: justify; line-height: 1.8; margin: 20px 0;">
                    Done and issued this ${day}th day of ${month}, ${year} at Abugon, Sibonga, 
                    Cebu, Philippines.
                </p>
            `;
            
        case 'Business Permit Clearance':
            return `
                <p style="text-align: center; margin: 20px 0;">
                    <strong>TO WHOM IT MAY CONCERN:</strong>
                </p>
                <p style="text-indent: 50px; text-align: justify; line-height: 1.8; margin: 20px 0;">
                    This is to certify that <strong>${data.resident_name.toUpperCase()}</strong> a resident at 
                    ${data.address || 'GRAHE GUADALUPE CARCAR CEBU'} operate a business <strong>(${data.purpose.toUpperCase() || 'FLAVORFUL CARCAR DELICACIES STORE'})</strong> 
                    at Barangay Abugon, Sibonga, Cebu.
                </p>
                <p style="text-indent: 50px; text-align: justify; line-height: 1.8; margin: 20px 0;">
                    This certification is issued upon the request of the above mentioned 
                    name for renewal of business permit purposes.
                </p>
                <p style="text-indent: 50px; text-align: justify; line-height: 1.8; margin: 20px 0;">
                    Done and issued this <strong>${ordinalDay}</strong> day of January ${year} at Abugon, Sibonga, 
                    Cebu, Philippines.
                </p>
            `;
            
        case 'Certificate of Good Moral':
            return `
                <p style="text-align: center; margin: 20px 0;">
                    <strong>TO WHOM IT MAY CONCERN:</strong>
                </p>
                <p style="text-indent: 50px; text-align: justify; line-height: 1.8; margin: 20px 0;">
                    This is to certify that <strong>${data.resident_name.toUpperCase()}</strong> of legal age, Filipino, married, 
                    female and a resident of Barangay Abugon, Sibonga, Cebu, a good moral 
                    character and no pending record so far this office is concerned.
                </p>
                <p style="text-indent: 50px; text-align: justify; line-height: 1.8; margin: 20px 0;">
                    This certification is issued upon the request of the above mentioned name 
                    for <strong>${data.purpose || 'police clearance'}</strong> purposes.
                </p>
                <p style="text-indent: 50px; text-align: justify; line-height: 1.8; margin: 20px 0;">
                    Done and issued this <strong>15th</strong> day of October ${year} at Abugon, Sibonga, Cebu,
                </p>
            `;
            
        case 'Certificate of Employment':
            return `
                <p style="text-align: center; margin: 20px 0;">
                    <strong>TO WHOM IT MAY CONCERN:</strong>
                </p>
                <p style="text-indent: 50px; text-align: justify; line-height: 1.8; margin: 20px 0;">
                    This is to certify that <strong>${data.resident_name.toUpperCase()}</strong> is a resident of 
                    Barangay Abugon, Sibonga, Cebu and is currently unemployed and actively 
                    seeking employment opportunities.
                </p>
                <p style="text-indent: 50px; text-align: justify; line-height: 1.8; margin: 20px 0;">
                    This certification is issued upon the request of the above mentioned name 
                    for <strong>${data.purpose || 'employment'}</strong> purposes.
                </p>
                <p style="text-indent: 50px; text-align: justify; line-height: 1.8; margin: 20px 0;">
                    Done and issued this <strong>${ordinalDay}</strong> day of ${month}, ${year} at Abugon, Sibonga, 
                    Cebu, Philippines.
                </p>
            `;
            
        default:
            return `
                <p style="text-align: center; margin: 20px 0;">
                    <strong>TO WHOM IT MAY CONCERN:</strong>
                </p>
                <p style="text-indent: 50px; text-align: justify; line-height: 1.8; margin: 20px 0;">
                    This is to certify that <strong>${data.resident_name.toUpperCase()}</strong> is a resident of 
                    Barangay Abugon, Sibonga, Cebu with good moral character and no pending records 
                    so far this office is concerned.
                </p>
                <p style="text-indent: 50px; text-align: justify; line-height: 1.8; margin: 20px 0;">
                    This certification is issued upon the request of the above mentioned name 
                    for <strong>${data.purpose || 'legal'}</strong> purposes.
                </p>
                <p style="text-indent: 50px; text-align: justify; line-height: 1.8; margin: 20px 0;">
                    Done and issued this <strong>${ordinalDay}</strong> day of ${month}, ${year} at Abugon, Sibonga, 
                    Cebu, Philippines.
                </p>
            `;
    }
}

function getOrdinal(day) {
    const suffixes = ["th", "st", "nd", "rd"];
    const value = day % 100;
    return day + (suffixes[(value - 20) % 10] || suffixes[value] || suffixes[0]);
}

// Close modals when clicking outside
window.onclick = function(event) {
    <?php if ($userRole === 'staff'): ?>
    if (event.target === document.getElementById('requestModal')) {
        closeRequestModal();
    }
    <?php endif; ?>
    
    <?php if ($userRole === 'admin'): ?>
    if (event.target === document.getElementById('processModal')) {
        closeProcessModal();
    }
    <?php endif; ?>
    
    // Details modal is available for both admin and staff
    if (event.target === document.getElementById('detailsModal')) {
        closeDetailsModal();
    }
    
    // Print modal
    if (event.target === document.getElementById('printModal')) {
        closePrintModal();
    }
}

// Form validation
<?php if ($userRole === 'staff'): ?>
document.getElementById('requestForm').addEventListener('submit', function(e) {
    const residentName = document.querySelector('input[name="resident_name"]').value.trim();
    const purpose = document.querySelector('textarea[name="purpose"]').value.trim();
    const requestType = document.querySelector('select[name="request_type"]').value;
    
    if (requestType === '') {
        e.preventDefault();
        alert('Please select a certificate type.');
        return false;
    }
    
    if (residentName === '') {
        e.preventDefault();
        alert('Please enter the resident name.');
        document.querySelector('input[name="resident_name"]').focus();
        return false;
    }
    
    if (purpose === '') {
        e.preventDefault();
        alert('Please enter the purpose for this certificate.');
        document.querySelector('textarea[name="purpose"]').focus();
        return false;
    }
    
    return true;
});
<?php endif; ?>

<?php if ($userRole === 'admin'): ?>
document.getElementById('processForm').addEventListener('submit', function(e) {
    const action = document.getElementById('processAction').value;
    const orNumber = document.getElementById('or_number').value.trim();
    
    if (action === 'approve' && orNumber === '') {
        e.preventDefault();
        alert('Please enter the OR Number for approved certificates.');
        document.getElementById('or_number').focus();
        return false;
    }
    
    if (action === 'reject') {
        const remarks = document.getElementById('admin_remarks').value.trim();
        if (remarks === '') {
            const confirmReject = confirm('Are you sure you want to reject this request without any remarks?');
            if (!confirmReject) {
                e.preventDefault();
                document.getElementById('admin_remarks').focus();
                return false;
            }
        }
    }
    
    return true;
});
<?php endif; ?>

// Auto-hide success/error messages
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            alert.style.opacity = '0';
            setTimeout(function() {
                alert.style.display = 'none';
            }, 300);
        }, 5000);
    });
    
    // Initialize any additional features
    console.log('Barangay Certification Services loaded for <?= $userRole ?> user');
});

// Utility functions
function formatCurrency(amount) {
    return '₱' + parseFloat(amount).toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
}

function formatDate(dateString) {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
}
</script>