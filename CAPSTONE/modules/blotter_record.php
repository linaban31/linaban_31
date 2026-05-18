<?php
// modules/blotter_record.php
// Blotter and Incident Management Module
// Purpose: Records and monitors complaints, disputes, and barangay incidents.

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
            $incident_date_post = isset($_POST['incident_date']) ? trim($_POST['incident_date']) : null;
            $today_date_str = date('Y-m-d');
            
            switch ($_POST['action']) {
                case 'encode_blotter':
                    if ($incident_date_post && $incident_date_post > $today_date_str) {
                        $error_message = "Incident date cannot be in the future.";
                        break;
                    }
                    $stmt = $pdo->prepare("
                        INSERT INTO blotter_records 
                        (incident_type, incident_date, incident_time, incident_location, complainant_name, 
                         complainant_contact, complainant_address, respondent_name, respondent_contact, 
                         respondent_address, incident_details, witness_names, action_taken, status, 
                         reported_by, case_number) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    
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
                        $username,
                        $case_number
                    ]);
                    
                    $success_message = "Blotter report encoded successfully! Case Number: " . $case_number;
                    break;
                    
                case 'update_status':
                    $stmt = $pdo->prepare("
                        UPDATE blotter_records 
                        SET status = ?, action_taken = ?, updated_at = NOW()
                        WHERE id = ?
                    ");
                    
                    $stmt->execute([
                        $_POST['status'],
                        $_POST['action_taken'],
                        $_POST['blotter_id']
                    ]);
                    
                    $success_message = "Case status updated successfully!";
                    break;
                    
                case 'edit_blotter':
                    if ($incident_date_post && $incident_date_post > $today_date_str) {
                        $error_message = "Incident date cannot be in the future.";
                        break;
                    }
                    $stmt = $pdo->prepare("
                        UPDATE blotter_records 
                        SET incident_type = ?, incident_date = ?, incident_time = ?, incident_location = ?, 
                            complainant_name = ?, complainant_contact = ?, complainant_address = ?, 
                            respondent_name = ?, respondent_contact = ?, respondent_address = ?, 
                            incident_details = ?, witness_names = ?, action_taken = ?, status = ?,
                            updated_at = NOW()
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
                    
                case 'archive_resolved':
                    $stmt = $pdo->prepare("UPDATE blotter_records SET archived_at = NOW(), archived_by = ? WHERE id = ?");
                    $stmt->execute([$username, $_POST['blotter_id']]);
                    
                    $success_message = "Resolved case archived successfully!";
                    break;
                    
                case 'restore_blotter':
                    $stmt = $pdo->prepare("UPDATE blotter_records SET archived_at = NULL, archived_by = NULL WHERE id = ?");
                    $stmt->execute([$_POST['blotter_id']]);
                    
                    $success_message = "Case restored successfully!";
                    break;
            }
            
            // Preserve filter parameters when redirecting
            $redirect_params = ['module' => 'blotter_record'];
            if (isset($_POST['archive_status']) && $_POST['archive_status'] != 'active') {
                $redirect_params['archive_status'] = $_POST['archive_status'];
            }
            if (isset($_POST['status_filter']) && $_POST['status_filter'] != '') {
                $redirect_params['status'] = $_POST['status_filter'];
            }
            if (isset($_POST['incident_type_filter']) && $_POST['incident_type_filter'] != '') {
                $redirect_params['incident_type'] = $_POST['incident_type_filter'];
            }
            if (isset($_POST['search_query']) && $_POST['search_query'] != '') {
                $redirect_params['search'] = $_POST['search_query'];
            }
            
            $query_string = http_build_query($redirect_params);
            header("Location: dashboard.php?" . $query_string);
            exit();
        }
    } catch (PDOException $e) {
        $error_message = "Database error: " . $e->getMessage();
    } catch (Exception $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}

// Get filter parameters from GET
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$incident_filter = isset($_GET['incident_type']) ? $_GET['incident_type'] : '';
$archive_filter = isset($_GET['archive_status']) ? $_GET['archive_status'] : 'active';
$search_query = isset($_GET['search']) ? $_GET['search'] : '';

// Build WHERE clause for filtering
$where_conditions = [];
$params = [];

