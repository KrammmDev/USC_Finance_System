<?php
// backend/restore_payment.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'cors.php';
header('Content-Type: application/json');
require_once 'db.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Please login first'
    ]);
    exit;
}

// Check if user is superadmin (only superadmin can restore)
$user_role = $_SESSION['user_role'] ?? 'finance';
if ($user_role !== 'superadmin') {
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized. Only superadmin can restore records.'
    ]);
    exit;
}

// Get POST data
$input = json_decode(file_get_contents('php://input'), true);
$payment_id = isset($input['id']) ? intval($input['id']) : 0;
$restored_by = isset($input['restored_by']) ? $input['restored_by'] : ($_SESSION['user_name'] ?? 'Unknown');

if (!$payment_id) {
    echo json_encode([
        'success' => false,
        'message' => 'Payment ID is required'
    ]);
    exit;
}

global $conn;

// Check connection
if ($conn->connect_error) {
    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed: ' . $conn->connect_error
    ]);
    exit;
}

// First, check if the record exists and is deleted
$check_sql = "SELECT id, reference_number, deleted_at FROM remittances WHERE id = ?";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("i", $payment_id);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

if ($check_result->num_rows === 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Payment record not found'
    ]);
    $check_stmt->close();
    $conn->close();
    exit;
}

$record = $check_result->fetch_assoc();
if ($record['deleted_at'] === null) {
    echo json_encode([
        'success' => false,
        'message' => 'Payment record is not deleted'
    ]);
    $check_stmt->close();
    $conn->close();
    exit;
}
$check_stmt->close();

// Restore - set deleted_at to NULL
$sql = "UPDATE remittances SET 
        deleted_at = NULL
        WHERE id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $payment_id);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        // Optional: You might want to log who restored it
        // You could add a restored_by column if needed
        
        echo json_encode([
            'success' => true,
            'message' => 'Payment record restored successfully',
            'id' => $payment_id
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'No changes made. Record may already be restored.'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $conn->error
    ]);
}

$stmt->close();
$conn->close();
?>