<?php
session_start();

$host = 'localhost';
$username = 'root';
$password = '';
$database = 'quiz_engine';

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

date_default_timezone_set('Asia/Kolkata');
define('SITE_NAME', 'QuizMaster Pro');
define('PASSING_PERCENTAGE', 70);

function redirect($url) {
    header("Location: $url");
    exit();
}

function sanitize($input) {
    global $conn;
    return $conn->real_escape_string(trim($input));
}
?>