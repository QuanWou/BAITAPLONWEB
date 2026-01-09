<?php
// pages/auth/login.php
session_start();

// Nếu đã đăng nhập rồi thì chuyển hướng luôn
// Nếu đã đăng nhập rồi thì chuyển hướng luôn
if (!empty($_SESSION['username'])) {
    $role = $_SESSION['role'] ?? '';

    if ($role === 'admin') {
        header("Location: ../dashboard/index.php");
    } elseif ($role === 'giangvien') {
        header("Location: ../giangvien/home.php");   // KHÔNG trỏ vào index CRUD
    } elseif ($role === 'sinhvien') {
        header("Location: ../sinhvien/home.php");
    } else {
        header("Location: ../auth/login.php");
    }
    exit;
}


// Kết nối CSDL
require_once __DIR__ . '/../../config/db.php';

$error = "";

/* ===== Helpers cho auto-provision ===== */
function split_name($full) {
    $full = trim(preg_replace('/\s+/', ' ', $full ?? ''));
    if ($full === '') return ['',''];
    $parts = explode(' ', $full);
    $ten = array_pop($parts);
    $hodem = implode(' ', $parts);
    return [$hodem, $ten];
}
function gen_code($prefix='SV') {
    return $prefix . date('YmdHis');
}
/* ===================================== */

