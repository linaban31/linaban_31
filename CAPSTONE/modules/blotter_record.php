<?php
// modules/blotter_record.php
// This file should be placed in the modules/ directory

// Initialize variables
$success_message = '';
$error_message = '';

// Add archive columns to blotter_records table if they don't exist
try {
    $pdo->exec("ALTER TABLE blotter_records ADD COLUMN archived_at DATETIME NULL DEFAULT NULL");
} catch (PDOException $e) {
    // Column might already exist
}

try {
    $pdo->exec("ALTER TABLE blotter_records ADD COLUMN archived_by VARCHAR(100) NULL DEFAULT NULL");
} catch (PDOException $e) {
    // Column might already exist
}

try {
    $pdo->exec("ALTER TABLE blotter_records ADD COLUMN created_at DATETIME DEFAULT CURRENT_TIMESTAMP");
} catch (PDOException $e) {
    // Column might already exist
}

try {
    $pdo->exec("ALTER TABLE blotter_records ADD COLUMN updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
} catch (PDOException $e) {
    // Column might already exist
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['action'])) {
            // Prepare server-side incident date validation variables
            $incident_date_post = isset($_POST['incident_date']) ? trim($_POST['incident_date']) : null;
            $today_date_str = date('Y-m-d');
            switch ($_POST['action']) {
                case 'add_blotter':
                    // server-side: ensure incident_date is not in the future
                    if ($incident_date_post && $incident_date_post > $today_date_str) {
                        $error_message = "Incident date cannot be in the future.";
                        break; // stop processing add_blotter
                    }
                    $stmt = $pdo->prepare("
                        INSERT INTO blotter_records 
                        (incident_type, incident_date, incident_time, incident_location, complainant_name, 
                         complainant_contact, complainant_address, respondent_name, respondent_contact, 
                         respondent_address, incident_details, witness_names, action_taken, status, 
                         reported_by, case_number) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    
                    // Generate case number
                    $case_number = 'BLT-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
                    
                    $stmt->execute([
                        $_POST['incident_type'],
                        $_POST['incident_date'],
                        $_POST['incident_time'],
                        $_POST['incident_location'],
                        $_POST['complainant_name'],
                        $_POST['complainant_contact'],
                        $_POST['complainant_address'],
                        $_POST['respondent_name'],
                        $_POST['respondent_contact'],
                        $_POST['respondent_address'],
                        $_POST['incident_details'],
                        $_POST['witness_names'],
                        $_POST['action_taken'],
                        $_POST['status'],
                        $username, // Current logged-in user
                        $case_number
                    ]);
                    
                    $success_message = "Blotter record added successfully! Case Number: " . $case_number;
                    break;
                    
                case 'edit_blotter':
                    // server-side: ensure incident_date is not in the future
                    if ($incident_date_post && $incident_date_post > $today_date_str) {
                        $error_message = "Incident date cannot be in the future.";
                        break; // stop processing edit_blotter
                    }
                    $stmt = $pdo->prepare("
                        UPDATE blotter_records 
                        SET incident_type = ?, incident_date = ?, incident_time = ?, incident_location = ?, 
                            complainant_name = ?, complainant_contact = ?, complainant_address = ?, 
                            respondent_name = ?, respondent_contact = ?, respondent_address = ?, 
                            incident_details = ?, witness_names = ?, action_taken = ?, status = ?
                        WHERE id = ?
                    ");
                    
                    $stmt->execute([
                        $_POST['incident_type'],
                        $_POST['incident_date'],
                        $_POST['incident_time'],
                        $_POST['incident_location'],
                        $_POST['complainant_name'],
                        $_POST['complainant_contact'],
                        $_POST['complainant_address'],
                        $_POST['respondent_name'],
                        $_POST['respondent_contact'],
                        $_POST['respondent_address'],
                        $_POST['incident_details'],
                        $_POST['witness_names'],
                        $_POST['action_taken'],
                        $_POST['status'],
                        $_POST['blotter_id']
                    ]);
                    
                    $success_message = "Blotter record updated successfully!";
                    break;
                    
                case 'archive_blotter':
                    $stmt = $pdo->prepare("UPDATE blotter_records SET archived_at = NOW(), archived_by = ? WHERE id = ?");
                    $stmt->execute([
                        $username, // Current logged-in user
                        $_POST['blotter_id']
                    ]);
                    
                    $success_message = "Blotter record archived successfully!";
                    break;
                    
                case 'restore_blotter':
                    $stmt = $pdo->prepare("UPDATE blotter_records SET archived_at = NULL, archived_by = NULL WHERE id = ?");
                    $stmt->execute([$_POST['blotter_id']]);
                    
                    $success_message = "Blotter record restored successfully!";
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
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$incident_filter = isset($_GET['incident_type']) ? $_GET['incident_type'] : '';
$archive_filter = isset($_GET['archive_status']) ? $_GET['archive_status'] : 'active';
$search_query = isset($_GET['search']) ? $_GET['search'] : '';

// Build WHERE clause for filtering
$where_conditions = [];
$params = [];

// Archive status filtering
if ($archive_filter === 'active') {
    $where_conditions[] = "archived_at IS NULL";
} elseif ($archive_filter === 'archived') {
    $where_conditions[] = "archived_at IS NOT NULL";
} else {
    // Show all (no additional filter for archive status)
}

if ($status_filter) {
    $where_conditions[] = "status = ?";
    $params[] = $status_filter;
}

if ($incident_filter) {
    $where_conditions[] = "incident_type = ?";
    $params[] = $incident_filter;
}

if ($search_query) {
    $where_conditions[] = "(case_number LIKE ? OR complainant_name LIKE ? OR respondent_name LIKE ? OR incident_location LIKE ?)";
    $search_param = '%' . $search_query . '%';
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get all blotter records with filtering
try {
    $stmt = $pdo->prepare("SELECT *, archived_at, archived_by FROM blotter_records $where_clause ORDER BY " . 
                         ($archive_filter === 'archived' ? 'archived_at DESC' : 'incident_date DESC, incident_time DESC'));
    $stmt->execute($params);
    $blotter_records = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get statistics
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM blotter_records WHERE archived_at IS NULL");
    $total_records = $stmt->fetch()['total'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as pending FROM blotter_records WHERE status = 'Pending' AND archived_at IS NULL");
    $pending_cases = $stmt->fetch()['pending'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as ongoing FROM blotter_records WHERE status = 'Under Investigation' AND archived_at IS NULL");
    $ongoing_cases = $stmt->fetch()['ongoing'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as resolved FROM blotter_records WHERE status = 'Resolved' AND archived_at IS NULL");
    $resolved_cases = $stmt->fetch()['resolved'] ?? 0;
    
    // Get incident types for filter dropdown
    $stmt = $pdo->query("SELECT DISTINCT incident_type FROM blotter_records ORDER BY incident_type");
    $incident_types = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
    $blotter_records = [];
    $total_records = 0;
    $pending_cases = 0;
    $ongoing_cases = 0;
    $resolved_cases = 0;
    $incident_types = [];
}
?>

<style>
.blotter-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 2px solid #ecf0f1;
}

.blotter-title {
    font-size: 28px;
    font-weight: bold;
    color: #2c3e50;
    margin: 0;
}

.add-blotter-btn {
    background: linear-gradient(135deg, #e74c3c, #c0392b);
    color: white;
    border: none;
    padding: 12px 25px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 600;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.add-blotter-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(231, 76, 60, 0.4);
}

.blotter-stats {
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
.stat-card.pending { border-left-color: #f39c12; }
.stat-card.ongoing { border-left-color: #9b59b6; }
.stat-card.resolved { border-left-color: #2ecc71; }

.stat-number {
    font-size: 32px;
    font-weight: bold;
    margin-bottom: 5px;
}

.stat-card.total .stat-number { color: #3498db; }
.stat-card.pending .stat-number { color: #f39c12; }
.stat-card.ongoing .stat-number { color: #9b59b6; }
.stat-card.resolved .stat-number { color: #2ecc71; }

.stat-label {
    color: #7f8c8d;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 14px;
}

.filters-section {
    background: white;
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 25px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.filters-row {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr 2fr auto;
    gap: 15px;
    align-items: end;
}

.filter-group {
    display: flex;
    flex-direction: column;
}

.filter-group label {
    font-weight: 600;
    color: #2c3e50;
    margin-bottom: 5px;
    font-size: 14px;
}

.filter-group select,
.filter-group input {
    padding: 10px;
    border: 2px solid #ecf0f1;
    border-radius: 6px;
    font-size: 14px;
}

.filter-btn {
    background: #3498db;
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 600;
    height: fit-content;
}

.clear-filters {
    background: #95a5a6;
    color: white;
    text-decoration: none;
    padding: 10px 15px;
    border-radius: 6px;
    font-size: 14px;
    margin-left: 10px;
}

.blotter-table {
    background: white;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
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

.case-number {
    font-weight: bold;
    color: #2c3e50;
}

.status-badge {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
}

.status-pending {
    background: #fef9e7;
    color: #f39c12;
}

.status-under-investigation {
    background: #f4ecf7;
    color: #9b59b6;
}

.status-resolved {
    background: #d5f4e6;
    color: #27ae60;
}

.status-dismissed {
    background: #fadbd8;
    color: #e74c3c;
}

.incident-type {
    background: #e3f2fd;
    color: #1976d2;
    padding: 3px 8px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 600;
}

.action-buttons {
    display: flex;
    gap: 8px;
}

.btn {
    padding: 6px 12px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-size: 12px;
    font-weight: 600;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.btn-view {
    background: #3498db;
    color: white;
}

.btn-edit {
    background: #f39c12;
    color: white;
}

.btn-delete {
    background: #e74c3c;
    color: white;
}

.btn-print {
    background: #27ae60;
    color: white;
}

.btn:hover {
    opacity: 0.8;
    transform: translateY(-1px);
}

.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
}

.modal-content {
    background-color: white;
    margin: 2% auto;
    padding: 0;
    border-radius: 15px;
    width: 90%;
    max-width: 800px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 10px 30px rgba(0,0,0,0.3);
}

.modal-header {
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: white;
    padding: 20px 30px;
    border-radius: 15px 15px 0 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-title {
    font-size: 20px;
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

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 20px;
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
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 12px;
    border: 2px solid #ecf0f1;
    border-radius: 8px;
    font-size: 14px;
    transition: border-color 0.3s ease;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #3498db;
}

.form-group textarea {
    resize: vertical;
    min-height: 100px;
}

.modal-footer {
    padding: 20px 30px;
    border-top: 1px solid #ecf0f1;
    display: flex;
    gap: 15px;
    justify-content: flex-end;
}

.btn-primary {
    background: linear-gradient(135deg, #3498db, #2980b9);
    color: white;
    padding: 12px 25px;
}

.btn-primary:hover {
    background: linear-gradient(135deg, #2980b9, #1f5f8b);
}

.btn-secondary {
    background: #95a5a6;
    color: white;
    padding: 12px 25px;
}

.btn-secondary:hover {
    background: #7f8c8d;
}

.alert {
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-weight: 600;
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

.no-records {
    text-align: center;
    padding: 60px 20px;
    color: #7f8c8d;
}

.no-records i {
    font-size: 64px;
    margin-bottom: 20px;
    opacity: 0.5;
}

.view-details {
    background: #f8f9fa;
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 20px;
}

.detail-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
}

.detail-item {
    margin-bottom: 15px;
}

.detail-label {
    font-weight: 600;
    color: #2c3e50;
    margin-bottom: 5px;
}

.detail-value {
    color: #555;
    word-wrap: break-word;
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
    .modal-header, .close-btn, .btn { display: none !important; }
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
    .blotter-header {
        flex-direction: column;
        gap: 15px;
        text-align: center;
    }
    
    .blotter-stats {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .filters-row {
        grid-template-columns: 1fr;
        gap: 15px;
    }
    
    .form-grid {
        grid-template-columns: 1fr;
    }
    
    .detail-grid {
        grid-template-columns: 1fr;
    }
    
    .modal-content {
        margin: 5% auto;
        width: 95%;
    }
    
    .table-responsive {
        overflow-x: auto;
    }
    
    .action-buttons {
        flex-direction: column;
    }
}
</style>

<div class="blotter-container">
    <!-- Header -->
    <div class="blotter-header">
        <h2 class="blotter-title">
            <i class="fas fa-clipboard-list"></i> Blotter Records
        </h2>
        <?php if ($archive_filter !== 'archived'): ?>
        <button class="add-blotter-btn" onclick="openAddModal()">
            <i class="fas fa-plus"></i> Add New Record
        </button>
        <?php endif; ?>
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
    <div class="blotter-stats">
        <div class="stat-card total">
            <div class="stat-number"><?= $total_records ?></div>
            <div class="stat-label">Total Records</div>
        </div>
        <div class="stat-card pending">
            <div class="stat-number"><?= $pending_cases ?></div>
            <div class="stat-label">Pending Cases</div>
        </div>
        <div class="stat-card ongoing">
            <div class="stat-number"><?= $ongoing_cases ?></div>
            <div class="stat-label">Under Investigation</div>
        </div>
        <div class="stat-card resolved">
            <div class="stat-number"><?= $resolved_cases ?></div>
            <div class="stat-label">Resolved Cases</div>
        </div>
    </div>

    <!-- Filters -->
    <div class="filters-section">
        <form method="GET">
            <input type="hidden" name="module" value="blotter_record">
            <div class="filters-row">
                <div class="filter-group">
                    <label for="archive_status">Archive Status</label>
                    <select name="archive_status" id="archive_status" onchange="this.form.submit()">
                        <option value="active" <?= $archive_filter === 'active' ? 'selected' : '' ?>>Active Only</option>
                        <option value="archived" <?= $archive_filter === 'archived' ? 'selected' : '' ?>>Archived Only</option>
                        <option value="all" <?= $archive_filter === 'all' ? 'selected' : '' ?>>All Records</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="status">Status</label>
                    <select name="status" id="status">
                        <option value="">All Status</option>
                        <option value="Pending" <?= $status_filter === 'Pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="Under Investigation" <?= $status_filter === 'Under Investigation' ? 'selected' : '' ?>>Under Investigation</option>
                        <option value="Resolved" <?= $status_filter === 'Resolved' ? 'selected' : '' ?>>Resolved</option>
                        <option value="Dismissed" <?= $status_filter === 'Dismissed' ? 'selected' : '' ?>>Dismissed</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="incident_type">Incident Type</label>
                    <select name="incident_type" id="incident_type">
                        <option value="">All Types</option>
                        <?php foreach ($incident_types as $type): ?>
                            <option value="<?= htmlspecialchars($type) ?>" <?= $incident_filter === $type ? 'selected' : '' ?>>
                                <?= htmlspecialchars($type) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="search">Search</label>
                    <input type="text" name="search" id="search" placeholder="Case number, names, location..." value="<?= htmlspecialchars($search_query) ?>">
                </div>
                
                <div style="display: flex; align-items: end; gap: 10px;">
                    <button type="submit" class="filter-btn">
                        <i class="fas fa-search"></i> Filter
                    </button>
                    <a href="?module=blotter_record" class="clear-filters">Clear</a>
                </div>
            </div>
        </form>
    </div>

    <!-- Blotter Records Table -->
    <div class="blotter-table">
        <?php if (empty($blotter_records)): ?>
            <div class="no-records">
                <i class="fas fa-clipboard-list"></i>
                <h3>No Blotter Records Found</h3>
                <p>Start by adding your first blotter record using the "Add New Record" button above.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Case Number</th>
                            <th>Incident Type</th>
                            <th>Date & Time</th>
                            <th>Complainant</th>
                            <th>Respondent</th>
                            <th>Status</th>
                            <th>Archive Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($blotter_records as $record): ?>
                            <tr>
                                <td class="case-number"><?= htmlspecialchars($record['case_number']) ?></td>
                                <td>
                                    <span class="incident-type"><?= htmlspecialchars($record['incident_type']) ?></span>
                                </td>
                                <td>
                                    <?= date('M d, Y', strtotime($record['incident_date'])) ?><br>
                                    <small><?= date('h:i A', strtotime($record['incident_time'])) ?></small>
                                </td>
                                <td><?= htmlspecialchars($record['complainant_name']) ?></td>
                                <td><?= htmlspecialchars($record['respondent_name']) ?></td>
                                <td>
                                    <span class="status-badge status-<?= strtolower(str_replace(' ', '-', $record['status'])) ?>">
                                        <?= htmlspecialchars($record['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($record['archived_at']): ?>
                                        <span style="color: #e74c3c; font-weight: 600;">Archived</span>
                                        <div style="font-size: 11px; color: #7f8c8d;">
                                            <?= date('M d, Y', strtotime($record['archived_at'])) ?>
                                            <?php if ($record['archived_by']): ?>
                                                by <?= htmlspecialchars($record['archived_by']) ?>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <span style="color: #27ae60; font-weight: 600;">Active</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-view" onclick="viewRecord(<?= $record['id'] ?>)" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <?php if (!$record['archived_at']): ?>
                                            <button class="btn btn-edit" onclick="openEditModal(<?= $record['id'] ?>)" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-delete" onclick="confirmArchive(<?= $record['id'] ?>, '<?= htmlspecialchars($record['case_number']) ?>')" title="Archive">
                                                <i class="fas fa-archive"></i>
                                            </button>
                                        <?php else: ?>
                                            <button class="btn btn-edit" onclick="confirmRestore(<?= $record['id'] ?>, '<?= htmlspecialchars($record['case_number']) ?>')" title="Restore" style="background: #27ae60;">
                                                <i class="fas fa-undo"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add/Edit Modal -->
<div id="blotterModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title" id="modalTitle">Add New Blotter Record</h3>
            <button class="close-btn" onclick="closeModal()">&times;</button>
        </div>
        <form id="blotterForm" method="POST">
            <div class="modal-body">
                <input type="hidden" name="action" id="formAction" value="add_blotter">
                <input type="hidden" name="blotter_id" id="blotterId">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="incident_type">Incident Type *</label>
                        <select name="incident_type" id="incident_type_form" required>
                            <option value="">Select Incident Type</option>
                            <option value="Physical Assault">Physical Assault</option>
                            <option value="Verbal Assault">Verbal Assault</option>
                            <option value="Theft">Theft</option>
                            <option value="Vandalism">Vandalism</option>
                            <option value="Domestic Violence">Domestic Violence</option>
                            <option value="Child Abuse">Child Abuse</option>
                            <option value="Elder Abuse">Elder Abuse</option>
                            <option value="Harassment">Harassment</option>
                            <option value="Property Dispute">Property Dispute</option>
                            <option value="Boundary Dispute">Boundary Dispute</option>
                            <option value="Noise Complaint">Noise Complaint</option>
                            <option value="Public Disturbance">Public Disturbance</option>
                            <option value="Drug Related">Drug Related</option>
                            <option value="Gambling">Gambling</option>
                            <option value="Animal Complaint">Animal Complaint</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="status_form">Status *</label>
                        <select name="status" id="status_form" required>
                            <option value="Pending">Pending</option>
                            <option value="Under Investigation">Under Investigation</option>
                            <option value="Resolved">Resolved</option>
                            <option value="Dismissed">Dismissed</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="incident_date">Incident Date *</label>
                        <input type="date" name="incident_date" id="incident_date" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="incident_time">Incident Time *</label>
                        <input type="time" name="incident_time" id="incident_time" required>
                    </div>
                </div>
                
                <div class="form-group full-width">
                    <label for="incident_location">Incident Location *</label>
                    <input type="text" name="incident_location" id="incident_location" required placeholder="Specific location where incident occurred">
                </div>
                
                <h4 style="margin: 25px 0 15px 0; color: #2c3e50;">Complainant Information</h4>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="complainant_name">Complainant Name *</label>
                        <input type="text" name="complainant_name" id="complainant_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="complainant_contact">Contact Number</label>
                        <input type="text" name="complainant_contact" id="complainant_contact">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="complainant_address">Complainant Address</label>
                    <input type="text" name="complainant_address" id="complainant_address">
                </div>
                
                <h4 style="margin: 25px 0 15px 0; color: #2c3e50;">Respondent Information</h4>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="respondent_name">Respondent Name *</label>
                        <input type="text" name="respondent_name" id="respondent_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="respondent_contact">Contact Number</label>
                        <input type="text" name="respondent_contact" id="respondent_contact">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="respondent_address">Respondent Address</label>
                    <input type="text" name="respondent_address" id="respondent_address">
                </div>
                
                <div class="form-group">
                    <label for="incident_details">Incident Details *</label>
                    <textarea name="incident_details" id="incident_details" required placeholder="Detailed description of the incident..." rows="4"></textarea>
                </div>
                
                <div class="form-group">
                    <label for="witness_names">Witness Names</label>
                    <textarea name="witness_names" id="witness_names" placeholder="Names of witnesses (if any)" rows="2"></textarea>
                </div>
                
                <div class="form-group">
                    <label for="action_taken">Action Taken</label>
                    <textarea name="action_taken" id="action_taken" placeholder="Actions taken by barangay officials..." rows="3"></textarea>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn btn-primary" id="submitBtn">Add Record</button>
            </div>
        </form>
    </div>
</div>

<!-- View Details Modal -->
<div id="viewModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Blotter Record Details</h3>
            <div style="display: flex; gap: 10px; align-items: center;">
                <button class="btn btn-print" onclick="printBlotterRecord()" title="Print Record">
                    <i class="fas fa-print"></i> Print
                </button>
                <button class="close-btn" onclick="closeViewModal()">&times;</button>
            </div>
        </div>
        <div class="modal-body" id="viewModalContent">
            <!-- Content will be populated by JavaScript -->
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeViewModal()">Close</button>
        </div>
    </div>
</div>

<!-- Print Modal -->
<div id="printModal" class="modal" style="display: none;">
    <div class="modal-content" style="max-width: 800px;">
        <div class="modal-header">
            <h3 class="modal-title">Blotter Record Document</h3>
            <div style="display: flex; gap: 10px; align-items: center;">
                <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
                    <i class="fas fa-print"></i> Print
                </button>
                <span class="close-btn" onclick="closePrintModal()">&times;</span>
            </div>
        </div>
        <div class="modal-body" id="printContent">
            <!-- Certificate content will be loaded here -->
        </div>
    </div>
</div>

<!-- Archive Form (Hidden) -->
<form id="archiveForm" method="POST" style="display: none;">
    <input type="hidden" name="action" value="archive_blotter">
    <input type="hidden" name="blotter_id" id="archiveBlotterId">
</form>

<!-- Restore Form (Hidden) -->
<form id="restoreForm" method="POST" style="display: none;">
    <input type="hidden" name="action" value="restore_blotter">
    <input type="hidden" name="blotter_id" id="restoreBlotterId">
</form>

<script>
// Store blotter records data for JavaScript access
const blotterRecords = <?= json_encode($blotter_records) ?>;

// Store current record for printing
let currentBlotterRecord = null;

function openAddModal() {
    document.getElementById('modalTitle').textContent = 'Add New Blotter Record';
    document.getElementById('formAction').value = 'add_blotter';
    document.getElementById('submitBtn').textContent = 'Add Record';
    document.getElementById('blotterForm').reset();
    document.getElementById('blotterId').value = '';
    
    // Set default date to today's local date
    const nowLocal = new Date();
    const nowYear = nowLocal.getFullYear();
    const nowMonth = String(nowLocal.getMonth() + 1).padStart(2, '0');
    const nowDay = String(nowLocal.getDate()).padStart(2, '0');
    document.getElementById('incident_date').value = nowYear + '-' + nowMonth + '-' + nowDay;
    
    document.getElementById('blotterModal').style.display = 'block';
}

function openEditModal(blotterId) {
    const record = blotterRecords.find(r => r.id == blotterId);
    
    if (record) {
        // Check if record is archived
        if (record.archived_at) {
            alert('Cannot edit archived blotter records. Please restore the record first if you need to make changes.');
            return;
        }
        
        document.getElementById('modalTitle').textContent = 'Edit Blotter Record';
        document.getElementById('formAction').value = 'edit_blotter';
        document.getElementById('submitBtn').textContent = 'Update Record';
        document.getElementById('blotterId').value = record.id;
        
        // Populate form fields
        document.getElementById('incident_type_form').value = record.incident_type;
        document.getElementById('status_form').value = record.status;
        document.getElementById('incident_date').value = record.incident_date;
        document.getElementById('incident_time').value = record.incident_time;
        document.getElementById('incident_location').value = record.incident_location;
        document.getElementById('complainant_name').value = record.complainant_name;
        document.getElementById('complainant_contact').value = record.complainant_contact || '';
        document.getElementById('complainant_address').value = record.complainant_address || '';
        document.getElementById('respondent_name').value = record.respondent_name;
        document.getElementById('respondent_contact').value = record.respondent_contact || '';
        document.getElementById('respondent_address').value = record.respondent_address || '';
        document.getElementById('incident_details').value = record.incident_details;
        document.getElementById('witness_names').value = record.witness_names || '';
        document.getElementById('action_taken').value = record.action_taken || '';
        
        document.getElementById('blotterModal').style.display = 'block';
    }
}

function viewRecord(blotterId) {
    const record = blotterRecords.find(r => r.id == blotterId);
    
    if (record) {
        currentBlotterRecord = record;
        
        const statusClass = 'status-' + record.status.toLowerCase().replace(' ', '-');
        const incidentDate = new Date(record.incident_date).toLocaleDateString('en-US', { 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric' 
        });
        const incidentTime = new Date('1970-01-01T' + record.incident_time + 'Z').toLocaleTimeString('en-US', {
            hour: 'numeric',
            minute: '2-digit',
            hour12: true
        });
        
        const content = `
            <div class="view-details">
                <div style="text-align: center; margin-bottom: 25px; padding-bottom: 20px; border-bottom: 2px solid #ecf0f1;">
                    <h3 style="margin: 0; color: #2c3e50;">Case ${record.case_number}</h3>
                    <div style="margin-top: 10px;">
                        <span class="incident-type">${record.incident_type}</span>
                        <span class="status-badge ${statusClass}" style="margin-left: 15px;">${record.status}</span>
                    </div>
                </div>
                
                <div class="detail-grid">
                    <div class="detail-item">
                        <div class="detail-label">Incident Date:</div>
                        <div class="detail-value">${incidentDate}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Incident Time:</div>
                        <div class="detail-value">${incidentTime}</div>
                    </div>
                    <div class="detail-item" style="grid-column: 1 / -1;">
                        <div class="detail-label">Location:</div>
                        <div class="detail-value">${record.incident_location}</div>
                    </div>
                </div>
                
                <div class="detail-grid" style="margin-top: 25px;">
                    <div style="background: #f8f9fa; padding: 15px; border-radius: 8px;">
                        <h4 style="margin: 0 0 15px 0; color: #2c3e50;">Complainant</h4>
                        <div class="detail-item">
                            <div class="detail-label">Name:</div>
                            <div class="detail-value">${record.complainant_name}</div>
                        </div>
                        ${record.complainant_contact ? `
                        <div class="detail-item">
                            <div class="detail-label">Contact:</div>
                            <div class="detail-value">${record.complainant_contact}</div>
                        </div>
                        ` : ''}
                        ${record.complainant_address ? `
                        <div class="detail-item">
                            <div class="detail-label">Address:</div>
                            <div class="detail-value">${record.complainant_address}</div>
                        </div>
                        ` : ''}
                    </div>
                    
                    <div style="background: #f8f9fa; padding: 15px; border-radius: 8px;">
                        <h4 style="margin: 0 0 15px 0; color: #2c3e50;">Respondent</h4>
                        <div class="detail-item">
                            <div class="detail-label">Name:</div>
                            <div class="detail-value">${record.respondent_name}</div>
                        </div>
                        ${record.respondent_contact ? `
                        <div class="detail-item">
                            <div class="detail-label">Contact:</div>
                            <div class="detail-value">${record.respondent_contact}</div>
                        </div>
                        ` : ''}
                        ${record.respondent_address ? `
                        <div class="detail-item">
                            <div class="detail-label">Address:</div>
                            <div class="detail-value">${record.respondent_address}</div>
                        </div>
                        ` : ''}
                    </div>
                </div>
                
                <div style="margin-top: 25px;">
                    <div class="detail-item">
                        <div class="detail-label">Incident Details:</div>
                        <div class="detail-value" style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-top: 8px; white-space: pre-wrap;">${record.incident_details}</div>
                    </div>
                </div>
                
                ${record.witness_names ? `
                <div style="margin-top: 20px;">
                    <div class="detail-item">
                        <div class="detail-label">Witnesses:</div>
                        <div class="detail-value" style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-top: 8px; white-space: pre-wrap;">${record.witness_names}</div>
                    </div>
                </div>
                ` : ''}
                
                ${record.action_taken ? `
                <div style="margin-top: 20px;">
                    <div class="detail-item">
                        <div class="detail-label">Action Taken:</div>
                        <div class="detail-value" style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-top: 8px; white-space: pre-wrap;">${record.action_taken}</div>
                    </div>
                </div>
                ` : ''}
                
                <div style="margin-top: 25px; padding-top: 20px; border-top: 1px solid #ecf0f1; font-size: 12px; color: #7f8c8d;">
                    <div class="detail-grid">
                        <div class="detail-item">
                            <div class="detail-label">Reported by:</div>
                            <div class="detail-value">${record.reported_by}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Date Created:</div>
                            <div class="detail-value">${new Date(record.created_at).toLocaleDateString('en-US', { 
                                year: 'numeric', 
                                month: 'short', 
                                day: 'numeric',
                                hour: 'numeric',
                                minute: '2-digit'
                            })}</div>
                        </div>
                        ${record.archived_at ? `
                        <div class="detail-item">
                            <div class="detail-label">Archive Status:</div>
                            <div class="detail-value" style="color: #e74c3c; font-weight: 600;">Archived</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Archived Date:</div>
                            <div class="detail-value">${new Date(record.archived_at).toLocaleDateString('en-US', { 
                                year: 'numeric', 
                                month: 'short', 
                                day: 'numeric',
                                hour: 'numeric',
                                minute: '2-digit'
                            })}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Archived By:</div>
                            <div class="detail-value">${record.archived_by || 'System'}</div>
                        </div>
                        ` : `
                        <div class="detail-item">
                            <div class="detail-label">Archive Status:</div>
                            <div class="detail-value" style="color: #27ae60; font-weight: 600;">Active</div>
                        </div>
                        `}
                    </div>
                </div>
            </div>
        `;
        
        document.getElementById('viewModalContent').innerHTML = content;
        document.getElementById('viewModal').style.display = 'block';
    }
}

function printBlotterRecord() {
    if (!currentBlotterRecord) return;
    
    const data = currentBlotterRecord;
    const incidentDate = new Date(data.incident_date).toLocaleDateString('en-US', { 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric' 
    });
    const incidentTime = new Date('1970-01-01T' + data.incident_time + 'Z').toLocaleTimeString('en-US', {
        hour: 'numeric',
        minute: '2-digit',
        hour12: true
    });
    const currentDate = new Date();
    const day = currentDate.getDate();
    const month = currentDate.toLocaleString('default', { month: 'long' });
    const year = currentDate.getFullYear();
    const ordinalDay = getOrdinal(day);
    
    const certificateHtml = `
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
                        <img src="images/logo2.jpg" alt="Barangay Logo" style="width: 100%; height: 100%; object-fit: contain;">
                    </div>
                </div>
                
                <div style="text-align: center; margin: 30px 0;">
                    <div style="font-size: 11px; margin-bottom: 5px;">OFFICE OF THE PUNONG BARANGAY</div>
                </div>
            </div>
            
            <div class="cert-main-title" style="text-align: center; font-size: 20px; font-weight: bold; margin: 30px 0; letter-spacing: 2px;">
                BLOTTER RECORD
            </div>
            
            <div class="cert-body" style="margin: 30px 0; font-family: 'Times New Roman', serif; line-height: 1.8;">
                <p style="text-align: center; margin: 20px 0;">
                    <strong>TO WHOM IT MAY CONCERN:</strong>
                </p>
                
                <p style="text-indent: 50px; text-align: justify; line-height: 1.8; margin: 20px 0;">
                    This is to certify that a blotter record has been filed with case number 
                    <strong>${data.case_number}</strong> regarding an incident of <strong>${data.incident_type}</strong> 
                    that occurred on <strong>${incidentDate}</strong> at approximately <strong>${incidentTime}</strong> at 
                    <strong>${data.incident_location}</strong>.
                </p>
                
                <p style="text-indent: 50px; text-align: justify; line-height: 1.8; margin: 20px 0;">
                    The complaint was filed by <strong>${data.complainant_name}</strong> 
                    ${data.complainant_address ? `of ${data.complainant_address}` : ''} 
                    against <strong>${data.respondent_name}</strong> 
                    ${data.respondent_address ? `of ${data.respondent_address}` : ''}.
                </p>
                
                <p style="text-indent: 50px; text-align: justify; line-height: 1.8; margin: 20px 0;">
                    <strong>Incident Details:</strong> ${data.incident_details}
                </p>
                
                ${data.witness_names ? `
                <p style="text-indent: 50px; text-align: justify; line-height: 1.8; margin: 20px 0;">
                    <strong>Witnesses:</strong> ${data.witness_names}
                </p>
                ` : ''}
                
                ${data.action_taken ? `
                <p style="text-indent: 50px; text-align: justify; line-height: 1.8; margin: 20px 0;">
                    <strong>Action Taken:</strong> ${data.action_taken}
                </p>
                ` : ''}
                
                <p style="text-indent: 50px; text-align: justify; line-height: 1.8; margin: 20px 0;">
                    This blotter record is currently marked as <strong>${data.status}</strong> and was reported by 
                    <strong>${data.reported_by}</strong>.
                </p>
                
                <p style="text-indent: 50px; text-align: justify; line-height: 1.8; margin: 20px 0;">
                    This certification is issued upon the request of the concerned party for 
                    <strong>legal and official purposes</strong>.
                </p>
                
                <p style="text-indent: 50px; text-align: justify; line-height: 1.8; margin: 20px 0;">
                    Done and issued this <strong>${ordinalDay}</strong> day of ${month}, ${year} at Abugon, Sibonga, 
                    Cebu, Philippines.
                </p>
            </div>
            
            <div class="cert-footer" style="margin-top: 80px; text-align: center;">
                
                <!-- ADDED TEXT HERE -->
                <div style="font-size: 20px; font-weight: bold; margin-bottom: 50px; text-transform: uppercase;">
                    Not valid without seal
                </div>

                <div style="text-align: center;">
                    <div style="margin-bottom: 60px;"></div>
                    <div style="font-weight: bold; font-size: 16px;"></div>
                    <div style="font-size: 14px; border-top: 1px solid #000; width: 200px; margin: 5px auto; padding-top: 2px;">Punong Barangay</div>
                </div>
            </div>
        </div>
    `;
    
    document.getElementById('printContent').innerHTML = certificateHtml;
    document.getElementById('printModal').style.display = 'block';
    
    // Trigger print after a short delay
    setTimeout(() => {
        window.print();
        // Hide print modal after printing
        setTimeout(() => {
            document.getElementById('printModal').style.display = 'none';
        }, 100);
    }, 500);
}

function getOrdinal(day) {
    const suffixes = ["th", "st", "nd", "rd"];
    const value = day % 100;
    return day + (suffixes[(value - 20) % 10] || suffixes[value] || suffixes[0]);
}

function closeModal() {
    document.getElementById('blotterModal').style.display = 'none';
}

function closeViewModal() {
    document.getElementById('viewModal').style.display = 'none';
}

function closePrintModal() {
    document.getElementById('printModal').style.display = 'none';
}

function confirmArchive(blotterId, caseNumber) {
    if (confirm(`Are you sure you want to archive blotter record ${caseNumber}? This can be undone later.`)) {
        document.getElementById('archiveBlotterId').value = blotterId;
        document.getElementById('archiveForm').submit();
    }
}

function confirmRestore(blotterId, caseNumber) {
    if (confirm(`Are you sure you want to restore blotter record ${caseNumber}?`)) {
        document.getElementById('restoreBlotterId').value = blotterId;
        document.getElementById('restoreForm').submit();
    }
}

// Close modals when clicking outside of them
window.onclick = function(event) {
    const blotterModal = document.getElementById('blotterModal');
    const viewModal = document.getElementById('viewModal');
    const printModal = document.getElementById('printModal');
    
    if (event.target === blotterModal) {
        closeModal();
    }
    if (event.target === viewModal) {
        closeViewModal();
    }
    if (event.target === printModal) {
        closePrintModal();
    }
}

// Form validation
document.getElementById('blotterForm').addEventListener('submit', function(e) {
    // Parse incident_date safely as local date
    const dateStr = document.getElementById('incident_date').value;
    if (dateStr) {
        const parts = dateStr.split('-');
        if (parts.length === 3) {
            const y = parseInt(parts[0], 10);
            const m = parseInt(parts[1], 10) - 1; // monthIndex
            const d = parseInt(parts[2], 10);
            const incidentDate = new Date(y, m, d);

            const today = new Date();
            today.setHours(0, 0, 0, 0);

            if (incidentDate.getTime() > today.getTime()) {
                e.preventDefault();
                alert('Incident date cannot be in the future.');
                return false;
            }
        }
    }
});
</script>