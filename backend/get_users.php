<?php
// backend/get_users.php
require_once 'cors.php'; // <- Ito dapat nasa pinaka-itaas
require_once 'db.php';

header('Content-Type: application/json');

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is superadmin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

global $conn;

// Check connection
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Get all users
$sql = "SELECT id, first_name, middle_name, last_name, username, role, 
               is_active, last_login, permissions 
        FROM officers 
        ORDER BY id DESC";

$result = $conn->query($sql);

if (!$result) {
    echo json_encode(['success' => false, 'message' => 'Query failed: ' . $conn->error]);
    exit;
}

$users = [];
while ($row = $result->fetch_assoc()) {
    // Construct full name
    $full_name = $row['first_name'];
    if (!empty($row['middle_name'])) {
        $full_name .= ' ' . $row['middle_name'];
    }
    $full_name .= ' ' . $row['last_name'];
    
    $users[] = [
        'id' => $row['id'],
        'full_name' => $full_name,
        'first_name' => $row['first_name'],
        'middle_name' => $row['middle_name'],
        'last_name' => $row['last_name'],
        'username' => $row['username'],
        'role' => $row['role'],
        'is_active' => (bool)$row['is_active'],
        'last_login' => $row['last_login'],
        'permissions' => $row['permissions'] ?? null
    ];
}

echo json_encode([
    'success' => true,
    'users' => $users,
    'count' => count($users)
]);

$conn->close();
?>