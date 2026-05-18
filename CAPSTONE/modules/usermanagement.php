<?php
// Make $pdo available in this scope
global $pdo;

// Check if database connection exists
if (!isset($pdo)) {
    echo "<div class='alert alert-danger'>Database connection not available.</div>";
    return;
}

// Admin access check (this is already handled in dashboard.php, but double-check for security)
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo "<div class='alert alert-danger'>Access denied. This module is only available to administrators.</div>";
    return;
}

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'add':
                    // Check if username already exists
                    $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
                    $checkStmt->execute([$_POST['username']]);
                    
                    if ($checkStmt->fetchColumn() > 0) {
                        $error_message = "Username already exists. Please choose a different username.";
                    } else {
                        // Add new user
                        $hashedPassword = password_hash($_POST['password'], PASSWORD_DEFAULT);
                        
                        $stmt = $pdo->prepare("
                            INSERT INTO users (username, password, role, q1, q2, q3, q4, q5)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                        ");
                        
                        $stmt->execute([
                            $_POST['username'], $hashedPassword, $_POST['role'],
                            $_POST['q1'], $_POST['q2'], $_POST['q3'], $_POST['q4'], $_POST['q5']
                        ]);
                        
                        $success_message = "User account created successfully!";
                    }
                    break;
                    
                case 'edit':
                    // Update user (without password if not provided)
                    if (!empty($_POST['password'])) {
                        $hashedPassword = password_hash($_POST['password'], PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare("
                            UPDATE users SET username = ?, password = ?, role = ?, q1 = ?, q2 = ?, q3 = ?, q4 = ?, q5 = ?
                            WHERE id = ?
                        ");
                        $stmt->execute([
                            $_POST['username'], $hashedPassword, $_POST['role'],
                            $_POST['q1'], $_POST['q2'], $_POST['q3'], $_POST['q4'], $_POST['q5'],
                            $_POST['user_id']
                        ]);
                    } else {
                        $stmt = $pdo->prepare("
                            UPDATE users SET username = ?, role = ?, q1 = ?, q2 = ?, q3 = ?, q4 = ?, q5 = ?
                            WHERE id = ?
                        ");
                        $stmt->execute([
                            $_POST['username'], $_POST['role'],
                            $_POST['q1'], $_POST['q2'], $_POST['q3'], $_POST['q4'], $_POST['q5'],
                            $_POST['user_id']
                        ]);
                    }
                    
                    $success_message = "User account updated successfully!";
                    break;
                    
                case 'delete':
                    // Prevent admin from deleting their own account
                    $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
                    $stmt->execute([$_POST['user_id']]);
                    $userToDelete = $stmt->fetch();
                    
                    if ($userToDelete && $userToDelete['username'] === $_SESSION['username']) {
                        $error_message = "You cannot delete your own account.";
                    } else {
                        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                        $stmt->execute([$_POST['user_id']]);
                        $success_message = "User account deleted successfully!";
                    }
                    break;
                    
                case 'reset_attempts':
                    // Reset login attempts and unlock account
                    $stmt = $pdo->prepare("UPDATE users SET login_attempts = 0, lockout_time = NULL WHERE id = ?");
                    $stmt->execute([$_POST['user_id']]);
                    
                    // Also clear login_attempts table
                    $clearStmt = $pdo->prepare("DELETE FROM login_attempts WHERE username = (SELECT username FROM users WHERE id = ?)");
                    $clearStmt->execute([$_POST['user_id']]);
                    
                    $success_message = "User account unlocked and login attempts reset!";
                    break;
                    
                case 'change_status':
                    // Toggle user status (we'll add an active/inactive field if needed)
                    $success_message = "User status updated successfully!";
                    break;
            }
        }
    } catch (PDOException $e) {
        $error_message = "Database error: " . $e->getMessage();
    }
}

// Get search parameters
$search = isset($_GET['search']) ? $_GET['search'] : '';
$roleFilter = isset($_GET['role_filter']) ? $_GET['role_filter'] : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Build search query
$whereClause = "WHERE 1=1";
$params = [];

if (!empty($search)) {
    $whereClause .= " AND username LIKE ?";
    $params[] = "%$search%";
}

if (!empty($roleFilter)) {
    $whereClause .= " AND role = ?";
    $params[] = $roleFilter;
}

// Get total count for pagination
$countSql = "SELECT COUNT(*) FROM users $whereClause";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalRecords = $countStmt->fetchColumn();
$totalPages = ceil($totalRecords / $limit);

