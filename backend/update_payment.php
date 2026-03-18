<?php
// backend/update_payment.php
header("Access-Control-Allow-Origin: http://localhost:5173");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check login
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Please login first'
    ]);
    exit;
}

// Database connection
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'usc_membershipfee';

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed: ' . $conn->connect_error
    ]);
    exit;
}

$conn->set_charset("utf8");

// Get input data
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid input data'
    ]);
    exit;
}

// Log input for debugging
error_log("Update input: " . print_r($input, true));

// Validate required fields
$required_fields = ['id', 'reference_number', 'officer_name', 'organization', 'amount', 'number_of_students'];
foreach ($required_fields as $field) {
    if (!isset($input[$field]) || trim($input[$field]) === '') {
        echo json_encode([
            'success' => false,
            'message' => ucfirst(str_replace('_', ' ', $field)) . ' is required'
        ]);
        exit;
    }
}

$payment_id = intval($input['id']);

// Check if record exists and is not deleted
$check_sql = "SELECT id FROM remittances WHERE id = ? AND (deleted_at IS NULL OR deleted_at = '')";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("i", $payment_id);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

if ($check_result->num_rows === 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Record not found or has been deleted'
    ]);
    $check_stmt->close();
    $conn->close();
    exit;
}
$check_stmt->close();

// Prepare data for update
$reference_number = $input['reference_number'];
$officer_name = $input['officer_name'];
$organization = $input['organization'];
$college_department = isset($input['college_department']) && !empty($input['college_department']) ? $input['college_department'] : null;
$amount = floatval($input['amount']);
$number_of_students = intval($input['number_of_students']);
$section = isset($input['section']) && !empty($input['section']) ? $input['section'] : null;
$processed_by = isset($input['processed_by']) ? $input['processed_by'] : ($_SESSION['user_name'] ?? 'Unknown');

// Update query - matching your table structure
$sql = "UPDATE remittances SET 
        reference_number = ?,
        officer_name = ?,
        organization = ?,
        college_department = ?,
        amount = ?,
        number_of_students = ?,
        section = ?,
        processed_by = ?,
        updated_at = NOW()
        WHERE id = ?";

$stmt = $conn->prepare($sql);

// Bind parameters - note the data types: s=string, d=double, i=integer
$stmt->bind_param("ssssdissi", 
    $reference_number,      // s - string
    $officer_name,          // s - string
    $organization,          // s - string
    $college_department,    // s - string (nullable)
    $amount,                // d - double/decimal
    $number_of_students,    // i - integer
    $section,               // s - string (nullable)
    $processed_by,          // s - string
    $payment_id             // i - integer
);

// Execute update
if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        echo json_encode([
            'success' => true,
            'message' => 'Payment record updated successfully'
        ]);
    } else {
        // Check if data is the same (no changes)
        echo json_encode([
            'success' => true,
            'message' => 'No changes were made to the record (data is the same)'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $stmt->error
    ]);
}

$stmt->close();
$conn->close();
?>