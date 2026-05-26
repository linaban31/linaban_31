<?php
// modules/id_generation.php
// Barangay ID Generation Module with QR Code and Printing

$success_message = '';
$error_message = '';

// Make $pdo available
global $pdo;

// Check if session is started
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Read flash messages
if (isset($_SESSION['id_flash'])) {
    $flash = $_SESSION['id_flash'];
    if (isset($flash['type']) && $flash['type'] === 'success') {
        $success_message = $flash['message'];
    } else {
        $error_message = $flash['message'];
    }
    unset($_SESSION['id_flash']);
}

// AJAX request handling for ID details
if (isset($_GET['ajax']) && $_GET['ajax'] == 'get_id_details' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    try {
        // Get ID details with resident information
        $stmt = $pdo->prepare("
            SELECT bi.*, r.contact_number, r.email, r.gender, r.municipality, r.zip, r.purok
            FROM barangay_ids bi
            LEFT JOIN residents r ON bi.resident_id = r.resident_id
            WHERE bi.id = ?
        ");
        
        $stmt->execute([$id]);
        $idData = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($idData) {
            echo json_encode(['success' => true, 'id' => $idData]);
        } else {
            echo json_encode(['success' => false, 'message' => 'ID not found']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}

// First, let's check the structure of barangay_ids table
try {
    $stmt = $pdo->query("DESCRIBE barangay_ids");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Check which columns exist
    $has_barangay = in_array('barangay', $columns);
    $has_notes = in_array('notes', $columns);
    $has_previous_id = in_array('previous_id', $columns);
    $has_updated_at = in_array('updated_at', $columns);
    $has_qr_code = in_array('qr_code', $columns);
    
} catch (Exception $e) {
    // If table doesn't exist, create it
    $create_table_sql = "
    CREATE TABLE IF NOT EXISTS barangay_ids (
        id INT PRIMARY KEY AUTO_INCREMENT,
        resident_id INT NOT NULL,
        id_number VARCHAR(50) UNIQUE NOT NULL,
        full_name VARCHAR(255) NOT NULL,
        address TEXT NOT NULL,
        birthdate DATE NOT NULL,
        photo VARCHAR(255) NULL,
        issue_date DATE NOT NULL,
        expiry_date DATE NOT NULL,
        status VARCHAR(20) DEFAULT 'Active',
        is_archived TINYINT DEFAULT 0,
        barangay VARCHAR(100) DEFAULT 'Abugon',
        notes TEXT NULL,
        previous_id INT NULL,
        qr_code VARCHAR(500) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL,
        FOREIGN KEY (resident_id) REFERENCES residents(resident_id) ON DELETE CASCADE
    )";
    
    $pdo->exec($create_table_sql);
    $has_barangay = $has_notes = $has_previous_id = $has_updated_at = $has_qr_code = true;
}

// Search parameters
$search = isset($_GET['search']) ? $_GET['search'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : 'all';
$resident_id = isset($_GET['resident_id']) ? (int)$_GET['resident_id'] : null;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// ===================== FETCH RESIDENTS FOR SEARCH =====================
// Build search query for residents
$resident_where = [];
$resident_params = [];

// Filter by archive status
$resident_where[] = "archived_at IS NULL";

// Add search filter
if (!empty($search)) {
    $resident_where[] = "(CONCAT(first_name, ' ', COALESCE(middle_name, ''), ' ', last_name) LIKE ? OR resident_id = ?)";
    $resident_params[] = "%$search%";
    $resident_params[] = $search;
}

$resident_where_sql = $resident_where ? "WHERE " . implode(" AND ", $resident_where) : "";

// Get total count of residents
$count_sql = "SELECT COUNT(*) FROM residents $resident_where_sql";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($resident_params);
$total_residents = $count_stmt->fetchColumn();
$total_pages = ceil($total_residents / $limit);

// Get residents with pagination
$resident_sql = "SELECT resident_id, CONCAT(first_name, ' ', COALESCE(middle_name, ''), ' ', last_name, COALESCE(CONCAT(' ', suffix), '')) as full_name,
                address, dob, gender, contact_number, email, barangay, purok, municipality, zip
                FROM residents 
                $resident_where_sql 
                ORDER BY last_name, first_name 
                LIMIT $limit OFFSET $offset";

$resident_stmt = $pdo->prepare($resident_sql);
$resident_stmt->execute($resident_params);
$residents = $resident_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get specific resident for ID generation
$selected_resident = null;
if ($resident_id) {
    $stmt = $pdo->prepare("SELECT * FROM residents WHERE resident_id = ? AND archived_at IS NULL");
    $stmt->execute([$resident_id]);
    $selected_resident = $stmt->fetch(PDO::FETCH_ASSOC);
}

// ===================== HANDLE FORM SUBMISSION =====================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($_POST['action'] === 'generate_id') {
            // Validate required fields
            $required_fields = ['resident_id', 'issue_date', 'expiry_date'];
            foreach ($required_fields as $field) {
                if (empty($_POST[$field])) {
                    throw new Exception("Please fill in all required fields.");
                }
            }

            // Generate ID number
            $id_number = 'BRGY-' . date('Y') . '-' . str_pad(mt_rand(1, 999999), 6, '0', STR_PAD_LEFT);
            $photo_path = null;

            // Upload photo
            if (!empty($_FILES['photo']['name']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $dir = 'uploads/ids/';
                if (!is_dir($dir)) {
                    mkdir($dir, 0777, true);
                }
                
                // Validate file
                $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                $file_info = finfo_open(FILEINFO_MIME_TYPE);
                $file_type = finfo_file($file_info, $_FILES['photo']['tmp_name']);
                finfo_close($file_info);
                
                if (!in_array($file_type, $allowed_types)) {
                    throw new Exception("Invalid file type. Please upload an image (JPEG, PNG, GIF).");
                }
                
                // Validate file size (max 2MB)
                if ($_FILES['photo']['size'] > 2097152) {
                    throw new Exception("File too large. Maximum size is 2MB.");
                }
                
                // Generate safe filename
                $file_ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
                $safe_filename = preg_replace('/[^a-z0-9\._-]/i', '_', $_FILES['photo']['name']);
                $photo_filename = 'id_' . $_POST['resident_id'] . '_' . time() . '.' . $file_ext;
                $photo_path = $dir . $photo_filename;
                
                if (!move_uploaded_file($_FILES['photo']['tmp_name'], $photo_path)) {
                    throw new Exception("Failed to upload photo.");
                }
            }

            // Get resident information
            $stmt = $pdo->prepare("SELECT * FROM residents WHERE resident_id = ?");
            $stmt->execute([$_POST['resident_id']]);
            $resident = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$resident) {
                throw new Exception("Resident not found.");
            }

            $full_name = trim($resident['first_name'] . ' ' . 
                            ($resident['middle_name'] ? $resident['middle_name'] . ' ' : '') . 
                            $resident['last_name'] . 
                            ($resident['suffix'] ? ' ' . $resident['suffix'] : ''));

            $address = $resident['address'] . ', ' . $resident['barangay'] . ', ' . 
                      $resident['municipality'] . ' ' . $resident['zip'];

            // Check if resident already has an active ID
            $check_stmt = $pdo->prepare("SELECT id FROM barangay_ids WHERE resident_id = ? AND status = 'Active' AND is_archived = 0");
            $check_stmt->execute([$_POST['resident_id']]);
            
            if ($check_stmt->rowCount() > 0) {
                throw new Exception("This resident already has an active Barangay ID. Please archive the old ID first.");
            }

            // Generate QR Code data (simplified for Google Charts API)
            $qr_data = "BARANGAY_ID:" . $id_number . "|NAME:" . $full_name . "|ISSUED:" . $_POST['issue_date'] . "|EXPIRES:" . $_POST['expiry_date'];
            $encoded_qr_data = urlencode($qr_data);
            
            // Create QR code using Google Charts API - simplified URL
            $qr_code_url = "https://chart.googleapis.com/chart?chs=200x200&cht=qr&chl=" . $encoded_qr_data . "&choe=UTF-8";
            
            // Insert new ID - DYNAMIC COLUMNS BASED ON TABLE STRUCTURE
            $columns = ['resident_id', 'id_number', 'full_name', 'address', 'birthdate', 'photo', 
                       'issue_date', 'expiry_date', 'status', 'is_archived', 'created_at'];
            $placeholders = array_fill(0, count($columns), '?');
            $values = [
                $_POST['resident_id'],
                $id_number,
                $full_name,
                $address,
                $resident['dob'],
                $photo_path,
                $_POST['issue_date'],
                $_POST['expiry_date'],
                'Active',
                0,
                date('Y-m-d H:i:s')
            ];
            
            if ($has_barangay) {
                $columns[] = 'barangay';
                $placeholders[] = '?';
                $values[] = $resident['barangay'];
            }
            
            if ($has_notes) {
                $columns[] = 'notes';
                $placeholders[] = '?';
                $values[] = $_POST['notes'] ?? null;
            }
            
            if ($has_qr_code) {
                $columns[] = 'qr_code';
                $placeholders[] = '?';
                $values[] = $qr_code_url;
            }
            
            $sql = "INSERT INTO barangay_ids (" . implode(', ', $columns) . ") 
                    VALUES (" . implode(', ', $placeholders) . ")";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($values);

            $_SESSION['id_flash'] = ['type' => 'success', 'message' => "Barangay ID #$id_number successfully generated with QR Code!"];
            
            // Redirect to avoid form resubmission
            header('Location: ?module=id_generation&success=' . urlencode($id_number));
            exit;
        }

        if ($_POST['action'] === 'archive_id') {
            if ($has_updated_at) {
                $stmt = $pdo->prepare("UPDATE barangay_ids SET is_archived = 1, status = 'Archived', updated_at = NOW() WHERE id = ?");
            } else {
                $stmt = $pdo->prepare("UPDATE barangay_ids SET is_archived = 1, status = 'Archived' WHERE id = ?");
            }
            $stmt->execute([$_POST['id']]);
            
            $_SESSION['id_flash'] = ['type' => 'success', 'message' => "ID archived successfully!"];
            header('Location: ?module=id_generation&status=archived');
            exit;
        }
        
        if ($_POST['action'] === 'renew_id') {
            $stmt = $pdo->prepare("SELECT * FROM barangay_ids WHERE id = ? AND is_archived = 0");
            $stmt->execute([$_POST['id']]);
            $old_id = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$old_id) {
                throw new Exception("ID not found or already archived.");
            }
            
            // Archive old ID
            if ($has_updated_at) {
                $stmt = $pdo->prepare("UPDATE barangay_ids SET is_archived = 1, status = 'Archived', updated_at = NOW() WHERE id = ?");
            } else {
                $stmt = $pdo->prepare("UPDATE barangay_ids SET is_archived = 1, status = 'Archived' WHERE id = ?");
            }
            $stmt->execute([$_POST['id']]);
            
            // Generate new ID number
            $new_id_number = 'BRGY-' . date('Y') . '-REN-' . str_pad(mt_rand(1, 999999), 6, '0', STR_PAD_LEFT);
            
            // Calculate new dates
            $new_issue_date = date('Y-m-d');
            $new_expiry_date = date('Y-m-d', strtotime('+1 year'));
            
            // Generate QR Code data for renewed ID
            $qr_data = "BARANGAY_ID:" . $new_id_number . "|NAME:" . $old_id['full_name'] . "|ISSUED:" . $new_issue_date . "|EXPIRES:" . $new_expiry_date . "|RENEWED_FROM:" . $old_id['id_number'];
            $encoded_qr_data = urlencode($qr_data);
            
            $new_qr_code_url = "https://chart.googleapis.com/chart?chs=200x200&cht=qr&chl=" . $encoded_qr_data . "&choe=UTF-8";
            
            // Create new ID with same resident data
            $columns = ['resident_id', 'id_number', 'full_name', 'address', 'birthdate', 'photo', 
                       'issue_date', 'expiry_date', 'status', 'is_archived', 'created_at'];
            $placeholders = array_fill(0, count($columns), '?');
            $values = [
                $old_id['resident_id'],
                $new_id_number,
                $old_id['full_name'],
                $old_id['address'],
                $old_id['birthdate'],
                $old_id['photo'],
                $new_issue_date,
                $new_expiry_date,
                'Active',
                0,
                date('Y-m-d H:i:s')
            ];
            
            if ($has_barangay) {
                $columns[] = 'barangay';
                $placeholders[] = '?';
                $values[] = $old_id['barangay'] ?? 'Abugon';
            }
            
            if ($has_notes) {
                $columns[] = 'notes';
                $placeholders[] = '?';
                $values[] = "Renewed from ID #" . $old_id['id_number'] . " on " . date('Y-m-d');
            }
            
            if ($has_previous_id) {
                $columns[] = 'previous_id';
                $placeholders[] = '?';
                $values[] = $old_id['id'];
            }
            
            if ($has_qr_code) {
                $columns[] = 'qr_code';
                $placeholders[] = '?';
                $values[] = $new_qr_code_url;
            }
            
            $sql = "INSERT INTO barangay_ids (" . implode(', ', $columns) . ") 
                    VALUES (" . implode(', ', $placeholders) . ")";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($values);
            
            $_SESSION['id_flash'] = ['type' => 'success', 'message' => "ID renewed successfully! New ID: $new_id_number"];
            header('Location: ?module=id_generation&status=active');
            exit;
        }
        
        if ($_POST['action'] === 'activate_id') {
            if ($has_updated_at) {
                $stmt = $pdo->prepare("UPDATE barangay_ids SET is_archived = 0, status = 'Active', updated_at = NOW() WHERE id = ?");
            } else {
                $stmt = $pdo->prepare("UPDATE barangay_ids SET is_archived = 0, status = 'Active' WHERE id = ?");
            }
            $stmt->execute([$_POST['id']]);
            
            $_SESSION['id_flash'] = ['type' => 'success', 'message' => "ID activated successfully!"];
            header('Location: ?module=id_generation&status=active');
            exit;
        }

    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}

// ===================== FETCH GENERATED IDs =====================
// Build proper WHERE clause based on status
$id_where = [];
$id_params = [];

switch($status) {
    case 'active':
        $id_where[] = "bi.is_archived = 0 AND bi.status = 'Active' AND bi.expiry_date >= CURDATE()";
        break;
    case 'expired':
        $id_where[] = "bi.is_archived = 0 AND bi.status = 'Active' AND bi.expiry_date < CURDATE()";
        break;
    case 'archived':
        $id_where[] = "bi.is_archived = 1";
        break;
    case 'all':
    default:
        // Show all non-archived by default
        $id_where[] = "bi.is_archived = 0";
        break;
}

$id_where_sql = $id_where ? "WHERE " . implode(" AND ", $id_where) : "WHERE bi.is_archived = 0";

// Build SELECT clause dynamically based on available columns
$select_columns = "bi.*, r.contact_number, r.email, r.gender";
if ($has_barangay) {
    $select_columns .= ", bi.barangay";
} else {
    $select_columns .= ", 'Abugon' as barangay";
}

if ($has_qr_code) {
    $select_columns .= ", bi.qr_code";
}

$ids_sql = "
    SELECT $select_columns,
           CASE 
               WHEN bi.is_archived = 1 THEN 'archived'
               WHEN bi.expiry_date < CURDATE() THEN 'expired'
               ELSE 'active'
           END as display_status
    FROM barangay_ids bi
    LEFT JOIN residents r ON bi.resident_id = r.resident_id
    $id_where_sql
    ORDER BY bi.created_at DESC
    LIMIT 12
";

$ids_stmt = $pdo->prepare($ids_sql);
$ids_stmt->execute($id_params);
$ids = $ids_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get counts for statistics
$stats = [
    'total' => $pdo->query("SELECT COUNT(*) FROM barangay_ids WHERE is_archived = 0")->fetchColumn(),
    'active' => $pdo->query("SELECT COUNT(*) FROM barangay_ids WHERE is_archived = 0 AND status = 'Active' AND expiry_date >= CURDATE()")->fetchColumn(),
    'expired' => $pdo->query("SELECT COUNT(*) FROM barangay_ids WHERE is_archived = 0 AND status = 'Active' AND expiry_date < CURDATE()")->fetchColumn(),
    'archived' => $pdo->query("SELECT COUNT(*) FROM barangay_ids WHERE is_archived = 1")->fetchColumn(),
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barangay ID Generation</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Header Styles */
        .id-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #ecf0f1;
        }

        .id-title {
            font-size: 24px;
            font-weight: bold;
            color: #2c3e50;
        }

        .id-stats {
            display: flex;
            gap: 15px;
        }

        .stat-item {
            text-align: center;
            background: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            min-width: 100px;
            cursor: pointer;
            transition: transform 0.2s;
        }

        .stat-item:hover {
            transform: translateY(-2px);
        }

        .stat-number {
            font-size: 20px;
            font-weight: bold;
        }

        .stat-label {
            font-size: 12px;
            color: #7f8c8d;
        }

        /* Search Bar */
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
        }

        .search-form {
            width: 100%;
        }

        .search-form-row {
            display: flex;
            gap: 15px;
            align-items: flex-end;
            flex-wrap: wrap;
        }

        .filter-group, .search-input-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .filter-group {
            min-width: 180px;
        }

        .search-input-group {
            flex: 1;
            min-width: 300px;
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
            padding: 10px 12px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 14px;
            background: white;
            color: #495057;
            cursor: pointer;
        }

        .form-select:focus {
            outline: none;
            border-color: #3498db;
        }

        .input-with-button {
            display: flex;
            gap: 0;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            overflow: hidden;
        }

        .input-with-button:focus-within {
            border-color: #3498db;
        }

        .search-input-field {
            flex: 1;
            padding: 10px 12px;
            border: none;
            font-size: 14px;
            background: white;
            color: #495057;
        }

        .search-input-field:focus {
            outline: none;
        }

        .search-btn {
            border: none;
            border-radius: 0;
            padding: 10px 15px;
            background: #3498db;
            color: white;
            cursor: pointer;
            transition: background 0.3s;
        }

        .search-btn:hover {
            background: #2980b9;
        }

        /* Residents List */
        .residents-list {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .residents-list h3 {
            margin-bottom: 15px;
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .residents-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .resident-card {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            border: 1px solid #dee2e6;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .resident-card:hover {
            background: #e9ecef;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        .resident-card.selected {
            background: #d4edda;
            border-color: #c3e6cb;
        }

        .resident-info {
            margin-bottom: 10px;
        }

        .resident-name {
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .resident-details {
            font-size: 13px;
            color: #6c757d;
            margin-bottom: 3px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .select-btn {
            width: 100%;
            padding: 8px;
            background: #28a745;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            transition: background 0.3s;
        }

        .select-btn:hover {
            background: #218838;
        }

        /* IDs Grid */
        .ids-section {
            margin-top: 30px;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .section-title {
            font-size: 20px;
            color: #2c3e50;
            margin: 0;
        }

        .status-filter {
            display: flex;
            gap: 8px;
            align-items: center;
            flex-wrap: wrap;
        }

        .status-btn {
            padding: 8px 15px;
            border: none;
            border-radius: 4px;
            background: #e9ecef;
            color: #495057;
            cursor: pointer;
            font-size: 13px;
            transition: all 0.3s;
        }

        .status-btn:hover {
            background: #dee2e6;
        }

        .status-btn.active {
            background: #3498db;
            color: white;
        }

        .ids-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
        }

        .id-card {
            background: white;
            border-radius: 12px;
            padding: 0;
            box-shadow: 0 4px 12px rgba(0,0,0,.1);
            text-align: center;
            border: 1px solid #dee2e6;
            overflow: hidden;
            transition: transform 0.3s;
        }

        .id-card:hover {
            transform: translateY(-5px);
        }

        .id-header-card {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            padding: 15px;
            text-align: center;
        }

        .id-header-card h3 {
            margin: 0 0 5px 0;
            font-size: 18px;
        }

        .id-number {
            font-size: 12px;
            opacity: 0.9;
        }

        .id-photo-container {
            padding: 20px;
            position: relative;
        }

        .id-photo {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            margin: 0 auto 15px;
            border: 3px solid #3498db;
            background: #f8f9fa;
            display: block;
        }

        .id-photo.placeholder {
            background: linear-gradient(135deg, #6c757d, #495057);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 40px;
        }

        .id-photo.placeholder::after {
            content: "👤";
        }

        /* QR Code Styles */
        .id-qr-section {
            margin: 10px 20px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 8px;
            text-align: center;
        }

        .id-qr {
            width: 80px;
            height: 80px;
            margin: 0 auto;
        }

        .id-qr img {
            width: 100%;
            height: 100%;
            cursor: pointer;
        }

        .qr-label {
            font-size: 11px;
            color: #6c757d;
            margin-top: 5px;
        }

        .id-details {
            text-align: left;
            padding: 0 20px;
            margin-bottom: 15px;
        }

        .id-detail {
            margin-bottom: 8px;
            font-size: 14px;
            display: flex;
        }

        .id-label {
            font-weight: bold;
            color: #2c3e50;
            min-width: 100px;
        }

        .id-value {
            color: #495057;
            flex: 1;
        }

        .id-status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            margin: 10px 20px;
        }

        .status-active { 
            background: #d4edda; 
            color: #155724; 
            border: 1px solid #c3e6cb;
        }

        .status-expired { 
            background: #f8d7da; 
            color: #721c24; 
            border: 1px solid #f5c6cb;
        }

        .status-archived { 
            background: #fff3cd; 
            color: #856404; 
            border: 1px solid #ffeaa7;
        }

        .id-actions {
            padding: 15px 20px;
            background: #f8f9fa;
            border-top: 1px solid #dee2e6;
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            justify-content: center;
        }

        /* Buttons */
        .btn {
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            transition: all 0.3s;
            font-size: 14px;
        }

        .btn-primary { 
            background: #3498db; 
            color: #fff; 
        }
        .btn-primary:hover { 
            background: #2980b9; 
            color: #fff;
        }

        .btn-success { 
            background: #27ae60; 
            color: #fff; 
        }
        .btn-success:hover { 
            background: #229954; 
        }

        .btn-warning { 
            background: #f39c12; 
            color: #fff; 
        }
        .btn-warning:hover { 
            background: #e67e22; 
        }

        .btn-danger { 
            background: #e74c3c; 
            color: #fff; 
        }
        .btn-danger:hover { 
            background: #c0392b; 
        }

        .btn-info { 
            background: #17a2b8; 
            color: #fff; 
        }
        .btn-info:hover { 
            background: #138496; 
        }

        .btn-secondary { 
            background: #6c757d; 
            color: #fff; 
        }
        .btn-secondary:hover { 
            background: #545b62; 
        }

        .btn-print {
            background: #2ecc71;
            color: white;
        }

        .btn-print:hover {
            background: #27ae60;
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: white;
            width: 90%;
            max-width: 600px;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            padding: 20px;
            border-bottom: 1px solid #dee2e6;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            background: white;
            z-index: 1;
            border-radius: 10px 10px 0 0;
        }

        .modal-title {
            font-size: 18px;
            color: #2c3e50;
            margin: 0;
        }

        .close {
            font-size: 24px;
            cursor: pointer;
            color: #6c757d;
            line-height: 1;
            padding: 0;
            background: none;
            border: none;
        }

        .close:hover {
            color: #495057;
        }

        .modal-body {
            padding: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
        }

        .form-label .required {
            color: #e74c3c;
        }

        .form-control {
            width: 100%;
            padding: 10px 12px;
            border: 2px solid #e9ecef;
            border-radius: 6px;
            font-size: 14px;
            box-sizing: border-box;
        }

        .form-control:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        .form-control.error {
            border-color: #e74c3c;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .modal-footer {
            padding: 20px;
            border-top: 1px solid #dee2e6;
            text-align: right;
            position: sticky;
            bottom: 0;
            background: white;
            z-index: 1;
            border-radius: 0 0 10px 10px;
        }

        /* Alerts */
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #dee2e6;
            flex-wrap: wrap;
        }

        .page-item {
            list-style: none;
        }

        .page-link {
            padding: 8px 12px;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            color: #3498db;
            text-decoration: none;
            transition: all 0.3s;
        }

        .page-link:hover {
            background: #f8f9fa;
            text-decoration: none;
        }

        .page-link.active {
            background: #3498db;
            color: white;
            border-color: #3498db;
        }

        .no-data {
            text-align: center;
            padding: 40px;
            color: #6c757d;
            font-style: italic;
        }

        .no-data i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        /* Print Styles */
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
            }
            .no-print {
                display: none !important;
            }
            .id-print-template {
                page-break-inside: avoid;
                break-inside: avoid;
            }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .id-header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }
            
            .id-stats {
                width: 100%;
                justify-content: center;
            }
            
            .search-add-bar {
                flex-direction: column;
                gap: 15px;
            }
            
            .search-form-row {
                flex-direction: column;
                gap: 10px;
            }
            
            .filter-group, .search-input-group {
                width: 100%;
            }
            
            .stat-item {
                flex: 1;
                min-width: 120px;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .residents-grid,
            .ids-grid {
                grid-template-columns: 1fr;
            }
            
            .id-actions {
                flex-direction: column;
            }
            
            .section-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .status-filter {
                width: 100%;
                justify-content: center;
            }
        }

        @media (max-width: 480px) {
            .id-stats {
                flex-wrap: wrap;
            }
            
            .stat-item {
                min-width: calc(50% - 10px);
            }
            
            .id-details {
                padding: 0 15px;
            }
            
            .id-detail {
                flex-direction: column;
                gap: 2px;
            }
            
            .id-label {
                min-width: auto;
            }
        }
    </style>
</head>
<body>
    <!-- ===================== HTML CONTENT ===================== -->
    <div class="id-header">
        <h2 class="id-title">Barangay ID Generation</h2>
        <div class="id-stats">
            <div class="stat-item" onclick="filterIDs('all')" style="cursor: pointer; <?= $status === 'all' ? 'border: 2px solid #3498db;' : '' ?>">
                <div class="stat-number" style="color: #3498db;"><?= number_format($stats['total']) ?></div>
                <div class="stat-label">Total IDs</div>
            </div>
            <div class="stat-item" onclick="filterIDs('active')" style="cursor: pointer; <?= $status === 'active' ? 'border: 2px solid #27ae60;' : '' ?>">
                <div class="stat-number" style="color: #27ae60;"><?= number_format($stats['active']) ?></div>
                <div class="stat-label">Active</div>
            </div>
            <div class="stat-item" onclick="filterIDs('expired')" style="cursor: pointer; <?= $status === 'expired' ? 'border: 2px solid #e74c3c;' : '' ?>">
                <div class="stat-number" style="color: #e74c3c;"><?= number_format($stats['expired']) ?></div>
                <div class="stat-label">Expired</div>
            </div>
            <div class="stat-item" onclick="filterIDs('archived')" style="cursor: pointer; <?= $status === 'archived' ? 'border: 2px solid #f39c12;' : '' ?>">
                <div class="stat-number" style="color: #f39c12;"><?= number_format($stats['archived']) ?></div>
                <div class="stat-label">Archived</div>
            </div>
        </div>
    </div>

    <?php if ($success_message): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success_message) ?>
    </div>
    <?php endif; ?>

    <?php if ($error_message): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error_message) ?>
    </div>
    <?php endif; ?>

    <!-- Search and Generate Bar -->
    <div class="search-add-bar">
        <div class="search-container">
            <form method="GET" class="search-form">
                <input type="hidden" name="module" value="id_generation">
                <input type="hidden" name="status" value="<?= htmlspecialchars($status) ?>">
                
                <div class="search-form-row">
                    <div class="search-input-group">
                        <label class="search-label">
                            <i class="fas fa-search"></i> Search Residents
                        </label>
                        <div class="input-with-button">
                            <input type="text" 
                                   name="search" 
                                   class="search-input-field" 
                                   placeholder="Enter name or ID..." 
                                   value="<?= htmlspecialchars($search) ?>"
                                   onkeypress="if(event.keyCode == 13) this.form.submit();">
                            <button type="submit" class="search-btn">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>
                    
                    <?php if (!empty($search) || $status !== 'all'): ?>
                    <a href="?module=id_generation" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Clear Filters
                    </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <div>
            <button class="btn btn-success" onclick="openGenerateModal()">
                <i class="fas fa-id-card"></i> Generate New ID
            </button>
        </div>
    </div>

    <!-- Residents List Section -->
    <div class="residents-list">
        <h3>
            <i class="fas fa-users"></i> 
            <?php if (empty($search)): ?>
                Select a Resident
            <?php else: ?>
                Search Results for "<?= htmlspecialchars($search) ?>"
            <?php endif; ?>
            <span style="font-size: 14px; color: #6c757d; margin-left: auto;">
                <?= number_format($total_residents) ?> resident(s) found
            </span>
        </h3>
        
        <?php if (!empty($residents)): ?>
            <div class="residents-grid">
                <?php foreach ($residents as $resident): ?>
                    <div class="resident-card <?= $selected_resident && $selected_resident['resident_id'] == $resident['resident_id'] ? 'selected' : '' ?>" 
                         onclick="selectResident(<?= $resident['resident_id'] ?>)">
                        <div class="resident-info">
                            <div class="resident-name">
                                <?= htmlspecialchars($resident['full_name']) ?>
                            </div>
                            <div class="resident-details">
                                <i class="fas fa-id-badge"></i> ID: <?= $resident['resident_id'] ?>
                            </div>
                            <div class="resident-details">
                                <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($resident['address']) ?>
                            </div>
                            <div class="resident-details">
                                <i class="fas fa-phone"></i> <?= htmlspecialchars($resident['contact_number'] ?: 'N/A') ?>
                            </div>
                            <div class="resident-details">
                                <i class="fas fa-birthday-cake"></i> 
                                <?= date('F d, Y', strtotime($resident['dob'])) ?> 
                                (<?= date_diff(date_create($resident['dob']), date_create('now'))->y ?> years)
                            </div>
                        </div>
                        <button class="select-btn" onclick="event.stopPropagation(); selectResident(<?= $resident['resident_id'] ?>);">
                            <i class="fas fa-check"></i> Select for ID Generation
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <ul class="pagination">
                    <?php 
                    $pagination_params = [
                        'module' => 'id_generation',
                        'search' => $search,
                        'status' => $status
                    ];
                    $base_url = '?' . http_build_query($pagination_params) . '&page=';
                    ?>
                    
                    <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="<?= $base_url . ($page - 1) ?>">
                                <i class="fas fa-chevron-left"></i> Previous
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                            <li class="page-item">
                                <a class="page-link <?= $i == $page ? 'active' : '' ?>" 
                                   href="<?= $base_url . $i ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                        <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                            <li class="page-item">
                                <span class="page-link">...</span>
                            </li>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="<?= $base_url . ($page + 1) ?>">
                                Next <i class="fas fa-chevron-right"></i>
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            <?php endif; ?>
            
        <?php else: ?>
            <div class="no-data">
                <i class="fas fa-search fa-2x"></i>
                <h4>No Residents Found</h4>
                <p>
                    <?php if (!empty($search)): ?>
                        No residents found matching "<?= htmlspecialchars($search) ?>"
                    <?php else: ?>
                        No residents available. Please add residents first.
                    <?php endif; ?>
                </p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Generated IDs Section -->
    <div class="ids-section">
        <div class="section-header">
            <h3 class="section-title">
                <i class="fas fa-id-card"></i> Generated IDs
                <span style="font-size: 14px; color: #6c757d; margin-left: 10px;">
                    (<?= count($ids) ?> displayed)
                </span>
            </h3>
            
            <div class="status-filter">
                <button class="status-btn <?= $status === 'all' ? 'active' : '' ?>" 
                        onclick="filterIDs('all')">All</button>
                <button class="status-btn <?= $status === 'active' ? 'active' : '' ?>" 
                        onclick="filterIDs('active')">Active</button>
                <button class="status-btn <?= $status === 'expired' ? 'active' : '' ?>" 
                        onclick="filterIDs('expired')">Expired</button>
                <button class="status-btn <?= $status === 'archived' ? 'active' : '' ?>" 
                        onclick="filterIDs('archived')">Archived</button>
            </div>
        </div>
        
        <?php if (!empty($ids)): ?>
            <div class="ids-grid">
                <?php foreach ($ids as $id): ?>
                    <?php
                    $id_status = $id['display_status'];
                    $status_class = 'status-' . $id_status;
                    $expired_days = ($id_status === 'expired') ? date_diff(date_create($id['expiry_date']), date_create('now'))->days : 0;
                    ?>
                    
                    <div class="id-card">
                        <div class="id-header-card">
                            <h3>BARANGAY ID</h3>
                            <div class="id-number"><?= htmlspecialchars($id['id_number']) ?></div>
                        </div>
                        
                        <div class="id-photo-container">
                            <?php if (!empty($id['photo']) && file_exists($id['photo'])): ?>
                                <img src="<?= htmlspecialchars($id['photo']) ?>" 
                                     class="id-photo" 
                                     alt="ID Photo"
                                     loading="lazy"
                                     onerror="this.onerror=null; this.style.display='none'; createPlaceholder(this.parentNode);">
                            <?php else: ?>
                                <div class="id-photo placeholder"></div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- QR Code Display -->
                        <?php if (!empty($id['qr_code'])): ?>
                        <div class="id-qr-section">
                            <div class="id-qr">
                                <img src="<?= htmlspecialchars($id['qr_code']) ?>" 
                                     alt="QR Code"
                                     onclick="showQR('<?= htmlspecialchars($id['id_number']) ?>', '<?= htmlspecialchars($id['qr_code']) ?>')"
                                     style="cursor: pointer;"
                                     onerror="this.src='https://chart.googleapis.com/chart?chs=200x200&cht=qr&chl=ID_<?= urlencode($id['id_number']) ?>&choe=UTF-8'">
                            </div>
                            <div class="qr-label">Scan to Verify</div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="id-details">
                            <div class="id-detail">
                                <span class="id-label">Name:</span>
                                <span class="id-value"><?= htmlspecialchars($id['full_name']) ?></span>
                            </div>
                            <div class="id-detail">
                                <span class="id-label">Address:</span>
                                <span class="id-value"><?= htmlspecialchars($id['address']) ?></span>
                            </div>
                            <div class="id-detail">
                                <span class="id-label">Birthdate:</span>
                                <span class="id-value"><?= date('F d, Y', strtotime($id['birthdate'])) ?></span>
                            </div>
                            <div class="id-detail">
                                <span class="id-label">Issue Date:</span>
                                <span class="id-value"><?= date('F d, Y', strtotime($id['issue_date'])) ?></span>
                            </div>
                            <div class="id-detail">
                                <span class="id-label">Expiry Date:</span>
                                <span class="id-value"><?= date('F d, Y', strtotime($id['expiry_date'])) ?></span>
                            </div>
                            <?php if (!empty($id['contact_number'])): ?>
                            <div class="id-detail">
                                <span class="id-label">Contact:</span>
                                <span class="id-value"><?= htmlspecialchars($id['contact_number']) ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="id-status <?= $status_class ?>">
                            <?= ucfirst($id_status) ?>
                            <?php if ($id_status === 'expired'): ?>
                                <br><small>Expired <?= $expired_days ?> days ago</small>
                            <?php endif; ?>
                        </div>
                        
                        <div class="id-actions">
                            <!-- View button -->
                            <button class="btn btn-info btn-sm" onclick="viewID(<?= $id['id'] ?>)">
                                <i class="fas fa-eye"></i> View
                            </button>
                            
                            <!-- Print button - only for active IDs -->
                            <?php if ($id_status === 'active'): ?>
                                <button class="btn btn-print btn-sm" onclick="printID(<?= $id['id'] ?>)">
                                    <i class="fas fa-print"></i> Print
                                </button>
                            <?php else: ?>
                                <button class="btn btn-print btn-sm" disabled title="Print disabled for <?= $id_status ?> IDs">
                                    <i class="fas fa-print"></i> Print
                                </button>
                            <?php endif; ?>
                            
                            <!-- Renew button - for active IDs expiring soon or expired IDs -->
                            <?php if (($id_status === 'active' && strtotime($id['expiry_date']) <= strtotime('+30 days')) || $id_status === 'expired'): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="renew_id">
                                    <input type="hidden" name="id" value="<?= $id['id'] ?>">
                                    <button type="submit" class="btn btn-warning btn-sm" 
                                            onclick="return confirm('Renew this ID? A new ID number will be generated and the old one will be archived.')">
                                        <i class="fas fa-redo"></i> Renew
                                    </button>
                                </form>
                            <?php endif; ?>
                            
                            <!-- Archive/Activate buttons -->
                            <?php if ($id_status === 'active' || $id_status === 'expired'): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="archive_id">
                                    <input type="hidden" name="id" value="<?= $id['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm" 
                                            onclick="return confirm('Archive this ID? It will be moved to archived section.')">
                                        <i class="fas fa-archive"></i> Archive
                                    </button>
                                </form>
                            <?php elseif ($id_status === 'archived'): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="activate_id">
                                    <input type="hidden" name="id" value="<?= $id['id'] ?>">
                                    <button type="submit" class="btn btn-success btn-sm" 
                                            onclick="return confirm('Activate this ID? It will be moved to active section.')">
                                        <i class="fas fa-check"></i> Activate
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-data">
                <i class="fas fa-id-card fa-2x"></i>
                <h4>No IDs Found</h4>
                <p>
                    <?php if ($status === 'all'): ?>
                        No IDs have been generated yet. Generate your first Barangay ID!
                    <?php else: ?>
                        No <?= $status ?> IDs found.
                    <?php endif; ?>
                </p>
            </div>
        <?php endif; ?>
    </div>

    <!-- ===================== MODALS ===================== -->

    <!-- Generate ID Modal -->
    <div id="generateModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Generate Barangay ID</h3>
                <button type="button" class="close" onclick="closeGenerateModal()">&times;</button>
            </div>
            
            <div class="modal-body">
                <?php if ($selected_resident): ?>
                    <!-- Resident Information Summary -->
                    <div class="form-group" style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                        <h4 style="margin-top: 0; color: #2c3e50;">
                            <i class="fas fa-user-check"></i> Selected Resident
                        </h4>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                            <div>
                                <strong>Name:</strong><br>
                                <?php
                                $full_name = trim($selected_resident['first_name'] . ' ' . 
                                    ($selected_resident['middle_name'] ? $selected_resident['middle_name'] . ' ' : '') . 
                                    $selected_resident['last_name'] . 
                                    ($selected_resident['suffix'] ? ' ' . $selected_resident['suffix'] : ''));
                                echo htmlspecialchars($full_name);
                                ?>
                            </div>
                            <div>
                                <strong>ID:</strong><br>
                                <?= $selected_resident['resident_id'] ?>
                            </div>
                            <div>
                                <strong>Birthdate:</strong><br>
                                <?= date('F d, Y', strtotime($selected_resident['dob'])) ?>
                            </div>
                            <div>
                                <strong>Address:</strong><br>
                                <?= htmlspecialchars($selected_resident['address']) ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- ID Generation Form -->
                    <form method="POST" enctype="multipart/form-data" id="generateForm">
                        <input type="hidden" name="action" value="generate_id">
                        <input type="hidden" name="resident_id" value="<?= $selected_resident['resident_id'] ?>">
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Issue Date <span class="required">*</span></label>
                                <input type="date" name="issue_date" id="issue_date" class="form-control" required 
                                       value="<?= date('Y-m-d') ?>"
                                       min="<?= date('Y-m-d') ?>">
                                <div class="error-message" id="issue_date_error" style="display: none;"></div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Expiry Date <span class="required">*</span></label>
                                <input type="date" name="expiry_date" id="expiry_date" class="form-control" required 
                                       value="<?= date('Y-m-d', strtotime('+1 year')) ?>"
                                       min="<?= date('Y-m-d', strtotime('+1 day')) ?>">
                                <div class="error-message" id="expiry_date_error" style="display: none;"></div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">ID Photo (Optional)</label>
                            <input type="file" name="photo" id="photo" class="form-control" accept="image/*">
                            <small style="color: #6c757d; display: block; margin-top: 5px;">
                                Max size: 2MB, Formats: JPG, PNG, GIF
                            </small>
                            <div class="error-message" id="photo_error" style="display: none;"></div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Additional Notes</label>
                            <textarea name="notes" id="notes" class="form-control" rows="3" 
                                      placeholder="Any additional information..."></textarea>
                        </div>
                        
                        <div class="form-group" style="background: #e8f4fc; padding: 15px; border-radius: 8px; margin-top: 20px;">
                            <h5 style="margin-top: 0; color: #2c3e50;">
                                <i class="fas fa-qrcode"></i> QR Code Information
                            </h5>
                            <p style="margin-bottom: 0; font-size: 13px; color: #6c757d;">
                                A unique QR code will be generated for this ID. The QR code contains:
                                <ul style="margin: 10px 0 0 20px; font-size: 12px;">
                                    <li>ID Number</li>
                                    <li>Full Name</li>
                                    <li>Resident ID</li>
                                    <li>Issue & Expiry Dates</li>
                                    <li>Verification URL</li>
                                </ul>
                            </p>
                        </div>
                        
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" onclick="closeGenerateModal()">
                                <i class="fas fa-times"></i> Cancel
                            </button>
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-id-card"></i> Generate ID with QR Code
                            </button>
                        </div>
                    </form>
                    
                <?php else: ?>
                    <div class="no-data" style="padding: 20px;">
                        <i class="fas fa-user-slash fa-2x" style="margin-bottom: 10px;"></i>
                        <h4>No Resident Selected</h4>
                        <p>Please select a resident first from the list above.</p>
                        <button class="btn btn-primary" onclick="closeGenerateModal()">
                            <i class="fas fa-arrow-left"></i> Back to Residents
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- View Details Modal -->
    <div id="viewModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Barangay ID Details</h3>
                <div style="display: flex; gap: 10px; align-items: center;">
                    <button class="btn btn-print" onclick="printIDFromView()" title="Print ID">
                        <i class="fas fa-print"></i> Print
                    </button>
                    <button class="close" onclick="closeViewModal()">&times;</button>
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
                <h3 class="modal-title">Barangay ID Document</h3>
                <div style="display: flex; gap: 10px; align-items: center;">
                    <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
                        <i class="fas fa-print"></i> Print
                    </button>
                    <span class="close" onclick="closePrintModal()">&times;</span>
                </div>
            </div>
            <div class="modal-body" id="printContent">
                <!-- ID content will be loaded here -->
            </div>
        </div>
    </div>

    <!-- ===================== SCRIPT ===================== -->
    <script>
        // Modal Functions
        function openGenerateModal() {
            <?php if ($selected_resident): ?>
                document.getElementById('generateModal').style.display = 'flex';
            <?php else: ?>
                alert('Please select a resident first from the list.');
            <?php endif; ?>
        }

        function closeGenerateModal() {
            document.getElementById('generateModal').style.display = 'none';
            document.querySelectorAll('.error-message').forEach(el => {
                el.style.display = 'none';
                el.textContent = '';
            });
            document.querySelectorAll('.form-control.error').forEach(el => {
                el.classList.remove('error');
            });
        }

        function closeViewModal() {
            document.getElementById('viewModal').style.display = 'none';
        }

        function closePrintModal() {
            document.getElementById('printModal').style.display = 'none';
        }

        function selectResident(residentId) {
            const params = new URLSearchParams(window.location.search);
            params.set('resident_id', residentId);
            params.delete('search');
            
            document.body.style.cursor = 'wait';
            window.location.href = '?' + params.toString();
        }

        function filterIDs(filter) {
            const params = new URLSearchParams(window.location.search);
            params.set('status', filter);
            params.delete('page');
            
            window.location.href = '?' + params.toString();
        }

        // QR Code functions
        function showQR(idNumber, qrPath) {
            // Create a modal to show the QR code
            const modal = document.createElement('div');
            modal.className = 'modal';
            modal.style.display = 'flex';
            modal.innerHTML = `
                <div class="modal-content" style="max-width: 400px;">
                    <div class="modal-header">
                        <h3 class="modal-title">QR Code - ${idNumber}</h3>
                        <button type="button" class="close" onclick="this.parentElement.parentElement.parentElement.style.display='none'">&times;</button>
                    </div>
                    <div class="modal-body" style="text-align: center;">
                        <img src="${qrPath}" alt="QR Code" style="width: 250px; height: 250px;"
                             onerror="this.src='https://chart.googleapis.com/chart?chs=250x250&cht=qr&chl=ID_${encodeURIComponent(idNumber)}&choe=UTF-8'">
                        <p style="margin-top: 15px; color: #6c757d;">
                            <i class="fas fa-info-circle"></i> Scan to verify ID authenticity
                        </p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="this.parentElement.parentElement.parentElement.style.display='none'">
                            <i class="fas fa-times"></i> Close
                        </button>
                        <button type="button" class="btn btn-primary" onclick="downloadQR('${idNumber}', '${qrPath}')">
                            <i class="fas fa-download"></i> Download QR
                        </button>
                    </div>
                </div>
            `;
            
            document.body.appendChild(modal);
            
            // Close when clicking outside
            modal.onclick = function(e) {
                if (e.target === modal) {
                    modal.style.display = 'none';
                }
            };
        }

        function downloadQR(idNumber, qrPath) {
            const link = document.createElement('a');
            // Use fallback URL if original fails
            const qrUrl = qrPath || `https://chart.googleapis.com/chart?chs=200x200&cht=qr&chl=ID_${encodeURIComponent(idNumber)}&choe=UTF-8`;
            link.href = qrUrl;
            link.download = `QR_${idNumber}.png`;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }

        function createPlaceholder(container) {
            const placeholder = document.createElement('div');
            placeholder.className = 'id-photo placeholder';
            placeholder.style.width = '120px';
            placeholder.style.height = '120px';
            placeholder.style.borderRadius = '50%';
            placeholder.style.background = 'linear-gradient(135deg, #6c757d, #495057)';
            placeholder.style.display = 'flex';
            placeholder.style.alignItems = 'center';
            placeholder.style.justifyContent = 'center';
            placeholder.style.color = 'white';
            placeholder.style.fontSize = '40px';
            placeholder.style.margin = '0 auto 15px';
            placeholder.innerHTML = '👤';
            
            container.appendChild(placeholder);
        }

        // View ID Details
        function viewID(id) {
            fetch(`?module=id_generation&ajax=get_id_details&id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const idData = data.id;
                        const modalContent = document.getElementById('viewModalContent');
                        
                        // Format dates
                        const birthdate = new Date(idData.birthdate).toLocaleDateString('en-US', {
                            year: 'numeric',
                            month: 'long',
                            day: 'numeric'
                        });
                        const issueDate = new Date(idData.issue_date).toLocaleDateString('en-US', {
                            year: 'numeric',
                            month: 'long',
                            day: 'numeric'
                        });
                        const expiryDate = new Date(idData.expiry_date).toLocaleDateString('en-US', {
                            year: 'numeric',
                            month: 'long',
                            day: 'numeric'
                        });
                        
                        // Determine status
                        const today = new Date();
                        today.setHours(0, 0, 0, 0);
                        const expiry = new Date(idData.expiry_date);
                        let status = 'Active';
                        let statusClass = 'status-active';
                        
                        if (idData.is_archived == 1) {
                            status = 'Archived';
                            statusClass = 'status-archived';
                        } else if (expiry < today) {
                            status = 'Expired';
                            statusClass = 'status-expired';
                        }
                        
                        modalContent.innerHTML = `
                            <div style="text-align: center; margin-bottom: 20px;">
                                ${idData.photo ? 
                                    `<img src="${idData.photo}" alt="ID Photo" style="width: 150px; height: 150px; border-radius: 50%; object-fit: cover; border: 3px solid #3498db; margin-bottom: 15px;">` :
                                    `<div style="width: 150px; height: 150px; border-radius: 50%; background: linear-gradient(135deg, #6c757d, #495057); display: flex; align-items: center; justify-content: center; color: white; font-size: 50px; margin: 0 auto 15px;">👤</div>`
                                }
                                <h3 style="margin: 10px 0 5px 0; color: #2c3e50;">${idData.full_name}</h3>
                                <div class="${statusClass}" style="display: inline-block; padding: 6px 15px; border-radius: 20px; font-size: 12px; font-weight: bold;">
                                    ${status}
                                </div>
                            </div>
                            
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                                <h4 style="margin-top: 0; color: #2c3e50; border-bottom: 1px solid #dee2e6; padding-bottom: 10px;">ID Information</h4>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                                    <div>
                                        <strong>ID Number:</strong><br>
                                        <span style="font-family: monospace; font-size: 16px;">${idData.id_number}</span>
                                    </div>
                                    <div>
                                        <strong>Resident ID:</strong><br>
                                        ${idData.resident_id}
                                    </div>
                                    <div>
                                        <strong>Issue Date:</strong><br>
                                        ${issueDate}
                                    </div>
                                    <div>
                                        <strong>Expiry Date:</strong><br>
                                        ${expiryDate}
                                    </div>
                                </div>
                            </div>
                            
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                                <h4 style="margin-top: 0; color: #2c3e50; border-bottom: 1px solid #dee2e6; padding-bottom: 10px;">Personal Information</h4>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                                    <div>
                                        <strong>Birthdate:</strong><br>
                                        ${birthdate}
                                    </div>
                                    <div>
                                        <strong>Address:</strong><br>
                                        ${idData.address}
                                    </div>
                                    <div>
                                        <strong>Contact:</strong><br>
                                        ${idData.contact_number || 'N/A'}
                                    </div>
                                    <div>
                                        <strong>Email:</strong><br>
                                        ${idData.email || 'N/A'}
                                    </div>
                                </div>
                            </div>
                            
                            ${idData.qr_code ? `
                            <div style="text-align: center; padding: 20px; background: #f8f9fa; border-radius: 8px;">
                                <h4 style="margin-top: 0; color: #2c3e50;">QR Code</h4>
                                <img src="${idData.qr_code}" alt="QR Code" style="width: 150px; height: 150px; margin-bottom: 10px;"
                                     onerror="this.src='https://chart.googleapis.com/chart?chs=150x150&cht=qr&chl=ID_${encodeURIComponent(idData.id_number)}&choe=UTF-8'">
                                <p style="margin: 10px 0 0 0; color: #6c757d; font-size: 12px;">
                                    <i class="fas fa-info-circle"></i> Scan to verify ID authenticity
                                </p>
                            </div>
                            ` : ''}
                            
                            ${idData.notes ? `
                            <div style="margin-top: 20px;">
                                <h4 style="margin-top: 0; color: #2c3e50;">Notes</h4>
                                <div style="background: #f8f9fa; padding: 15px; border-radius: 8px;">
                                    ${idData.notes}
                                </div>
                            </div>
                            ` : ''}
                        `;
                        
                        // Store ID data for printing
                        modalContent.dataset.idData = JSON.stringify(idData);
                        
                        document.getElementById('viewModal').style.display = 'flex';
                    } else {
                        alert('Failed to load ID details.');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to load ID details.');
                });
        }

        // Print ID from View modal
        function printIDFromView() {
            const modalContent = document.getElementById('viewModalContent');
            const idData = JSON.parse(modalContent.dataset.idData || '{}');
            
            if (Object.keys(idData).length > 0) {
                printID(idData.id);
            }
        }

        // Print ID Function
        function printID(id) {
            fetch(`?module=id_generation&ajax=get_id_details&id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const idData = data.id;
                        
                        // Format dates
                        const birthdate = new Date(idData.birthdate).toLocaleDateString('en-US', {
                            year: 'numeric',
                            month: 'long',
                            day: 'numeric'
                        });
                        const issueDate = new Date(idData.issue_date).toLocaleDateString('en-US', {
                            year: 'numeric',
                            month: 'long',
                            day: 'numeric'
                        });
                        const expiryDate = new Date(idData.expiry_date).toLocaleDateString('en-US', {
                            year: 'numeric',
                            month: 'long',
                            day: 'numeric'
                        });
                        
                        // Calculate age
                        const birth = new Date(idData.birthdate);
                        const today = new Date();
                        let age = today.getFullYear() - birth.getFullYear();
                        const monthDiff = today.getMonth() - birth.getMonth();
                        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birth.getDate())) {
                            age--;
                        }
                        
                        const printContent = document.getElementById('printContent');
                        printContent.innerHTML = `
                            <div class="id-print-template" style="max-width: 800px; margin: 0 auto; padding: 30px; background: white; border: 2px solid #000;">
                                <!-- Header -->
                                <div style="text-align: center; margin-bottom: 30px; border-bottom: 2px solid #3498db; padding-bottom: 20px;">
                                    <h1 style="margin: 0; color: #2c3e50; font-size: 32px;">BARANGAY IDENTIFICATION CARD</h1>
                                    <h2 style="margin: 5px 0 0 0; color: #3498db; font-size: 24px;">BARANGAY ABUGON</h2>
                                    <p style="margin: 5px 0 0 0; color: #666; font-size: 14px;">Official Identification Card</p>
                                </div>
                                
                                <div style="display: flex; gap: 40px; margin-bottom: 30px;">
                                    <!-- Left Column - Photo and ID Info -->
                                    <div style="flex: 1; text-align: center;">
                                        <div style="margin-bottom: 20px;">
                                            ${idData.photo ? 
                                                `<img src="${idData.photo}" alt="ID Photo" style="width: 200px; height: 200px; border-radius: 10px; object-fit: cover; border: 3px solid #3498db;">` :
                                                `<div style="width: 200px; height: 200px; border-radius: 10px; background: linear-gradient(135deg, #6c757d, #495057); display: flex; align-items: center; justify-content: center; color: white; font-size: 80px; margin: 0 auto;">👤</div>`
                                            }
                                        </div>
                                        
                                        <div style="background: #f8f9fa; padding: 15px; border-radius: 8px;">
                                            <h3 style="margin: 0 0 10px 0; color: #2c3e50; font-size: 18px;">ID INFORMATION</h3>
                                            <div style="text-align: left; margin-bottom: 10px;">
                                                <strong>ID Number:</strong><br>
                                                <span style="font-family: monospace; font-size: 20px; font-weight: bold; color: #2c3e50;">${idData.id_number}</span>
                                            </div>
                                            <div style="text-align: left; margin-bottom: 10px;">
                                                <strong>Issue Date:</strong><br>
                                                ${issueDate}
                                            </div>
                                            <div style="text-align: left;">
                                                <strong>Expiry Date:</strong><br>
                                                ${expiryDate}
                                            </div>
                                        </div>
                                        
                                        ${idData.qr_code ? `
                                        <div style="margin-top: 20px;">
                                            <h4 style="margin: 0 0 10px 0; color: #2c3e50; font-size: 16px;">VERIFICATION QR CODE</h4>
                                            <img src="${idData.qr_code}" alt="QR Code" style="width: 150px; height: 150px;"
                                                 onerror="this.src='https://chart.googleapis.com/chart?chs=150x150&cht=qr&chl=ID_${encodeURIComponent(idData.id_number)}&choe=UTF-8'">
                                            <p style="margin: 10px 0 0 0; color: #666; font-size: 12px;">Scan to verify authenticity</p>
                                        </div>
                                        ` : ''}
                                    </div>
                                    
                                    <!-- Right Column - Personal Information -->
                                    <div style="flex: 2;">
                                        <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                                            <h3 style="margin: 0 0 15px 0; color: #2c3e50; font-size: 20px; border-bottom: 1px solid #dee2e6; padding-bottom: 10px;">PERSONAL INFORMATION</h3>
                                            
                                            <div style="margin-bottom: 15px;">
                                                <h4 style="margin: 0 0 5px 0; color: #2c3e50; font-size: 18px;">${idData.full_name}</h4>
                                                <p style="margin: 0; color: #666;">Age: ${age} years</p>
                                            </div>
                                            
                                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                                                <div>
                                                    <strong>Resident ID:</strong><br>
                                                    ${idData.resident_id}
                                                </div>
                                                <div>
                                                    <strong>Birthdate:</strong><br>
                                                    ${birthdate}
                                                </div>
                                            </div>
                                            
                                            <div style="margin-bottom: 15px;">
                                                <strong>Address:</strong><br>
                                                ${idData.address}
                                            </div>
                                            
                                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                                                <div>
                                                    <strong>Contact:</strong><br>
                                                    ${idData.contact_number || 'N/A'}
                                                </div>
                                                <div>
                                                    <strong>Email:</strong><br>
                                                    ${idData.email || 'N/A'}
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Signature Area -->
                                        <div style="margin-top: 40px; padding-top: 20px; border-top: 1px solid #ccc;">
                                            <div style="float: right; text-align: center; width: 250px;">
                                                <div style="border-top: 1px solid #000; width: 200px; margin: 40px auto 10px;"></div>
                                                <p style="margin: 0; font-weight: bold;">BARANGAY CAPTAIN</p>
                                                <p style="margin: 0; font-size: 12px;">Barangay Abugon</p>
                                            </div>
                                            
                                            <div style="float: left; text-align: center; width: 250px;">
                                                <div style="border-top: 1px solid #000; width: 200px; margin: 40px auto 10px;"></div>
                                                <p style="margin: 0; font-weight: bold;">BARANGAY SECRETARY</p>
                                                <p style="margin: 0; font-size: 12px;">Barangay Abugon</p>
                                            </div>
                                            
                                            <div style="clear: both;"></div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Footer -->
                                <div style="text-align: center; margin-top: 30px; padding-top: 20px; border-top: 2px solid #3498db; color: #666; font-size: 12px;">
                                    <p style="margin: 0;">This is an official document issued by Barangay Abugon</p>
                                    <p style="margin: 5px 0 0 0;">For verification, contact the Barangay Office</p>
                                    <p style="margin: 5px 0 0 0;">Generated on: ${new Date().toLocaleDateString()} ${new Date().toLocaleTimeString()}</p>
                                </div>
                            </div>
                        `;
                        
                        document.getElementById('printModal').style.display = 'flex';
                    } else {
                        alert('Failed to load ID for printing.');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to load ID for printing.');
                });
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modals = ['generateModal', 'viewModal', 'printModal'];
            modals.forEach(modalId => {
                const modal = document.getElementById(modalId);
                if (event.target === modal) {
                    if (modalId === 'generateModal') closeGenerateModal();
                    if (modalId === 'viewModal') closeViewModal();
                    if (modalId === 'printModal') closePrintModal();
                }
            });
        };

        // Auto-open modal if resident is selected
        <?php if ($selected_resident && !isset($_GET['success'])): ?>
            window.addEventListener('DOMContentLoaded', function() {
                setTimeout(() => {
                    openGenerateModal();
                }, 100);
            });
        <?php endif; ?>

        // Form validation
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('generateForm');
            if (form) {
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    document.querySelectorAll('.error-message').forEach(el => {
                        el.style.display = 'none';
                        el.textContent = '';
                    });
                    document.querySelectorAll('.form-control.error').forEach(el => {
                        el.classList.remove('error');
                    });
                    
                    let isValid = true;
                    
                    const issueDate = new Date(form.issue_date.value);
                    const today = new Date();
                    today.setHours(0, 0, 0, 0);
                    
                    if (isNaN(issueDate.getTime())) {
                        showError(form.issue_date, 'Please select a valid issue date.');
                        isValid = false;
                    } else if (issueDate < today) {
                        showError(form.issue_date, 'Issue date cannot be in the past.');
                        isValid = false;
                    }
                    
                    const expiryDate = new Date(form.expiry_date.value);
                    
                    if (isNaN(expiryDate.getTime())) {
                        showError(form.expiry_date, 'Please select a valid expiry date.');
                        isValid = false;
                    } else if (expiryDate <= issueDate) {
                        showError(form.expiry_date, 'Expiry date must be after issue date.');
                        isValid = false;
                    }
                    
                    const photoInput = form.photo;
                    if (photoInput.files.length > 0) {
                        const file = photoInput.files[0];
                        const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                        const maxSize = 2 * 1024 * 1024;
                        
                        if (!validTypes.includes(file.type)) {
                            showError(form.photo, 'Please upload a valid image file (JPG, PNG, GIF).');
                            isValid = false;
                        }
                        
                        if (file.size > maxSize) {
                            showError(form.photo, 'File size must be less than 2MB.');
                            isValid = false;
                        }
                    }
                    
                    if (isValid) {
                        const submitBtn = form.querySelector('button[type="submit"]');
                        const originalText = submitBtn.innerHTML;
                        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating ID...';
                        submitBtn.disabled = true;
                        
                        form.submit();
                    }
                });
            }
            
            // Real-time date validation
            const issueDateInput = document.getElementById('issue_date');
            const expiryDateInput = document.getElementById('expiry_date');
            
            if (issueDateInput) {
                issueDateInput.addEventListener('change', function() {
                    const minExpiryDate = new Date(this.value);
                    minExpiryDate.setDate(minExpiryDate.getDate() + 1);
                    
                    if (expiryDateInput) {
                        expiryDateInput.min = minExpiryDate.toISOString().split('T')[0];
                        
                        const currentExpiryDate = new Date(expiryDateInput.value);
                        if (currentExpiryDate <= new Date(this.value)) {
                            expiryDateInput.value = minExpiryDate.toISOString().split('T')[0];
                        }
                    }
                });
            }
        });

        function showError(input, message) {
            input.classList.add('error');
            const errorId = input.id + '_error';
            const errorDiv = document.getElementById(errorId);
            if (errorDiv) {
                errorDiv.textContent = message;
                errorDiv.style.display = 'block';
                errorDiv.style.color = '#e74c3c';
                errorDiv.style.fontSize = '12px';
                errorDiv.style.marginTop = '5px';
            }
        }

        // Handle image errors
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.id-photo[src]').forEach(img => {
                img.onerror = function() {
                    createPlaceholder(this.parentNode);
                    this.style.display = 'none';
                };
            });
        });

        // Handle Enter key in search
        document.addEventListener('keypress', function(e) {
            if (e.key === 'Enter' && e.target.classList.contains('search-input-field')) {
                e.target.form.submit();
            }
        });
    </script>
</body>
</html>