// reset cờ nhóm trưởng để tránh dính phiên cũ
$_SESSION['is_leader'] = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = "Vui lòng nhập đầy đủ tài khoản và mật khẩu.";
    } else {
        // Lấy tài khoản từ CSDL
        $sql = "SELECT username, password_hash, role, hoten_hienthi,
                       magv_lienket, masv_lienket, email, trangthai
                FROM t_taikhoan
                WHERE username = ? AND trangthai = 1";

        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
            $stmt->close();

            if ($user && password_verify($password, $user['password_hash'])) {
                // Đăng nhập thành công
                session_regenerate_id(true);

                $_SESSION['username'] = $user['username'];
                $_SESSION['role']     = $user['role'];
                $_SESSION['hoten']    = $user['hoten_hienthi'];
                $_SESSION['email']    = $user['email'];
                $_SESSION['magv']     = $user['magv_lienket'];
                $_SESSION['masv']     = $user['masv_lienket'];
                $_SESSION['malop']    = null;
                $_SESSION['makhoa']   = null;
                $_SESSION['is_leader']= false;

                // === AUTO-PROVISION (tự liên kết) ===
                $conn->begin_transaction();
                try {
                    // 1) Sinh viên: nếu chưa liên kết -> tạo SV tối thiểu + update masv_lienket
                    if ($user['role'] === 'sinhvien' && empty($user['masv_lienket'])) {
                        [$hodem, $ten] = split_name($user['hoten_hienthi']);
                        $masv = gen_code('SV');

                        if ($user['email'] === null || $user['email'] === '') {
                            $stmt = $conn->prepare("
                                INSERT INTO t_sinhvien (masv, hodem, ten, email, malop)
                                VALUES (?, ?, ?, NULL, NULL)
                            ");
                            $stmt->bind_param("sss", $masv, $hodem, $ten);
                        } else {
                            $stmt = $conn->prepare("
                                INSERT INTO t_sinhvien (masv, hodem, ten, email, malop)
                                VALUES (?, ?, ?, ?, NULL)
                            ");
                            $stmt->bind_param("ssss", $masv, $hodem, $ten, $user['email']);
                        }
                        $stmt->execute();
                        $stmt->close();

                        $stmt = $conn->prepare("UPDATE t_taikhoan SET masv_lienket=? WHERE username=?");
                        $stmt->bind_param("ss", $masv, $user['username']);
                        $stmt->execute();
                        $stmt->close();

                        $_SESSION['masv'] = $masv;
                        $user['masv_lienket'] = $masv;
                    }

                    // 2) Giảng viên: auto-provision nếu muốn
                    if ($user['role'] === 'giangvien' && empty($user['magv_lienket'])) {
                        [$hodem, $ten] = split_name($user['hoten_hienthi']);
                        $magv = gen_code('GV');

                        if ($user['email'] === null || $user['email'] === '') {
                            $stmt = $conn->prepare("
                                INSERT INTO t_giangvien (magv, hodem, ten, hocvi, email, dienthoai, makhoa)
                                VALUES (?, ?, ?, NULL, NULL, NULL, NULL)
                            ");
                            $stmt->bind_param("sss", $magv, $hodem, $ten);
                        } else {
                            $stmt = $conn->prepare("
                                INSERT INTO t_giangvien (magv, hodem, ten, hocvi, email, dienthoai, makhoa)
                                VALUES (?, ?, ?, NULL, ?, NULL, NULL)
                            ");
                            $stmt->bind_param("ssss", $magv, $hodem, $ten, $user['email']);
                        }
                        $stmt->execute();
                        $stmt->close();

                        $stmt = $conn->prepare("UPDATE t_taikhoan SET magv_lienket=? WHERE username=?");
                        $stmt->bind_param("ss", $magv, $user['username']);
                        $stmt->execute();
                        $stmt->close();

                        $_SESSION['magv'] = $magv;
                        $user['magv_lienket'] = $magv;
                    }

                    $conn->commit();
                } catch (Throwable $e) {
                    $conn->rollback();
                }
                // === /AUTO-PROVISION ===

                
                try {
                    if ($user['role'] === 'sinhvien') {
                        $masv = $user['masv_lienket'] ?? $_SESSION['masv'] ?? null;
                        if ($masv) {
                            // Lấy thông tin sinh viên
                            $sqlSv = "
                                SELECT masv, malop, is_nhomtruong
                                FROM t_sinhvien
                                WHERE masv = ?
                            ";
                            $stmtSv = $conn->prepare($sqlSv);
                            if ($stmtSv) {
                                $stmtSv->bind_param("s", $masv);
                                $stmtSv->execute();
                                $resSv = $stmtSv->get_result();
                                if ($rowSv = $resSv->fetch_assoc()) {
                                    $_SESSION['malop'] = $rowSv['malop'] ?? null;
                                    $isLeader = isset($rowSv['is_nhomtruong']) ? (int)$rowSv['is_nhomtruong'] : 0;
                                } else {
                                    $isLeader = 0;
                                }
                                $stmtSv->close();
                            } else {
                                $isLeader = 0;
                            }

                            // Kiểm tra thêm trong t_nhom_thanhvien (leader theo nhóm BTL)
                            $sqlLeader = "
                                SELECT 1
                                FROM t_nhom_thanhvien
                                WHERE masv = ? AND is_leader = 1
                                LIMIT 1
                            ";
                            $stmtLd = $conn->prepare($sqlLeader);
                            if ($stmtLd) {
                                $stmtLd->bind_param("s", $masv);
                                $stmtLd->execute();
                                $resLd = $stmtLd->get_result();
                                if ($resLd->fetch_row()) {
                                    $isLeader = 1; // nếu trong bảng nhóm là leader thì ưu tiên
                                }
                                $stmtLd->close();
                            }

                            $_SESSION['is_leader'] = ($isLeader === 1);
                        }
                    } elseif ($user['role'] === 'giangvien') {
                        $magv = $user['magv_lienket'] ?? $_SESSION['magv'] ?? null;
                        if ($magv) {
                            $sqlGv = "
                                SELECT magv, makhoa
                                FROM t_giangvien
                                WHERE magv = ?
                            ";
                            $stmtGv = $conn->prepare($sqlGv);
                            if ($stmtGv) {
                                $stmtGv->bind_param("s", $magv);
                                $stmtGv->execute();
                                $resGv = $stmtGv->get_result();
                                if ($rowGv = $resGv->fetch_assoc()) {
                                    $_SESSION['makhoa'] = $rowGv['makhoa'] ?? null;
                                }
                                $stmtGv->close();
                            }
                        }
                        $_SESSION['is_leader'] = false; // GV không phải nhóm trưởng
                    }
                } catch (Throwable $e) {
                    $_SESSION['is_leader'] = false;
                }
                /* ===================== HẾT PHẦN BỔ SUNG ===================== */

                // Điều hướng theo vai trò
              
if ($user['role'] === 'admin') {
    header("Location: ../dashboard/index.php");
} elseif ($user['role'] === 'giangvien') {
    header("Location: ../giangvien/home.php");   // HOME GIẢNG VIÊN
} elseif ($user['role'] === 'sinhvien') {
    header("Location: ../sinhvien/home.php");
} else {
    header("Location: ../auth/login.php");
}
exit;


            } else {
                $error = "Tài khoản hoặc mật khẩu không đúng, hoặc tài khoản bị khóa.";
            }
        } else {
            $error = "Lỗi hệ thống khi chuẩn bị câu lệnh SQL.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Đăng nhập - Classwork</title>
  <link rel="stylesheet" href="../../public/css/login.css">
</head>
<body>
  <div class="login-container">
    <!-- Success Alert -->
    <?php if (!empty($_GET['registered'])): ?>
    <div class="alert-success">
      <div class="alert-success-content">
        <div class="alert-success-icon">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:14px;height:14px">
            <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
          </svg>
        </div>
        <div class="alert-success-text">
          Tạo tài khoản thành công! Bạn có thể đăng nhập bằng username: 
          <b><?= htmlspecialchars($_GET['u'] ?? '') ?></b>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <!-- Login Box -->
    <div class="login-box">
      <div class="login-header">
        <div class="login-logo">C</div>
        <h1>Đăng nhập</h1>
        <p>Quản lý bài tập lớn Classwork</p>
      </div>

      <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="post" action="" id="loginForm">
        <div class="form-group">
          <label for="username">Tên đăng nhập</label>
          <div class="input-wrapper">
            <svg class="input-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
            </svg>
            <input type="text" class="form-control" id="username" name="username" placeholder="Nhập tên đăng nhập" required autofocus>
          </div>
        </div>

        <div class="form-group">
          <label for="password">Mật khẩu</label>
          <div class="input-wrapper">
            <svg class="input-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
            </svg>
            <input type="password" class="form-control" id="password" name="password" placeholder="Nhập mật khẩu" required>
            <button type="button" class="password-toggle" onclick="togglePassword()">
              <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width:20px;height:20px">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
              </svg>
            </button>
          </div>
        </div>

        <div class="form-options">
          <label class="remember-me">
            <input type="checkbox" name="remember">
            <span>Ghi nhớ đăng nhập</span>
          </label>
          <a href="forgot_password.php" class="forgot-link">Quên mật khẩu?</a>
        </div>

        <button type="submit" class="btn btn-primary">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width:20px;height:20px">
            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
          </svg>
          Đăng nhập
        </button>
        <script src="../../public/js/auth.js"></script>

        