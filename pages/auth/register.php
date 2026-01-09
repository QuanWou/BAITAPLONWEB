<?php
// pages/auth/register.php
session_start();

// Nếu đã đăng nhập thì về dashboard
if (!empty($_SESSION['username'])) {
  header("Location: ../dashboard/index.php");
  exit;
}

// Kết nối DB (bạn có thể require config/db.php nếu đã có sẵn)
$host = "127.0.0.1"; $user = "root"; $password = ""; $database = "ql_baitaplon"; $port = 3307;
$conn = new mysqli($host, $user, $password, $database, $port);
if ($conn->connect_error) die("Kết nối thất bại: " . $conn->connect_error);
$conn->set_charset("utf8mb4");

$errors = [];
$okmsg  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = trim($_POST['username'] ?? '');
  $hoten    = trim($_POST['hoten_hienthi'] ?? '');
  $email    = trim($_POST['email'] ?? '');
  $pass1    = $_POST['password'] ?? '';
  $pass2    = $_POST['password2'] ?? '';

  // Validate cơ bản
  if ($username === '' || $pass1 === '' || $pass2 === '' || $hoten === '') {
    $errors[] = "Vui lòng nhập đủ các trường bắt buộc (*).";
  }
  if ($pass1 !== $pass2) {
    $errors[] = "Mật khẩu nhập lại không khớp.";
  }
  if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Email không hợp lệ.";
  }
  if (!preg_match('/^[A-Za-z0-9_.-]{3,32}$/', $username)) {
    $errors[] = "Username phải dài 3–32 ký tự, chỉ gồm chữ/số/._-";
  }

  // Check trùng username
  if (empty($errors)) {
    $stmt = $conn->prepare("SELECT 1 FROM t_taikhoan WHERE username=? LIMIT 1");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) $errors[] = "Username đã tồn tại, hãy chọn tên khác.";
    $stmt->close();
  }

  // Check trùng email (nếu có nhập)
  if ($email !== '' && empty($errors)) {
    $stmt = $conn->prepare("SELECT 1 FROM t_taikhoan WHERE email=? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) $errors[] = "Email đã tồn tại, hãy dùng email khác hoặc để trống.";
    $stmt->close();
  }

  // Insert
  if (empty($errors)) {
    $hash = password_hash($pass1, PASSWORD_BCRYPT);

    // role mặc định: sinhvien; trangthai=1; không liên kết giảng viên/sinh viên
    $stmt = $conn->prepare("
      INSERT INTO t_taikhoan (username, password_hash, hoten_hienthi, email, role, trangthai, magv_lienket, masv_lienket)
      VALUES (?, ?, ?, ?, 'sinhvien', 1, NULL, NULL)
    ");
    $stmt->bind_param("ssss", $username, $hash, $hoten, $emailOrNull);

    $emailOrNull = ($email !== '' ? $email : NULL);

    
    $stmt->close();
    if ($email === '') {
      $stmt = $conn->prepare("
        INSERT INTO t_taikhoan (username, password_hash, hoten_hienthi, email, role, trangthai, magv_lienket, masv_lienket)
        VALUES (?, ?, ?, NULL, 'sinhvien', 1, NULL, NULL)
      ");
      $stmt->bind_param("sss", $username, $hash, $hoten);
    } else {
      $stmt = $conn->prepare("
        INSERT INTO t_taikhoan (username, password_hash, hoten_hienthi, email, role, trangthai, magv_lienket, masv_lienket)
        VALUES (?, ?, ?, ?, 'sinhvien', 1, NULL, NULL)
      ");
      $stmt->bind_param("ssss", $username, $hash, $hoten, $email);
    }

    if ($stmt->execute()) {
      $stmt->close();
      $conn->close();
      // Quay về login với thông báo
      header("Location: login.php?registered=1&u=".urlencode($username));
      exit;
    } else {
      $errors[] = "Không thể tạo tài khoản: " . $conn->error;
      $stmt->close();
    }
  }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Đăng ký tài khoản</title>
  <link rel="stylesheet" href="../../public/css/form.css">
</head>
<body>
<div class="container" style="max-width:560px;">
  <h2>Đăng ký tài khoản mới</h2>

  

  <form method="post" class="form-grid">
    <label>Mã sinh viên</label>
    <input class="input" type="text" name="username" required value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">

    <label>Họ và tên </label>
    <input class="input" type="text" name="hoten_hienthi" required value="<?= htmlspecialchars($_POST['hoten_hienthi'] ?? '') ?>">

    <label>Email</label>
    <input class="input" type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">

    <label>Mật khẩu </label>
    <input class="input" type="password" name="password" required>

    <label>Nhập lại mật khẩu </label>
    <input class="input" type="password" name="password2" required>

    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Tạo tài khoản</button>
      <a class="btn btn-ghost" href="login.php">Hủy</a>
    </div>
  </form>
</div>
</body>
</html>