if ($archive_filter === 'active') {
    $where_conditions[] = "archived_at IS NULL";
} elseif ($archive_filter === 'archived') {
    $where_conditions[] = "archived_at IS NOT NULL";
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
    
    // Case monitoring statistics
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM blotter_records WHERE archived_at IS NULL");
    $total_records = $stmt->fetch()['total'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as pending FROM blotter_records WHERE status = 'Pending' AND archived_at IS NULL");
    $pending_cases = $stmt->fetch()['pending'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as ongoing FROM blotter_records WHERE status = 'Under Investigation' AND archived_at IS NULL");
    $ongoing_cases = $stmt->fetch()['ongoing'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as resolved FROM blotter_records WHERE status = 'Resolved' AND archived_at IS NULL");
    $resolved_cases = $stmt->fetch()['resolved'] ?? 0;
    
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
    :root {
        --primary-gradient: linear-gradient(135deg, #1e3a5f 0%, #2c5282 100%);
        --success-gradient: linear-gradient(135deg, #276749 0%, #38a169 100%);
        --danger-gradient: linear-gradient(135deg, #9b2c2c 0%, #e53e3e 100%);
        --warning-gradient: linear-gradient(135deg, #c05621 0%, #ed8936 100%);
        --info-gradient: linear-gradient(135deg, #2c5282 0%, #3182ce 100%);
        --card-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
        --hover-shadow: 0 20px 40px rgba(0, 0, 0, 0.12);
        --border-radius: 20px;
        --border-radius-sm: 12px;
    }
    
    .module-container {
        padding: 20px;
        max-width: 1600px;
        margin: 0 auto;
    }
    
    .module-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        flex-wrap: wrap;
        gap: 20px;
    }
    
    .module-title {
        font-size: 28px;
        font-weight: 700;
        color: #1e3a5f;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    
    .module-title i {
        color: #e53e3e;
        font-size: 28px;
    }
    
    .module-subtitle {
        color: #4a5568;
        font-size: 14px;
        margin-top: 5px;
    }
    
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    
    .stat-card {
        background: white;
        border-radius: 20px;
        padding: 20px;
        display: flex;
        align-items: center;
        gap: 15px;
        box-shadow: var(--card-shadow);
        transition: all 0.3s ease;
        border-left: 4px solid;
        cursor: pointer;
    }
    
    .stat-card.total { border-left-color: #3182ce; }
    .stat-card.pending { border-left-color: #ed8936; }
    .stat-card.ongoing { border-left-color: #805ad5; }
    .stat-card.resolved { border-left-color: #38a169; }
    
    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: var(--hover-shadow);
    }
    
    .stat-icon {
        width: 55px;
        height: 55px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        color: white;
    }
    
    .stat-icon.total { background: var(--info-gradient); }
    .stat-icon.pending { background: var(--warning-gradient); }
    .stat-icon.ongoing { background: linear-gradient(135deg, #6b46c0, #805ad5); }
    .stat-icon.resolved { background: var(--success-gradient); }
    
    .stat-info {
        flex: 1;
    }
    
    .stat-number {
        font-size: 32px;
        font-weight: 800;
        color: #1a202c;
        line-height: 1;
    }
    
    .stat-label {
        font-size: 12px;
        color: #718096;
        font-weight: 600;
        margin-top: 5px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .filter-bar {
        background: white;
        border-radius: var(--border-radius);
        padding: 20px 25px;
        margin-bottom: 30px;
        box-shadow: var(--card-shadow);
    }
    
    .filter-form {
        display: flex;
        gap: 15px;
        align-items: flex-end;
        flex-wrap: wrap;
    }
    
    .filter-group {
        flex: 1;
        min-width: 150px;
    }
    
    .filter-label {
        display: block;
        font-size: 11px;
        font-weight: 700;
        color: #718096;
        margin-bottom: 8px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .filter-select, .filter-input {
        width: 100%;
        padding: 12px 15px;
        border: 2px solid #e2e8f0;
        border-radius: var(--border-radius-sm);
        font-size: 14px;
        background: white;
        transition: all 0.3s ease;
    }
    
    .filter-select:focus, .filter-input:focus {
        outline: none;
        border-color: #3182ce;
        box-shadow: 0 0 0 3px rgba(49, 130, 206, 0.1);
    }
    
    .btn {
        padding: 12px 24px;
        border: none;
        border-radius: var(--border-radius-sm);
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 14px;
    }
    
    .btn-primary {
        background: var(--primary-gradient);
        color: white;
    }
    
    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(28, 57, 95, 0.3);
    }
    
    .btn-outline {
        background: transparent;
        border: 2px solid #e2e8f0;
        color: #718096;
    }
    
    .btn-outline:hover {
        border-color: #3182ce;
        color: #3182ce;
    }
    
    .table-wrapper {
        background: white;
        border-radius: var(--border-radius);
        overflow-x: auto;
        box-shadow: var(--card-shadow);
    }
    
    .data-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 1000px;
    }
    
    .data-table thead {
        background: linear-gradient(135deg, #1e3a5f 0%, #2c5282 100%);
    }
    
    .data-table th {
        padding: 16px 15px;
        text-align: left;
        font-weight: 600;
        font-size: 12px;
        color: white;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .data-table td {
        padding: 15px;
        border-bottom: 1px solid #f1f5f9;
        font-size: 13px;
        color: #334155;
    }
    
    .data-table tbody tr:hover {
        background: #f7fafc;
    }
    
    .data-table tbody tr.archived {
        background: #fefce8;
        opacity: 0.85;
    }
    
    .badge-case {
        display: inline-block;
        background: linear-gradient(135deg, #1e3a5f, #2c5282);
        color: white;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 700;
        font-family: monospace;
    }
    
    .badge-incident {
        display: inline-block;
        background: #e3f2fd;
        color: #1976d2;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
    }
    
    .badge-status {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
    }
    
    .badge-status.pending {
        background: #fef3c7;
        color: #d97706;
    }
    
    .badge-status.investigation {
        background: #ede9fe;
        color: #7c3aed;
    }
    
    .badge-status.resolved {
        background: #d1fae5;
        color: #059669;
    }
    
    .badge-status.dismissed {
        background: #fee2e2;
        color: #dc2626;
    }
    
    .action-buttons {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }
    
    .action-btn {
        padding: 6px 12px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-size: 11px;
        font-weight: 600;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    
    .action-btn.view { background: #dbeafe; color: #2563eb; }
    .action-btn.monitor { background: #e0e7ff; color: #4f46e5; }
    .action-btn.update { background: #fef3c7; color: #d97706; }
    .action-btn.archive { background: #fee2e2; color: #dc2626; }
    .action-btn.restore { background: #d1fae5; color: #059669; }
    
    .action-btn:hover {
        transform: translateY(-2px);
        filter: brightness(0.95);
    }
    
    .alert {
        padding: 15px 20px;
        border-radius: var(--border-radius-sm);
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 12px;
        animation: slideIn 0.3s ease;
    }
    
    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateY(-20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .alert-success {
        background: #d1fae5;
        color: #065f46;
        border-left: 4px solid #10b981;
    }
    
    .alert-error {
        background: #fee2e2;
        color: #991b1b;
        border-left: 4px solid #ef4444;
    }
    
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.6);
        backdrop-filter: blur(4px);
    }
    
    .modal-dialog {
        background-color: white;
        margin: 2% auto;
        border-radius: 20px;
        width: 90%;
        max-width: 900px;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);
    }
    
    .modal-header {
        background: linear-gradient(135deg, #1e3a5f 0%, #2c5282 100%);
        color: white;
        padding: 20px 30px;
        border-radius: 20px 20px 0 0;
        display: flex;
        justify-content: space-between;
        align-items: center;
        position: sticky;
        top: 0;
        z-index: 10;
    }
    
    .modal-title {
        font-size: 20px;
        font-weight: 700;
        margin: 0;
    }
    
    .modal-close {
        background: none;
        border: none;
        color: white;
        font-size: 28px;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .modal-close:hover {
        transform: rotate(90deg);
    }
    
    .modal-body {
        padding: 30px;
    }
    
    .modal-footer {
        padding: 20px 30px;
        border-top: 1px solid #e2e8f0;
        display: flex;
        gap: 15px;
        justify-content: flex-end;
        background: #f8fafc;
        border-radius: 0 0 20px 20px;
    }
    
    .form-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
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
        color: #1e293b;
        font-size: 13px;
    }
    
    .form-group input,
    .form-group select,
    .form-group textarea {
        width: 100%;
        padding: 12px;
        border: 2px solid #e2e8f0;
        border-radius: 10px;
        font-size: 14px;
    }
    
    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus {
        outline: none;
        border-color: #3182ce;
    }
    
    .section-title {
        font-size: 16px;
        font-weight: 700;
        color: #1e3a5f;
        margin: 25px 0 15px 0;
        padding-bottom: 8px;
        border-bottom: 2px solid #e2e8f0;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .history-timeline {
        background: #f8fafc;
        border-radius: 16px;
        padding: 20px;
    }
    
    .timeline-item {
        display: flex;
        gap: 15px;
        padding: 15px;
        border-left: 3px solid #cbd5e0;
        margin-left: 20px;
        position: relative;
    }
    
    .timeline-item::before {
        content: '';
        position: absolute;
        left: -8px;
        top: 20px;
        width: 13px;
        height: 13px;
        border-radius: 50%;
        background: #3182ce;
    }
    
    .timeline-date {
        min-width: 100px;
        font-weight: 600;
        color: #2c5282;
    }
    
    .timeline-content {
        flex: 1;
    }
    
    .no-data {
        text-align: center;
        padding: 60px 20px;
        color: #a0aec0;
    }
    
    .no-data i {
        font-size: 64px;
        margin-bottom: 20px;
        opacity: 0.5;
    }
    
    @media (max-width: 768px) {
        .form-grid {
            grid-template-columns: 1fr;
        }
        .filter-form {
            flex-direction: column;
        }
        .filter-group {
            width: 100%;
        }
        .table-wrapper {
            overflow-x: auto;
        }
        .data-table {
            min-width: 900px;
        }
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
</style>

<div class="module-container">
    <div class="module-header">
        <div>
            <h2 class="module-title">
                <i class="fas fa-clipboard-list"></i> Blotter and Incident Management
            </h2>
            <p class="module-subtitle">Records and monitors complaints, disputes, and barangay incidents</p>
        </div>
        <button class="btn btn-primary" onclick="openEncodeModal()">
            <i class="fas fa-plus-circle"></i> Encode Blotter Report
        </button>
    </div>

    <?php if ($success_message): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success_message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error_message): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($error_message) ?>
        </div>
    <?php endif; ?>

    <div class="stats-grid">
        <div class="stat-card total" onclick="applyStatusFilter('')">
            <div class="stat-icon total"><i class="fas fa-folder-open"></i></div>
            <div class="stat-info">
                <div class="stat-number"><?= $total_records ?></div>
                <div class="stat-label">Total Active Cases</div>
            </div>
        </div>
        <div class="stat-card pending" onclick="applyStatusFilter('Pending')">
            <div class="stat-icon pending"><i class="fas fa-clock"></i></div>
            <div class="stat-info">
                <div class="stat-number"><?= $pending_cases ?></div>
                <div class="stat-label">Pending Cases</div>
            </div>
        </div>
        <div class="stat-card ongoing" onclick="applyStatusFilter('Under Investigation')">
            <div class="stat-icon ongoing"><i class="fas fa-search"></i></div>
            <div class="stat-info">
                <div class="stat-number"><?= $ongoing_cases ?></div>
                <div class="stat-label">Under Investigation</div>
            </div>
        </div>
        <div class="stat-card resolved" onclick="applyStatusFilter('Resolved')">
            <div class="stat-icon resolved"><i class="fas fa-check-circle"></i></div>
            <div class="stat-info">
                <div class="stat-number"><?= $resolved_cases ?></div>
                <div class="stat-label">Resolved Cases</div>
            </div>
        </div>
    </div>

    <!-- FILTER BAR - Using GET form for proper parameter handling -->
    <div class="filter-bar">
        <form method="GET" action="dashboard.php" class="filter-form" id="filterForm">
            <input type="hidden" name="module" value="blotter_record">
            
            <div class="filter-group">
                <label class="filter-label"><i class="fas fa-archive"></i> Archive Status</label>
                <select class="filter-select" name="archive_status" onchange="this.form.submit()">
                    <option value="active" <?= $archive_filter === 'active' ? 'selected' : '' ?>>Active Cases Only</option>
                    <option value="archived" <?= $archive_filter === 'archived' ? 'selected' : '' ?>>Archived Cases</option>
                    <option value="all" <?= $archive_filter === 'all' ? 'selected' : '' ?>>All Records</option>
                </select>
            </div>
            
            <div class="filter-group">
                <label class="filter-label"><i class="fas fa-tag"></i> Case Status</label>
                <select class="filter-select" name="status" onchange="this.form.submit()">
                    <option value="">All Status</option>
                    <option value="Pending" <?= $status_filter === 'Pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="Under Investigation" <?= $status_filter === 'Under Investigation' ? 'selected' : '' ?>>Under Investigation</option>
                    <option value="Resolved" <?= $status_filter === 'Resolved' ? 'selected' : '' ?>>Resolved</option>
                    <option value="Dismissed" <?= $status_filter === 'Dismissed' ? 'selected' : '' ?>>Dismissed</option>
                </select>
            </div>
            
            <div class="filter-group">
                <label class="filter-label"><i class="fas fa-bolt"></i> Incident Type</label>
                <select class="filter-select" name="incident_type" onchange="this.form.submit()">
                    <option value="">All Types</option>
                    <?php foreach ($incident_types as $type): ?>
                        <option value="<?= htmlspecialchars($type) ?>" <?= $incident_filter === $type ? 'selected' : '' ?>>
                            <?= htmlspecialchars($type) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="filter-group" style="flex: 2;">
                <label class="filter-label"><i class="fas fa-search"></i> Search</label>
                <div style="display: flex; gap: 10px;">
                    <input type="text" class="filter-input" name="search" placeholder="Case #, name, location..." value="<?= htmlspecialchars($search_query) ?>">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Search
                    </button>
                    <a href="dashboard.php?module=blotter_record" class="btn btn-outline">
                        <i class="fas fa-times"></i> Clear
                    </a>
                </div>
            </div>
        </form>
    </div>

    <div class="table-wrapper">
        <?php if (empty($blotter_records)): ?>
            <div class="no-data">
                <i class="fas fa-clipboard-list"></i>
                <h3>No Blotter Records Found</h3>
                <p>Start by encoding a new blotter report using the button above.</p>
            </div>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Case Number</th>
                        <th>Incident Type</th>
                        <th>Date & Time</th>
                        <th>Complainant</th>
                        <th>Respondent</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($blotter_records as $record): ?>
                        <tr class="<?= $record['archived_at'] ? 'archived' : '' ?>">
                            <td><span class="badge-case"><?= htmlspecialchars($record['case_number']) ?></span></td>
                            <td><span class="badge-incident"><?= htmlspecialchars($record['incident_type']) ?></span></td>
                            <td>
                                <?= date('M d, Y', strtotime($record['incident_date'])) ?><br>
                                <small style="color:#64748b"><?= date('h:i A', strtotime($record['incident_time'])) ?></small>
                            </td>
                            <td><?= htmlspecialchars(substr($record['complainant_name'], 0, 25)) ?></td>
                            <td><?= htmlspecialchars(substr($record['respondent_name'], 0, 25)) ?></td>
                            <td>
                                <?php
                                $status_class = '';
                                $status_icon = '';
                                if ($record['status'] == 'Pending') {
                                    $status_class = 'pending';
                                    $status_icon = 'fa-clock';
                                } elseif ($record['status'] == 'Under Investigation') {
                                    $status_class = 'investigation';
                                    $status_icon = 'fa-search';
                                } elseif ($record['status'] == 'Resolved') {
                                    $status_class = 'resolved';
                                    $status_icon = 'fa-check';
                                } else {
                                    $status_class = 'dismissed';
                                    $status_icon = 'fa-times';
                                }
                                ?>
                                <span class="badge-status <?= $status_class ?>">
                                    <i class="fas <?= $status_icon ?>"></i> <?= htmlspecialchars($record['status']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <button class="action-btn view" onclick="viewIncidentHistory(<?= $record['id'] ?>)" title="View Incident History">
                                        <i class="fas fa-history"></i> History
                                    </button>
                                    <button class="action-btn monitor" onclick="viewRecord(<?= $record['id'] ?>)" title="Monitor Case">
                                        <i class="fas fa-chart-line"></i> Monitor
                                    </button>
                                    <?php if (!$record['archived_at']): ?>
                                        <button class="action-btn update" onclick="openStatusModal(<?= $record['id'] ?>, '<?= htmlspecialchars($record['case_number']) ?>', '<?= htmlspecialchars($record['status']) ?>', '<?= htmlspecialchars(addslashes($record['action_taken'])) ?>')" title="Update Status">
                                            <i class="fas fa-sync-alt"></i> Update
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($record['status'] == 'Resolved' && !$record['archived_at']): ?>
                                        <button class="action-btn archive" onclick="confirmArchive(<?= $record['id'] ?>, '<?= htmlspecialchars($record['case_number']) ?>')" title="Archive Resolved Case">
                                            <i class="fas fa-archive"></i> Archive
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($record['archived_at']): ?>
                                        <button class="action-btn restore" onclick="confirmRestore(<?= $record['id'] ?>, '<?= htmlspecialchars($record['case_number']) ?>')" title="Restore Case">
                                            <i class="fas fa-undo"></i> Restore
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<!-- Encode Modal -->
<div id="encodeModal" class="modal">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-edit"></i> Encode Blotter Report</h3>
            <button class="modal-close" onclick="closeEncodeModal()">&times;</button>
        </div>
        <form method="POST" action="dashboard.php">
            <div class="modal-body">
                <input type="hidden" name="module" value="blotter_record">
                <input type="hidden" name="action" value="encode_blotter">
                
                <!-- Preserve current filters -->
                <input type="hidden" name="archive_status" value="<?= htmlspecialchars($archive_filter) ?>">
                <input type="hidden" name="status_filter" value="<?= htmlspecialchars($status_filter) ?>">
                <input type="hidden" name="incident_type_filter" value="<?= htmlspecialchars($incident_filter) ?>">
                <input type="hidden" name="search_query" value="<?= htmlspecialchars($search_query) ?>">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label>Incident Type *</label>
                        <select name="incident_type" required>
                            <option value="">Select Type</option>
                            <option value="Physical Assault">Physical Assault</option>
                            <option value="Verbal Assault">Verbal Assault</option>
                            <option value="Theft">Theft</option>
                            <option value="Vandalism">Vandalism</option>
                            <option value="Domestic Violence">Domestic Violence</option>
                            <option value="Child Abuse">Child Abuse</option>
                            <option value="Harassment">Harassment</option>
                            <option value="Property Dispute">Property Dispute</option>
                            <option value="Boundary Dispute">Boundary Dispute</option>
                            <option value="Noise Complaint">Noise Complaint</option>
                            <option value="Public Disturbance">Public Disturbance</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Status *</label>
                        <select name="status" required>
                            <option value="Pending">Pending</option>
                            <option value="Under Investigation">Under Investigation</option>
                            <option value="Resolved">Resolved</option>
                            <option value="Dismissed">Dismissed</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Incident Date *</label>
                        <input type="date" name="incident_date" id="incident_date_encode" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Incident Time *</label>
                        <input type="time" name="incident_time" required>
                    </div>
                </div>
                
                <div class="form-group full-width">
                    <label>Incident Location *</label>
                    <input type="text" name="incident_location" required placeholder="Specific location where incident occurred">
                </div>
                
                <div class="section-title"><i class="fas fa-user-friends"></i> Complainant Information</div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Complainant Name *</label>
                        <input type="text" name="complainant_name" required>
                    </div>
                    <div class="form-group">
                        <label>Contact Number</label>
                        <input type="text" name="complainant_contact">
                    </div>
                    <div class="form-group full-width">
                        <label>Address</label>
                        <input type="text" name="complainant_address">
                    </div>
                </div>
                
                <div class="section-title"><i class="fas fa-user-shield"></i> Respondent Information</div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Respondent Name *</label>
                        <input type="text" name="respondent_name" required>
                    </div>
                    <div class="form-group">
                        <label>Contact Number</label>
                        <input type="text" name="respondent_contact">
                    </div>
                    <div class="form-group full-width">
                        <label>Address</label>
                        <input type="text" name="respondent_address">
                    </div>
                </div>
                
                <div class="form-group full-width">
                    <label>Incident Details *</label>
                    <textarea name="incident_details" required placeholder="Detailed description of the incident..." rows="4"></textarea>
                </div>
                
                <div class="form-group full-width">
                    <label>Witness Names</label>
                    <textarea name="witness_names" placeholder="Names of witnesses (if any)" rows="2"></textarea>
                </div>
                
                <div class="form-group full-width">
                    <label>Action Taken</label>
                    <textarea name="action_taken" placeholder="Actions taken by barangay officials..." rows="3"></textarea>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeEncodeModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">Encode Report</button>
            </div>
        </form>
    </div>
</div>

<!-- Update Status Modal -->
<div id="statusModal" class="modal">
    <div class="modal-dialog" style="max-width: 500px;">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-sync-alt"></i> Update Case Status</h3>
            <button class="modal-close" onclick="closeStatusModal()">&times;</button>
        </div>
        <form method="POST" action="dashboard.php">
            <div class="modal-body">
                <input type="hidden" name="module" value="blotter_record">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="blotter_id" id="statusBlotterId">
                
                <!-- Preserve current filters -->
                <input type="hidden" name="archive_status" value="<?= htmlspecialchars($archive_filter) ?>">
                <input type="hidden" name="status_filter" value="<?= htmlspecialchars($status_filter) ?>">
                <input type="hidden" name="incident_type_filter" value="<?= htmlspecialchars($incident_filter) ?>">
                <input type="hidden" name="search_query" value="<?= htmlspecialchars($search_query) ?>">
                
                <div class="form-group">
                    <label>Case Number</label>
                    <input type="text" id="statusCaseNumber" class="filter-input" disabled style="background: #f0f0f0;">
                </div>
                
                <div class="form-group">
                    <label>Update Status *</label>
                    <select name="status" id="statusSelect" required>
                        <option value="Pending">Pending</option>
                        <option value="Under Investigation">Under Investigation</option>
                        <option value="Resolved">Resolved</option>
                        <option value="Dismissed">Dismissed</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Action Taken / Remarks *</label>
                    <textarea name="action_taken" id="statusActionTaken" required placeholder="Describe the action taken or update remarks..." rows="4"></textarea>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeStatusModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Status</button>
            </div>
        </form>
    </div>
</div>

<!-- History Modal -->
<div id="historyModal" class="modal">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-history"></i> Incident History</h3>
            <button class="modal-close" onclick="closeHistoryModal()">&times;</button>
        </div>
        <div class="modal-body" id="historyContent"></div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" onclick="closeHistoryModal()">Close</button>
        </div>
    </div>
</div>

<!-- Monitor Modal -->
<div id="monitorModal" class="modal">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-chart-line"></i> Case Monitoring Details</h3>
            <button class="modal-close" onclick="closeMonitorModal()">&times;</button>
        </div>
        <div class="modal-body" id="monitorContent"></div>
        <div class="modal-footer">
            <button type="button" class="btn btn-primary" onclick="printMonitorReport()"><i class="fas fa-print"></i> Print Report</button>
            <button type="button" class="btn btn-outline" onclick="closeMonitorModal()">Close</button>
        </div>
    </div>
</div>

<!-- Hidden Forms -->
<form id="archiveForm" method="POST" action="dashboard.php" style="display: none;">
    <input type="hidden" name="module" value="blotter_record">
    <input type="hidden" name="action" value="archive_resolved">
    <input type="hidden" name="blotter_id" id="archiveBlotterId">
    <input type="hidden" name="archive_status" value="<?= htmlspecialchars($archive_filter) ?>">
    <input type="hidden" name="status_filter" value="<?= htmlspecialchars($status_filter) ?>">
    <input type="hidden" name="incident_type_filter" value="<?= htmlspecialchars($incident_filter) ?>">
    <input type="hidden" name="search_query" value="<?= htmlspecialchars($search_query) ?>">
</form>

<form id="restoreForm" method="POST" action="dashboard.php" style="display: none;">
    <input type="hidden" name="module" value="blotter_record">
    <input type="hidden" name="action" value="restore_blotter">
    <input type="hidden" name="blotter_id" id="restoreBlotterId">
    <input type="hidden" name="archive_status" value="<?= htmlspecialchars($archive_filter) ?>">
    <input type="hidden" name="status_filter" value="<?= htmlspecialchars($status_filter) ?>">
    <input type="hidden" name="incident_type_filter" value="<?= htmlspecialchars($incident_filter) ?>">
    <input type="hidden" name="search_query" value="<?= htmlspecialchars($search_query) ?>">
</form>

<script>
const blotterData = <?= json_encode($blotter_records) ?>;

function openEncodeModal() {
    document.getElementById('encodeModal').style.display = 'block';
    const today = new Date().toISOString().split('T')[0];
    const incidentDateField = document.getElementById('incident_date_encode');
    if (incidentDateField) {
        incidentDateField.value = today;
    }
}

function closeEncodeModal() {
    document.getElementById('encodeModal').style.display = 'none';
}

function openStatusModal(id, caseNumber, currentStatus, actionTaken) {
    document.getElementById('statusBlotterId').value = id;
    document.getElementById('statusCaseNumber').value = caseNumber;
    document.getElementById('statusSelect').value = currentStatus;
    document.getElementById('statusActionTaken').value = actionTaken || '';
    document.getElementById('statusModal').style.display = 'block';
}

function closeStatusModal() {
    document.getElementById('statusModal').style.display = 'none';
}

function viewIncidentHistory(id) {
    const record = blotterData.find(r => r.id == id);
    if (record) {
        const content = `
            <div class="history-timeline">
                <div class="timeline-item">
                    <div class="timeline-date">${new Date(record.created_at).toLocaleDateString()}</div>
                    <div class="timeline-content">
                        <strong>Report Filed</strong>
                        <p>Blotter report was filed with case number <strong>${escapeHtml(record.case_number)}</strong> by ${escapeHtml(record.reported_by)}.</p>
                    </div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-date">${new Date(record.incident_date).toLocaleDateString()}</div>
                    <div class="timeline-content">
                        <strong>Incident Occurred</strong>
                        <p><strong>Type:</strong> ${escapeHtml(record.incident_type)}<br>
                        <strong>Location:</strong> ${escapeHtml(record.incident_location)}<br>
                        <strong>Complainant:</strong> ${escapeHtml(record.complainant_name)}<br>
                        <strong>Respondent:</strong> ${escapeHtml(record.respondent_name)}</p>
                    </div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-date">Status History</div>
                    <div class="timeline-content">
                        <strong>Current Status: ${escapeHtml(record.status)}</strong>
                        <p><strong>Action Taken:</strong> ${escapeHtml(record.action_taken) || 'No action recorded yet'}</p>
                    </div>
                </div>
                ${record.archived_at ? `
                <div class="timeline-item">
                    <div class="timeline-date">${new Date(record.archived_at).toLocaleDateString()}</div>
                    <div class="timeline-content">
                        <strong>Case Archived</strong>
                        <p>This case was archived by ${escapeHtml(record.archived_by) || 'System'}.</p>
                    </div>
                </div>
                ` : ''}
            </div>
        `;
        document.getElementById('historyContent').innerHTML = content;
        document.getElementById('historyModal').style.display = 'block';
    }
}

function closeHistoryModal() {
    document.getElementById('historyModal').style.display = 'none';
}

function viewRecord(id) {
    const record = blotterData.find(r => r.id == id);
    if (record) {
        const content = `
            <div style="background: #f8fafc; border-radius: 16px; padding: 20px;">
                <div style="text-align: center; margin-bottom: 25px;">
                    <span class="badge-case" style="font-size: 16px; padding: 8px 16px;">${escapeHtml(record.case_number)}</span>
                </div>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label>Incident Type</label>
                        <div><strong>${escapeHtml(record.incident_type)}</strong></div>
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <div><strong>${escapeHtml(record.status)}</strong></div>
                    </div>
                    <div class="form-group">
                        <label>Incident Date</label>
                        <div>${new Date(record.incident_date).toLocaleDateString()}</div>
                    </div>
                    <div class="form-group">
                        <label>Incident Time</label>
                        <div>${escapeHtml(record.incident_time)}</div>
                    </div>
                    <div class="form-group full-width">
                        <label>Location</label>
                        <div>${escapeHtml(record.incident_location)}</div>
                    </div>
                </div>
                
                <div class="section-title"><i class="fas fa-user-friends"></i> Complainant</div>
                <div><strong>Name:</strong> ${escapeHtml(record.complainant_name)}</div>
                ${record.complainant_contact ? `<div><strong>Contact:</strong> ${escapeHtml(record.complainant_contact)}</div>` : ''}
                ${record.complainant_address ? `<div><strong>Address:</strong> ${escapeHtml(record.complainant_address)}</div>` : ''}
                
                <div class="section-title"><i class="fas fa-user-shield"></i> Respondent</div>
                <div><strong>Name:</strong> ${escapeHtml(record.respondent_name)}</div>
                ${record.respondent_contact ? `<div><strong>Contact:</strong> ${escapeHtml(record.respondent_contact)}</div>` : ''}
                ${record.respondent_address ? `<div><strong>Address:</strong> ${escapeHtml(record.respondent_address)}</div>` : ''}
                
                <div class="section-title"><i class="fas fa-info-circle"></i> Incident Details</div>
                <div style="background: white; padding: 15px; border-radius: 12px;">${escapeHtml(record.incident_details)}</div>
                
                ${record.witness_names ? `
                <div class="section-title"><i class="fas fa-users"></i> Witnesses</div>
                <div style="background: white; padding: 15px; border-radius: 12px;">${escapeHtml(record.witness_names)}</div>
                ` : ''}
                
                ${record.action_taken ? `
                <div class="section-title"><i class="fas fa-gavel"></i> Action Taken</div>
                <div style="background: white; padding: 15px; border-radius: 12px;">${escapeHtml(record.action_taken)}</div>
                ` : ''}
                
                <div class="section-title"><i class="fas fa-info-circle"></i> Additional Info</div>
                <div><strong>Reported By:</strong> ${escapeHtml(record.reported_by)}</div>
                <div><strong>Date Created:</strong> ${new Date(record.created_at).toLocaleString()}</div>
                ${record.updated_at && record.updated_at != record.created_at ? `<div><strong>Last Updated:</strong> ${new Date(record.updated_at).toLocaleString()}</div>` : ''}
            </div>
        `;
        document.getElementById('monitorContent').innerHTML = content;
        document.getElementById('monitorModal').style.display = 'block';
    }
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function closeMonitorModal() {
    document.getElementById('monitorModal').style.display = 'none';
}

function printMonitorReport() {
    const content = document.getElementById('monitorContent').innerHTML;
    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <html>
            <head>
                <title>Case Monitoring Report</title>
                <style>
                    body { font-family: Arial, sans-serif; padding: 40px; }
                    .badge-case { background: #1e3a5f; color: white; padding: 4px 10px; border-radius: 20px; }
                    .section-title { font-size: 16px; font-weight: bold; margin-top: 20px; margin-bottom: 10px; border-bottom: 1px solid #ccc; }
                    .form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px; }
                    .form-group label { font-weight: bold; }
                    .full-width { grid-column: 1 / -1; }
                </style>
            </head>
            <body>${content}</body>
        </html>
    `);
    printWindow.document.close();
    printWindow.print();
}

function confirmArchive(id, caseNumber) {
    if (confirm(`Archive resolved case ${caseNumber}?`)) {
        document.getElementById('archiveBlotterId').value = id;
        document.getElementById('archiveForm').submit();
    }
}

function confirmRestore(id, caseNumber) {
    if (confirm(`Restore case ${caseNumber}?`)) {
        document.getElementById('restoreBlotterId').value = id;
        document.getElementById('restoreForm').submit();
    }
}

function applyStatusFilter(status) {
    window.location.href = `dashboard.php?module=blotter_record${status ? '&status=' + encodeURIComponent(status) : ''}`;
}

window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
}
</script>