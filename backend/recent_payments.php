<?php
// backend/recent_payments.php
require_once 'cors.php';
header('Content-Type: application/json');
require_once 'db.php';

// Start session (optional but recommended for security)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check connection
if ($conn->connect_error) {
    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed: ' . $conn->connect_error
    ]);
    exit();
}

// ✅ EXCLUDE DELETED RECORDS - WHERE deleted_at IS NULL
// Get recent payments - include ALL columns, exclude soft-deleted records
$sql = "SELECT id, 
               reference_number, 
               officer_name, 
               processed_by, 
               organization, 
               college_department, 
               amount, 
               number_of_students, 
               section, 
               date_created 
        FROM remittances 
        WHERE deleted_at IS NULL  /* ← ITO ANG BAGO: Hindi isasama ang mga deleted records */
        ORDER BY date_created DESC 
        LIMIT 10";

$result = $conn->query($sql);

if (!$result) {
    echo json_encode([
        'success' => false,
        'message' => 'Query error: ' . $conn->error
    ]);
    exit();
}

$payments = [];

while($row = $result->fetch_assoc()) {
    $payments[] = $row;
}

echo json_encode([
    'success' => true,
    'data' => $payments,
    'count' => count($payments),
    'message' => 'Showing only non-deleted records'
]);

$conn->close();
?>