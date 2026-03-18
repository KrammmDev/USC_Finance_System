<?php
// backend/update_user.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'cors.php';
header('Content-Type: application/json');
require_once 'db.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$response = ['success' => false, 'message' => ''];

// Check if user is logged in and is superadmin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    $response['message'] = 'Unauthorized access';
    echo json_encode($response);
    exit;
}

// Get POST data
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    $response['message'] = 'Invalid input data';
    echo json_encode($response);
    exit;
}

// Log received data for debugging
error_log("Update user data: " . print_r($input, true));

// Validate required fields
if (!isset($input['id']) || empty($input['id'])) {
    $response['message'] = 'User ID is required';
    echo json_encode($response);
    exit;
}

$required_fields = ['first_name', 'last_name', 'username', 'role'];
foreach ($required_fields as $field) {
    if (!isset($input[$field]) || empty(trim($input[$field]))) {
        $response['message'] = ucfirst(str_replace('_', ' ', $field)) . ' is required';
        echo json_encode($response);
        exit;
    }
}

$id = intval($input['id']);
$first_name = trim($input['first_name']);
$middle_name = isset($input['middle_name']) ? trim($input['middle_name']) : '';
$last_name = trim($input['last_name']);
$username = trim($input['username']);
$role = $input['role'];
$permissions = isset($input['permissions']) ? $input['permissions'] : null;

global $conn;

// Check connection
if ($conn->connect_error) {
    $response['message'] = 'Database connection failed: ' . $conn->connect_error;
    echo json_encode($response);
    exit;
}

// Check if username already exists for other users
$check_sql = "SELECT id FROM officers WHERE username = ? AND id != ?";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("si", $username, $id);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

if ($check_result->num_rows > 0) {
    $response['message'] = 'Username already exists';
    echo json_encode($response);
    $check_stmt->close();
    $conn->close();
    exit;
}
$check_stmt->close();

// Update user
if (!empty($input['password'])) {
    // With password update
    $password = password_hash($input['password'], PASSWORD_DEFAULT);
    $sql = "UPDATE officers SET first_name=?, middle_name=?, last_name=?, username=?, password=?, role=?, permissions=? WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssssi", $first_name, $middle_name, $last_name, $username, $password, $role, $permissions, $id);
} else {
    // Without password update
    $sql = "UPDATE officers SET first_name=?, middle_name=?, last_name=?, username=?, role=?, permissions=? WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssssi", $first_name, $middle_name, $last_name, $username, $role, $permissions, $id);
}

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        $response['success'] = true;
        $response['message'] = 'User updated successfully';
    } else {
        $response['success'] = true;
        $response['message'] = 'No changes made';
    }
} else {
    $response['message'] = 'Database error: ' . $stmt->error;
}

$stmt->close();
$conn->close();

echo json_encode($response);
?>