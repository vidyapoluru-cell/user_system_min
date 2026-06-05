<?php
session_start();

$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'user_system_min';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die('DB error: ' . $conn->connect_error);
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}
?>