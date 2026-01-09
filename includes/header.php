<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$hoten = $_SESSION['hoten'] ?? $_SESSION['username'] ?? 'Người dùng';
$page_title = $page_title ?? 'Quản lý BTL';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?></title>
    <link rel="stylesheet" href="../../public/css/style.css?v=9">
</head>
<body class="app">
