<?php
// backend/search_payments.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'cors.php';
header('Content-Type: application/json');
require_once 'db.php';

// Get search query
$q = isset($_GET['q']) ? trim($_GET['q']) : '';

global $conn;

// Check connection
if ($conn->connect_error) {
    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed: ' . $conn->connect_error
    ]);
    exit();
}

// If may search query, filter results
if (!empty($q)) {
    $search_term = "%{$q}%";
    $sql = "SELECT id, reference_number, officer_name, processed_by, organization, 
                   college_department, amount, number_of_students, section, date_created 
            FROM remittances 
            WHERE reference_number LIKE ? 
               OR officer_name LIKE ? 
               OR organization LIKE ? 
               OR college_department LIKE ?
               OR section LIKE ?
            ORDER BY date_created DESC";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssss", $search_term, $search_term, $search_term, $search_term, $search_term);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $payments = [];
    while ($row = $result->fetch_assoc()) {
        $payments[] = $row;
    }
    
    echo json_encode([
        'success' => true,
        'data' => $payments,
        'count' => count($payments),
        'query' => $q
    ]);
    
    $stmt->close();
    $conn->close();
    exit();
}

// If NO search query, return RECENT PAYMENTS (like recent_payments.php)
$sql = "SELECT id, reference_number, officer_name, processed_by, organization, 
               college_department, amount, number_of_students, section, date_created 
        FROM remittances 
        ORDER BY date_created DESC 
        LIMIT 10";  // Kunin ang 10 most recent

$result = $conn->query($sql);

if (!$result) {
    echo json_encode([
        'success' => false,
        'message' => 'Query failed: ' . $conn->error
    ]);
    exit();
}

$payments = [];
while ($row = $result->fetch_assoc()) {
    $payments[] = $row;
}

echo json_encode([
    'success' => true,
    'data' => $payments,
    'count' => count($payments),
    'message' => 'Recent payments'
]);

$conn->close();
?>