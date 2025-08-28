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

// Check if user has GPS tracking permission
if (!currentUserHasAccess('gps_tracking')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit();
}

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

try {
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Invalid JSON input');
    }
    
    // Validate required fields
    $latitude = $input['latitude'] ?? null;
    $longitude = $input['longitude'] ?? null;
    $accuracy = $input['accuracy'] ?? null;
    
    if ($latitude === null || $longitude === null) {
        throw new Exception('Latitude and longitude are required');
    }
    
    // Validate latitude and longitude ranges
    if ($latitude < -90 || $latitude > 90) {
        throw new Exception('Invalid latitude value');
    }
    
    if ($longitude < -180 || $longitude > 180) {
        throw new Exception('Invalid longitude value');
    }
    
    // Insert location data
    $stmt = $pdo->prepare("
        INSERT INTO user_locations (user_id, username, latitude, longitude, accuracy, timestamp) 
        VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
    ");
    
    $stmt->execute([
        $_SESSION['user_id'],
        $_SESSION['username'],
        $latitude,
        $longitude,
        $accuracy
    ]);
    
    // Return success response
    echo json_encode([
        'success' => true,
        'message' => 'Location updated successfully',
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
