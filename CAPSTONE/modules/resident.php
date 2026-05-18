<?php
// Make $pdo available in this scope
global $pdo;

// Get the current filename dynamically (works with any name)
$current_file = basename($_SERVER['SCRIPT_NAME']);

// Include token helper for form protection
require_once 'token_helper.php';

// Add fallback for TokenHelper if missing
if (!class_exists('TokenHelper')) {
    class TokenHelper {
        public static function generateHiddenFields($form_name = 'default') {
            return '<input type="hidden" name="csrf_token" value="' . md5(session_id() . $form_name) . '">';
        }
        public static function validateSubmission() {
            return [];
        }
    }
}

// Ensure session is started so we can use flash messages
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Read and clear any flash message set by previous POST-Redirect-GET actions
if (isset($_SESSION['community_flash'])) {
    $flash = $_SESSION['community_flash'];
    if (isset($flash['type']) && $flash['type'] === 'success') {
        $success_message = $flash['message'];
    } else {
        $error_message = $flash['message'];
    }
    unset($_SESSION['community_flash']);
}

// Check if database connection exists
if (!isset($pdo)) {
    echo "<div class='alert alert-danger'>Database connection not available.</div>";
    return;
}

// Check if archived_at column exists
$hasArchiveColumns = false;
try {
    $stmt = $pdo->query("SHOW COLUMNS FROM residents LIKE 'archived_at'");
    $hasArchiveColumns = $stmt->rowCount() > 0;
} catch (Exception $e) {
    $hasArchiveColumns = false;
}

// Check if created_at column exists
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
        $validation_errors = TokenHelper::validateSubmission();
        
        if (!empty($validation_errors)) {
            $error_message = implode('<br>', $validation_errors);
        } elseif (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'add':
                    $resident_id_number = generateResidentIdNumber($pdo);
                    
                    $stmt = $pdo->prepare("
                        INSERT INTO residents (
                            resident_id_number, first_name, middle_name, last_name, suffix, gender, dob, birthplace,
                            civil_status, religion, nationality, income, pwd, single_parent,
                            house_number, street, address, municipality, zip, barangay, purok,
                            contact_number, email, father_name, mother_name, guardian_name, guardian_contact,
                            is_senior, is_voter, voter_status, occupation, educational_attainment,
                            created_at, updated_at
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
                    ");
                    
                    $stmt->execute([
                        $resident_id_number,
                        $_POST['first_name'], $_POST['middle_name'], $_POST['last_name'], $_POST['suffix'],
                        $_POST['gender'], $_POST['dob'], $_POST['birthplace'], $_POST['civil_status'],
                        $_POST['religion'], $_POST['nationality'], $_POST['income'], isset($_POST['pwd']) ? $_POST['pwd'] : 'No',
                        isset($_POST['single_parent']) ? $_POST['single_parent'] : 'No',
                        $_POST['house_number'], $_POST['street'],
                        $_POST['address'], $_POST['municipality'], $_POST['zip'], $_POST['barangay'],
                        $_POST['purok'], $_POST['contact_number'], $_POST['email'], $_POST['father_name'],
                        $_POST['mother_name'], $_POST['guardian_name'], $_POST['guardian_contact'],
                        isset($_POST['is_senior']) ? $_POST['is_senior'] : 'No',
                        isset($_POST['is_voter']) ? $_POST['is_voter'] : 'No',
                        $_POST['voter_status'],
                        $_POST['occupation'],
                        $_POST['educational_attainment']
                    ]);
                    
                    $_SESSION['community_flash'] = ['type' => 'success', 'message' => "New resident profile added successfully! Resident ID: " . $resident_id_number];
                    header('Location: ' . $current_file . '?module=resident');
                    exit;
                    
                case 'edit':
                    $stmt = $pdo->prepare("
                        UPDATE residents SET
                            first_name = ?, middle_name = ?, last_name = ?, suffix = ?, gender = ?,
                            dob = ?, birthplace = ?, civil_status = ?, religion = ?, nationality = ?,
                            income = ?, pwd = ?, single_parent = ?, house_number = ?, street = ?,
                            address = ?, municipality = ?, zip = ?, barangay = ?, purok = ?,
                            contact_number = ?, email = ?, father_name = ?, mother_name = ?,
                            guardian_name = ?, guardian_contact = ?, is_senior = ?, is_voter = ?,
                            voter_status = ?, occupation = ?, educational_attainment = ?, updated_at = NOW()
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
                        $_POST['is_senior'], $_POST['is_voter'], $_POST['voter_status'],
                        $_POST['occupation'], $_POST['educational_attainment'],
                        $_POST['resident_id']
                    ]);
                    
                    $_SESSION['community_flash'] = ['type' => 'success', 'message' => "Resident profile updated successfully!"];
                    header('Location: ' . $current_file . '?module=resident');
                    exit;
                    
                case 'archive':
                    if ($hasArchiveColumns) {
                        $stmt = $pdo->prepare("UPDATE residents SET archived_at = NOW(), archived_by = ? WHERE resident_id = ?");
                        $stmt->execute([$_SESSION['username'] ?? 'System', $_POST['resident_id']]);
                        
                        $_SESSION['community_flash'] = ['type' => 'success', 'message' => "Resident profile archived successfully!"];
                        header('Location: ' . $current_file . '?module=resident');
                        exit;
                    }
                    break;
                    
                case 'restore':
                    if ($hasArchiveColumns) {
                        $stmt = $pdo->prepare("UPDATE residents SET archived_at = NULL, archived_by = NULL WHERE resident_id = ?");
                        $stmt->execute([$_POST['resident_id']]);
                        
                        $_SESSION['community_flash'] = ['type' => 'success', 'message' => "Resident profile restored successfully!"];
                        header('Location: ' . $current_file . '?module=resident');
                        exit;
                    }
                    break;
            }
        }
    } catch (PDOException $e) {
        $error_message = "Database error: " . $e->getMessage();
    }
}

// Helper function to generate unique Resident ID
function generateResidentIdNumber($pdo) {
    $prefix = 'RES-' . date('Y') . '-';
    
    $stmt = $pdo->prepare("SELECT resident_id_number FROM residents WHERE resident_id_number LIKE ? ORDER BY resident_id DESC LIMIT 1");
    $stmt->execute([$prefix . '%']);
    $last = $stmt->fetchColumn();
    
    if ($last) {
        $sequence = intval(substr($last, -4)) + 1;
    } else {
        $sequence = 1;
    }
    
    return $prefix . str_pad($sequence, 4, '0', STR_PAD_LEFT);
}

