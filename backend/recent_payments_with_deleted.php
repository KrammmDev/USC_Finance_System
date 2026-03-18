<?php
// backend/recent_payments_with_deleted.php
require_once 'cors.php';
header('Content-Type: application/json');
require_once 'db.php';

// Check connection
if ($conn->connect_error) {
    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed: ' . $conn->connect_error
    ]);
    exit();
}

// Get recent payments - including deleted records (for debugging)
$sql = "SELECT id, 
               reference_number, 
               officer_name, 
               processed_by, 
               organization, 
               college_department, 
               amount, 
               number_of_students, 
               section, 
               date_created,
               deleted_at  /* Include deleted_at para makita kung deleted */
        FROM remittances 
        ORDER BY date_created DESC 
        LIMIT 20";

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
    // Add a flag kung deleted
    $row['is_deleted'] = !is_null($row['deleted_at']);
    $payments[] = $row;
}

echo json_encode([
    'success' => true,
    'data' => $payments,
    'count' => count($payments)
]);

$conn->close();
?>