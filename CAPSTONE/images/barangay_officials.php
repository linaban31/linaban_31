<?php
// modules/barangay_officials.php
// This file should be placed in the modules/ directory

// Initialize variables
$success_message = '';
$error_message = '';
$show_archived = isset($_GET['show']) && $_GET['show'] === 'archived';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'add_official':
                    $stmt = $pdo->prepare("
                        INSERT INTO barangay_officials 
                        (name, position, contact_number, email, address, term_start, term_end, status, photo, is_archived) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0)
                    ");
                    
                    // Handle photo upload
                    $photo_path = null;
                    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                        $upload_dir = 'uploads/officials/';
                        if (!file_exists($upload_dir)) {
                            mkdir($upload_dir, 0777, true);
                        }
                        
                        $file_extension = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                        $photo_filename = uniqid() . '.' . $file_extension;
                        $photo_path = $upload_dir . $photo_filename;
                        
                        if (move_uploaded_file($_FILES['photo']['tmp_name'], $photo_path)) {
                            // Photo uploaded successfully
                        } else {
                            $photo_path = null;
                        }
                    }
                    
                    $stmt->execute([
                        $_POST['name'],
                        $_POST['position'],
                        $_POST['contact_number'],
                        $_POST['email'],
                        $_POST['address'],
                        $_POST['term_start'],
                        $_POST['term_end'],
                        $_POST['status'],
                        $photo_path
                    ]);
                    
                    $success_message = "Barangay official added successfully!";
                    break;
                    
                case 'edit_official':
                    $photo_path = $_POST['existing_photo'];
                    
                    // Handle new photo upload
                    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                        $upload_dir = 'uploads/officials/';
                        if (!file_exists($upload_dir)) {
                            mkdir($upload_dir, 0777, true);
                        }
                        
                        // Delete old photo if exists
                        if ($photo_path && file_exists($photo_path)) {
                            unlink($photo_path);
                        }
                        
                        $file_extension = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                        $photo_filename = uniqid() . '.' . $file_extension;
                        $photo_path = $upload_dir . $photo_filename;
                        
                        move_uploaded_file($_FILES['photo']['tmp_name'], $photo_path);
                    }
                    
                    $stmt = $pdo->prepare("
                        UPDATE barangay_officials 
                        SET name = ?, position = ?, contact_number = ?, email = ?, address = ?, 
                            term_start = ?, term_end = ?, status = ?, photo = ?
                        WHERE id = ?
                    ");
                    
                    $stmt->execute([
                        $_POST['name'],
                        $_POST['position'],
                        $_POST['contact_number'],
                        $_POST['email'],
                        $_POST['address'],
                        $_POST['term_start'],
                        $_POST['term_end'],
                        $_POST['status'],
                        $photo_path,
                        $_POST['official_id']
                    ]);
                    
                    $success_message = "Barangay official updated successfully!";
                    break;
                    
                case 'archive_official':
                    $stmt = $pdo->prepare("UPDATE barangay_officials SET is_archived = 1 WHERE id = ?");
                    $stmt->execute([$_POST['official_id']]);
                    
                    $success_message = "Barangay official archived successfully!";
                    break;
                    
                case 'restore_official':
                    $stmt = $pdo->prepare("UPDATE barangay_officials SET is_archived = 0 WHERE id = ?");
                    $stmt->execute([$_POST['official_id']]);
                    
                    $success_message = "Barangay official restored successfully!";
                    break;
                    
                case 'permanent_delete':
                    // Get photo path before deletion
                    $stmt = $pdo->prepare("SELECT photo FROM barangay_officials WHERE id = ?");
                    $stmt->execute([$_POST['official_id']]);
                    $official = $stmt->fetch();
                    
                    // Delete photo file if exists
                    if ($official && $official['photo'] && file_exists($official['photo'])) {
                        unlink($official['photo']);
                    }
                    
                    $stmt = $pdo->prepare("DELETE FROM barangay_officials WHERE id = ?");
                    $stmt->execute([$_POST['official_id']]);
                    
                    $success_message = "Barangay official permanently deleted!";
                    break;
            }
        }
    } catch (PDOException $e) {
        $error_message = "Database error: " . $e->getMessage();
    } catch (Exception $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}

