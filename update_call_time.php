<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

// Get parameters
$call_id = $_POST['call_id'] ?? null;
$field = $_POST['field'] ?? null;
$time = $_POST['time'] ?? null;

if (!$call_id || !$field || !$time) {
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    exit();
}

// Validate field name to prevent SQL injection
$allowed_fields = ['requested_time_operator', 'copied_time_porter', 'guest_received_time_porter', 'guest_drop_off_time_porter'];
if (!in_array($field, $allowed_fields)) {
    echo json_encode(['success' => false, 'message' => 'Invalid field']);
    exit();
}

try {
    // Update the time field
    $stmt = $pdo->prepare("UPDATE call_logs SET $field = ? WHERE id = ?");
    $stmt->execute([$time, $call_id]);
    
    $waitTime = null;
    
    // If this is the drop off time, calculate and update wait time
    if ($field === 'guest_drop_off_time_porter') {
        // Get call received time and drop off time
        $stmt = $pdo->prepare("SELECT call_received_time, guest_drop_off_time_porter FROM call_logs WHERE id = ?");
        $stmt->execute([$call_id]);
        $call = $stmt->fetch();
        
        if ($call && $call['call_received_time'] && $call['guest_drop_off_time_porter']) {
            $received = new DateTime($call['call_received_time']);
            $dropOff = new DateTime($call['guest_drop_off_time_porter']);
            
            // If drop off time is before received time, assume it's the next day
            if ($dropOff < $received) {
                $dropOff->add(new DateInterval('P1D'));
            }
            
            $diff = $received->diff($dropOff);
            $hours = $diff->h;
            $minutes = $diff->i;
            
            $waitTime = '';
            if ($hours > 0) {
                $waitTime = "{$hours}h {$minutes}m";
            } else {
                $waitTime = "{$minutes}m";
            }
            
            // Update wait time
            $stmt = $pdo->prepare("UPDATE call_logs SET guest_waited_time = ? WHERE id = ?");
            $stmt->execute([$waitTime, $call_id]);
        }
    }
    
    echo json_encode(['success' => true, 'message' => 'Time updated successfully', 'waitTime' => $waitTime]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
