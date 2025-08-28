<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Check if it's a GET request
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

// Get call ID
$call_id = $_GET['id'] ?? null;

if (!$call_id || !is_numeric($call_id)) {
    echo json_encode(['success' => false, 'message' => 'Invalid call ID']);
    exit();
}

try {
    // Get call data
    $stmt = $pdo->prepare("SELECT * FROM call_logs WHERE id = ?");
    $stmt->execute([$call_id]);
    $call = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($call) {
        echo json_encode(['success' => true, 'call' => $call]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Call not found']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