// Get search parameters
$search = isset($_GET['search']) ? $_GET['search'] : '';
$show_archived = isset($_GET['show_archived']) ? $_GET['show_archived'] : 'active';
$status_filter = isset($_GET['status_filter']) ? $_GET['status_filter'] : 'all';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Build search query
$whereClause = "";
$params = [];

if ($hasArchiveColumns) {
    if ($show_archived === 'active') {
        $whereClause = "WHERE archived_at IS NULL";
    } elseif ($show_archived === 'archived') {
        $whereClause = "WHERE archived_at IS NOT NULL";
    }
}

// Add status filters for tags
if ($status_filter !== 'all') {
    if (!empty($whereClause)) {
        $whereClause .= " AND ";
    } else {
        $whereClause = "WHERE ";
    }
    
    if ($status_filter === 'senior') {
        $whereClause .= "is_senior = 'Yes'";
    } elseif ($status_filter === 'pwd') {
        $whereClause .= "pwd = 'Yes'";
    } elseif ($status_filter === 'voter') {
        $whereClause .= "is_voter = 'Yes'";
    } elseif ($status_filter === 'single_parent') {
        $whereClause .= "single_parent = 'Yes'";
    }
}

// Add search filter
if (!empty($search)) {
    $searchCondition = "CONCAT(first_name, ' ', COALESCE(middle_name, ''), ' ', last_name, ' ', COALESCE(resident_id_number, '')) LIKE ?";
    if (!empty($whereClause)) {
        $whereClause .= " AND " . $searchCondition;
    } else {
        $whereClause = "WHERE " . $searchCondition;
    }
    $params[] = "%$search%";
}

// Get total count
$countSql = "SELECT COUNT(*) as total FROM residents $whereClause";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalRecords = $countStmt->fetchColumn();
$totalPages = ceil($totalRecords / $limit);

// Get demographic counts
$demographicCounts = [];
$demographicCounts['total'] = $pdo->query("SELECT COUNT(*) FROM residents WHERE archived_at IS NULL")->fetchColumn();
$demographicCounts['senior'] = $pdo->query("SELECT COUNT(*) FROM residents WHERE archived_at IS NULL AND is_senior = 'Yes'")->fetchColumn();
$demographicCounts['pwd'] = $pdo->query("SELECT COUNT(*) FROM residents WHERE archived_at IS NULL AND pwd = 'Yes'")->fetchColumn();
$demographicCounts['voter'] = $pdo->query("SELECT COUNT(*) FROM residents WHERE archived_at IS NULL AND is_voter = 'Yes'")->fetchColumn();
$demographicCounts['single_parent'] = $pdo->query("SELECT COUNT(*) FROM residents WHERE archived_at IS NULL AND single_parent = 'Yes'")->fetchColumn();

if ($hasArchiveColumns) {
    $activeCount = $pdo->query("SELECT COUNT(*) FROM residents WHERE archived_at IS NULL")->fetchColumn();
    $archivedCount = $pdo->query("SELECT COUNT(*) FROM residents WHERE archived_at IS NOT NULL")->fetchColumn();
} else {
    $activeCount = $totalRecords;
    $archivedCount = 0;
}

