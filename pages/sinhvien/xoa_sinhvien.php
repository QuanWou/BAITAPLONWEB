<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Xóa sinh viên</title>
  <link rel="stylesheet" href="../../public/css/style.css">
    <link rel="stylesheet" href="../../public/css/form.css">

</head>
<body>
<div class="container">
  <h2>Xóa sinh viên</h2>

  <?php
  require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';
include_once __DIR__ . '/../../includes/header.php';

  // Lấy mã SV
  $masv = $_GET['masv'] ?? '';
  if ($masv === '') { header("Location: index.php"); exit; }

  // Lấy thông tin sinh viên + lớp
  $sql = "SELECT sv.*, l.tenlop 
          FROM t_sinhvien sv
          LEFT JOIN t_lop l ON sv.malop = l.malop
          WHERE sv.masv='$masv'";
  $sv = $conn->query($sql)->fetch_assoc();

  if (!$sv) {
      echo "<p style='color:red'>Không tìm thấy sinh viên có mã $masv.</p>";
      echo '<a class="btn btn-ghost" href="index.php">Quay lại</a>';
      exit;
  }

  // Nếu xác nhận xóa
  if ($_SERVER["REQUEST_METHOD"] === "POST") {
      $del = "DELETE FROM t_sinhvien WHERE masv='$masv'";
      if ($conn->query($del) === TRUE) {
          header("Location: index.php");
          exit;
      } else {
          echo "<p style='color:red'>Lỗi xóa sinh viên: " . $conn->error . "</p>";
      }
  }
  ?>

  <form method="post" class="form-grid">
    <p>Bạn có chắc muốn xóa sinh viên sau không?</p>

    <ul>
      <li><b>Mã SV:</b> <?= htmlspecialchars($sv['masv']) ?></li>
      <li><b>Họ tên:</b> <?= htmlspecialchars(trim($sv['hodem'] . ' ' . $sv['ten'])) ?></li>
      <li><b>Lớp:</b> <?= htmlspecialchars($sv['tenlop']) ?></li>
      <li><b>Email:</b> <?= htmlspecialchars($sv['email']) ?></li>
      <li><b>Điện thoại:</b> <?= htmlspecialchars($sv['dienthoai']) ?></li>
    </ul>

    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Xóa</button>
      <a class="btn btn-ghost" href="index.php">Hủy</a>
    </div>
  </form>

  <?php $conn->close(); ?>
</div>
</body>
</html>
