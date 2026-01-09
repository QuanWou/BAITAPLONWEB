<?php
// pages/sinhvien/create.php (ví dụ)

// ====== bootstrap ======
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// (tuỳ dự án bạn: chỉ admin mới được thêm SV)
// if (function_exists('require_admin')) require_admin();

$msg = '';
$err = '';
$old = [
  'masv' => '',
  'hodem' => '',
  'ten' => '',
  'gioitinh' => '',
  'namsinh' => '',
  'diachi' => '',
  'email' => '',
  'dienthoai' => '',
  'malop' => '',
];

function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

// ====== handle submit ======
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Lưu lại dữ liệu để render lại khi lỗi
  foreach ($old as $k => $_) {
    $old[$k] = trim((string)($_POST[$k] ?? ''));
  }

  $masv  = $old['masv'];
  $hodem = $old['hodem'];
  $ten   = $old['ten'];
  $malop = $old['malop'];

  if ($masv === '' || $hodem === '' || $ten === '' || $malop === '') {
    $err = 'Vui lòng nhập đầy đủ các trường bắt buộc (*).';
  } else {
    // Check trùng mã SV
    $stmt = $conn->prepare("SELECT 1 FROM t_sinhvien WHERE masv = ? LIMIT 1");
    $stmt->bind_param("s", $masv);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
      $err = 'Mã sinh viên đã tồn tại.';
      $stmt->close();
    } else {
      $stmt->close();

      // Chuẩn hoá giới tính (tuỳ bạn)
      $gioitinh = $old['gioitinh'];
      if (!in_array($gioitinh, ['Nam', 'Nữ', 'Khác', ''], true)) $gioitinh = '';

      // Năm sinh: nếu input trống thì NULL
      $namsinh = $old['namsinh'] !== '' ? $old['namsinh'] : null;

      // Insert prepared statement
      $sql = "INSERT INTO t_sinhvien
              (masv, hodem, ten, gioitinh, namsinh, diachi, email, dienthoai, malop)
              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
      $stmt = $conn->prepare($sql);
      if (!$stmt) {
        $err = 'Lỗi prepare SQL: ' . e($conn->error);
      } else {
        // bind_param không nhận null cho kiểu string => dùng biến tạm
        $gioitinh_b = ($gioitinh === '') ? null : $gioitinh;
        $diachi_b   = ($old['diachi'] === '') ? null : $old['diachi'];
        $email_b    = ($old['email'] === '') ? null : $old['email'];
        $dt_b       = ($old['dienthoai'] === '') ? null : $old['dienthoai'];

        // Tất cả đều bind dạng "s" (string). MySQL vẫn nhận NULL được nếu biến = null.
        $stmt->bind_param(
          "sssssssss",
          $masv,
          $hodem,
          $ten,
          $gioitinh_b,
          $namsinh,
          $diachi_b,
          $email_b,
          $dt_b,
          $malop
        );

        if ($stmt->execute()) {
          header("Location: index.php?msg=" . urlencode("Đã thêm sinh viên thành công."));
          exit;
        } else {
          // duplicate key / lỗi khác
          $err = 'Lỗi thêm sinh viên: ' . e($stmt->error);
        }
        $stmt->close();
      }
    }
  }
}

// ====== load dropdown lớp ======
$lop = $conn->query("SELECT malop, tenlop FROM t_lop ORDER BY tenlop");
if (!$lop) {
  $err = $err ?: ('Không lấy được danh sách lớp: ' . e($conn->error));
}

// ====== layout ======
include_once __DIR__ . '/../../includes/header.php';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Thêm sinh viên</title>
  <link rel="stylesheet" href="../../public/css/style.css">
  <link rel="stylesheet" href="../../public/css/form.css">
</head>
<body>
<div class="container">
  <h2>Thêm sinh viên</h2>

  <?php if ($err !== ''): ?>
    <div class="alert alert-danger" style="margin:12px 0; color:#b42318;">
      <?= e($err) ?>
    </div>
  <?php endif; ?>

  <?php if ($msg !== ''): ?>
    <div class="alert alert-success" style="margin:12px 0; color:#067647;">
      <?= e($msg) ?>
    </div>
  <?php endif; ?>

  <form method="post" class="form-grid" autocomplete="off">
    <label>Mã sinh viên *</label>
    <input class="input" type="text" name="masv" required value="<?= e($old['masv']) ?>">

    <label>Họ đệm *</label>
    <input class="input" type="text" name="hodem" required value="<?= e($old['hodem']) ?>">

    <label>Tên *</label>
    <input class="input" type="text" name="ten" required value="<?= e($old['ten']) ?>">

    <label>Giới tính</label>
    <select class="input" name="gioitinh">
      <option value="" <?= $old['gioitinh']===''?'selected':'' ?>>-- Chọn --</option>
      <option value="Nam"  <?= $old['gioitinh']==='Nam'?'selected':'' ?>>Nam</option>
      <option value="Nữ"   <?= $old['gioitinh']==='Nữ'?'selected':'' ?>>Nữ</option>
      <option value="Khác" <?= $old['gioitinh']==='Khác'?'selected':'' ?>>Khác</option>
    </select>

    <label>Năm sinh</label>
    <input class="input" type="date" name="namsinh" value="<?= e($old['namsinh']) ?>">

    <label>Địa chỉ</label>
    <input class="input" type="text" name="diachi" value="<?= e($old['diachi']) ?>">

    <label>Email</label>
    <input class="input" type="email" name="email" value="<?= e($old['email']) ?>">

    <label>Điện thoại</label>
    <input class="input" type="text" name="dienthoai" value="<?= e($old['dienthoai']) ?>">

    <label>Lớp *</label>
    <select class="input" name="malop" required>
      <option value="">-- Chọn lớp --</option>
      <?php if ($lop): ?>
        <?php while ($r = $lop->fetch_assoc()): ?>
          <?php
            $ml = (string)$r['malop'];
            $tl = (string)$r['tenlop'];
            $selected = ($old['malop'] === $ml) ? 'selected' : '';
          ?>
          <option value="<?= e($ml) ?>" <?= $selected ?>>
            <?= e($ml) ?> — <?= e($tl) ?>
          </option>
        <?php endwhile; ?>
      <?php endif; ?>
    </select>

    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Thêm mới</button>
      <a class="btn btn-ghost" href="index.php">Hủy</a>
    </div>
  </form>

  <?php
    if ($lop) $lop->free();
    $conn->close();
  ?>
</div>
</body>
</html>
