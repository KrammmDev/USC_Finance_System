<?php
// backend/create_user.php

// I-BUFFER LAHAT ng output
ob_start();

// I-off ang error display
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

require_once 'cors.php';
header('Content-Type: application/json');
require_once 'db.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$response = ['success' => false, 'message' => ''];

try {
    // Check if user is logged in and is superadmin
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
        throw new Exception('Unauthorized access');
    }

    // Get POST data
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
        throw new Exception('Invalid input data');
    }

    // Log received data for debugging
    error_log("Create user data: " . print_r($input, true));

    // Validate required fields
    $required_fields = ['first_name', 'last_name', 'username', 'role', 'password'];
    foreach ($required_fields as $field) {
        if (!isset($input[$field]) || empty(trim($input[$field]))) {
            throw new Exception(ucfirst(str_replace('_', ' ', $field)) . ' is required');
        }
    }

    $first_name = trim($input['first_name']);
    $middle_name = isset($input['middle_name']) ? trim($input['middle_name']) : '';
    $last_name = trim($input['last_name']);
    $username = trim($input['username']);
    $password = password_hash($input['password'], PASSWORD_DEFAULT);
    $role = $input['role'];
    
    // Handle permissions
    $permissions = isset($input['permissions']) ? $input['permissions'] : null;
    
    // Convert permissions to JSON string if it's an array
    if (is_array($permissions)) {
        $permissions = json_encode($permissions);
    } elseif (is_null($permissions)) {
        // Default permissions if none provided
        $permissions = json_encode(['update' => false, 'delete' => false]);
    }

    global $conn;

    // Check connection
    if ($conn->connect_error) {
        throw new Exception('Database connection failed: ' . $conn->connect_error);
    }

    // Check if username already exists
    $check_sql = "SELECT id FROM officers WHERE username = ?";
    $check_stmt = $conn->prepare($check_sql);
    if (!$check_stmt) {
        throw new Exception('Prepare check failed: ' . $conn->error);
    }
    
    $check_stmt->bind_param("s", $username);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();

    if ($check_result->num_rows > 0) {
        throw new Exception('Username already exists');
    }
    $check_stmt->close();

    // ✅ FIXED: Tinanggal ang extra comma pagkatapos ng last_login
    $sql = "INSERT INTO officers (
        first_name, 
        middle_name, 
        last_name, 
        username, 
        password, 
        role, 
        permissions, 
        is_active, 
        last_login
    ) VALUES (?, ?, ?, ?, ?, ?, ?, 1, NULL)";

    error_log("SQL Query: " . $sql);

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception('Prepare insert failed: ' . $conn->error);
    }

    // ✅ 7 parameters (first_name, middle_name, last_name, username, password, role, permissions)
    $stmt->bind_param(
        "sssssss", 
        $first_name, 
        $middle_name, 
        $last_name, 
        $username, 
        $password, 
        $role, 
        $permissions
    );

    if (!$stmt->execute()) {
        throw new Exception('Execute failed: ' . $stmt->error);
    }

    $response['success'] = true;
    $response['message'] = 'User created successfully';
    $response['user_id'] = $conn->insert_id;
    
    $stmt->close();

} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log("Error in create_user.php: " . $e->getMessage());
} finally {
    if (isset($conn)) {
        $conn->close();
    }
    
    // I-CLEAR LAHAT ng output buffer
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    
    // I-ENSURE na walang output bago ang JSON
    if (!headers_sent()) {
        header('Content-Type: application/json');
    }
    
    // I-RETURN ang JSON
    echo json_encode($response);
    exit;
}
?>