<?php
// backend/test_session.php
session_start();
header('Content-Type: application/json');

echo json_encode([
    'session' => $_SESSION,
    'user_username' => isset($_SESSION['user_username']) ? $_SESSION['user_username'] : 'not set'
]);