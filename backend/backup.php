<?php
// backup.php
session_start();
header('Content-Type: application/json');

// Check user authorization (same as before)
$user_role = null;
if (isset($_SESSION['user_role'])) {
    $user_role = $_SESSION['user_role'];
} elseif (isset($_SESSION['role'])) {
    $user_role = $_SESSION['role'];
}

if (!isset($_SESSION['user_id']) || $user_role !== 'superadmin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Database configuration
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'usc_membershipfee';

// ✅ FIND MYSQLDUMP PATH AUTOMATICALLY
$possible_paths = [
    'C:\\xampp\\mysql\\bin\\mysqldump.exe',
    'C:\\Program Files\\MySQL\\MySQL Server 8.0\\bin\\mysqldump.exe',
    'C:\\Program Files\\MySQL\\MySQL Server 5.7\\bin\\mysqldump.exe',
    'C:\\Program Files (x86)\\MySQL\\MySQL Server 5.7\\bin\\mysqldump.exe',
    'D:\\xampp\\mysql\\bin\\mysqldump.exe',
    'E:\\xampp\\mysql\\bin\\mysqldump.exe',
];

$mysqldump_path = null;
foreach ($possible_paths as $path) {
    if (file_exists($path)) {
        $mysqldump_path = $path;
        break;
    }
}

// If not found, try to find it using where command
if (!$mysqldump_path) {
    $output = shell_exec('where mysqldump 2>&1');
    if ($output && strpos($output, 'mysqldump') !== false) {
        $lines = explode("\n", trim($output));
        $mysqldump_path = trim($lines[0]);
    }
}

// If still not found, use default path
if (!$mysqldump_path) {
    $mysqldump_path = 'C:\\xampp\\mysql\\bin\\mysqldump.exe'; // Default XAMPP path
}

// Generate filename
$filename = 'usc_membership_backup_' . date('Y-m-d_H-i-s') . '.sql';

// Set headers for download
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// ✅ USE THE FOUND PATH
$command = "\"$mysqldump_path\" --host=$db_host --user=$db_user --password=$db_pass $db_name 2>&1";
passthru($command);
exit;
?>