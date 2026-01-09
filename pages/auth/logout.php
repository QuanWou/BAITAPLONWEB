<?php
// pages/auth/logout.php
session_start();
session_unset();
session_destroy();

// quay về trang đăng nhập
header("Location: login.php");
exit;
