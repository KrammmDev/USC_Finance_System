<?php
// backend/soft_delete_payment.php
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

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'] ?? 'finance';

// ✅ CHECK USER PERMISSIONS FROM DATABASE
// Get user's custom permissions
$perm_sql = "SELECT permissions FROM officers WHERE id = ?";
$perm_stmt = $conn->prepare($perm_sql);
$perm_stmt->bind_param("i", $user_id);
$perm_stmt->execute();
$perm_result = $perm_stmt->get_result();
$user_permissions = [];

if ($perm_row = $perm_result->fetch_assoc()) {
    if (!empty($perm_row['permissions'])) {
        $user_permissions = json_decode($perm_row['permissions'], true);
        if ($user_permissions === null) {
            $user_permissions = [];
        }
    }
}

// ✅ CHECK IF USER HAS DELETE PERMISSION
$can_delete = false;

// SuperAdmin and Admin always can delete
if ($user_role === 'superadmin' || $user_role === 'admin') {
    $can_delete = true;
} 
// For finance, check custom permission
else if ($user_role === 'finance') {
    $can_delete = isset($user_permissions['delete']) && $user_permissions['delete'] === true;
}

if (!$can_delete) {
    echo json_encode([
        'success' => false,
        'message' => 'You do not have permission to delete records'
    ]);
    exit;
}

// Get POST data
$input = json_decode(file_get_contents('php://input'), true);
$payment_id = isset($input['id']) ? intval($input['id']) : 0;
$deleted_by = isset($input['deleted_by']) ? $input['deleted_by'] : ($_SESSION['user_name'] ?? 'Unknown');

if (!$payment_id) {
    echo json_encode([
        'success' => false,
        'message' => 'Payment ID is required'
    ]);
    exit;
}

global $conn;

// Soft delete - set deleted_at timestamp
$sql = "UPDATE remittances SET 
        deleted_at = NOW()
        WHERE id = ? AND deleted_at IS NULL";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $payment_id);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        echo json_encode([
            'success' => true,
            'message' => 'Payment record deleted successfully'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Payment record not found or already deleted'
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