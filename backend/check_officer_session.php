<?php
// backend/check_officer_session.php
require_once 'cors.php';
header('Content-Type: application/json');
require_once 'db.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Not authenticated',
        'redirect' => '/login.html'
    ]);
    exit();
}

// Optional: Verify in database if account is still active
try {
    global $conn;
    
    // Check if is_active column exists
    $check_column = $conn->query("SHOW COLUMNS FROM officers LIKE 'is_active'");
    $has_is_active = $check_column->num_rows > 0;
    
    if ($has_is_active && isset($_SESSION['user_id'])) {
        $stmt = $conn->prepare("SELECT is_active FROM officers WHERE id = ?");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            if ($row['is_active'] == 0) {
                // Account was deactivated, destroy session
                session_destroy();
                http_response_code(403);
                echo json_encode([
                    'success' => false,
                    'message' => 'Your account has been deactivated',
                    'redirect' => '/login.html'
                ]);
                exit();
            }
        }
        $stmt->close();
    }
} catch (Exception $e) {
    error_log("Session check error: " . $e->getMessage());
}

// Return user info
echo json_encode([
    'success' => true,
    'user' => [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['user_username'],
        'name' => $_SESSION['user_name'],
        'role' => $_SESSION['user_role'],
        'is_active' => $_SESSION['user_is_active'] ?? true
    ]
]);
?>