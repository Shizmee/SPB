<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

// Handle fuel level requests for boats
if (isset($_GET['boat']) && isset($_GET['type']) && $_GET['type'] === 'speedboat_fuel') {
    $boat_name = $_GET['boat'];
    
    // Get the latest fuel levels for this boat
    $stmt = $pdo->prepare("SELECT engine1_fuel, engine2_fuel FROM speedboat_readings WHERE boat_name = ? ORDER BY reading_date DESC, id DESC LIMIT 1");
    $stmt->execute([$boat_name]);
    $latest_fuel = $stmt->fetch(PDO::FETCH_ASSOC);
    
    header('Content-Type: application/json');
    if ($latest_fuel) {
        echo json_encode([
            'success' => true,
            'engine1_fuel' => $latest_fuel['engine1_fuel'] ?: 0,
            'engine2_fuel' => $latest_fuel['engine2_fuel'] ?: 0
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'engine1_fuel' => 0,
            'engine2_fuel' => 0
        ]);
    }
    exit();
}

// Check if ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid ID']);
    exit();
}

$reading_id = $_GET['id'];
$type = $_GET['type'] ?? 'buggy'; // Default to buggy if no type specified

// Determine which table to query based on type
$table_name = '';
switch ($type) {
    case 'buggy':
        $table_name = 'buggy_readings';
        break;
    case 'speedboat':
        $table_name = 'speedboat_readings';
        break;
    case 'dhoni':
        $table_name = 'dhoni_readings';
        break;
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid reading type']);
        exit();
}

// Fetch reading data
$stmt = $pdo->prepare("SELECT * FROM $table_name WHERE id = ?");
$stmt->execute([$reading_id]);
$reading = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$reading) {
    http_response_code(404);
    echo json_encode(['error' => 'Reading not found']);
    exit();
}

// Return reading data as JSON
header('Content-Type: application/json');
echo json_encode($reading);
?>
