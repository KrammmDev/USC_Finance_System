<?php
// backend/admin_login.php
require_once 'cors.php';
header('Content-Type: application/json');
require_once 'db.php'; // Remove parentheses

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Only POST requests are allowed']);
    exit();
}

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!isset($data['username']) || !isset($data['password'])) {
    echo json_encode(['success' => false, 'message' => 'Username and password are required']);
    exit();
}

$username = trim($data['username']);
$password = $data['password'];

global $conn;

if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit();
}

// Check kung anong columns ang meron sa officers table
$columns_check = $conn->query("SHOW COLUMNS FROM officers");
$available_columns = [];
while ($column = $columns_check->fetch_assoc()) {
    $available_columns[] = $column['Field'];
}

$has_role_column = in_array('role', $available_columns);
$has_is_active_column = in_array('is_active', $available_columns);
$has_permissions_column = in_array('permissions', $available_columns);
$has_last_login_column = in_array('last_login', $available_columns); // ADD THIS

// Build SELECT query based on available columns
$select_columns = "id, first_name, middle_name, last_name, username, password";
if ($has_role_column) {
    $select_columns .= ", role";
}
if ($has_is_active_column) {
    $select_columns .= ", is_active";
}
if ($has_permissions_column) {
    $select_columns .= ", permissions";
}
// last_login is automatically selected if it exists

$sql = "SELECT $select_columns FROM officers WHERE username = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    
    // ✅ CHECK IF ACCOUNT IS ACTIVE (if column exists)
    if ($has_is_active_column && isset($row['is_active']) && $row['is_active'] == 0) {
        echo json_encode([
            'status' => 'error',
            'success' => false,
            'message' => 'Your account has been deactivated. Please contact the administrator.'
        ]);
        exit();
    }
    
    // Direct comparison for plain text password
    if ($password === $row['password']) {
        
        // ========== ADD THIS: UPDATE LAST LOGIN ==========
        if ($has_last_login_column) {
            $update_sql = "UPDATE officers SET last_login = NOW() WHERE id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("i", $row['id']);
            $update_stmt->execute();
            $update_stmt->close();
        }
        // ========== END OF ADDED CODE ==========
        
        // Construct full name
        $full_name = $row['first_name'];
        if (!empty($row['middle_name'])) {
            $full_name .= ' ' . $row['middle_name'];
        }
        $full_name .= ' ' . $row['last_name'];
        
        // Get role (default to 'finance' if no role column)
        $user_role = $has_role_column ? ($row['role'] ?? 'finance') : 'finance';
        
        // Get permissions if available
        $permissions = [];
        if ($has_permissions_column && !empty($row['permissions'])) {
            $permissions = json_decode($row['permissions'], true);
        }
        
        // SET SESSION VARIABLES
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['user_username'] = $row['username'];
        $_SESSION['user_name'] = $full_name;
        $_SESSION['user_role'] = $user_role;
        $_SESSION['logged_in'] = true;
        
        // Also store active status in session
        if ($has_is_active_column) {
            $_SESSION['user_is_active'] = (bool)$row['is_active'];
        }
        
        // Force session to write
        session_write_close();
        
        // Prepare response
        $response = [
            'status' => 'success',
            'success' => true,
            'message' => 'Login successful',
            'user' => [
                'id' => $row['id'],
                'username' => $row['username'],
                'name' => $full_name,
                'first_name' => $row['first_name'],
                'last_name' => $row['last_name'],
                'role' => $user_role
            ]
        ];
        
        // Add is_active to response if available
        if ($has_is_active_column) {
            $response['user']['is_active'] = (bool)$row['is_active'];
        }
        
        // Add permissions to response if available
        if (!empty($permissions)) {
            $response['user']['permissions'] = $permissions;
        }
        
        echo json_encode($response);
    } else {
        echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Invalid password']);
    }
} else {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'User not found']);
}

$stmt->close();
$conn->close();
?>