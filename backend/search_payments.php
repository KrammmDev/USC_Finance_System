<?php
// backend/search_payments.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'cors.php';
header('Content-Type: application/json');
require_once 'db.php';

// Start session to get user role
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get user role from session
$user_role = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : 'finance';
$username = isset($_SESSION['user_username']) ? $_SESSION['user_username'] : '';

global $conn;

// Check connection
if ($conn->connect_error) {
    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed: ' . $conn->connect_error
    ]);
    exit();
}

// Get parameters
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$show_deleted = isset($_GET['show_deleted']) && $_GET['show_deleted'] === 'true';

// ✅ Build WHERE clause based on show_deleted
// Kung show_deleted ay true, ipakita LAHAT (including deleted)
// Kung false, ipakita lang ang hindi deleted (deleted_at IS NULL)
$where_clause = $show_deleted ? "1=1" : "deleted_at IS NULL";

// If may search query, add to WHERE clause
if (!empty($q)) {
    $search_term = "%{$q}%";
    $where_clause .= " AND (reference_number LIKE ? 
                        OR officer_name LIKE ? 
                        OR organization LIKE ? 
                        OR college_department LIKE ?
                        OR section LIKE ?)";
}

// Always include deleted_at in SELECT para malaman natin kung deleted
$sql = "SELECT id, reference_number, officer_name, processed_by, organization, 
               college_department, amount, number_of_students, section, date_created,
               deleted_at 
        FROM remittances 
        WHERE $where_clause
        ORDER BY date_created DESC";

// Add LIMIT only if no search query and not showing deleted (for performance)
if (empty($q) && !$show_deleted) {
    $sql .= " LIMIT 10";
}

// For debugging (optional - remove in production)
error_log("Search payments SQL: " . $sql);
error_log("Show deleted: " . ($show_deleted ? 'true' : 'false'));

// Execute query
if (!empty($q)) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssss", $search_term, $search_term, $search_term, $search_term, $search_term);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($sql);
}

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
    'query' => $q,
    'user_role' => $user_role,
    'username' => $username,
    'showing_deleted' => $show_deleted // Para malaman ng frontend
]);

$conn->close();
?>