<?php
// backend/add_remittance.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Allow from any origin
if (isset($_SERVER['HTTP_ORIGIN'])) {
    header("Access-Control-Allow-Origin: {$_SERVER['HTTP_ORIGIN']}");
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Max-Age: 86400');
}

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    if (isset($_SERVER['HTTP_ACCESS_CONTROL_REQUEST_METHOD']))
        header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
    
    if (isset($_SERVER['HTTP_ACCESS_CONTROL_REQUEST_HEADERS']))
        header("Access-Control-Allow-Headers: {$_SERVER['HTTP_ACCESS_CONTROL_REQUEST_HEADERS']}");
    
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
    header('Access-Control-Allow-Methods: POST, OPTIONS');
    
    exit(0);
}

header('Content-Type: application/json');
session_start(); // <-- IMPORTANT: DAPAT NASA UNAHAN TO!
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false, 
        'message' => 'User not logged in'
    ]);
    exit();
}

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false, 
        'message' => 'Only POST requests are allowed'
    ]);
    exit();
}

// Get JSON input
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data) {
    echo json_encode([
        'success' => false, 
        'message' => 'Invalid JSON data'
    ]);
    exit();
}

// Validate required fields
$required_fields = ['reference_number', 'officer_name', 'organization', 'amount', 'number_of_students', 'section'];
foreach ($required_fields as $field) {
    if (!isset($data[$field]) || trim($data[$field]) === '') {
        echo json_encode([
            'success' => false, 
            'message' => "Field '$field' is required"
        ]);
        exit();
    }
}

global $conn;

if ($conn->connect_error) {
    echo json_encode([
        'success' => false, 
        'message' => 'Database connection failed: ' . $conn->connect_error
    ]);
    exit();
}

// Check if reference number already exists
$check_sql = "SELECT id FROM remittances WHERE reference_number = ?";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("s", $data['reference_number']);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

if ($check_result->num_rows > 0) {
    echo json_encode([
        'success' => false, 
        'message' => 'Reference number already exists'
    ]);
    $check_stmt->close();
    $conn->close();
    exit();
}
$check_stmt->close();

// KUNIN ANG USERNAME NG NAKA-LOGIN
$processed_by = isset($_SESSION['user_username']) ? $_SESSION['user_username'] : null;

// Kung walang username sa session, subukan kunin sa ibang session variable
if (!$processed_by && isset($_SESSION['username'])) {
    $processed_by = $_SESSION['username'];
}

// FOR TESTING: I-log kung ano ang laman ng session
error_log("Session data: " . print_r($_SESSION, true));
error_log("Processed by: " . $processed_by);

// Kung wala pa rin, mag-error
if (!$processed_by) {
    echo json_encode([
        'success' => false, 
        'message' => 'Cannot determine logged in user'
    ]);
    exit();
}

// Insert new record with processed_by
$sql = "INSERT INTO remittances 
        (reference_number, officer_name, processed_by, organization, college_department, amount, number_of_students, section, date_created) 
        VALUES 
        (?, ?, ?, ?, ?, ?, ?, ?, NOW())";

$stmt = $conn->prepare($sql);
$stmt->bind_param(
    "sssssdis", 
    $data['reference_number'], 
    $data['officer_name'],
    $processed_by, // <-- ITO ANG USERNAME NG NAG-PROCESS
    $data['organization'],
    $data['college_department'],
    $data['amount'],
    $data['number_of_students'],
    $data['section']
);

if ($stmt->execute()) {
    echo json_encode([
        'success' => true, 
        'message' => 'Remittance record saved successfully',
        'id' => $conn->insert_id,
        'processed_by' => $processed_by // Ibalik para malaman ng frontend
    ]);
} else {
    echo json_encode([
        'success' => false, 
        'message' => 'Database error: ' . $stmt->error
    ]);
}

$stmt->close();
$conn->close();
?>