// Get residents with pagination
if ($hasArchiveColumns) {
    $orderBy = $hasCreatedAt ? "ORDER BY archived_at IS NULL DESC, created_at DESC, last_name, first_name" : "ORDER BY archived_at IS NULL DESC, resident_id DESC, last_name, first_name";
    $sql = "SELECT *, CASE WHEN archived_at IS NOT NULL THEN 'archived' ELSE 'active' END as status FROM residents $whereClause $orderBy LIMIT $limit OFFSET $offset";
} else {
    $orderBy = $hasCreatedAt ? "ORDER BY created_at DESC, last_name, first_name" : "ORDER BY resident_id DESC, last_name, first_name";
    $sql = "SELECT *, 'active' as status FROM residents $whereClause $orderBy LIMIT $limit OFFSET $offset";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$residents = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get resident for editing
$editResident = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM residents WHERE resident_id = ?");
    $stmt->execute([$_GET['edit']]);
    $editResident = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<!-- COMMUNITY PROFILE MANAGEMENT -->
<style>
    :root {
        --primary-gradient: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
        --success-gradient: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        --senior-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        --pwd-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        --voter-gradient: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
        --single-parent-gradient: linear-gradient(135deg, #f2994a 0%, #f2c94c 100%);
        --card-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
        --hover-shadow: 0 20px 40px rgba(0, 0, 0, 0.12);
        --border-radius: 20px;
        --border-radius-sm: 12px;
    }
    
    .community-wrapper { position: relative; }
    .community-header-modern { margin-bottom: 30px; }
    .community-title-modern { font-size: 28px; font-weight: 700; background: var(--primary-gradient); -webkit-background-clip: text; background-clip: text; color: transparent; display: flex; align-items: center; gap: 12px; margin-bottom: 25px; }
    .demographic-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
    .demographic-card { background: white; border-radius: var(--border-radius-sm); padding: 20px; display: flex; align-items: center; gap: 15px; box-shadow: var(--card-shadow); transition: all 0.3s ease; position: relative; overflow: hidden; }
    .demographic-card::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 4px; }
    .demographic-card.total::before { background: var(--primary-gradient); }
    .demographic-card.senior::before { background: var(--senior-gradient); }
    .demographic-card.pwd::before { background: var(--pwd-gradient); }
    .demographic-card.voter::before { background: var(--voter-gradient); }
    .demographic-card.single-parent::before { background: var(--single-parent-gradient); }
    .demographic-card:hover { transform: translateY(-5px); box-shadow: var(--hover-shadow); }
    .demographic-icon { width: 55px; height: 55px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 24px; color: white; }
    .demographic-icon.total { background: var(--primary-gradient); }
    .demographic-icon.senior { background: var(--senior-gradient); }
    .demographic-icon.pwd { background: var(--pwd-gradient); }
    .demographic-icon.voter { background: var(--voter-gradient); }
    .demographic-icon.single-parent { background: var(--single-parent-gradient); }
    .demographic-info { flex: 1; }
    .demographic-number { font-size: 32px; font-weight: 800; color: #1e293b; line-height: 1; }
    .demographic-label { font-size: 13px; color: #64748b; font-weight: 500; margin-top: 5px; }
    .search-filter-bar { background: white; border-radius: var(--border-radius); padding: 20px 25px; margin-bottom: 30px; box-shadow: var(--card-shadow); }
    .filter-tabs { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; border-bottom: 2px solid #e2e8f0; padding-bottom: 15px; }
    .filter-tab { padding: 8px 20px; border: none; background: transparent; cursor: pointer; font-weight: 500; color: #64748b; transition: all 0.3s ease; border-radius: 20px; text-decoration: none; display: inline-block; }
    .filter-tab:hover { background: #f1f5f9; color: #1e3c72; }
    .filter-tab.active { background: var(--primary-gradient); color: white; }
    .search-form-modern { display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap; }
    .search-group { flex: 2; min-width: 250px; }
    .search-label { display: block; font-size: 12px; font-weight: 600; color: #64748b; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px; }
    .search-wrapper { display: flex; gap: 10px; }
    .search-input { flex: 1; padding: 12px 15px; border: 2px solid #e2e8f0; border-radius: var(--border-radius-sm); font-size: 14px; transition: all 0.3s ease; }
    .search-input:focus { outline: none; border-color: #2a5298; box-shadow: 0 0 0 3px rgba(42, 82, 152, 0.1); }
    .btn-modern { padding: 12px 24px; border: none; border-radius: var(--border-radius-sm); font-weight: 600; cursor: pointer; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 8px; font-size: 14px; text-decoration: none; }
    .btn-primary-modern { background: var(--primary-gradient); color: white; }
    .btn-success-modern { background: var(--success-gradient); color: white; }
    .btn-outline-modern { background: transparent; border: 2px solid #e2e8f0; color: #64748b; }
    .btn-outline-modern:hover { border-color: #2a5298; color: #2a5298; }
    .table-container-modern { background: white; border-radius: var(--border-radius); overflow-x: auto; box-shadow: var(--card-shadow); }
    .table-modern { width: 100%; border-collapse: collapse; min-width: 900px; }
    .table-modern thead { background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); }
    .table-modern th { padding: 16px 12px; text-align: left; font-weight: 600; font-size: 12px; color: #475569; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 1px solid #e2e8f0; }
    .table-modern td { padding: 14px 12px; border-bottom: 1px solid #f1f5f9; font-size: 13px; color: #334155; }
    .table-modern tbody tr:hover { background: #f8fafc; }
    .tag-badge { display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; margin: 2px; }
    .tag-senior { background: #fce7f3; color: #be185d; }
    .tag-pwd { background: #dbeafe; color: #1e40af; }
    .tag-voter { background: #d1fae5; color: #065f46; }
    .tag-single-parent { background: #fed7aa; color: #9a3412; }
    .resident-id-badge { font-family: monospace; font-weight: 600; color: #2a5298; background: #e0e7ff; padding: 2px 8px; border-radius: 12px; font-size: 11px; display: inline-block; }
    .action-buttons { display: flex; gap: 6px; flex-wrap: wrap; }
    .action-btn { padding: 5px 10px; border: none; border-radius: 6px; cursor: pointer; font-size: 11px; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 4px; }
    .action-btn.edit { background: #fef3c7; color: #d97706; }
    .action-btn.view { background: #dbeafe; color: #2563eb; }
    .action-btn.id-card { background: #d1fae5; color: #059669; }
    .action-btn.archive { background: #fee2e2; color: #ea580c; }
    .action-btn.restore { background: #d1fae5; color: #059669; }
    .action-btn:hover { transform: translateY(-2px); filter: brightness(0.95); }
    .pagination-modern { display: flex; justify-content: center; align-items: center; gap: 10px; margin-top: 30px; flex-wrap: wrap; padding: 20px; }
    .pagination-btn { padding: 8px 14px; border: 1px solid #e2e8f0; background: white; border-radius: 8px; cursor: pointer; transition: all 0.3s ease; text-decoration: none; color: #475569; display: inline-flex; align-items: center; gap: 5px; }
    .pagination-btn:hover { background: var(--primary-gradient); color: white; border-color: transparent; }
    .pagination-btn.active { background: var(--primary-gradient); color: white; border-color: transparent; }
    .alert-modern { padding: 15px 20px; border-radius: var(--border-radius-sm); margin-bottom: 20px; display: flex; align-items: center; gap: 12px; }
    .alert-success-modern { background: #d4edda; color: #155724; border-left: 4px solid #28a745; }
    .alert-danger-modern { background: #f8d7da; color: #721c24; border-left: 4px solid #dc3545; }
    .no-data-modern { text-align: center; padding: 60px 20px; color: #94a3b8; }
    .community-modal { display: none; position: fixed; z-index: 99999; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); overflow-y: auto; }
    .community-modal .modal-content { background-color: white; margin: 20px auto; border-radius: 20px; width: 90%; max-width: 1000px; position: relative; }
    .modal-header { display: flex; justify-content: space-between; align-items: center; padding: 20px 25px; border-bottom: 1px solid #e2e8f0; background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); border-radius: 20px 20px 0 0; }
    .modal-title { font-size: 20px; font-weight: 700; color: #1e3c72; margin: 0; }
    .close { font-size: 28px; font-weight: bold; cursor: pointer; color: #64748b; transition: all 0.3s ease; }
    .close:hover { color: #1e3c72; }
    .modal-body { padding: 25px; max-height: 70vh; overflow-y: auto; }
    .form-section { background: #f8fafc; border-radius: 15px; padding: 20px; margin-bottom: 20px; }
    .form-section h4 { margin: 0 0 15px 0; color: #1e3c72; font-size: 16px; font-weight: 600; display: flex; align-items: center; gap: 8px; }
    .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; }
    .form-group { display: flex; flex-direction: column; gap: 5px; }
    .form-label { font-weight: 600; font-size: 13px; color: #334155; }
    .required { color: #dc3545; margin-left: 3px; }
    .form-control { padding: 10px 12px; border: 2px solid #e2e8f0; border-radius: 10px; font-size: 14px; transition: all 0.3s ease; }
    .form-control:focus { outline: none; border-color: #2a5298; box-shadow: 0 0 0 3px rgba(42, 82, 152, 0.1); }
    .form-actions, .view-actions { display: flex; justify-content: flex-end; gap: 15px; margin-top: 20px; padding-top: 20px; border-top: 1px solid #e2e8f0; }
    .btn { padding: 10px 20px; border: none; border-radius: 10px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 8px; }
    .btn-primary { background: var(--primary-gradient); color: white; }
    .btn-secondary { background: #64748b; color: white; }
    .btn-success { background: var(--success-gradient); color: white; }
    .btn-warning { background: #f59e0b; color: white; }
    .btn:hover { transform: translateY(-2px); filter: brightness(0.95); }
    .view-details-container { display: flex; flex-direction: column; gap: 20px; }
    .view-section { background: #f8fafc; border-radius: 15px; padding: 20px; }
    .view-section h4 { margin: 0 0 15px 0; color: #1e3c72; font-size: 16px; font-weight: 600; }
    .view-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; }
    .view-item { display: flex; justify-content: space-between; align-items: flex-start; padding: 8px 0; border-bottom: 1px dashed #e2e8f0; }
    .view-item-full { grid-column: 1 / -1; }
    .view-label { font-weight: 600; color: #475569; font-size: 13px; }
    .view-value { color: #1e293b; font-size: 13px; text-align: right; }
    .status-badge { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
    .status-badge.active { background: #d4edda; color: #155724; }
    .status-badge.archived { background: #fff3cd; color: #856404; }
    @media (max-width: 768px) { .demographic-grid { grid-template-columns: repeat(2, 1fr); } .search-form-modern { flex-direction: column; } }
    @media (max-width: 480px) { .demographic-grid { grid-template-columns: 1fr; } }
</style>

<div class="community-wrapper">
    <div class="community-header-modern">
        <h2 class="community-title-modern">
            <i class="fas fa-people-arrows"></i> Community Profile Management
        </h2>
    </div>

    <div class="demographic-grid">
        <div class="demographic-card total">
            <div class="demographic-icon total"><i class="fas fa-users"></i></div>
            <div class="demographic-info">
                <div class="demographic-number"><?= number_format($demographicCounts['total']) ?></div>
                <div class="demographic-label">Total Residents</div>
            </div>
        </div>
        <div class="demographic-card senior">
            <div class="demographic-icon senior"><i class="fas fa-user-graduate"></i></div>
            <div class="demographic-info">
                <div class="demographic-number"><?= number_format($demographicCounts['senior']) ?></div>
                <div class="demographic-label">Senior Citizens</div>
            </div>
        </div>
        <div class="demographic-card pwd">
            <div class="demographic-icon pwd"><i class="fas fa-wheelchair"></i></div>
            <div class="demographic-info">
                <div class="demographic-number"><?= number_format($demographicCounts['pwd']) ?></div>
                <div class="demographic-label">PWDs</div>
            </div>
        </div>
        <div class="demographic-card voter">
            <div class="demographic-icon voter"><i class="fas fa-check-circle"></i></div>
            <div class="demographic-info">
                <div class="demographic-number"><?= number_format($demographicCounts['voter']) ?></div>
                <div class="demographic-label">Registered Voters</div>
            </div>
        </div>
        <div class="demographic-card single-parent">
            <div class="demographic-icon single-parent"><i class="fas fa-hand-holding-heart"></i></div>
            <div class="demographic-info">
                <div class="demographic-number"><?= number_format($demographicCounts['single_parent']) ?></div>
                <div class="demographic-label">Single Parents</div>
            </div>
        </div>
    </div>

    <?php if (isset($success_message)): ?>
        <div class="alert-modern alert-success-modern">
            <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success_message) ?>
        </div>
    <?php endif; ?>

    <?php if (isset($error_message)): ?>
        <div class="alert-modern alert-danger-modern">
            <i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($error_message) ?>
        </div>
    <?php endif; ?>

    <!-- Search and Filter Bar -->
    <div class="search-filter-bar">
        <div class="filter-tabs">
            <?php
            // Build base URL with preserved parameters
            $base_url = $current_file . '?module=resident';
            if ($show_archived !== 'active') {
                $base_url .= '&show_archived=' . urlencode($show_archived);
            }
            if (!empty($search)) {
                $base_url .= '&search=' . urlencode($search);
            }
            ?>
            <a href="<?= $base_url ?>&status_filter=all" class="filter-tab <?= $status_filter === 'all' ? 'active' : '' ?>">
                <i class="fas fa-users"></i> All Residents
            </a>
            <a href="<?= $base_url ?>&status_filter=senior" class="filter-tab <?= $status_filter === 'senior' ? 'active' : '' ?>">
                <i class="fas fa-user-graduate"></i> Senior Citizens
            </a>
            <a href="<?= $base_url ?>&status_filter=pwd" class="filter-tab <?= $status_filter === 'pwd' ? 'active' : '' ?>">
                <i class="fas fa-wheelchair"></i> PWDs
            </a>
            <a href="<?= $base_url ?>&status_filter=voter" class="filter-tab <?= $status_filter === 'voter' ? 'active' : '' ?>">
                <i class="fas fa-check-circle"></i> Registered Voters
            </a>
            <a href="<?= $base_url ?>&status_filter=single_parent" class="filter-tab <?= $status_filter === 'single_parent' ? 'active' : '' ?>">
                <i class="fas fa-hand-holding-heart"></i> Single Parents
            </a>
        </div>
        
        <form method="GET" class="search-form-modern" action="<?= $current_file ?>">
            <input type="hidden" name="module" value="resident">
            <input type="hidden" name="status_filter" value="<?= htmlspecialchars($status_filter) ?>">
            
            <?php if ($hasArchiveColumns): ?>
            <div>
                <label class="search-label">Record Status</label>
                <select name="show_archived" class="search-input" id="showArchivedSelect" style="width: 150px;" onchange="this.form.submit()">
                    <option value="active" <?= $show_archived === 'active' ? 'selected' : '' ?>>Active Only</option>
                    <option value="archived" <?= $show_archived === 'archived' ? 'selected' : '' ?>>Archived Only</option>
                    <option value="all" <?= $show_archived === 'all' ? 'selected' : '' ?>>Show All</option>
                </select>
            </div>
            <?php endif; ?>
            
            <div class="search-group">
                <label class="search-label">Search Resident</label>
                <div class="search-wrapper">
                    <input type="text" name="search" class="search-input" placeholder="Search by name or Resident ID..." value="<?= htmlspecialchars($search) ?>">
                    <button type="submit" class="btn-modern btn-primary-modern"><i class="fas fa-search"></i> Search</button>
                    <?php if (!empty($search) || $status_filter !== 'all'): ?>
                    <a href="<?= $current_file ?>?module=resident" class="btn-modern btn-outline-modern"><i class="fas fa-times"></i> Clear</a>
                    <?php endif; ?>
                </div>
            </div>
            
            <button type="button" class="btn-modern btn-success-modern" id="addResidentBtn"><i class="fas fa-plus-circle"></i> Add New Resident</button>
        </form>
    </div>

    <!-- Residents Table -->
    <div class="table-container-modern">
        <?php if (!empty($residents)): ?>
            <table class="table-modern">
                <thead>
                    <tr>
                        <th>Resident ID</th>
                        <th>Full Name</th>
                        <th>Gender</th>
                        <th>Age</th>
                        <th>Tags</th>
                        <th>Contact</th>
                        <th>Barangay</th>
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
                        <tr>
                            <td><span class="resident-id-badge"><i class="fas fa-id-card"></i> <?= htmlspecialchars($resident['resident_id_number'] ?? 'N/A') ?></span></td>
                            <td><strong><?= htmlspecialchars($fullName) ?></strong></td>
                            <td><?= $resident['gender'] ?></td>
                            <td><?= $age ?> yrs</td>
                            <td>
                                <?php if (isset($resident['is_senior']) && $resident['is_senior'] === 'Yes'): ?>
                                    <span class="tag-badge tag-senior"><i class="fas fa-user-graduate"></i> Senior</span>
                                <?php endif; ?>
                                <?php if ($resident['pwd'] === 'Yes'): ?>
                                    <span class="tag-badge tag-pwd"><i class="fas fa-wheelchair"></i> PWD</span>
                                <?php endif; ?>
                                <?php if (isset($resident['is_voter']) && $resident['is_voter'] === 'Yes'): ?>
                                    <span class="tag-badge tag-voter"><i class="fas fa-check-circle"></i> Voter</span>
                                <?php endif; ?>
                                <?php if ($resident['single_parent'] === 'Yes'): ?>
                                    <span class="tag-badge tag-single-parent"><i class="fas fa-hand-holding-heart"></i> Single Parent</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($resident['contact_number'] ?: 'N/A') ?></td>
                            <td><?= htmlspecialchars($resident['barangay'] ?? 'N/A') ?></td>
                            <?php if ($hasArchiveColumns): ?>
                            <td><span class="status-badge <?= $resident['status'] === 'active' ? 'active' : 'archived' ?>"><i class="fas <?= $resident['status'] === 'active' ? 'fa-user-check' : 'fa-archive' ?>"></i> <?= ucfirst($resident['status']) ?></span></td>
                            <?php endif; ?>
                            <td>
                                <div class="action-buttons">
                                    <button type="button" class="action-btn edit" data-id="<?= $resident['resident_id'] ?>"><i class="fas fa-edit"></i> Edit</button>
                                    <button type="button" class="action-btn view" data-id="<?= $resident['resident_id'] ?>"><i class="fas fa-eye"></i> View</button>
                       
                                    <?php if ($hasArchiveColumns && $resident['status'] === 'active'): ?>
                                        <button type="button" class="action-btn archive" data-id="<?= $resident['resident_id'] ?>" data-name="<?= htmlspecialchars($fullName) ?>"><i class="fas fa-archive"></i> Archive</button>
                                    <?php elseif ($hasArchiveColumns && $resident['status'] === 'archived'): ?>
                                        <button type="button" class="action-btn restore" data-id="<?= $resident['resident_id'] ?>" data-name="<?= htmlspecialchars($fullName) ?>"><i class="fas fa-undo"></i> Restore</button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <?php if ($totalPages > 1): ?>
                <div class="pagination-modern">
                    <?php 
                    $pagination_params = [
                        'module' => 'resident', 
                        'show_archived' => $show_archived, 
                        'status_filter' => $status_filter
                    ];
                    if (!empty($search)) $pagination_params['search'] = $search;
                    
                    // Build pagination URL without page parameter
                    $pagination_params_without_page = $pagination_params;
                    unset($pagination_params_without_page['page']);
                    $base_url = $current_file . '?' . http_build_query($pagination_params_without_page) . '&page=';
                    ?>
                    <?php if ($page > 1): ?>
                        <a href="<?= $base_url . ($page - 1) ?>" class="pagination-btn"><i class="fas fa-chevron-left"></i> Previous</a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="pagination-btn active"><?= $i ?></span>
                        <?php else: ?>
                            <a href="<?= $base_url . $i ?>" class="pagination-btn"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <a href="<?= $base_url . ($page + 1) ?>" class="pagination-btn">Next <i class="fas fa-chevron-right"></i></a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="no-data-modern">
                <i class="fas fa-user-slash"></i>
                <p><?= !empty($search) ? 'No residents found matching "<strong>' . htmlspecialchars($search) . '</strong>"' : 'No residents registered yet. Click <strong>"Add New Resident"</strong> to get started.' ?></p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add/Edit Resident Modal -->
<div id="residentModal" class="community-modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title" id="modalTitle">Add New Resident</h3>
            <span class="close" onclick="closeModal()">&times;</span>
        </div>
        <div class="modal-body">
            <form id="residentForm" method="POST" action="<?= $current_file ?>">
                <input type="hidden" name="module" value="resident">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="resident_id" id="residentId" value="">
                <?= TokenHelper::generateHiddenFields('resident_form') ?>
                
                <div class="form-section">
                    <h4><i class="fas fa-user"></i> Personal Information</h4>
                    <div class="form-grid">
                        <div class="form-group"><label class="form-label">First Name<span class="required">*</span></label><input type="text" name="first_name" id="firstName" class="form-control" required></div>
                        <div class="form-group"><label class="form-label">Middle Name</label><input type="text" name="middle_name" id="middleName" class="form-control"></div>
                        <div class="form-group"><label class="form-label">Last Name<span class="required">*</span></label><input type="text" name="last_name" id="lastName" class="form-control" required></div>
                        <div class="form-group"><label class="form-label">Suffix</label><input type="text" name="suffix" id="suffix" class="form-control" placeholder="Jr., Sr., III"></div>
                        <div class="form-group"><label class="form-label">Gender<span class="required">*</span></label><select name="gender" id="gender" class="form-control" required><option value="">Select</option><option value="Male">Male</option><option value="Female">Female</option></select></div>
                        <div class="form-group"><label class="form-label">Date of Birth<span class="required">*</span></label><input type="date" name="dob" id="dob" class="form-control" required></div>
                        <div class="form-group"><label class="form-label">Birthplace</label><input type="text" name="birthplace" id="birthplace" class="form-control"></div>
                        <div class="form-group"><label class="form-label">Civil Status</label><select name="civil_status" id="civilStatus" class="form-control"><option value="">Select</option><option value="Single">Single</option><option value="Married">Married</option><option value="Widowed">Widowed</option><option value="Divorced">Divorced</option><option value="Separated">Separated</option></select></div>
                        <div class="form-group"><label class="form-label">Religion</label><input type="text" name="religion" id="religion" class="form-control"></div>
                        <div class="form-group"><label class="form-label">Nationality</label><input type="text" name="nationality" id="nationality" class="form-control" value="Filipino"></div>
                    </div>
                </div>

                <div class="form-section">
                    <h4><i class="fas fa-tags"></i> Status Information</h4>
                    <div class="form-grid">
                        <div class="form-group"><label class="form-label">PWD</label><select name="pwd" id="pwd" class="form-control"><option value="No">No</option><option value="Yes">Yes</option></select></div>
                        <div class="form-group"><label class="form-label">Single Parent</label><select name="single_parent" id="singleParent" class="form-control"><option value="No">No</option><option value="Yes">Yes</option></select></div>
                        <div class="form-group"><label class="form-label">Senior Citizen</label><select name="is_senior" id="isSenior" class="form-control"><option value="No">No</option><option value="Yes">Yes</option></select></div>
                        <div class="form-group"><label class="form-label">Registered Voter</label><select name="is_voter" id="isVoter" class="form-control"><option value="No">No</option><option value="Yes">Yes</option></select></div>
                        <div class="form-group"><label class="form-label">Voter Status</label><select name="voter_status" id="voterStatus" class="form-control"><option value="">Select</option><option value="Active">Active</option><option value="Inactive">Inactive</option></select></div>
                        <div class="form-group"><label class="form-label">Occupation</label><input type="text" name="occupation" id="occupation" class="form-control"></div>
                        <div class="form-group"><label class="form-label">Educational Attainment</label><select name="educational_attainment" id="educationalAttainment" class="form-control"><option value="">Select</option><option value="No Formal Education">No Formal Education</option><option value="Elementary Level">Elementary Level</option><option value="Elementary Graduate">Elementary Graduate</option><option value="High School Level">High School Level</option><option value="High School Graduate">High School Graduate</option><option value="College Level">College Level</option><option value="College Graduate">College Graduate</option><option value="Post Graduate">Post Graduate</option></select></div>
                        <div class="form-group"><label class="form-label">Monthly Income</label><input type="text" name="income" id="income" class="form-control" placeholder="e.g., 15000"></div>
                    </div>
                </div>

                <div class="form-section">
                    <h4><i class="fas fa-map-marker-alt"></i> Address Information</h4>
                    <div class="form-grid">
                        <div class="form-group"><label class="form-label">House/Block/Lot Number</label><input type="text" name="house_number" id="houseNumber" class="form-control"></div>
                        <div class="form-group"><label class="form-label">Street/Sitio</label><input type="text" name="street" id="street" class="form-control"></div>
                        <div class="form-group"><label class="form-label">Barangay</label><input type="text" name="barangay" id="barangay" class="form-control" value="Abugon"></div>
                        <div class="form-group"><label class="form-label">Purok</label><input type="text" name="purok" id="purok" class="form-control"></div>
                        <div class="form-group"><label class="form-label">Municipality</label><input type="text" name="municipality" id="municipality" class="form-control" value="Sibonga"></div>
                        <div class="form-group"><label class="form-label">ZIP Code</label><input type="text" name="zip" id="zip" class="form-control" value="6020"></div>
                        <div class="form-group full-width"><label class="form-label">Complete Address</label><input type="text" name="address" id="address" class="form-control" placeholder="Complete Address"></div>
                    </div>
                </div>

                <div class="form-section">
                    <h4><i class="fas fa-phone"></i> Contact Information</h4>
                    <div class="form-grid">
                        <div class="form-group"><label class="form-label">Contact Number</label><input type="text" name="contact_number" id="contactNumber" class="form-control"></div>
                        <div class="form-group"><label class="form-label">Email Address</label><input type="email" name="email" id="email" class="form-control"></div>
                    </div>
                </div>

                <div class="form-section">
                    <h4><i class="fas fa-users"></i> Family Background</h4>
                    <div class="form-grid">
                        <div class="form-group"><label class="form-label">Father's Name</label><input type="text" name="father_name" id="fatherName" class="form-control"></div>
                        <div class="form-group"><label class="form-label">Mother's Name</label><input type="text" name="mother_name" id="motherName" class="form-control"></div>
                        <div class="form-group"><label class="form-label">Guardian's Name</label><input type="text" name="guardian_name" id="guardianName" class="form-control"></div>
                        <div class="form-group"><label class="form-label">Guardian's Contact</label><input type="text" name="guardian_contact" id="guardianContact" class="form-control"></div>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-warning" onclick="closeModal()"><i class="fas fa-times"></i> Cancel</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Save Resident Profile</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Resident Modal -->
<div id="viewResidentModal" class="community-modal" style="display:none;">
    <div class="modal-content" style="max-width: 700px;">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-user"></i> Resident Profile Details</h3>
            <span class="close" onclick="closeViewModal()">&times;</span>
        </div>
        <div class="modal-body">
            <div id="viewContent"></div>
            <div class="view-actions">
                <button type="button" class="btn btn-secondary" onclick="closeViewModal()"><i class="fas fa-times"></i> Close</button>
                <button type="button" class="btn btn-primary" id="printFromViewBtn"><i class="fas fa-id-card"></i> Print ID Card</button>
            </div>
        </div>
    </div>
</div>

<!-- Print ID Card Modal -->
<div id="printIdCardModal" class="community-modal" style="display:none;">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-id-card"></i> Barangay Resident ID Card</h3>
            <span class="close" onclick="closePrintModal()">&times;</span>
        </div>
        <div class="modal-body">
            <div id="idCardContent" style="background: white; padding: 20px;"></div>
            <div style="margin-top: 20px; text-align: center;">
                <button type="button" class="btn btn-secondary" onclick="closePrintModal()"><i class="fas fa-times"></i> Close</button>
                <button type="button" class="btn btn-primary" onclick="printIdCard()"><i class="fas fa-print"></i> Print</button>
            </div>
        </div>
    </div>
</div>

<script>
// Get the current filename from PHP
const currentFile = '<?= $current_file ?>';

// Store residents data
const communityResidents = <?= json_encode($residents) ?>;
let currentViewResident = null;

function getFullName(r) {
    let name = r.first_name;
    if (r.middle_name) name += ' ' + r.middle_name;
    name += ' ' + r.last_name;
    if (r.suffix) name += ' ' + r.suffix;
    return name;
}

function calculateAge(dob) {
    if (!dob) return 'N/A';
    const birthDate = new Date(dob);
    const today = new Date();
    let age = today.getFullYear() - birthDate.getFullYear();
    const monthDiff = today.getMonth() - birthDate.getMonth();
    if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) age--;
    return age;
}

function formatDate(dateString) {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
}

function openModal() {
    document.getElementById('residentModal').style.display = 'block';
    document.getElementById('modalTitle').textContent = 'Add New Resident';
    document.getElementById('formAction').value = 'add';
    document.getElementById('residentId').value = '';
    document.getElementById('residentForm').reset();
    document.getElementById('barangay').value = 'Abugon';
    document.getElementById('nationality').value = 'Filipino';
    document.getElementById('municipality').value = 'Sibonga';
    document.getElementById('zip').value = '6020';
}

function closeModal() {
    document.getElementById('residentModal').style.display = 'none';
}

function closeViewModal() {
    document.getElementById('viewResidentModal').style.display = 'none';
    currentViewResident = null;
}

function closePrintModal() {
    document.getElementById('printIdCardModal').style.display = 'none';
}

function editResident(id) {
    const resident = communityResidents.find(r => r.resident_id == id);
    if (resident) {
        document.getElementById('residentModal').style.display = 'block';
        document.getElementById('modalTitle').textContent = 'Edit Resident Profile';
        document.getElementById('formAction').value = 'edit';
        document.getElementById('residentId').value = id;
        
        document.getElementById('firstName').value = resident.first_name || '';
        document.getElementById('middleName').value = resident.middle_name || '';
        document.getElementById('lastName').value = resident.last_name || '';
        document.getElementById('suffix').value = resident.suffix || '';
        document.getElementById('gender').value = resident.gender || '';
        document.getElementById('dob').value = resident.dob || '';
        document.getElementById('birthplace').value = resident.birthplace || '';
        document.getElementById('civilStatus').value = resident.civil_status || '';
        document.getElementById('religion').value = resident.religion || '';
        document.getElementById('nationality').value = resident.nationality || 'Filipino';
        document.getElementById('income').value = resident.income || '';
        document.getElementById('pwd').value = resident.pwd || 'No';
        document.getElementById('singleParent').value = resident.single_parent || 'No';
        document.getElementById('isSenior').value = resident.is_senior || 'No';
        document.getElementById('isVoter').value = resident.is_voter || 'No';
        document.getElementById('voterStatus').value = resident.voter_status || '';
        document.getElementById('occupation').value = resident.occupation || '';
        document.getElementById('educationalAttainment').value = resident.educational_attainment || '';
        document.getElementById('houseNumber').value = resident.house_number || '';
        document.getElementById('street').value = resident.street || '';
        document.getElementById('address').value = resident.address || '';
        document.getElementById('municipality').value = resident.municipality || 'Sibonga';
        document.getElementById('zip').value = resident.zip || '6020';
        document.getElementById('barangay').value = resident.barangay || 'Abugon';
        document.getElementById('purok').value = resident.purok || '';
        document.getElementById('contactNumber').value = resident.contact_number || '';
        document.getElementById('email').value = resident.email || '';
        document.getElementById('fatherName').value = resident.father_name || '';
        document.getElementById('motherName').value = resident.mother_name || '';
        document.getElementById('guardianName').value = resident.guardian_name || '';
        document.getElementById('guardianContact').value = resident.guardian_contact || '';
    }
}

function viewResident(id) {
    const resident = communityResidents.find(r => r.resident_id == id);
    if (resident) {
        currentViewResident = resident;
        
        let tagsHtml = '';
        if (resident.is_senior === 'Yes') tagsHtml += '<span class="tag-badge tag-senior"><i class="fas fa-user-graduate"></i> Senior</span> ';
        if (resident.pwd === 'Yes') tagsHtml += '<span class="tag-badge tag-pwd"><i class="fas fa-wheelchair"></i> PWD</span> ';
        if (resident.is_voter === 'Yes') tagsHtml += '<span class="tag-badge tag-voter"><i class="fas fa-check-circle"></i> Voter</span> ';
        if (resident.single_parent === 'Yes') tagsHtml += '<span class="tag-badge tag-single-parent"><i class="fas fa-hand-holding-heart"></i> Single Parent</span> ';
        
        const html = `
            <div class="view-details-container">
                <div class="view-section" style="background: linear-gradient(135deg, #1e3c72, #2a5298); color: white; text-align: center;">
                    <h4 style="color: white;"><i class="fas fa-id-card"></i> Resident ID</h4>
                    <div style="font-size: 28px; font-weight: bold; font-family: monospace;">${resident.resident_id_number || 'N/A'}</div>
                </div>
                <div class="view-section">
                    <h4><i class="fas fa-user"></i> Basic Information</h4>
                    <div class="view-grid">
                        <div class="view-item"><label class="view-label">Full Name:</label><span class="view-value">${getFullName(resident)}</span></div>
                        <div class="view-item"><label class="view-label">Gender:</label><span class="view-value">${resident.gender || 'N/A'}</span></div>
                        <div class="view-item"><label class="view-label">Age:</label><span class="view-value">${calculateAge(resident.dob)}</span></div>
                        <div class="view-item"><label class="view-label">Date of Birth:</label><span class="view-value">${formatDate(resident.dob)}</span></div>
                        <div class="view-item"><label class="view-label">Birth Place:</label><span class="view-value">${resident.birthplace || 'N/A'}</span></div>
                        <div class="view-item"><label class="view-label">Civil Status:</label><span class="view-value">${resident.civil_status || 'N/A'}</span></div>
                    </div>
                </div>
                <div class="view-section">
                    <h4><i class="fas fa-tags"></i> Status Tags</h4>
                    <div style="text-align: center;">${tagsHtml || 'No special tags'}</div>
                    <div class="view-grid" style="margin-top: 15px;">
                        <div class="view-item"><label class="view-label">Occupation:</label><span class="view-value">${resident.occupation || 'N/A'}</span></div>
                        <div class="view-item"><label class="view-label">Educational Attainment:</label><span class="view-value">${resident.educational_attainment || 'N/A'}</span></div>
                        <div class="view-item"><label class="view-label">Voter Status:</label><span class="view-value">${resident.voter_status || 'N/A'}</span></div>
                        <div class="view-item"><label class="view-label">Income:</label><span class="view-value">${resident.income || 'N/A'}</span></div>
                    </div>
                </div>
                <div class="view-section">
                    <h4><i class="fas fa-map-marker-alt"></i> Address</h4>
                    <div class="view-grid">
                        <div class="view-item view-item-full"><label class="view-label">Complete Address:</label><span class="view-value">${resident.address || 'N/A'}</span></div>
                        <div class="view-item"><label class="view-label">Barangay:</label><span class="view-value">${resident.barangay || 'N/A'}</span></div>
                        <div class="view-item"><label class="view-label">Purok:</label><span class="view-value">${resident.purok || 'N/A'}</span></div>
                        <div class="view-item"><label class="view-label">Municipality:</label><span class="view-value">${resident.municipality || 'N/A'}</span></div>
                    </div>
                </div>
                <div class="view-section">
                    <h4><i class="fas fa-phone"></i> Contact</h4>
                    <div class="view-grid">
                        <div class="view-item"><label class="view-label">Contact Number:</label><span class="view-value">${resident.contact_number || 'N/A'}</span></div>
                        <div class="view-item"><label class="view-label">Email:</label><span class="view-value">${resident.email || 'N/A'}</span></div>
                    </div>
                </div>
            </div>
        `;
        
        document.getElementById('viewContent').innerHTML = html;
        document.getElementById('viewResidentModal').style.display = 'block';
    }
}

function showIdCard(id) {
    const resident = communityResidents.find(r => r.resident_id == id);
    if (resident) {
        const fullName = getFullName(resident);
        const tags = [];
        if (resident.is_senior === 'Yes') tags.push('<span style="background:#fce7f3; color:#be185d; padding:3px 10px; border-radius:20px; font-size:11px; margin:2px;"><i class="fas fa-user-graduate"></i> Senior</span>');
        if (resident.pwd === 'Yes') tags.push('<span style="background:#dbeafe; color:#1e40af; padding:3px 10px; border-radius:20px; font-size:11px; margin:2px;"><i class="fas fa-wheelchair"></i> PWD</span>');
        if (resident.is_voter === 'Yes') tags.push('<span style="background:#d1fae5; color:#065f46; padding:3px 10px; border-radius:20px; font-size:11px; margin:2px;"><i class="fas fa-check-circle"></i> Voter</span>');
        
        const html = `
            <div style="border: 2px solid #1e3c72; border-radius: 15px; padding: 20px; max-width: 380px; margin: 0 auto;">
                <div style="text-align: center; border-bottom: 2px solid #1e3c72; padding-bottom: 15px;">
                    <h3 style="color: #1e3c72; margin: 0;">Republic of the Philippines</h3>
                    <h4 style="color: #2a5298; margin: 5px 0;">Barangay Abugon</h4>
                    <p style="margin: 0; font-size: 12px;">Sibonga, Cebu</p>
                </div>
                <div style="text-align: center; margin: 15px 0;">
                    <div style="background: linear-gradient(135deg, #1e3c72, #2a5298); color: white; padding: 8px; border-radius: 8px;">
                        <strong>RESIDENT IDENTIFICATION CARD</strong>
                    </div>
                </div>
                <div style="margin-bottom: 15px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px;"><strong>ID Number:</strong> <span style="font-family: monospace; font-weight: bold;">${resident.resident_id_number || 'N/A'}</span></div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px;"><strong>Full Name:</strong> ${fullName}</div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px;"><strong>Age/Gender:</strong> ${calculateAge(resident.dob)} / ${resident.gender || 'N/A'}</div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px;"><strong>Address:</strong> ${resident.address || 'N/A'}</div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px;"><strong>Barangay:</strong> ${resident.barangay || 'Abugon'}</div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px;"><strong>Purok:</strong> ${resident.purok || 'N/A'}</div>
                </div>
                ${tags.length ? `<div style="text-align: center; margin-top: 15px; padding-top: 10px; border-top: 1px dashed #ccc;">${tags.join(' ')}</div>` : ''}
                <div style="text-align: center; margin-top: 15px; font-size: 10px; color: #666;">
                    <p>Date Issued: ${new Date().toLocaleDateString()}</p>
                </div>
            </div>
        `;
        
        document.getElementById('idCardContent').innerHTML = html;
        document.getElementById('printIdCardModal').style.display = 'block';
    }
}

function printIdCard() {
    const style = document.createElement('style');
    style.innerHTML = '@media print { body * { visibility: hidden; } #idCardContent, #idCardContent * { visibility: visible; } #idCardContent { position: absolute; left: 0; top: 0; width: 100%; } }';
    document.head.appendChild(style);
    window.print();
    setTimeout(() => { document.head.removeChild(style); }, 100);
    setTimeout(() => { closePrintModal(); }, 500);
}

function archiveResident(id, name) {
    if (confirm('Archive resident profile "' + name + '"? This can be restored later.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = currentFile;
        form.style.display = 'none';
        
        const actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'archive';
        form.appendChild(actionInput);
        
        const idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.name = 'resident_id';
        idInput.value = id;
        form.appendChild(idInput);
        
        const moduleInput = document.createElement('input');
        moduleInput.type = 'hidden';
        moduleInput.name = 'module';
        moduleInput.value = 'resident';
        form.appendChild(moduleInput);
        
        document.body.appendChild(form);
        form.submit();
    }
}

function restoreResident(id, name) {
    if (confirm('Restore resident profile "' + name + '"? This will become active again.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = currentFile;
        form.style.display = 'none';
        
        const actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'restore';
        form.appendChild(actionInput);
        
        const idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.name = 'resident_id';
        idInput.value = id;
        form.appendChild(idInput);
        
        const moduleInput = document.createElement('input');
        moduleInput.type = 'hidden';
        moduleInput.name = 'module';
        moduleInput.value = 'resident';
        form.appendChild(moduleInput);
        
        document.body.appendChild(form);
        form.submit();
    }
}

// Event Listeners
document.addEventListener('DOMContentLoaded', function() {
    // Add resident button
    const addBtn = document.getElementById('addResidentBtn');
    if (addBtn) {
        addBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            openModal();
        });
    }
    
    // Edit buttons
    document.querySelectorAll('.action-btn.edit').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            editResident(this.getAttribute('data-id'));
        });
    });
    
    // View buttons
    document.querySelectorAll('.action-btn.view').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            viewResident(this.getAttribute('data-id'));
        });
    });
    
    // ID Card buttons
    document.querySelectorAll('.action-btn.id-card').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            showIdCard(this.getAttribute('data-id'));
        });
    });
    
    // Archive buttons
    document.querySelectorAll('.action-btn.archive').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            archiveResident(this.getAttribute('data-id'), this.getAttribute('data-name'));
        });
    });
    
    // Restore buttons
    document.querySelectorAll('.action-btn.restore').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            restoreResident(this.getAttribute('data-id'), this.getAttribute('data-name'));
        });
    });
    
    // Close modals when clicking outside
    window.addEventListener('click', function(e) {
        if (e.target.classList.contains('community-modal')) {
            e.target.style.display = 'none';
        }
    });
    
    // Print button in view modal
    const printFromViewBtn = document.getElementById('printFromViewBtn');
    if (printFromViewBtn) {
        printFromViewBtn.addEventListener('click', function() {
            if (currentViewResident) {
                showIdCard(currentViewResident.resident_id);
                closeViewModal();
            }
        });
    }
});

<?php if (isset($_GET['edit']) && $editResident): ?>
setTimeout(function() { editResident(<?= $_GET['edit'] ?>); }, 100);
<?php endif; ?>
</script>