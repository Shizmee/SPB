<?php
session_start();
require_once 'config/database.php';
require_once 'config/permissions.php';

// Set content type to JSON
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'User not authenticated']);
    exit();
}

// Check if user has GPS admin permission
if (!currentUserHasAccess('gps_admin')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit();
}

try {
    // Get latest locations for all users
    $stmt = $pdo->prepare("
        SELECT ul.*, u.role 
        FROM user_locations ul
        INNER JOIN users u ON ul.user_id = u.id
        WHERE ul.timestamp = (
            SELECT MAX(timestamp) 
            FROM user_locations ul2 
            WHERE ul2.user_id = ul.user_id
        )
        ORDER BY ul.timestamp DESC
    ");
    $stmt->execute();
    $locations = $stmt->fetchAll();
    
    // Return success response
    echo json_encode([
        'success' => true,
        'locations' => $locations,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
