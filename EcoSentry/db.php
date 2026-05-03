<?php
session_start();

$host = 'localhost';
$user = 'root';
$password = '';
$database = 'ecosentry_db';

global $conn;
$conn = new mysqli($host, $user, $password, $database);
if ($conn->connect_error) {
    die('Connection failed: ' . $conn->connect_error);
}

function isAdminLoggedIn()
{
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

function requireAdmin()
{
    if (!isAdminLoggedIn()) {
        header('Location: admin-login.php');
        exit;
    }
}

function escapeText($value)
{
    global $conn;
    return htmlspecialchars($conn->real_escape_string(trim($value)));
}
