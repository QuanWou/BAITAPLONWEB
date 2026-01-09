<?php
// includes/auth.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function require_login() {
    if (empty($_SESSION['username']) || empty($_SESSION['role'])) {
        // Lưu URL hiện tại để redirect sau khi login
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        header("Location: /auth/login.php");
        exit;
    }
}


function require_role($role) {
    require_login();
    
    $currentRole = $_SESSION['role'] ?? '';
    
    if ($currentRole !== $role) {
        // Log lỗi để debug
        error_log("Access denied: User '{$_SESSION['username']}' (role: $currentRole) tried to access $role area");
        
        // Chuyển về trang phù hợp với role
        redirect_to_dashboard();
        exit;
    }
}


function require_any_role(array $roles) {
    require_login();
    
    $currentRole = $_SESSION['role'] ?? '';
    
    if (!in_array($currentRole, $roles, true)) {
        error_log("Access denied: User '{$_SESSION['username']}' (role: $currentRole) tried to access restricted area");
        redirect_to_dashboard();
        exit;
    }
}

/**
 * Chỉ sinh viên
 */
function require_sv() {
    require_role('sinhvien');
}

/**
 * Chỉ giảng viên
 */
function require_gv() {
    require_role('giangvien');
}

/**
 * Chỉ admin
 */
function require_admin() {
    require_role('admin');
}

/**
 * Chỉ nhóm trưởng
 */
function require_sv_leader() {
    require_sv();
    
    if (empty($_SESSION['is_leader']) || $_SESSION['is_leader'] != 1) {
        http_response_code(403);
        die("⛔ <b>Chỉ nhóm trưởng mới được dùng chức năng này!</b><br><a href='/sinhvien/'>← Quay lại</a>");
    }
}



/**
 * Chuyển về dashboard tương ứng với role
 */
function redirect_to_dashboard() {
    $role = $_SESSION['role'] ?? '';
    
    $dashboards = [
        'admin' => '/admin/index.php',
        'giangvien' => '/giangvien/home.php',
        'sinhvien' => '/sinhvien/home.php'
    ];
    
    $url = $dashboards[$role] ?? '/auth/login.php';
    
    header("Location: $url");
    exit;
}

/**
 * Kiểm tra có phải role này không 
 */
function is_role($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

/**
 * Kiểm tra có trong danh sách roles không
 */
function has_any_role(array $roles) {
    return isset($_SESSION['role']) && in_array($_SESSION['role'], $roles, true);
}

/**
 * Lấy thông tin user hiện tại
 */
function get_logged_user() {
    return [
        'username' => $_SESSION['username'] ?? null,
        'role' => $_SESSION['role'] ?? null,
        'hoten' => $_SESSION['hoten'] ?? null,
        'is_leader' => $_SESSION['is_leader'] ?? 0
    ];
}

/**
 * Đăng xuất
 */
function logout() {
    session_unset();
    session_destroy();
    header("Location: /auth/login.php");
    exit;
}

/**
 * Kiểm tra session có hợp lệ không (chống session hijacking cơ bản)
 */
function validate_session() {
    // Kiểm tra IP (tùy chọn - có thể gây vấn đề với proxy/VPN)
    if (isset($_SESSION['ip']) && $_SESSION['ip'] !== $_SERVER['REMOTE_ADDR']) {
        error_log("Session IP mismatch for user: " . ($_SESSION['username'] ?? 'unknown'));
        logout();
    }
    
    // Kiểm tra User-Agent
    if (isset($_SESSION['user_agent']) && $_SESSION['user_agent'] !== $_SERVER['HTTP_USER_AGENT']) {
        error_log("Session User-Agent mismatch for user: " . ($_SESSION['username'] ?? 'unknown'));
        logout();
    }
    
    // Kiểm tra timeout (30 phút không hoạt động)
    if (isset($_SESSION['last_activity'])) {
        $inactive = time() - $_SESSION['last_activity'];
        if ($inactive > 1800) { // 30 phút
            error_log("Session timeout for user: " . ($_SESSION['username'] ?? 'unknown'));
            logout();
        }
    }
    
    $_SESSION['last_activity'] = time();
}

// Auto validate session khi file được include (trừ trang login)
$current_page = basename($_SERVER['PHP_SELF']);
if ($current_page !== 'login.php' && isset($_SESSION['username'])) {
    validate_session();
}