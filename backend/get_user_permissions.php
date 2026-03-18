<?php
// backend/get_user_permissions.php
require_once 'cors.php'; // <- ITO ANG KULANG! Dapat nasa pinaka-itaas
header('Content-Type: application/json');
require_once 'db.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

// Get user_id from query parameter or use session user_id
$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : $_SESSION['user_id'];

global $conn;

// Check connection
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Query to get user permissions and role
$sql = "SELECT permissions, role FROM officers WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    // Parse permissions if they exist
    $permissions = [];
    if (!empty($row['permissions'])) {
        $permissions = json_decode($row['permissions'], true);
        // If json_decode fails, return empty array
        if ($permissions === null) {
            $permissions = [];
        }
    }
    
    echo json_encode([
        'success' => true,
        'permissions' => $permissions,
        'role' => $row['role']
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'User not found']);
}

$stmt->close();
$conn->close();
?>