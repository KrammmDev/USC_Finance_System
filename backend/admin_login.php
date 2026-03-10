<?php
// backend/admin_login.php
require_once 'cors.php';
header('Content-Type: application/json');
require_once 'db.php';

// Start session - DAPAT NASA UNAHAN TO!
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

// Query for officer
$sql = "SELECT id, first_name, middle_name, last_name, username, password 
        FROM officers 
        WHERE username = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    // Direct comparison for plain text password
    if ($password === $row['password']) {
        
        // Construct full name
        $full_name = $row['first_name'];
        if (!empty($row['middle_name'])) {
            $full_name .= ' ' . $row['middle_name'];
        }
        $full_name .= ' ' . $row['last_name'];
        
        // SET SESSION VARIABLES
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['user_username'] = $row['username'];
        $_SESSION['user_name'] = $full_name;
        $_SESSION['logged_in'] = true;
        
        // Force session to write
        session_write_close();
        
        echo json_encode([
            'status' => 'success',
            'success' => true,
            'message' => 'Login successful',
            'user' => [
                'id' => $row['id'],
                'username' => $row['username'],
                'name' => $full_name,
                'first_name' => $row['first_name'],
                'last_name' => $row['last_name']
            ]
        ]);
    } else {
        echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Invalid password']);
    }
} else {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'User not found']);
}

$stmt->close();
$conn->close();
?>