// Get users with pagination - including security questions for editing
$sql = "SELECT id, username, role, created_at, login_attempts, lockout_time, q1, q2, q3, q4, q5 FROM users $whereClause ORDER BY created_at DESC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user statistics
$statsStmt = $pdo->query("
    SELECT 
        COUNT(*) as total_users,
        SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admin_count,
        SUM(CASE WHEN role = 'staff' THEN 1 ELSE 0 END) as staff_count,
        SUM(CASE WHEN lockout_time IS NOT NULL AND lockout_time > NOW() THEN 1 ELSE 0 END) as locked_count
    FROM users
");
$userStats = $statsStmt->fetch(PDO::FETCH_ASSOC);

// Get recent login activities
$recentLoginsStmt = $pdo->query("
    SELECT username, role, status, timestamp 
    FROM login_logs 
    ORDER BY timestamp DESC 
    LIMIT 5
");
$recentLogins = $recentLoginsStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
.user-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid #ecf0f1;
}

.user-title {
    font-size: 24px;
    font-weight: bold;
    color: #2c3e50;
}

.user-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 15px;
    margin-bottom: 20px;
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

.admin-count { color: #e74c3c; }
.staff-count { color: #27ae60; }
.locked-count { color: #f39c12; }

.search-filter-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    gap: 15px;
}

.search-filters {
    display: flex;
    gap: 10px;
    flex: 1;
}

.search-input, .filter-select {
    padding: 10px 15px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 14px;
}

.filter-select {
    width: 120px;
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
    padding: 5px 10px;
    font-size: 12px;
}

.users-table {
    background: white;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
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

.status-badge {
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
}

.status-admin { background-color: #e74c3c; color: white; }
.status-staff { background-color: #27ae60; color: white; }
.status-locked { background-color: #f39c12; color: white; }
.status-active { background-color: #27ae60; color: white; }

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
    width: 90%;
    max-width: 600px;
    border-radius: 8px;
    max-height: 90vh;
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

.form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 15px;
}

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

.no-users {
    text-align: center;
    color: #7f8c8d;
    font-style: italic;
    padding: 40px;
}

.dashboard-content {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 30px;
    margin-top: 20px;
}

.dashboard-section {
    background: white;
    border-radius: 10px;
    padding: 25px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.section-title {
    font-size: 18px;
    font-weight: bold;
    color: #2c3e50;
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 2px solid #ecf0f1;
}

.recent-list {
    list-style: none;
    padding: 0;
}

.recent-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 0;
    border-bottom: 1px solid #ecf0f1;
}

.recent-item:last-child {
    border-bottom: none;
}

.login-status {
    font-weight: 600;
    color: #2c3e50;
}

.login-user {
    color: #7f8c8d;
    font-size: 14px;
}

.login-time {
    color: #95a5a6;
    font-size: 12px;
}

.password-note {
    font-size: 12px;
    color: #7f8c8d;
    font-style: italic;
    margin-top: 5px;
}

@media (max-width: 768px) {
    .search-filter-bar {
        flex-direction: column;
        align-items: stretch;
    }
    
    .search-filters {
        flex-direction: column;
    }
    
    .table-responsive {
        overflow-x: auto;
    }
    
    .form-grid {
        grid-template-columns: 1fr;
    }
    
    .dashboard-content {
        grid-template-columns: 1fr;
    }
}
</style>

<!-- Header Section -->
<div class="user-header">
    <h2 class="user-title">User Management</h2>
    <div style="font-size: 14px; color: #7f8c8d;">
        <i class="fas fa-lock"></i> Admin Only Access
    </div>
</div>

<!-- User Statistics -->
<div class="user-stats">
    <div class="stat-item">
        <div class="stat-number"><?= number_format($userStats['total_users']) ?></div>
        <div class="stat-label">Total Users</div>
    </div>
    <div class="stat-item">
        <div class="stat-number admin-count"><?= number_format($userStats['admin_count']) ?></div>
        <div class="stat-label">Administrators</div>
    </div>
    <div class="stat-item">
        <div class="stat-number staff-count"><?= number_format($userStats['staff_count']) ?></div>
        <div class="stat-label">Staff Members</div>
    </div>
    <div class="stat-item">
        <div class="stat-number locked-count"><?= number_format($userStats['locked_count']) ?></div>
        <div class="stat-label">Locked Accounts</div>
    </div>
</div>

<!-- Success/Error Messages -->
<?php if (isset($success_message)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success_message) ?></div>
<?php endif; ?>

<?php if (isset($error_message)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error_message) ?></div>
<?php endif; ?>

<!-- Search and Filter Bar -->
<div class="search-filter-bar">
    <div class="search-filters">
        <form method="GET" style="display: flex; gap: 10px;">
            <input type="hidden" name="module" value="usermanagement">
            <input type="text" name="search" class="search-input" placeholder="Search by username..." value="<?= htmlspecialchars($search) ?>">
            <select name="role_filter" class="filter-select">
                <option value="">All Roles</option>
                <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Admin</option>
                <option value="staff" <?= $roleFilter === 'staff' ? 'selected' : '' ?>>Staff</option>
            </select>
            <button type="submit" class="btn btn-primary">Filter</button>
            <?php if (!empty($search) || !empty($roleFilter)): ?>
                <a href="?module=usermanagement" class="btn btn-warning">Clear</a>
            <?php endif; ?>
        </form>
    </div>
    <button type="button" class="btn btn-success" onclick="openModal()">
        <i class="fas fa-plus"></i> Add User
    </button>
</div>

<!-- Main Content Area -->
<div class="dashboard-content">
    <!-- Users Table -->
    <div class="users-table">
        <?php if (!empty($users)): ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Role</th>
                            <th>Created</th>
                            <th>Status</th>
                            <th>Login Attempts</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <?php
                            $isLocked = $user['lockout_time'] && strtotime($user['lockout_time']) > time();
                            $isCurrentUser = $user['username'] === $_SESSION['username'];
                            ?>
                            <tr>
                                <td>
                                    <?= htmlspecialchars($user['username']) ?>
                                    <?php if ($isCurrentUser): ?>
                                        <span class="status-badge" style="background-color: #17a2b8; color: white;">YOU</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status-badge status-<?= $user['role'] ?>">
                                        <?= strtoupper($user['role']) ?>
                                    </span>
                                </td>
                                <td><?= date('M d, Y', strtotime($user['created_at'])) ?></td>
                                <td>
                                    <?php if ($isLocked): ?>
                                        <span class="status-badge status-locked">LOCKED</span>
                                    <?php else: ?>
                                        <span class="status-badge status-active">ACTIVE</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= $user['login_attempts'] ?>
                                    <?php if ($user['login_attempts'] > 0): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="reset_attempts">
                                            <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                            <button type="submit" class="btn btn-info btn-sm" title="Reset attempts">
                                                <i class="fas fa-undo"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-warning btn-sm" onclick="editUser(<?= $user['id'] ?>, '<?= addslashes($user['username']) ?>', '<?= $user['role'] ?>', '<?= addslashes($user['q1']) ?>', '<?= addslashes($user['q2']) ?>', '<?= addslashes($user['q3']) ?>', '<?= addslashes($user['q4']) ?>', '<?= addslashes($user['q5']) ?>')" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <?php if (!$isCurrentUser): ?>
                                        <button type="button" class="btn btn-danger btn-sm" onclick="deleteUser(<?= $user['id'] ?>, '<?= htmlspecialchars($user['username']) ?>')" title="Delete">
                                            <i class="fas fa-trash"></i>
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
                            <a href="?module=usermanagement&page=<?= $i ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?><?= !empty($roleFilter) ? '&role_filter=' . urlencode($roleFilter) : '' ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="no-users">
                <?php if (!empty($search) || !empty($roleFilter)): ?>
                    No users found matching your criteria.
                <?php else: ?>
                    No users found in the system.
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Recent Login Activities -->
    <div class="dashboard-section">
        <h3 class="section-title">Recent Login Activities</h3>
        
        <?php if (!empty($recentLogins)): ?>
            <ul class="recent-list">
                <?php foreach ($recentLogins as $login): ?>
                    <li class="recent-item">
                        <div>
                            <div class="login-status">
                                <?= $login['status'] === 'success' ? '✅ Successful Login' : '❌ Failed Login' ?>
                            </div>
                            <div class="login-user">
                                <?= htmlspecialchars($login['username']) ?> (<?= ucfirst($login['role']) ?>)
                            </div>
                        </div>
                        <div class="login-time"><?= date('M d, H:i', strtotime($login['timestamp'])) ?></div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <div style="text-align: center; color: #7f8c8d; font-style: italic; padding: 20px;">
                No recent login activities
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add/Edit User Modal -->
<div id="userModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title" id="modalTitle">Add New User</h3>
            <span class="close" onclick="closeModal()">&times;</span>
        </div>
        <div class="modal-body">
            <form id="userForm" method="POST">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="user_id" id="userId" value="">
                
                <div class="form-group">
                    <label class="form-label">Username *</label>
                    <input type="text" name="username" id="username" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Password *</label>
                    <input type="password" name="password" id="password" class="form-control" required>
                    <div class="password-note" id="passwordNote"></div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Role *</label>
                    <select name="role" id="role" class="form-control" required>
                        <option value="">Select role...</option>
                        <option value="admin">Administrator</option>
                        <option value="staff">Staff</option>
                    </select>
                </div>
                
                <h4 style="margin-top: 30px;">Security Questions</h4>
                <div class="form-group">
                    <label class="form-label">Security Question 1 *</label>
                    <input type="text" name="q1" id="q1" class="form-control" required placeholder="Mother's maiden name, favorite color, etc.">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Security Question 2 *</label>
                    <input type="text" name="q2" id="q2" class="form-control" required placeholder="First pet's name, childhood friend, etc.">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Security Question 3 *</label>
                    <input type="text" name="q3" id="q3" class="form-control" required placeholder="Birth city, favorite food, etc.">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Security Question 4 *</label>
                    <input type="text" name="q4" id="q4" class="form-control" required placeholder="First school, favorite book, etc.">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Security Question 5 *</label>
                    <input type="text" name="q5" id="q5" class="form-control" required placeholder="Dream job, favorite movie, etc.">
                </div>
                
                <div style="margin-top: 30px; text-align: right;">
                    <button type="button" class="btn btn-warning" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn btn-success">Save User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openModal() {
    document.getElementById('userModal').style.display = 'block';
    document.getElementById('modalTitle').textContent = 'Add New User';
    document.getElementById('formAction').value = 'add';
    document.getElementById('userForm').reset();
    document.getElementById('password').required = true;
    document.getElementById('passwordNote').textContent = '';
}

function closeModal() {
    document.getElementById('userModal').style.display = 'none';
}

function editUser(id, username, role, q1, q2, q3, q4, q5) {
    document.getElementById('userModal').style.display = 'block';
    document.getElementById('modalTitle').textContent = 'Edit User';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('userId').value = id;
    document.getElementById('password').required = false;
    document.getElementById('passwordNote').textContent = 'Leave blank to keep current password';
    
    // Populate form fields with user data
    document.getElementById('username').value = username || '';
    document.getElementById('role').value = role || '';
    document.getElementById('q1').value = q1 || '';
    document.getElementById('q2').value = q2 || '';
    document.getElementById('q3').value = q3 || '';
    document.getElementById('q4').value = q4 || '';
    document.getElementById('q5').value = q5 || '';
}

function deleteUser(id, username) {
    if (confirm('Are you sure you want to delete user "' + username + '"? This action cannot be undone.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '';
        
        const actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'delete';
        
        const idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.name = 'user_id';
        idInput.value = id;
        
        form.appendChild(actionInput);
        form.appendChild(idInput);
        document.body.appendChild(form);
        form.submit();
    }
}

// Close modal when clicking outside of it
window.onclick = function(event) {
    const modal = document.getElementById('userModal');
    if (event.target === modal) {
        closeModal();
    }
}

// Form validation
document.getElementById('userForm').addEventListener('submit', function(e) {
    const password = document.getElementById('password');
    const action = document.getElementById('formAction').value;
    
    // Validate password length for new users
    if (action === 'add' && password.value.length < 6) {
        e.preventDefault();
        alert('Password must be at least 6 characters long.');
        return false;
    }
    
    // Validate security questions are not empty
    const securityQuestions = ['q1', 'q2', 'q3', 'q4', 'q5'];
    for (let i = 0; i < securityQuestions.length; i++) {
        const field = document.getElementById(securityQuestions[i]);
        if (field.value.trim() === '') {
            e.preventDefault();
            alert('All security questions must be filled out.');
            field.focus();
            return false;
        }
    }
    
    return true;
});

// Auto-hide success/error messages after 5 seconds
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
});

// Confirm before resetting login attempts
document.querySelectorAll('button[title="Reset attempts"]').forEach(function(button) {
    button.addEventListener('click', function(e) {
        if (!confirm('Are you sure you want to reset login attempts for this user?')) {
            e.preventDefault();
            return false;
        }
    });
});
</script>