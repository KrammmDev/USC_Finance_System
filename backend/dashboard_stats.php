<?php
// backend/dashboard_stats.php
require_once 'cors.php'; // Gamitin ang cors.php para consistent
header('Content-Type: application/json');

require_once 'db.php';

global $conn;

// Check connection
if ($conn->connect_error) {
    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed: ' . $conn->connect_error
    ]);
    exit();
}

// ✅ EXCLUDE DELETED RECORDS - WHERE deleted_at IS NULL

// Total collection (sum of all amounts) - EXCLUDING DELETED
$total_sql = "SELECT COALESCE(SUM(amount), 0) as total FROM remittances WHERE deleted_at IS NULL";
$total_result = $conn->query($total_sql);
$total_amount = $total_result->fetch_assoc()['total'] ?? 0;

// Total number of students (sum of all number_of_students) - EXCLUDING DELETED
$members_sql = "SELECT COALESCE(SUM(number_of_students), 0) as total FROM remittances WHERE deleted_at IS NULL";
$members_result = $conn->query($members_sql);
$total_members = $members_result->fetch_assoc()['total'] ?? 0;

// Today's collections - EXCLUDING DELETED
$today_sql = "SELECT COALESCE(SUM(amount), 0) as total FROM remittances WHERE DATE(date_created) = CURDATE() AND deleted_at IS NULL";
$today_result = $conn->query($today_sql);
$today_collections = $today_result->fetch_assoc()['total'] ?? 0;

// Get top college department by TOTAL AMOUNT (sum of payments) - EXCLUDING DELETED
$top_dept_sql = "SELECT 
                    college_department, 
                    COUNT(*) as count,
                    COALESCE(SUM(amount), 0) as total_amount
                 FROM remittances 
                 WHERE college_department IS NOT NULL 
                 AND college_department != ''
                 AND deleted_at IS NULL
                 GROUP BY college_department 
                 ORDER BY total_amount DESC 
                 LIMIT 1";
$top_dept_result = $conn->query($top_dept_sql);
$top_dept = $top_dept_result->fetch_assoc();

// Get total count of remittances - EXCLUDING DELETED
$count_sql = "SELECT COUNT(*) as total FROM remittances WHERE deleted_at IS NULL";
$count_result = $conn->query($count_sql);
$total_records = $count_result->fetch_assoc()['total'] ?? 0;

// Prepare response
$response = [
    'success' => true,
    'data' => [
        'total_amount' => floatval($total_amount),
        'total_students' => intval($total_members),
        'today_collections' => floatval($today_collections),
        'top_department' => [
            'name' => $top_dept['college_department'] ?? 'N/A',
            'count' => intval($top_dept['count'] ?? 0),
            'amount' => floatval($top_dept['total_amount'] ?? 0)
        ],
        'total_records' => intval($total_records)
    ]
];

// Department rankings for reference - EXCLUDING DELETED
$rankings_sql = "SELECT 
                    college_department, 
                    COUNT(*) as transaction_count,
                    COALESCE(SUM(amount), 0) as total_sales
                 FROM remittances 
                 WHERE college_department IS NOT NULL 
                 AND college_department != ''
                 AND deleted_at IS NULL
                 GROUP BY college_department 
                 ORDER BY total_sales DESC 
                 LIMIT 5";
$rankings_result = $conn->query($rankings_sql);
$rankings = [];
while ($row = $rankings_result->fetch_assoc()) {
    $rankings[] = [
        'name' => $row['college_department'],
        'transactions' => intval($row['transaction_count']),
        'sales' => floatval($row['total_sales'])
    ];
}

// Add rankings to response (optional)
$response['data']['department_rankings'] = $rankings;

// For debugging - remove in production
$response['debug'] = [
    'total_amount_raw' => $total_amount,
    'total_members_raw' => $total_members,
    'today_raw' => $today_collections,
    'top_department_by_sales' => $top_dept['college_department'] ?? 'N/A',
    'top_department_sales' => floatval($top_dept['total_amount'] ?? 0),
    'excludes_deleted' => true // Confirmation na hindi kasama ang deleted
];

echo json_encode($response);

$conn->close();
?>