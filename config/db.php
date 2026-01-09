<?php
// config/db.php
$host     = "127.0.0.1";
$user     = "root";
$password = "";
$database = "ql_baitaplon";
$port     = 2000;
$conn = new mysqli($host, $user, $password, $database, $port);

// Kiểm tra lỗi kết nối
if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");


if (!function_exists('db')) {
    function db() {
        global $conn;
        return $conn;
    }
}

if (!function_exists('getDbConnection')) {
    function getDbConnection() {
        global $conn;
        return $conn;
    }
}
?>
