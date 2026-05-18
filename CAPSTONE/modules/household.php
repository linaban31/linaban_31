<?php
// Make $pdo available in this scope
global $pdo;

// Ensure session is started so we can use flash messages
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// ============================================
// AJAX HANDLER - MUST BE BEFORE ANY HTML OUTPUT
// ============================================
if (isset($_GET['get_members']) && isset($_GET['id'])) {
    header('Content-Type: application/json');
    try {
        $memberId = $_GET['id'];
        $stmt = $pdo->prepare("
            SELECT resident_id, CONCAT(first_name, ' ', COALESCE(middle_name, ''), ' ', last_name) as full_name,
                   gender, dob, civil_status, contact_number, occupation, relationship_to_head,
                   TIMESTAMPDIFF(YEAR, dob, CURDATE()) as age_calc
            FROM residents 
            WHERE household_id = ?
            ORDER BY FIELD(relationship_to_head, 'Head', 'Spouse', 'Parent', 'Child', 'Other'), TIMESTAMPDIFF(YEAR, dob, CURDATE()) DESC
        ");
        $stmt->execute([$memberId]);
        $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'members' => $members]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}
// ============================================
// END AJAX HANDLER
// ============================================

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
                    // Add new family/household
                    $stmt = $pdo->prepare("
                        INSERT INTO households (
                            household_head_id, household_number, address, purok, barangay, municipality, zip,
                            house_type, electricity, water_source, toilet_facility, garbage_disposal,
                            monthly_income, status, family_name, family_origin, registration_date
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    
                    $registration_date = $_POST['registration_date'] ?: date('Y-m-d');
                    $household_number = $_POST['household_number'] ?: 'HH-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
                    
                    $stmt->execute([
                        $_POST['household_head_id'] ?: null, 
                        $household_number, 
                        $_POST['address'],
                        $_POST['purok'], 
                        $_POST['barangay'], 
                        $_POST['municipality'], 
                        $_POST['zip'],
                        $_POST['house_type'], 
                        $_POST['electricity'], 
                        $_POST['water_source'],
                        $_POST['toilet_facility'], 
                        $_POST['garbage_disposal'], 
                        $_POST['monthly_income'], 
                        'active',
                        $_POST['family_name'],
                        $_POST['family_origin'],
                        $registration_date
                    ]);
                    
                    $household_id = $pdo->lastInsertId();
                    
                    // Update household head's household_id if selected
                    if (!empty($_POST['household_head_id'])) {
                        $updateHead = $pdo->prepare("UPDATE residents SET household_id = ?, relationship_to_head = 'Head' WHERE resident_id = ?");
                        $updateHead->execute([$household_id, $_POST['household_head_id']]);
                    }
                    
                    $_SESSION['household_flash'] = ['type' => 'success', 'message' => "Family registered successfully!"];
                    $redirectParams = ['module' => 'household'];
                    if (isset($_GET['status'])) $redirectParams['status'] = $_GET['status'];
                    if (isset($_GET['search'])) $redirectParams['search'] = $_GET['search'];
                    if (isset($_GET['page'])) $redirectParams['page'] = $_GET['page'];
                    header('Location: ?' . http_build_query($redirectParams));
                    exit;
                    break;
                    
                case 'edit':
                    // Update family/household
                    $stmt = $pdo->prepare("
                        UPDATE households SET
                            household_head_id = ?, household_number = ?, address = ?, purok = ?,
                            barangay = ?, municipality = ?, zip = ?, house_type = ?, electricity = ?,
                            water_source = ?, toilet_facility = ?, garbage_disposal = ?, monthly_income = ?,
                            family_name = ?, family_origin = ?, registration_date = ?
                        WHERE household_id = ?
                    ");
                    
                    $stmt->execute([
                        $_POST['household_head_id'] ?: null, 
                        $_POST['household_number'], 
                        $_POST['address'],
                        $_POST['purok'], 
                        $_POST['barangay'], 
                        $_POST['municipality'], 
                        $_POST['zip'],
                        $_POST['house_type'], 
                        $_POST['electricity'], 
                        $_POST['water_source'],
                        $_POST['toilet_facility'], 
                        $_POST['garbage_disposal'], 
                        $_POST['monthly_income'],
                        $_POST['family_name'],
                        $_POST['family_origin'],
                        $_POST['registration_date'],
                        $_POST['household_id']
                    ]);
                    
                    $_SESSION['household_flash'] = ['type' => 'success', 'message' => "Family information updated successfully!"];
                    $redirectParams = ['module' => 'household'];
                    if (isset($_GET['status'])) $redirectParams['status'] = $_GET['status'];
                    if (isset($_GET['search'])) $redirectParams['search'] = $_GET['search'];
                    if (isset($_GET['page'])) $redirectParams['page'] = $_GET['page'];
                    header('Location: ?' . http_build_query($redirectParams));
                    exit;
                    break;
                    
                case 'archive':
                    // Archive family (set residents' household_id to null first)
                    $updateResidents = $pdo->prepare("UPDATE residents SET household_id = NULL, relationship_to_head = NULL WHERE household_id = ?");
                    $updateResidents->execute([$_POST['household_id']]);
                    
                    $stmt = $pdo->prepare("UPDATE households SET archived_at = NOW(), archived_by = ? WHERE household_id = ?");
                    $stmt->execute([
                        $_SESSION['username'] ?? 'System',
                        $_POST['household_id']
                    ]);
                    $_SESSION['household_flash'] = ['type' => 'success', 'message' => "Family archived successfully!"];
                    $redirectParams = ['module' => 'household'];
                    if (isset($_GET['status'])) $redirectParams['status'] = $_GET['status'];
                    if (isset($_GET['search'])) $redirectParams['search'] = $_GET['search'];
                    if (isset($_GET['page'])) $redirectParams['page'] = $_GET['page'];
                    header('Location: ?' . http_build_query($redirectParams));
                    exit;
                    break;
                    
                case 'restore':
                    // Restore archived family
                    $stmt = $pdo->prepare("UPDATE households SET archived_at = NULL, archived_by = NULL WHERE household_id = ?");
                    $stmt->execute([$_POST['household_id']]);
                    $_SESSION['household_flash'] = ['type' => 'success', 'message' => "Family restored successfully!"];
                    $redirectParams = ['module' => 'household'];
                    if (isset($_GET['status'])) $redirectParams['status'] = $_GET['status'];
                    if (isset($_GET['search'])) $redirectParams['search'] = $_GET['search'];
                    if (isset($_GET['page'])) $redirectParams['page'] = $_GET['page'];
                    header('Location: ?' . http_build_query($redirectParams));
                    exit;
                    break;
                    
                case 'assign_member':
                    // Assign resident to family with relationship
                    $stmt = $pdo->prepare("UPDATE residents SET household_id = ?, relationship_to_head = ? WHERE resident_id = ?");
                    $stmt->execute([$_POST['household_id'], $_POST['relationship'], $_POST['resident_id']]);
                    
                    $_SESSION['household_flash'] = ['type' => 'success', 'message' => "Family member added successfully!"];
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
                    // Remove resident from family
                    $stmt = $pdo->prepare("UPDATE residents SET household_id = NULL, relationship_to_head = NULL WHERE resident_id = ?");
                    $stmt->execute([$_POST['resident_id']]);
                    
                    $_SESSION['household_flash'] = ['type' => 'success', 'message' => "Family member removed successfully!"];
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
                    
                case 'update_head':
                    // Change household head
                    $old_head_id = $_POST['old_head_id'];
                    $new_head_id = $_POST['new_head_id'];
                    $household_id = $_POST['household_id'];
                    
                    // Remove head status from old head
                    if ($old_head_id) {
                        $updateOld = $pdo->prepare("UPDATE residents SET relationship_to_head = NULL WHERE resident_id = ?");
                        $updateOld->execute([$old_head_id]);
                    }
                    
                    // Set new head
                    $updateNew = $pdo->prepare("UPDATE residents SET relationship_to_head = 'Head' WHERE resident_id = ?");
                    $updateNew->execute([$new_head_id]);
                    
                    // Update household record
                    $updateHousehold = $pdo->prepare("UPDATE households SET household_head_id = ? WHERE household_id = ?");
                    $updateHousehold->execute([$new_head_id, $household_id]);
                    
                    $_SESSION['household_flash'] = ['type' => 'success', 'message' => "Household head updated successfully!"];
                    $redirectParams = ['module' => 'household', 'view' => $household_id];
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
    $whereClause = "WHERE 1=1";
}

if (!empty($search)) {
    $whereClause .= " AND (h.household_number LIKE ? OR h.family_name LIKE ? OR h.address LIKE ? OR CONCAT(r.first_name, ' ', COALESCE(r.middle_name, ''), ' ', r.last_name) LIKE ?)";
    $params = ["%$search%", "%$search%", "%$search%", "%$search%"];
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
           (SELECT COUNT(*) FROM residents WHERE household_id = h.household_id AND TIMESTAMPDIFF(YEAR, dob, CURDATE()) < 18) as child_count,
           (SELECT COUNT(*) FROM residents WHERE household_id = h.household_id AND TIMESTAMPDIFF(YEAR, dob, CURDATE()) >= 60) as senior_count,
           h.archived_at,
           h.archived_by
    FROM households h 
    LEFT JOIN residents r ON h.household_head_id = r.resident_id 
    $whereClause 
    ORDER BY " . ($status_filter === 'archived' ? 'h.archived_at DESC' : 'h.family_name, h.household_number') . "
    LIMIT $limit OFFSET $offset
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$families = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all residents for dropdown
$residentsStmt = $pdo->query("
    SELECT resident_id, CONCAT(first_name, ' ', COALESCE(middle_name, ''), ' ', last_name) as full_name,
           TIMESTAMPDIFF(YEAR, dob, CURDATE()) as age, gender, civil_status
    FROM residents 
    WHERE household_id IS NULL OR household_id = ''
    ORDER BY last_name, first_name
");
$unassignedResidents = $residentsStmt->fetchAll(PDO::FETCH_ASSOC);

// Get all residents for dropdown including assigned ones
$allResidentsStmt = $pdo->query("
    SELECT resident_id, CONCAT(first_name, ' ', COALESCE(middle_name, ''), ' ', last_name) as full_name,
           TIMESTAMPDIFF(YEAR, dob, CURDATE()) as age, gender, civil_status
    FROM residents 
    ORDER BY last_name, first_name
");
$allResidents = $allResidentsStmt->fetchAll(PDO::FETCH_ASSOC);

// Get family for editing if requested
$editFamily = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM households WHERE household_id = ?");
    $stmt->execute([$_GET['edit']]);
    $editFamily = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get family members if viewing details
$familyMembers = [];
$familyInfo = null;
if (isset($_GET['view'])) {
    $stmt = $pdo->prepare("
        SELECT resident_id, CONCAT(first_name, ' ', COALESCE(middle_name, ''), ' ', last_name) as full_name,
               gender, dob, civil_status, contact_number, occupation, relationship_to_head,
               TIMESTAMPDIFF(YEAR, dob, CURDATE()) as age_calc
        FROM residents 
        WHERE household_id = ?
        ORDER BY FIELD(relationship_to_head, 'Head', 'Spouse', 'Parent', 'Child', 'Other'), TIMESTAMPDIFF(YEAR, dob, CURDATE()) DESC
    ");
    $stmt->execute([$_GET['view']]);
    $familyMembers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get family details
    $familyDetails = $pdo->prepare("
        SELECT h.*, CONCAT(r.first_name, ' ', COALESCE(r.middle_name, ''), ' ', r.last_name) as household_head_name
        FROM households h 
        LEFT JOIN residents r ON h.household_head_id = r.resident_id 
        WHERE h.household_id = ?
    ");
    $familyDetails->execute([$_GET['view']]);
    $familyInfo = $familyDetails->fetch(PDO::FETCH_ASSOC);
}

// Get counts for stats
$activeCount = $pdo->query("SELECT COUNT(*) FROM households WHERE archived_at IS NULL")->fetchColumn();
$archivedCount = $pdo->query("SELECT COUNT(*) FROM households WHERE archived_at IS NOT NULL")->fetchColumn();
$totalFamilyMembers = $pdo->query("SELECT COUNT(*) FROM residents WHERE household_id IS NOT NULL AND household_id != ''")->fetchColumn();
?>

<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* ============================================ */
        /* FAMILY REGISTRY MODULE - MODERN REDESIGN     */
        /* ============================================ */
        
        :root {
            --primary-gradient: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            --success-gradient: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
            --danger-gradient: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            --warning-gradient: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            --info-gradient: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            --family-gradient: linear-gradient(135deg, #8e44ad 0%, #9b59b6 100%);
            --card-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
            --hover-shadow: 0 20px 40px rgba(0, 0, 0, 0.12);
            --border-radius: 20px;
            --border-radius-sm: 12px;
        }
        
        .family-header-modern {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .family-title-modern {
            font-size: 28px;
            font-weight: 700;
            background: var(--family-gradient);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .family-stats-modern {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .stat-card-modern {
            background: white;
            border-radius: var(--border-radius-sm);
            padding: 15px 25px;
            display: flex;
            align-items: center;
            gap: 15px;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card-modern::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--family-gradient);
        }
        
        .stat-card-modern:hover {
            transform: translateY(-3px);
            box-shadow: var(--hover-shadow);
        }
        
        .stat-icon-modern {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }
        
        .stat-icon-modern.total { background: var(--family-gradient); }
        .stat-icon-modern.active { background: var(--success-gradient); }
        .stat-icon-modern.archived { background: var(--warning-gradient); }
        .stat-icon-modern.members { background: var(--info-gradient); }
        
        .stat-info-modern {
            text-align: right;
        }
        
        .stat-number-modern {
            font-size: 28px;
            font-weight: 800;
            color: #1e293b;
            line-height: 1;
        }
        
        .stat-label-modern {
            font-size: 12px;
            color: #64748b;
            font-weight: 500;
            margin-top: 5px;
        }
        
        .search-bar-modern {
            background: white;
            border-radius: var(--border-radius);
            padding: 20px 25px;
            margin-bottom: 30px;
            box-shadow: var(--card-shadow);
        }
        
        .search-form-modern {
            display: flex;
            gap: 15px;
            align-items: flex-end;
            flex-wrap: wrap;
        }
        
        .filter-group-modern {
            flex: 1;
            min-width: 180px;
        }
        
        .filter-label-modern {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #64748b;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .select-modern {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: var(--border-radius-sm);
            font-size: 14px;
            background: white;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .select-modern:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }
        
        .search-input-group-modern {
            flex: 2;
            min-width: 250px;
        }
        
        .search-input-wrapper {
            display: flex;
            gap: 10px;
        }
        
        .search-input-modern {
            flex: 1;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: var(--border-radius-sm);
            font-size: 14px;
            transition: all 0.3s ease;
        }
        
        .search-input-modern:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }
        
        .btn-modern {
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
        
        .btn-primary-modern {
            background: var(--primary-gradient);
            color: white;
        }
        
        .btn-primary-modern:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(52, 152, 219, 0.3);
        }
        
        .btn-success-modern {
            background: var(--success-gradient);
            color: white;
        }
        
        .btn-success-modern:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(46, 204, 113, 0.3);
        }
        
        .btn-outline-modern {
            background: transparent;
            border: 2px solid #e2e8f0;
            color: #64748b;
        }
        
        .btn-outline-modern:hover {
            border-color: #3498db;
            color: #3498db;
            transform: translateY(-2px);
        }
        
        .table-container-modern {
            background: white;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--card-shadow);
        }
        
        .table-modern {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table-modern thead {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        }
        
        .table-modern th {
            padding: 16px 15px;
            text-align: left;
            font-weight: 600;
            font-size: 13px;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .table-modern td {
            padding: 15px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 14px;
            color: #334155;
        }
        
        .table-modern tbody tr:hover {
            background: #f8fafc;
        }
        
        .table-modern tbody tr.archived-row {
            background: #fefce8;
            opacity: 0.85;
        }
        
        .relationship-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
        
        .relationship-badge.head { background: #d4edda; color: #155724; }
        .relationship-badge.spouse { background: #cce5ff; color: #004085; }
        .relationship-badge.child { background: #fff3cd; color: #856404; }
        .relationship-badge.parent { background: #d1ecf1; color: #0c5460; }
        
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
        
        .status-badge.active {
            background: #d4edda;
            color: #155724;
        }
        
        .status-badge.archived {
            background: #fff3cd;
            color: #856404;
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
            font-size: 12px;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .action-btn.view { background: #dbeafe; color: #2563eb; }
        .action-btn.print { background: #e0e7ff; color: #4f46e5; }
        .action-btn.edit { background: #fef3c7; color: #d97706; }
        .action-btn.archive { background: #fee2e2; color: #dc2626; }
        .action-btn.restore { background: #d1fae5; color: #059669; }
        .action-btn.members { background: #e0e7ff; color: #4f46e5; }
        
        .action-btn:hover {
            transform: translateY(-2px);
            filter: brightness(0.95);
        }
        
        .pagination-modern {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-top: 30px;
            flex-wrap: wrap;
        }
        
        .pagination-btn {
            padding: 8px 14px;
            border: 1px solid #e2e8f0;
            background: white;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            color: #475569;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .pagination-btn:hover {
            background: var(--family-gradient);
            color: white;
            border-color: transparent;
        }
        
        .pagination-btn.active {
            background: var(--family-gradient);
            color: white;
            border-color: transparent;
        }
        
        .pagination-info {
            text-align: center;
            margin-top: 15px;
            color: #64748b;
            font-size: 13px;
        }
        
        .alert-modern {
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
        
        .alert-success-modern {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }
        
        .alert-danger-modern {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }
        
        .no-data-modern {
            text-align: center;
            padding: 60px 20px;
            color: #94a3b8;
        }
        
        .no-data-modern i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }
        
        .family-details-modern {
            background: white;
            border-radius: var(--border-radius);
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: var(--card-shadow);
        }
        
        .details-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .details-header h3 {
            font-size: 20px;
            font-weight: 700;
            color: #1e293b;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .info-item {
            padding: 12px;
            background: #f8fafc;
            border-radius: 12px;
        }
        
        .info-label {
            font-size: 11px;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 5px;
        }
        
        .info-value {
            font-size: 15px;
            font-weight: 600;
            color: #1e293b;
        }
        
        .members-section {
            margin-top: 25px;
        }
        
        .members-section h4 {
            font-size: 18px;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .member-card {
            background: #f8fafc;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s ease;
        }
        
        .member-card:hover {
            transform: translateX(5px);
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .member-info {
            flex: 1;
        }
        
        .member-name {
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .member-details {
            font-size: 12px;
            color: #64748b;
        }
        
        .add-member-form {
            background: #f1f5f9;
            border-radius: 12px;
            padding: 20px;
            margin-top: 20px;
        }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            overflow-y: auto;
        }
        
        .modal-content {
            background-color: white;
            margin: 50px auto;
            padding: 0;
            border-radius: var(--border-radius);
            width: 90%;
            max-width: 800px;
            box-shadow: var(--hover-shadow);
            animation: slideIn 0.3s ease;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 25px;
            border-bottom: 2px solid #e2e8f0;
            background: var(--family-gradient);
            border-radius: var(--border-radius) var(--border-radius) 0 0;
            color: white;
        }
        
        .modal-header h3 {
            margin: 0;
            font-size: 20px;
        }
        
        .modal-header .close {
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            color: white;
            transition: all 0.3s ease;
        }
        
        .modal-header .close:hover {
            transform: scale(1.2);
        }
        
        .modal-body {
            padding: 25px;
        }
        
        .form-section {
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .form-section h4 {
            font-size: 16px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .form-section-icon {
            color: #3498db;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }
        
        .form-group {
            margin-bottom: 10px;
        }
        
        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #475569;
            margin-bottom: 5px;
        }
        
        .form-control {
            width: 100%;
            padding: 10px 12px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }
        
        .required {
            color: #e74c3c;
            margin-left: 4px;
        }
        
        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid #e2e8f0;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-success {
            background: var(--success-gradient);
            color: white;
        }
        
        .btn-warning {
            background: #fef3c7;
            color: #d97706;
        }
        
        @media (max-width: 768px) {
            .family-header-modern {
                flex-direction: column;
                align-items: stretch;
            }
            
            .family-stats-modern {
                justify-content: space-between;
            }
            
            .stat-card-modern {
                flex: 1;
                padding: 12px 15px;
            }
            
            .stat-icon-modern {
                width: 40px;
                height: 40px;
                font-size: 18px;
            }
            
            .stat-number-modern {
                font-size: 22px;
            }
            
            .search-form-modern {
                flex-direction: column;
            }
            
            .filter-group-modern,
            .search-input-group-modern {
                width: 100%;
            }
            
            .table-container-modern {
                overflow-x: auto;
            }
            
            .table-modern {
                min-width: 800px;
            }
            
            .member-card {
                flex-direction: column;
                text-align: center;
                gap: 10px;
            }
            
            .modal-content {
                margin: 20px auto;
                width: 95%;
            }
        }
        
        @media print {
            .no-print, .modal, .action-buttons, .btn-modern, .pagination-modern {
                display: none !important;
            }
        }
    </style>
</head>
<body>

<div class="family-header-modern">
    <h2 class="family-title-modern">
        <i class="fas fa-users"></i> Family and Household Registry
    </h2>
    <div class="family-stats-modern">
        <div class="stat-card-modern">
            <div class="stat-icon-modern total">
                <i class="fas fa-home"></i>
            </div>
            <div class="stat-info-modern">
                <div class="stat-number-modern"><?= number_format($totalRecords) ?></div>
                <div class="stat-label-modern">Total Families</div>
            </div>
        </div>
        <div class="stat-card-modern">
            <div class="stat-icon-modern members">
                <i class="fas fa-user-friends"></i>
            </div>
            <div class="stat-info-modern">
                <div class="stat-number-modern"><?= number_format($totalFamilyMembers) ?></div>
                <div class="stat-label-modern">Family Members</div>
            </div>
        </div>
        <div class="stat-card-modern">
            <div class="stat-icon-modern active">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-info-modern">
                <div class="stat-number-modern"><?= number_format($activeCount) ?></div>
                <div class="stat-label-modern">Active Families</div>
            </div>
        </div>
        <div class="stat-card-modern">
            <div class="stat-icon-modern archived">
                <i class="fas fa-archive"></i>
            </div>
            <div class="stat-info-modern">
                <div class="stat-number-modern"><?= number_format($archivedCount) ?></div>
                <div class="stat-label-modern">Archived</div>
            </div>
        </div>
    </div>
</div>

<?php if (isset($success_message)): ?>
    <div class="alert-modern alert-success-modern">
        <i class="fas fa-check-circle"></i>
        <?= htmlspecialchars($success_message) ?>
    </div>
<?php endif; ?>

<?php if (isset($error_message)): ?>
    <div class="alert-modern alert-danger-modern">
        <i class="fas fa-exclamation-triangle"></i>
        <?= htmlspecialchars($error_message) ?>
    </div>
<?php endif; ?>

<?php if (isset($_GET['view']) && $familyInfo): ?>
    <!-- Family Details View -->
    <div class="family-details-modern">
        <div class="details-header">
            <h3><i class="fas fa-info-circle"></i> Family: <?= htmlspecialchars($familyInfo['family_name'] ?: $familyInfo['household_number']) ?></h3>
            <div style="display: flex; gap: 10px;">
                <button class="btn-modern btn-primary-modern" onclick="printFamilyDetails(<?= $_GET['view'] ?>)">
                    <i class="fas fa-print"></i> Print
                </button>
                <a href="?module=household" class="btn-modern btn-outline-modern">
                    <i class="fas fa-arrow-left"></i> Back to Registry
                </a>
            </div>
        </div>
        
        <div class="info-grid">
            <div class="info-item">
                <div class="info-label">Family Name / Household #</div>
                <div class="info-value"><?= htmlspecialchars($familyInfo['family_name'] ?: $familyInfo['household_number']) ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Household Head</div>
                <div class="info-value"><?= htmlspecialchars($familyInfo['household_head_name'] ?: 'Not assigned') ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Family Origin</div>
                <div class="info-value"><?= htmlspecialchars($familyInfo['family_origin'] ?: 'N/A') ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Registration Date</div>
                <div class="info-value"><?= date('F d, Y', strtotime($familyInfo['registration_date'])) ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Complete Address</div>
                <div class="info-value"><?= htmlspecialchars($familyInfo['address']) ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Purok/Sitio</div>
                <div class="info-value"><?= htmlspecialchars($familyInfo['purok'] ?: 'N/A') ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">House Type</div>
                <div class="info-value"><?= htmlspecialchars($familyInfo['house_type']) ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Monthly Income</div>
                <div class="info-value">₱<?= number_format($familyInfo['monthly_income'], 2) ?></div>
            </div>
        </div>
        
        <div class="members-section">
            <h4><i class="fas fa-users"></i> Family Members (<?= count($familyMembers) ?>)</h4>
            <?php if (!empty($familyMembers)): ?>
                <?php foreach ($familyMembers as $member): ?>
                    <div class="member-card">
                        <div class="member-info">
                            <div class="member-name">
                                <?= htmlspecialchars($member['full_name']) ?>
                                <?php if ($member['relationship_to_head'] == 'Head'): ?>
                                    <span class="relationship-badge head"><i class="fas fa-crown"></i> Head</span>
                                <?php elseif ($member['relationship_to_head'] == 'Spouse'): ?>
                                    <span class="relationship-badge spouse"><i class="fas fa-heart"></i> Spouse</span>
                                <?php elseif ($member['relationship_to_head'] == 'Child'): ?>
                                    <span class="relationship-badge child"><i class="fas fa-child"></i> Child</span>
                                <?php elseif ($member['relationship_to_head'] == 'Parent'): ?>
                                    <span class="relationship-badge parent"><i class="fas fa-father"></i> Parent</span>
                                <?php else: ?>
                                    <span class="relationship-badge"><?= htmlspecialchars($member['relationship_to_head'] ?: 'Member') ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="member-details">
                                <?= $member['gender'] ?> | Age: <?= $member['age_calc'] ?> | 
                                <?= $member['civil_status'] ?> | Contact: <?= htmlspecialchars($member['contact_number'] ?: 'N/A') ?>
                                <?= $member['occupation'] ? ' | ' . htmlspecialchars($member['occupation']) : '' ?>
                            </div>
                        </div>
                        <?php if ($member['relationship_to_head'] != 'Head'): ?>
                            <form method="POST" style="margin: 0;">
                                <input type="hidden" name="action" value="remove_member">
                                <input type="hidden" name="resident_id" value="<?= $member['resident_id'] ?>">
                                <input type="hidden" name="household_id" value="<?= $_GET['view'] ?>">
                                <button type="submit" class="action-btn archive" onclick="return confirm('Remove this member from the family?')">
                                    <i class="fas fa-user-minus"></i> Remove
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-data-modern" style="padding: 40px;">
                    <i class="fas fa-user-friends"></i>
                    <p>No members assigned to this family yet.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Add Member Section -->
        <div class="add-member-form">
            <h5 style="margin-bottom: 15px; font-weight: 600;"><i class="fas fa-user-plus"></i> Add Member to Family</h5>
            <form method="POST" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-end;">
                <input type="hidden" name="action" value="assign_member">
                <input type="hidden" name="household_id" value="<?= $_GET['view'] ?>">
                <div style="flex: 1; min-width: 200px;">
                    <label class="filter-label-modern">Select Resident</label>
                    <select name="resident_id" class="select-modern" required>
                        <option value="">Choose a resident...</option>
                        <?php foreach ($unassignedResidents as $resident): ?>
                            <option value="<?= $resident['resident_id'] ?>"><?= htmlspecialchars($resident['full_name']) ?> (Age: <?= $resident['age'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="flex: 1; min-width: 150px;">
                    <label class="filter-label-modern">Relationship to Head</label>
                    <select name="relationship" class="select-modern" required>
                        <option value="">Select relationship...</option>
                        <option value="Spouse">Spouse</option>
                        <option value="Child">Child</option>
                        <option value="Parent">Parent</option>
                        <option value="Sibling">Sibling</option>
                        <option value="Grandchild">Grandchild</option>
                        <option value="Other Relative">Other Relative</option>
                        <option value="Non-relative">Non-relative</option>
                    </select>
                </div>
                <button type="submit" class="btn-modern btn-success-modern">
                    <i class="fas fa-plus"></i> Add Member
                </button>
            </form>
        </div>
        
        <!-- Change Household Head Section -->
        <?php if (count($familyMembers) > 1): ?>
        <div class="add-member-form" style="margin-top: 15px;">
            <h5 style="margin-bottom: 15px; font-weight: 600;"><i class="fas fa-exchange-alt"></i> Change Household Head</h5>
            <form method="POST" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-end;">
                <input type="hidden" name="action" value="update_head">
                <input type="hidden" name="household_id" value="<?= $_GET['view'] ?>">
                <input type="hidden" name="old_head_id" value="<?= $familyInfo['household_head_id'] ?>">
                <div style="flex: 1; min-width: 200px;">
                    <label class="filter-label-modern">Select New Household Head</label>
                    <select name="new_head_id" class="select-modern" required>
                        <option value="">Choose new head...</option>
                        <?php foreach ($familyMembers as $member): ?>
                            <?php if ($member['relationship_to_head'] != 'Head'): ?>
                                <option value="<?= $member['resident_id'] ?>"><?= htmlspecialchars($member['full_name']) ?></option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn-modern btn-primary-modern" onclick="return confirm('Change the household head? The current head\'s relationship will be updated.')">
                    <i class="fas fa-crown"></i> Change Head
                </button>
            </form>
        </div>
        <?php endif; ?>
    </div>
<?php else: ?>
    <!-- Main Family Registry List View -->
    <div class="search-bar-modern">
        <form method="GET" class="search-form-modern">
            <input type="hidden" name="module" value="household">
            
            <div class="filter-group-modern">
                <label class="filter-label-modern">
                    <i class="fas fa-filter"></i> Status Filter
                </label>
                <select name="status" class="select-modern" onchange="this.form.submit()">
                    <option value="active" <?= $status_filter === 'active' ? 'selected' : '' ?>>🏠 Active Families</option>
                    <option value="archived" <?= $status_filter === 'archived' ? 'selected' : '' ?>>📦 Archived Families</option>
                    <option value="all" <?= $status_filter === 'all' ? 'selected' : '' ?>>📋 All Families</option>
                </select>
            </div>
            
            <div class="search-input-group-modern">
                <label class="filter-label-modern">
                    <i class="fas fa-search"></i> Search Families
                </label>
                <div class="search-input-wrapper">
                    <input type="text" name="search" class="search-input-modern" placeholder="Search by family name, household #, address, or head name..." value="<?= htmlspecialchars($search) ?>">
                    <button type="submit" class="btn-modern btn-primary-modern"><i class="fas fa-search"></i> Search</button>
                    <?php if (!empty($search) || $status_filter !== 'active'): ?>
                    <a href="?module=household" class="btn-modern btn-outline-modern"><i class="fas fa-times"></i> Clear</a>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if ($status_filter !== 'archived'): ?>
            <button type="button" class="btn-modern btn-success-modern" onclick="openModal()"><i class="fas fa-plus-circle"></i> Register Family</button>
            <?php endif; ?>
        </form>
    </div>

    <div class="table-container-modern">
        <?php if (!empty($families)): ?>
            <table class="table-modern">
                <thead>
                    <tr>
                        <th>Family Name / HH #</th>
                        <th>Household Head</th>
                        <th>Address</th>
                        <th>Purok</th>
                        <th>Members</th>
                        <th>Children</th>
                        <th>Seniors</th>
                        <th>Income</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($families as $family): ?>
                        <tr class="<?= $family['archived_at'] ? 'archived-row' : '' ?>">
                            <td>
                                <strong><?= htmlspecialchars($family['family_name'] ?: $family['household_number']) ?></strong>
                                <div style="font-size: 11px; color: #64748b;"><?= htmlspecialchars($family['family_origin'] ?: '') ?></div>
                            </td>
                            <td><?= htmlspecialchars($family['household_head_name'] ?: 'Not assigned') ?></td>
                            <td><?= htmlspecialchars(substr($family['address'], 0, 30)) . (strlen($family['address']) > 30 ? '...' : '') ?></td>
                            <td><?= htmlspecialchars($family['purok'] ?: 'N/A') ?></td>
                            <td><span class="status-badge active"><?= $family['member_count'] ?> members</span></td>
                            <td><?= $family['child_count'] ?></td>
                            <td><?= $family['senior_count'] ?></td>
                            <td>₱<?= number_format($family['monthly_income'], 2) ?></td>
                            <td>
                                <?php if ($family['archived_at']): ?>
                                    <span class="status-badge archived"><i class="fas fa-archive"></i> Archived</span>
                                <?php else: ?>
                                    <span class="status-badge active"><i class="fas fa-check-circle"></i> Active</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <button class="action-btn view" onclick="viewFamily(<?= $family['household_id'] ?>)"><i class="fas fa-eye"></i> View</button>
                                    <button class="action-btn members" onclick="viewFamilyMembers(<?= $family['household_id'] ?>)"><i class="fas fa-users"></i> Members</button>
                                    <button class="action-btn print" onclick="printFamilyDetails(<?= $family['household_id'] ?>)"><i class="fas fa-print"></i> Print</button>
                                    <?php if (!$family['archived_at']): ?>
                                        <a href="?module=household&edit=<?= $family['household_id'] ?>" class="action-btn edit"><i class="fas fa-edit"></i> Edit</a>
                                        <button class="action-btn archive" onclick="archiveFamily(<?= $family['household_id'] ?>, '<?= addslashes($family['family_name'] ?: $family['household_number']) ?>')"><i class="fas fa-archive"></i> Archive</button>
                                    <?php else: ?>
                                        <button class="action-btn restore" onclick="restoreFamily(<?= $family['household_id'] ?>, '<?= addslashes($family['family_name'] ?: $family['household_number']) ?>')"><i class="fas fa-undo"></i> Restore</button>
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
                    $pagination_params = ['module' => 'household', 'status' => $status_filter];
                    if (!empty($search)) $pagination_params['search'] = $search;
                    $base_url = '?' . http_build_query($pagination_params) . '&page=';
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
                <div class="pagination-info">Showing <?= (($page - 1) * $limit) + 1 ?> to <?= min($page * $limit, $totalRecords) ?> of <?= number_format($totalRecords) ?> families</div>
            <?php endif; ?>
        <?php else: ?>
            <div class="no-data-modern">
                <i class="fas fa-users"></i>
                <p><?= !empty($search) ? 'No families found matching "<strong>' . htmlspecialchars($search) . '</strong>"' : 'No families registered yet. Click <strong>"Register Family"</strong> to get started.' ?></p>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<!-- Add/Edit Family Modal -->
<div id="familyModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title" id="modalTitle">Register New Family</h3>
            <span class="close" onclick="closeModal()">&times;</span>
        </div>
        <div class="modal-body">
            <form id="familyForm" method="POST">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="household_id" id="familyId" value="">
                
                <div class="form-section">
                    <h4><i class="fas fa-users form-section-icon"></i>Family Information</h4>
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Family Name<span class="required">*</span></label>
                            <input type="text" name="family_name" id="familyName" class="form-control" required placeholder="e.g., Dela Cruz Family">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Household Number</label>
                            <input type="text" name="household_number" id="householdNumber" class="form-control" placeholder="Leave empty for auto-generation">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Family Origin</label>
                            <input type="text" name="family_origin" id="familyOrigin" class="form-control" placeholder="e.g., Sibonga, Cebu">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Registration Date</label>
                            <input type="date" name="registration_date" id="registrationDate" class="form-control" value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Household Head</label>
                            <select name="household_head_id" id="householdHeadId" class="form-control">
                                <option value="">Select household head...</option>
                                <?php foreach ($allResidents as $resident): ?>
                                    <option value="<?= $resident['resident_id'] ?>"><?= htmlspecialchars($resident['full_name']) ?> (Age: <?= $resident['age'] ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Monthly Income (₱)</label>
                            <input type="number" name="monthly_income" id="monthlyIncome" class="form-control" min="0" step="0.01" placeholder="0.00">
                        </div>
                    </div>
                </div>
                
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
                            <input type="text" name="municipality" id="municipality" class="form-control" required value="Sibonga" readonly>
                        </div>
                        <div class="form-group">
                            <label class="form-label">ZIP Code</label>
                            <input type="text" name="zip" id="zip" class="form-control" placeholder="e.g., 6020">
                        </div>
                    </div>
                </div>
                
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
                
                <div class="form-actions">
                    <button type="button" class="btn btn-warning" onclick="closeModal()"><i class="fas fa-times"></i> Cancel</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Save Family</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Family Modal -->
<div id="viewFamilyModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">View Family Details</h3>
            <span class="close" onclick="closeViewModal()">&times;</span>
        </div>
        <div class="modal-body" id="viewFamilyContent"></div>
    </div>
</div>

<!-- Family Members Modal -->
<div id="familyMembersModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Family Members List</h3>
            <span class="close" onclick="closeMembersModal()">&times;</span>
        </div>
        <div class="modal-body" id="familyMembersContent"></div>
    </div>
</div>

<!-- Print Family Modal -->
<div id="printFamilyModal" class="modal">
    <div class="modal-content" style="max-width: 1000px;">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-print"></i> Print Family Information</h3>
            <span class="close" onclick="closePrintModal()">&times;</span>
        </div>
        <div class="modal-body">
            <div id="printContent">
                <div class="print-header" style="text-align: center; margin-bottom: 30px;">
                    <h1>Republic of the Philippines</h1>
                    <h2>Province of Cebu</h2>
                    <h3>MUNICIPALITY OF SIBONGA</h3>
                    <h4>BARANGAY BAHAY</h4>
                    <div class="print-document-title" style="font-size: 24px; font-weight: bold; margin: 20px 0;">FAMILY AND HOUSEHOLD INFORMATION</div>
                </div>
                <div id="printFamilyData"></div>
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-warning" onclick="closePrintModal()"><i class="fas fa-times"></i> Close</button>
                <button type="button" class="btn btn-success" onclick="printFamily()"><i class="fas fa-print"></i> Print</button>
            </div>
        </div>
    </div>
</div>

<script>
function openModal() {
    document.getElementById('familyModal').style.display = 'block';
    document.getElementById('modalTitle').textContent = 'Register New Family';
    document.getElementById('formAction').value = 'add';
    document.getElementById('familyForm').reset();
    document.getElementById('barangay').value = 'Bahay';
    document.getElementById('municipality').value = 'Sibonga';
    document.getElementById('registrationDate').value = new Date().toISOString().slice(0,10);
}

function closeModal() {
    document.getElementById('familyModal').style.display = 'none';
}

function closeViewModal() {
    document.getElementById('viewFamilyModal').style.display = 'none';
}

function closeMembersModal() {
    document.getElementById('familyMembersModal').style.display = 'none';
}

function closePrintModal() {
    document.getElementById('printFamilyModal').style.display = 'none';
}

function editFamily(id) {
    window.location.href = '?module=household&edit=' + id;
}

function archiveFamily(id, familyName) {
    if (confirm('Are you sure you want to archive family "' + familyName + '"? All members will be unassigned from this family.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = '<input type="hidden" name="action" value="archive"><input type="hidden" name="household_id" value="' + id + '">';
        document.body.appendChild(form);
        form.submit();
    }
}

function restoreFamily(id, familyName) {
    if (confirm('Are you sure you want to restore family "' + familyName + '"?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = '<input type="hidden" name="action" value="restore"><input type="hidden" name="household_id" value="' + id + '">';
        document.body.appendChild(form);
        form.submit();
    }
}

function viewFamily(id) {
    const families = <?= json_encode($families) ?>;
    const family = families.find(f => f.household_id == id);
    
    if (family) {
        let content = `
            <div class="form-section">
                <h4><i class="fas fa-users"></i> Family Information</h4>
                <div class="form-grid">
                    <div><strong>Family Name:</strong> ${family.family_name || family.household_number}</div>
                    <div><strong>Household Number:</strong> ${family.household_number}</div>
                    <div><strong>Family Origin:</strong> ${family.family_origin || 'N/A'}</div>
                    <div><strong>Registration Date:</strong> ${new Date(family.registration_date).toLocaleDateString()}</div>
                    <div><strong>Household Head:</strong> ${family.household_head_name || 'Not assigned'}</div>
                    <div><strong>Monthly Income:</strong> ₱${parseFloat(family.monthly_income).toLocaleString()}</div>
                    <div><strong>Total Members:</strong> ${family.member_count}</div>
                    <div><strong>Children (under 18):</strong> ${family.child_count}</div>
                    <div><strong>Seniors (60+):</strong> ${family.senior_count}</div>
                </div>
            </div>
            <div class="form-section">
                <h4><i class="fas fa-map-marker-alt"></i> Address Information</h4>
                <div class="form-grid">
                    <div><strong>Complete Address:</strong> ${family.address}</div>
                    <div><strong>Purok/Sitio:</strong> ${family.purok || 'N/A'}</div>
                    <div><strong>Barangay:</strong> ${family.barangay}</div>
                    <div><strong>Municipality:</strong> ${family.municipality}</div>
                    <div><strong>ZIP Code:</strong> ${family.zip || 'N/A'}</div>
                </div>
            </div>
            <div class="form-section">
                <h4><i class="fas fa-building"></i> Housing & Utilities</h4>
                <div class="form-grid">
                    <div><strong>House Type:</strong> ${family.house_type}</div>
                    <div><strong>Electricity:</strong> ${family.electricity}</div>
                    <div><strong>Water Source:</strong> ${family.water_source}</div>
                    <div><strong>Toilet Facility:</strong> ${family.toilet_facility}</div>
                    <div><strong>Garbage Disposal:</strong> ${family.garbage_disposal}</div>
                </div>
            </div>
        `;
        document.getElementById('viewFamilyContent').innerHTML = content;
        document.getElementById('viewFamilyModal').style.display = 'block';
    }
}

function viewFamilyMembers(id) {
    document.getElementById('familyMembersModal').style.display = 'block';
    document.getElementById('familyMembersContent').innerHTML = '<div style="text-align: center; padding: 20px;"><i class="fas fa-spinner fa-spin"></i> Loading members...</div>';
    
    fetch(`?module=household&get_members=1&id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.members) {
                let content = '<div class="members-section">';
                if (data.members.length > 0) {
                    data.members.forEach(member => {
                        let badgeClass = 'other';
                        let badgeIcon = '<i class="fas fa-user"></i>';
                        if (member.relationship_to_head === 'Head') { badgeClass = 'head'; badgeIcon = '<i class="fas fa-crown"></i>'; }
                        else if (member.relationship_to_head === 'Spouse') { badgeClass = 'spouse'; badgeIcon = '<i class="fas fa-heart"></i>'; }
                        else if (member.relationship_to_head === 'Child') { badgeClass = 'child'; badgeIcon = '<i class="fas fa-child"></i>'; }
                        else if (member.relationship_to_head === 'Parent') { badgeClass = 'parent'; badgeIcon = '<i class="fas fa-father"></i>'; }
                        
                        content += `
                            <div class="member-card">
                                <div class="member-info">
                                    <div class="member-name">
                                        ${escapeHtml(member.full_name)}
                                        <span class="relationship-badge ${badgeClass}">${badgeIcon} ${member.relationship_to_head || 'Member'}</span>
                                    </div>
                                    <div class="member-details">
                                        ${member.gender} | Age: ${member.age_calc} | ${member.civil_status} | Contact: ${escapeHtml(member.contact_number || 'N/A')}
                                        ${member.occupation ? ' | ' + escapeHtml(member.occupation) : ''}
                                    </div>
                                </div>
                            </div>
                        `;
                    });
                } else {
                    content += '<div class="no-data-modern"><i class="fas fa-user-friends"></i><p>No members in this family.</p></div>';
                }
                content += '</div>';
                document.getElementById('familyMembersContent').innerHTML = content;
            } else {
                document.getElementById('familyMembersContent').innerHTML = '<div class="alert alert-danger">Error loading members.</div>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('familyMembersContent').innerHTML = '<div class="alert alert-danger">Error loading members. Please try again.</div>';
        });
}

function printFamilyDetails(id) {
    const families = <?= json_encode($families) ?>;
    const family = families.find(f => f.household_id == id);
    
    if (family) {
        const currentDate = new Date().toLocaleString();
        const content = `
            <div class="print-section">
                <h3>Family Information</h3>
                <div class="print-grid">
                    <div><strong>Family Name:</strong> ${family.family_name || family.household_number}</div>
                    <div><strong>Household Number:</strong> ${family.household_number}</div>
                    <div><strong>Family Origin:</strong> ${family.family_origin || 'N/A'}</div>
                    <div><strong>Registration Date:</strong> ${new Date(family.registration_date).toLocaleDateString()}</div>
                    <div><strong>Household Head:</strong> ${family.household_head_name || 'Not assigned'}</div>
                    <div><strong>Total Members:</strong> ${family.member_count}</div>
                    <div><strong>Children (under 18):</strong> ${family.child_count}</div>
                    <div><strong>Seniors (60+):</strong> ${family.senior_count}</div>
                    <div><strong>Monthly Income:</strong> ₱${parseFloat(family.monthly_income).toLocaleString()}</div>
                </div>
            </div>
            <div class="print-section">
                <h3>Address Information</h3>
                <div class="print-grid">
                    <div><strong>Complete Address:</strong> ${family.address}</div>
                    <div><strong>Purok/Sitio:</strong> ${family.purok || 'N/A'}</div>
                    <div><strong>Barangay:</strong> ${family.barangay}</div>
                    <div><strong>Municipality:</strong> ${family.municipality}</div>
                    <div><strong>ZIP Code:</strong> ${family.zip || 'N/A'}</div>
                </div>
            </div>
            <div class="print-section">
                <h3>Housing & Utilities</h3>
                <div class="print-grid">
                    <div><strong>House Type:</strong> ${family.house_type}</div>
                    <div><strong>Electricity:</strong> ${family.electricity}</div>
                    <div><strong>Water Source:</strong> ${family.water_source}</div>
                    <div><strong>Toilet Facility:</strong> ${family.toilet_facility}</div>
                    <div><strong>Garbage Disposal:</strong> ${family.garbage_disposal}</div>
                </div>
            </div>
            <div class="print-footer" style="margin-top: 40px; text-align: center;">
                <p>Generated on: ${currentDate}</p>
                <p>Barangay Bahay Family and Household Registry System</p>
            </div>
        `;
        document.getElementById('printFamilyData').innerHTML = content;
        document.getElementById('printFamilyModal').style.display = 'block';
    }
}

function printFamily() {
    const style = document.createElement('style');
    style.innerHTML = '@media print { body * { visibility: hidden; } #printContent, #printContent * { visibility: visible; } #printContent { position: absolute; left: 0; top: 0; width: 100%; } .form-actions, .modal-header, .close, .btn { display: none !important; } }';
    document.head.appendChild(style);
    window.print();
    setTimeout(() => document.head.removeChild(style), 100);
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
}

<?php if (isset($_GET['edit']) && $editFamily): ?>
window.addEventListener('load', function() {
    document.getElementById('familyModal').style.display = 'block';
    document.getElementById('modalTitle').textContent = 'Edit Family Information';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('familyId').value = '<?= $editFamily['household_id'] ?>';
    document.getElementById('familyName').value = '<?= addslashes($editFamily['family_name']) ?>';
    document.getElementById('householdNumber').value = '<?= addslashes($editFamily['household_number']) ?>';
    document.getElementById('familyOrigin').value = '<?= addslashes($editFamily['family_origin']) ?>';
    document.getElementById('registrationDate').value = '<?= $editFamily['registration_date'] ?>';
    document.getElementById('householdHeadId').value = '<?= $editFamily['household_head_id'] ?>';
    document.getElementById('address').value = '<?= addslashes($editFamily['address']) ?>';
    document.getElementById('purok').value = '<?= addslashes($editFamily['purok']) ?>';
    document.getElementById('barangay').value = '<?= addslashes($editFamily['barangay']) ?>';
    document.getElementById('municipality').value = '<?= addslashes($editFamily['municipality']) ?>';
    document.getElementById('zip').value = '<?= addslashes($editFamily['zip']) ?>';
    document.getElementById('houseType').value = '<?= $editFamily['house_type'] ?>';
    document.getElementById('electricity').value = '<?= $editFamily['electricity'] ?>';
    document.getElementById('waterSource').value = '<?= $editFamily['water_source'] ?>';
    document.getElementById('toiletFacility').value = '<?= $editFamily['toilet_facility'] ?>';
    document.getElementById('garbageDisposal').value = '<?= $editFamily['garbage_disposal'] ?>';
    document.getElementById('monthlyIncome').value = '<?= $editFamily['monthly_income'] ?>';
});
<?php endif; ?>
</script>

</body>
</html>