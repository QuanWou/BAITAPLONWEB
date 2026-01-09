<?php
session_start();

if (isset($_SESSION['username'])) {
    // Đã đăng nhập -> vào dashboard
    header("Location: pages/dashboard/index.php");
} else {
    // Chưa đăng nhập -> vào trang login
    header("Location: pages/auth/login.php");
}
exit;
