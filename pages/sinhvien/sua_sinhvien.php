<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Sửa sinh viên</title>
  <link rel="stylesheet" href="../../public/css/style.css">
    <link rel="stylesheet" href="../../public/css/form.css">

</head>
<body>
<div class="container">
  <h2>Sửa sinh viên</h2>

  <?php
  require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';
include_once __DIR__ . '/../../includes/header.php';

  // Lấy mã SV
  $masv = $_GET['masv'] ?? '';
  if ($masv === '') { header("Location: index.php"); exit; }

  // Khi submit cập nhật
  if ($_SERVER["REQUEST_METHOD"] === "POST") {
      $hodem    = trim($_POST['hodem']);
      $ten      = trim($_POST['ten']);
      $gioitinh = trim($_POST['gioitinh']);
      $namsinh  = $_POST['namsinh'];
      $diachi   = trim($_POST['diachi']);
      $email    = trim($_POST['email']);
      $dienthoai = trim($_POST['dienthoai']);
      $malop    = trim($_POST['malop']);

      if ($hodem === '' || $ten === '' || $malop === '') {
          echo "<p style='color:red'>Vui lòng nhập đầy đủ các trường bắt buộc (*).</p>";
      } else {
          $sql = "UPDATE t_sinhvien
                  SET hodem='$hodem',
                      ten='$ten',
                      gioitinh='$gioitinh',
                      namsinh=" . ($namsinh !== '' ? "'$namsinh'" : "NULL") . ",
                      diachi='$diachi',
                      email='$email',
                      dienthoai='$dienthoai',
                      malop='$malop'
                  WHERE masv='$masv'";
          if ($conn->query($sql) === TRUE) {
              header("Location: index.php");
              exit;
          } else {
              echo "<p style='color:red'>Lỗi cập nhật sinh viên: " . $conn->error . "</p>";
          }
      }
  }

  // Lấy dữ liệu sinh viên
  $sv = $conn->query("SELECT * FROM t_sinhvien WHERE masv='$masv'")->fetch_assoc();
  if (!$sv) {
      echo "<p style='color:red'>Không tìm thấy sinh viên có mã $masv.</p>";
      echo '<a class="btn btn-ghost" href="index.php">Quay lại</a>';
      exit;
  }

  // Lấy danh sách lớp
  $lop = $conn->query("SELECT malop, tenlop FROM t_lop ORDER BY tenlop");
  ?>

  <form method="post" class="form-grid">
    <label>Mã sinh viên</label>
    <input class="input" type="text" value="<?= htmlspecialchars($sv['masv']) ?>" disabled>

    <label>Họ đệm *</label>
    <input class="input" type="text" name="hodem" required
           value="<?= htmlspecialchars($sv['hodem']) ?>">

    <label>Tên *</label>
    <input class="input" type="text" name="ten" required
           value="<?= htmlspecialchars($sv['ten']) ?>">

    <label>Giới tính</label>
    <input class="input" type="text" name="gioitinh"
           value="<?= htmlspecialchars($sv['gioitinh']) ?>">

    <label>Năm sinh</label>
    <input class="input" type="date" name="namsinh"
           value="<?= $sv['namsinh'] ? htmlspecialchars(substr($sv['namsinh'],0,10)) : '' ?>">

    <label>Địa chỉ</label>
    <input class="input" type="text" name="diachi"
           value="<?= htmlspecialchars($sv['diachi']) ?>">

    <label>Email</label>
    <input class="input" type="email" name="email"
           value="<?= htmlspecialchars($sv['email']) ?>">

    <label>Điện thoại</label>
    <input class="input" type="text" name="dienthoai"
           value="<?= htmlspecialchars($sv['dienthoai']) ?>">

    <label>Lớp *</label>
    <select class="input" name="malop" required>
      <?php
      while ($r = $lop->fetch_assoc()) {
          $ml = htmlspecialchars($r['malop']);
          $tl = htmlspecialchars($r['tenlop']);
          $sel = ($ml === $sv['malop']) ? 'selected' : '';
          echo "<option value='$ml' $sel>$ml — $tl</option>";
      }
      ?>
    </select>

    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Cập nhật</button>
      <a class="btn btn-ghost" href="index.php">Hủy</a>
    </div>
  </form>

  <?php $conn->close(); ?>
</div>
</body>
</html>