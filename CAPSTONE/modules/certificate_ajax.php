<?php
session_start();
require_once "../db.php";

// Security check - prevent access without login
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Authentication required'], JSON_UNESCAPED_UNICODE);
    exit();
}

// Get user role and username
$userRole = $_SESSION['role'];
$currentUser = $_SESSION['username'];

// Only handle POST requests with action parameter
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['action'])) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Invalid request'], JSON_UNESCAPED_UNICODE);
    exit();
}

try {
    switch ($_POST['action']) {
        case 'get_details':
            // Get request details for viewing
            if ($userRole === 'admin' || $userRole === 'staff') {
                $whereClause = "WHERE id = ?";
                $params = [$_POST['request_id']];
                
                // Staff can only see their own requests
                if ($userRole === 'staff') {
                    $whereClause .= " AND requested_by = ?";
                    $params[] = $currentUser;
                }
                
                $stmt = $pdo->prepare("SELECT * FROM certificate_requests $whereClause");
                $stmt->execute($params);
                $request_details = $stmt->fetch(PDO::FETCH_ASSOC);
                
                header('Content-Type: application/json; charset=utf-8');
                if ($request_details) {
                    echo json_encode($request_details, JSON_UNESCAPED_UNICODE);
                } else {
                    echo json_encode(['error' => 'Request not found or access denied'], JSON_UNESCAPED_UNICODE);
                }
            } else {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['error' => 'Access denied'], JSON_UNESCAPED_UNICODE);
            }
            break;
            
        default:
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'Unknown action'], JSON_UNESCAPED_UNICODE);
            break;
    }
} catch (PDOException $e) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
?>