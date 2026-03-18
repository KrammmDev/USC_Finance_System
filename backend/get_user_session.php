<?php
// backend/get_user_session.php
require_once 'cors.php';
header('Content-Type: application/json');
require_once 'db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['user_id']) && isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    
    // Optional: Fetch additional user details from database if needed
    // This ensures you always have the latest user info
    global $conn;
    $user_id = $_SESSION['user_id'];
    $sql = "SELECT first_name, middle_name, last_name, role FROM officers WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user_data = $result->fetch_assoc();
    
    echo json_encode([
        'success' => true,
        'user_id' => $_SESSION['user_id'],
        'username' => $_SESSION['user_username'],
        'user_role' => $user_data['role'] ?? $_SESSION['user_role'] ?? 'finance',
        'full_name' => $_SESSION['user_name'] ?? '',
        'first_name' => $user_data['first_name'] ?? '',
        'middle_name' => $user_data['middle_name'] ?? '',
        'last_name' => $user_data['last_name'] ?? ''
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Not logged in'
    ]);
}
?>