// Get active barangay officials for main view
try {
    $stmt = $pdo->query("SELECT * FROM barangay_officials WHERE is_archived = 0 ORDER BY position, name");
    $active_officials = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get archived officials for popup
    $stmt = $pdo->query("SELECT * FROM barangay_officials WHERE is_archived = 1 ORDER BY position, name");
    $archived_officials_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get statistics
    $total_officials = count($active_officials);
    
    $stmt = $pdo->query("SELECT COUNT(*) as active FROM barangay_officials WHERE status = 'Active' AND is_archived = 0");
    $active_count = $stmt->fetch()['active'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as inactive FROM barangay_officials WHERE status = 'Inactive' AND is_archived = 0");
    $inactive_count = $stmt->fetch()['inactive'] ?? 0;
    
    $archived_count = count($archived_officials_list);
    
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
    $active_officials = [];
    $archived_officials_list = [];
    $total_officials = 0;
    $active_count = 0;
    $inactive_count = 0;
    $archived_count = 0;
}
?>

<style>
.officials-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 2px solid #ecf0f1;
}

.officials-title {
    font-size: 28px;
    font-weight: bold;
    color: #2c3e50;
    margin: 0;
}

.header-actions {
    display: flex;
    gap: 15px;
    align-items: center;
}

.add-official-btn {
    background: linear-gradient(135deg, #3498db, #2980b9);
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

.add-official-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(52, 152, 219, 0.4);
}

.print-btn {
    background: linear-gradient(135deg, #27ae60, #219653);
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

.print-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(39, 174, 96, 0.4);
}

.archive-btn {
    background: linear-gradient(135deg, #f39c12, #e67e22);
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

.archive-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(243, 156, 18, 0.4);
}

.officials-stats {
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
    cursor: pointer;
    transition: transform 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-5px);
}

.stat-card.total { border-left-color: #3498db; }
.stat-card.active { border-left-color: #2ecc71; }
.stat-card.inactive { border-left-color: #e74c3c; }
.stat-card.archived { border-left-color: #f39c12; }

.stat-number {
    font-size: 32px;
    font-weight: bold;
    margin-bottom: 5px;
}

.stat-card.total .stat-number { color: #3498db; }
.stat-card.active .stat-number { color: #2ecc71; }
.stat-card.inactive .stat-number { color: #e74c3c; }
.stat-card.archived .stat-number { color: #f39c12; }

.stat-label {
    color: #7f8c8d;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 14px;
}

.officials-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 25px;
    margin-top: 30px;
}

.official-card {
    background: white;
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
    border: 1px solid #ecf0f1;
    position: relative;
}

.official-card.archived {
    opacity: 0.8;
    border-left: 4px solid #f39c12;
}

.official-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.official-header {
    text-align: center;
    margin-bottom: 20px;
}

.official-photo {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    object-fit: cover;
    margin-bottom: 15px;
    border: 4px solid #ecf0f1;
}

.default-avatar {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea, #764ba2);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 32px;
    font-weight: bold;
    margin: 0 auto 15px auto;
}

.official-name {
    font-size: 20px;
    font-weight: bold;
    color: #2c3e50;
    margin-bottom: 5px;
}

.official-position {
    color: #3498db;
    font-weight: 600;
    font-size: 16px;
    margin-bottom: 15px;
}

.official-details {
    text-align: left;
}

.detail-row {
    display: flex;
    align-items: center;
    margin-bottom: 10px;
    font-size: 14px;
}

.detail-row i {
    width: 20px;
    color: #7f8c8d;
    margin-right: 10px;
}

.status-badge {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
}

.status-active {
    background: #d5f4e6;
    color: #27ae60;
}

.status-inactive {
    background: #fadbd8;
    color: #e74c3c;
}

.status-archived {
    background: #fef5e7;
    color: #f39c12;
}

.official-actions {
    display: flex;
    gap: 10px;
    justify-content: center;
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid #ecf0f1;
}

.btn {
    padding: 8px 16px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.btn-edit {
    background: #f39c12;
    color: white;
}

.btn-edit:hover {
    background: #e67e22;
}

.btn-archive {
    background: #95a5a6;
    color: white;
}

.btn-archive:hover {
    background: #7f8c8d;
}

.btn-restore {
    background: #2ecc71;
    color: white;
}

.btn-restore:hover {
    background: #27ae60;
}

.btn-delete {
    background: #e74c3c;
    color: white;
}

.btn-delete:hover {
    background: #c0392b;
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

.form-group {
    margin-bottom: 20px;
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

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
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
}

.btn-primary:hover {
    background: linear-gradient(135deg, #2980b9, #1f5f8b);
}

.btn-secondary {
    background: #95a5a6;
    color: white;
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

.no-officials {
    text-align: center;
    padding: 60px 20px;
    color: #7f8c8d;
}

.no-officials i {
    font-size: 64px;
    margin-bottom: 20px;
    opacity: 0.5;
}

/* Archived Officials Popup Grid */
.archived-officials-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 20px;
    max-height: 60vh;
    overflow-y: auto;
    padding: 10px;
}

.archived-official-card {
    background: white;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.1);
    border-left: 4px solid #f39c12;
}

.archived-official-header {
    text-align: center;
    margin-bottom: 15px;
}

.archived-official-photo {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    object-fit: cover;
    margin-bottom: 10px;
    border: 3px solid #ecf0f1;
}

.archived-default-avatar {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea, #764ba2);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 24px;
    font-weight: bold;
    margin: 0 auto 10px auto;
}

.archived-official-name {
    font-size: 16px;
    font-weight: bold;
    color: #2c3e50;
    margin-bottom: 5px;
}

.archived-official-position {
    color: #3498db;
    font-weight: 600;
    font-size: 14px;
    margin-bottom: 10px;
}

.archived-official-details {
    text-align: left;
    font-size: 13px;
}

.archived-detail-row {
    display: flex;
    align-items: center;
    margin-bottom: 8px;
}

.archived-detail-row i {
    width: 18px;
    color: #7f8c8d;
    margin-right: 8px;
    font-size: 12px;
}

/* Print Styles */
@media print {
    body * {
        visibility: hidden;
    }
    
    .printable-content, .printable-content * {
        visibility: visible;
    }
    
    .printable-content {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
    }
    
    .no-print {
        display: none !important;
    }
    
    .official-card {
        break-inside: avoid;
        page-break-inside: avoid;
    }
    
    .btn, .header-actions, .modal {
        display: none !important;
    }
}

@media (max-width: 768px) {
    .officials-header {
        flex-direction: column;
        gap: 15px;
        text-align: center;
    }
    
    .header-actions {
        flex-wrap: wrap;
        justify-content: center;
    }
    
    .officials-stats {
        grid-template-columns: 1fr;
    }
    
    .officials-grid {
        grid-template-columns: 1fr;
    }
    
    .archived-officials-grid {
        grid-template-columns: 1fr;
    }
    
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .modal-content {
        margin: 10% auto;
        width: 95%;
    }
    
    .official-actions {
        flex-wrap: wrap;
    }
}
</style>

<div class="officials-container">
    <!-- Header -->
    <div class="officials-header">
        <h2 class="officials-title">
            <i class="fas fa-user-tie"></i> Barangay Officials
        </h2>
        <div class="header-actions no-print">
            <button class="print-btn" onclick="printOfficials()">
                <i class="fas fa-print"></i> Print List
            </button>
            <button class="add-official-btn" onclick="openAddModal()">
                <i class="fas fa-plus"></i> Add New Official
            </button>
        </div>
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

    <!-- Statistics Cards (Clickable) -->
    <div class="officials-stats">
        <div class="stat-card total" onclick="showAllOfficials()">
            <div class="stat-number"><?= $total_officials ?></div>
            <div class="stat-label">Total Active Officials</div>
        </div>
        <div class="stat-card active" onclick="filterByStatus('Active')">
            <div class="stat-number"><?= $active_count ?></div>
            <div class="stat-label">Active Officials</div>
        </div>
        <div class="stat-card inactive" onclick="filterByStatus('Inactive')">
            <div class="stat-number"><?= $inactive_count ?></div>
            <div class="stat-label">Inactive Officials</div>
        </div>
        <div class="stat-card archived" onclick="showArchivedOfficials()">
            <div class="stat-number"><?= $archived_count ?></div>
            <div class="stat-label">Archived Officials</div>
        </div>
    </div>

    <!-- Active Officials Grid -->
    <div class="officials-grid" id="printableContent">
        <?php if (empty($active_officials)): ?>
            <div class="no-officials">
                <i class="fas fa-users"></i>
                <h3>No Active Barangay Officials Found</h3>
                <p>Start by adding your first barangay official using the "Add New Official" button above.</p>
            </div>
        <?php else: ?>
            <?php foreach ($active_officials as $official): ?>
                <div class="official-card">
                    <div class="official-header">
                        <?php if ($official['photo'] && file_exists($official['photo'])): ?>
                            <img src="<?= htmlspecialchars($official['photo']) ?>" alt="<?= htmlspecialchars($official['name']) ?>" class="official-photo">
                        <?php else: ?>
                            <div class="default-avatar">
                                <?= strtoupper(substr($official['name'], 0, 1)) ?>
                            </div>
                        <?php endif; ?>
                        <div class="official-name"><?= htmlspecialchars($official['name']) ?></div>
                        <div class="official-position"><?= htmlspecialchars($official['position']) ?></div>
                    </div>
                    
                    <div class="official-details">
                        <?php if ($official['contact_number']): ?>
                            <div class="detail-row">
                                <i class="fas fa-phone"></i>
                                <span><?= htmlspecialchars($official['contact_number']) ?></span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($official['email']): ?>
                            <div class="detail-row">
                                <i class="fas fa-envelope"></i>
                                <span><?= htmlspecialchars($official['email']) ?></span>
                            </div>
                        <?php endif; ?>
                        
                        <div class="detail-row">
                            <i class="fas fa-calendar"></i>
                            <span><?= date('Y', strtotime($official['term_start'])) ?> - <?= date('Y', strtotime($official['term_end'])) ?></span>
                        </div>
                        
                        <div class="detail-row">
                            <i class="fas fa-info-circle"></i>
                            <span class="status-badge status-<?= strtolower($official['status']) ?>">
                                <?= htmlspecialchars($official['status']) ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="official-actions no-print">
                        <button class="btn btn-edit" onclick="openEditModal(<?= $official['id'] ?>)">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <button class="btn btn-archive" onclick="confirmArchive(<?= $official['id'] ?>, '<?= htmlspecialchars($official['name']) ?>')">
                            <i class="fas fa-archive"></i> Archive
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Add/Edit Modal -->
<div id="officialModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title" id="modalTitle">Add New Official</h3>
            <button class="close-btn" onclick="closeModal()">&times;</button>
        </div>
        <form id="officialForm" method="POST" enctype="multipart/form-data">
            <div class="modal-body">
                <input type="hidden" name="action" id="formAction" value="add_official">
                <input type="hidden" name="official_id" id="officialId">
                <input type="hidden" name="existing_photo" id="existingPhoto">
                
                <div class="form-group">
                    <label for="name">Full Name *</label>
                    <input type="text" name="name" id="name" required>
                </div>
                
                <div class="form-group">
                    <label for="position">Position *</label>
                    <select name="position" id="position" required>
                        <option value="">Select Position</option>
                        <option value="Barangay Captain">Barangay Captain</option>
                        <option value="Barangay Kagawad">Barangay Kagawad</option>
                        <option value="SK Chairman">SK Chairman</option>
                        <option value="Barangay Secretary">Barangay Secretary</option>
                        <option value="Barangay Treasurer">Barangay Treasurer</option>
                        <option value="Barangay Tanod">Barangay Tanod</option>
                    </select>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="contact_number">Contact Number</label>
                        <input type="text" name="contact_number" id="contact_number">
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" name="email" id="email">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="address">Address</label>
                    <textarea name="address" id="address" rows="3"></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="term_start">Term Start *</label>
                        <input type="date" name="term_start" id="term_start" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="term_end">Term End *</label>
                        <input type="date" name="term_end" id="term_end" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="status">Status *</label>
                        <select name="status" id="status" required>
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="photo">Photo</label>
                        <input type="file" name="photo" id="photo" accept="image/*">
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn btn-primary" id="submitBtn">Add Official</button>
            </div>
        </form>
    </div>
</div>

<!-- Archived Officials Popup Modal -->
<div id="archivedModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Archived Barangay Officials</h3>
            <button class="close-btn" onclick="closeArchivedModal()">&times;</button>
        </div>
        <div class="modal-body">
            <?php if (empty($archived_officials_list)): ?>
                <div class="no-officials" style="padding: 40px 20px;">
                    <i class="fas fa-archive"></i>
                    <h3>No Archived Officials Found</h3>
                    <p>There are no archived barangay officials at the moment.</p>
                </div>
            <?php else: ?>
                <div class="archived-officials-grid">
                    <?php foreach ($archived_officials_list as $official): ?>
                        <div class="archived-official-card">
                            <div class="archived-official-header">
                                <?php if ($official['photo'] && file_exists($official['photo'])): ?>
                                    <img src="<?= htmlspecialchars($official['photo']) ?>" alt="<?= htmlspecialchars($official['name']) ?>" class="archived-official-photo">
                                <?php else: ?>
                                    <div class="archived-default-avatar">
                                        <?= strtoupper(substr($official['name'], 0, 1)) ?>
                                    </div>
                                <?php endif; ?>
                                <div class="archived-official-name"><?= htmlspecialchars($official['name']) ?></div>
                                <div class="archived-official-position"><?= htmlspecialchars($official['position']) ?></div>
                            </div>
                            
                            <div class="archived-official-details">
                                <?php if ($official['contact_number']): ?>
                                    <div class="archived-detail-row">
                                        <i class="fas fa-phone"></i>
                                        <span><?= htmlspecialchars($official['contact_number']) ?></span>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($official['email']): ?>
                                    <div class="archived-detail-row">
                                        <i class="fas fa-envelope"></i>
                                        <span><?= htmlspecialchars($official['email']) ?></span>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="archived-detail-row">
                                    <i class="fas fa-calendar"></i>
                                    <span><?= date('Y', strtotime($official['term_start'])) ?> - <?= date('Y', strtotime($official['term_end'])) ?></span>
                                </div>
                                
                                <div class="archived-detail-row">
                                    <i class="fas fa-info-circle"></i>
                                    <span class="status-badge status-<?= strtolower($official['status']) ?>">
                                        <?= htmlspecialchars($official['status']) ?>
                                    </span>
                                </div>
                                
                                <div class="archived-detail-row">
                                    <i class="fas fa-archive"></i>
                                    <span class="status-badge status-archived">Archived</span>
                                </div>
                            </div>
                            
                            <div style="margin-top: 15px; display: flex; gap: 10px; justify-content: center;">
                                <button class="btn btn-restore" onclick="confirmRestore(<?= $official['id'] ?>, '<?= htmlspecialchars($official['name']) ?>')" style="padding: 6px 12px; font-size: 12px;">
                                    <i class="fas fa-undo"></i> Restore
                                </button>
                                <button class="btn btn-delete" onclick="confirmPermanentDelete(<?= $official['id'] ?>, '<?= htmlspecialchars($official['name']) ?>')" style="padding: 6px 12px; font-size: 12px;">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeArchivedModal()">Close</button>
        </div>
    </div>
</div>

<!-- Hidden Forms -->
<form id="archiveForm" method="POST" style="display: none;">
    <input type="hidden" name="action" value="archive_official">
    <input type="hidden" name="official_id" id="archiveOfficialId">
</form>

<form id="restoreForm" method="POST" style="display: none;">
    <input type="hidden" name="action" value="restore_official">
    <input type="hidden" name="official_id" id="restoreOfficialId">
</form>

<form id="deleteForm" method="POST" style="display: none;">
    <input type="hidden" name="action" value="permanent_delete">
    <input type="hidden" name="official_id" id="deleteOfficialId">
</form>

<script>
function openAddModal() {
    document.getElementById('modalTitle').textContent = 'Add New Official';
    document.getElementById('formAction').value = 'add_official';
    document.getElementById('submitBtn').textContent = 'Add Official';
    document.getElementById('officialForm').reset();
    document.getElementById('officialId').value = '';
    document.getElementById('existingPhoto').value = '';
    document.getElementById('officialModal').style.display = 'block';
}

function openEditModal(officialId) {
    // Get official data from the page
    let officialData = null;
    
    // Find the official data from the rendered cards
    <?php foreach ($active_officials as $official): ?>
    if (officialId === <?= $official['id'] ?>) {
        officialData = <?= json_encode($official) ?>;
    }
    <?php endforeach; ?>
    
    if (officialData) {
        document.getElementById('modalTitle').textContent = 'Edit Official';
        document.getElementById('formAction').value = 'edit_official';
        document.getElementById('submitBtn').textContent = 'Update Official';
        document.getElementById('officialId').value = officialData.id;
        document.getElementById('existingPhoto').value = officialData.photo || '';
        
        document.getElementById('name').value = officialData.name;
        document.getElementById('position').value = officialData.position;
        document.getElementById('contact_number').value = officialData.contact_number || '';
        document.getElementById('email').value = officialData.email || '';
        document.getElementById('address').value = officialData.address || '';
        document.getElementById('term_start').value = officialData.term_start;
        document.getElementById('term_end').value = officialData.term_end;
        document.getElementById('status').value = officialData.status;
        
        document.getElementById('officialModal').style.display = 'block';
    }
}

function closeModal() {
    document.getElementById('officialModal').style.display = 'none';
}

function showArchivedOfficials() {
    document.getElementById('archivedModal').style.display = 'block';
}

function closeArchivedModal() {
    document.getElementById('archivedModal').style.display = 'none';
}

function showAllOfficials() {
    // Show all officials (remove any active filters)
    const cards = document.querySelectorAll('.official-card');
    cards.forEach(card => {
        card.style.display = 'block';
    });
}

function filterByStatus(status) {
    const cards = document.querySelectorAll('.official-card');
    cards.forEach(card => {
        const statusElement = card.querySelector('.status-badge');
        if (statusElement && statusElement.textContent.trim() === status) {
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });
}

function confirmArchive(officialId, officialName) {
    if (confirm(`Are you sure you want to archive ${officialName}? The official will be moved to archived list.`)) {
        document.getElementById('archiveOfficialId').value = officialId;
        document.getElementById('archiveForm').submit();
    }
}

function confirmRestore(officialId, officialName) {
    if (confirm(`Are you sure you want to restore ${officialName}? The official will be moved back to active list.`)) {
        document.getElementById('restoreOfficialId').value = officialId;
        document.getElementById('restoreForm').submit();
    }
}

function confirmPermanentDelete(officialId, officialName) {
    if (confirm(`Are you sure you want to PERMANENTLY delete ${officialName}? This action cannot be undone and all data will be lost.`)) {
        document.getElementById('deleteOfficialId').value = officialId;
        document.getElementById('deleteForm').submit();
    }
}

function printOfficials() {
    // Create a printable version with table format
    const currentDate = new Date().toLocaleDateString('en-US', { 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric' 
    });
    
    const printWindow = window.open('', '_blank');
    
    // Create table rows for officials
    let tableRows = '';
    <?php foreach ($active_officials as $official): ?>
    tableRows += `
        <tr>
            <td style="border: 1px solid #000; padding: 8px;"><?= htmlspecialchars($official['name']) ?></td>
            <td style="border: 1px solid #000; padding: 8px;"><?= htmlspecialchars($official['position']) ?></td>
            <td style="border: 1px solid #000; padding: 8px;"><?= htmlspecialchars($official['contact_number'] ?? 'N/A') ?></td>
            <td style="border: 1px solid #000; padding: 8px;"><?= htmlspecialchars($official['email'] ?? 'N/A') ?></td>
            <td style="border: 1px solid #000; padding: 8px;"><?= htmlspecialchars($official['address'] ?? 'N/A') ?></td>
            <td style="border: 1px solid #000; padding: 8px;"><?= date('M d, Y', strtotime($official['term_start'])) ?></td>
            <td style="border: 1px solid #000; padding: 8px;"><?= date('M d, Y', strtotime($official['term_end'])) ?></td>
            <td style="border: 1px solid #000; padding: 8px;"><?= htmlspecialchars($official['status']) ?></td>
        </tr>
    `;
    <?php endforeach; ?>
    
    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>BARANGAY OFFICIALS LIST - BARANGAY ABUGON</title>
            <style>
                @page {
                    margin: 0.5in;
                    size: letter;
                }
                body {
                    font-family: 'Times New Roman', Times, serif;
                    margin: 0;
                    padding: 20px;
                    color: #000;
                    font-size: 12pt;
                    line-height: 1.5;
                }
                .cert-header {
                    margin-bottom: 30px;
                }
                .header-content {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    margin-bottom: 20px;
                }
                .cert-logo {
                    width: 90px;
                    height: 90px;
                }
                .cert-logo img {
                    width: 100%;
                    height: 100%;
                    object-fit: contain;
                }
                .header-center {
                    text-align: center;
                    flex: 1;
                }
                .header-center div:first-child {
                    font-weight: bold;
                    font-size: 14pt;
                    margin-bottom: 2px;
                }
                .header-center div:nth-child(2) {
                    font-size: 13pt;
                    margin-bottom: 2px;
                }
                .header-center div:nth-child(3) {
                    font-size: 12pt;
                    margin-bottom: 2px;
                }
                .header-center div:nth-child(4) {
                    font-size: 12pt;
                    margin-bottom: 2px;
                    text-transform: uppercase;
                }
                .barangay-name {
                    font-weight: bold;
                    font-size: 16pt;
                    margin-top: 5px;
                    text-transform: uppercase;
                }
                .document-title {
                    font-size: 14pt;
                    font-weight: bold;
                    text-transform: uppercase;
                    text-align: center;
                    margin: 20px 0;
                    text-decoration: underline;
                }
                .print-date {
                    font-size: 11pt;
                    text-align: center;
                    margin-bottom: 20px;
                    font-style: italic;
                }
                .officials-table {
                    width: 100%;
                    border-collapse: collapse;
                    margin-top: 20px;
                    font-size: 11pt;
                }
                .officials-table th {
                    background-color: #f2f2f2;
                    border: 2px solid #000;
                    padding: 10px;
                    text-align: center;
                    font-weight: bold;
                    text-transform: uppercase;
                }
                .officials-table td {
                    border: 1px solid #000;
                    padding: 8px;
                    text-align: left;
                }
                .footer {
                    text-align: center;
                    margin-top: 40px;
                    padding-top: 20px;
                    border-top: 1px solid #000;
                    font-size: 10pt;
                    color: #666;
                }
                .signature-section {
                    margin-top: 60px;
                    text-align: center;
                }
                .signature-line {
                    width: 300px;
                    border-top: 1px solid #000;
                    margin: 60px auto 5px auto;
                }
                .signature-label {
                    font-size: 11pt;
                    font-weight: bold;
                }
                .summary {
                    margin-top: 20px;
                    font-size: 11pt;
                    text-align: right;
                }
                @media print {
                    body {
                        padding: 0;
                    }
                    .officials-table {
                        page-break-inside: auto;
                    }
                    .officials-table tr {
                        page-break-inside: avoid;
                        page-break-after: auto;
                    }
                }
            </style>
        </head>
        <body>
            <div class="cert-header">
                <div class="header-content">
                    <div class="cert-logo">
                        <img src="images/logo1.jpg" alt="Municipality Logo">
                    </div>
                    
                    <div class="header-center">
                        <div>Republic of the Philippines</div>
                        <div>Republic of the Philippines</div>
                        <div>Province of Cebu</div>
                        <div>MUNICIPALITY OF SIBONGA</div>
                        <div class="barangay-name">BARANGAY ABUGON</div>
                    </div>
                    
                    <div class="cert-logo">
                        <img src="images/logo2.jpg" alt="Barangay Logo">
                    </div>
                </div>

                <div class="document-title">List of Barangay Officials</div>
                <div class="print-date">As of ${currentDate}</div>
            </div>
            
            <table class="officials-table">
                <thead>
                    <tr>
                        <th>Full Name</th>
                        <th>Position</th>
                        <th>Contact Number</th>
                        <th>Email Address</th>
                        <th>Address</th>
                        <th>Term Start</th>
                        <th>Term End</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    ${tableRows}
                </tbody>
            </table>
            
            <div class="summary">
                <p><strong>Total Officials:</strong> <?= $total_officials ?></p>
                <p><strong>Active:</strong> <?= $active_count ?> | <strong>Inactive:</strong> <?= $inactive_count ?></p>
            </div>
            
            <div class="footer">
                <p>This is an official document of Barangay Abugo, Sibonga, Cebu</p>
            </div>
        </body>
        </html>
    `);
    printWindow.document.close();
    printWindow.focus();
    
    // Wait for content to load then print
    setTimeout(() => {
        printWindow.print();
        printWindow.close();
    }, 500);
}

// Close modals when clicking outside of them
window.onclick = function(event) {
    const officialModal = document.getElementById('officialModal');
    const archivedModal = document.getElementById('archivedModal');
    
    if (event.target === officialModal) {
        closeModal();
    }
    if (event.target === archivedModal) {
        closeArchivedModal();
    }
}

// Handle form validation
document.getElementById('officialForm').addEventListener('submit', function(e) {
    const termStart = new Date(document.getElementById('term_start').value);
    const termEnd = new Date(document.getElementById('term_end').value);
    
    if (termEnd <= termStart) {
        e.preventDefault();
        alert('Term end date must be after term start date.');
        return false;
    }
});
</script>