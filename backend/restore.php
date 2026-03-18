<?php
// restore.php
session_start();
header('Content-Type: application/json');

// Debug - para makita natin kung ano ang nasa session
error_log("Restore - Session data: " . print_r($_SESSION, true));

// Check different possible keys for user role
$user_role = null;

// Try different possible session keys
if (isset($_SESSION['user_role'])) {
    $user_role = $_SESSION['user_role'];
} elseif (isset($_SESSION['role'])) {
    $user_role = $_SESSION['role'];
} elseif (isset($_SESSION['user']['role'])) {
    $user_role = $_SESSION['user']['role'];
}

// Check if user is logged in and is super admin
if (!isset($_SESSION['user_id']) || $user_role !== 'superadmin') {
    http_response_code(403);
    echo json_encode([
        'success' => false, 
        'message' => 'Unauthorized',
        'debug' => [
            'session_exists' => isset($_SESSION) ? 'yes' : 'no',
            'user_id_set' => isset($_SESSION['user_id']) ? 'yes' : 'no',
            'role_found' => $user_role,
            'all_session_keys' => array_keys($_SESSION)
        ]
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Check if file was uploaded
if (!isset($_FILES['backup_file']) || $_FILES['backup_file']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error']);
    exit;
}

$file = $_FILES['backup_file'];

// Check file extension
$extension = pathinfo($file['name'], PATHINFO_EXTENSION);
if ($extension !== 'sql') {
    echo json_encode(['success' => false, 'message' => 'Only .sql files are allowed']);
    exit;
}

// Check file size (max 50MB)
if ($file['size'] > 50 * 1024 * 1024) {
    echo json_encode(['success' => false, 'message' => 'File too large. Max 50MB']);
    exit;
}

// Read SQL file
$sql = file_get_contents($file['tmp_name']);

// Database configuration
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'usc_membershipfee';

// Connect to database
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Disable foreign key checks temporarily
$conn->query('SET FOREIGN_KEY_CHECKS = 0');

// Execute SQL commands
if ($conn->multi_query($sql)) {
    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->next_result());
    
    // Re-enable foreign key checks
    $conn->query('SET FOREIGN_KEY_CHECKS = 1');
    
    // Log the restore action
    $admin_id = $_SESSION['user_id'];
    $log_sql = "INSERT INTO activity_logs (user_id, action, details, created_at) 
                VALUES (?, 'database_restore', ?, NOW())";
    $stmt = $conn->prepare($log_sql);
    $details = "Restored database from file: " . $file['name'];
    $stmt->bind_param("is", $admin_id, $details);
    $stmt->execute();
    
    echo json_encode(['success' => true, 'message' => 'Database restored successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error restoring database: ' . $conn->error]);
}

$conn->close();
?>