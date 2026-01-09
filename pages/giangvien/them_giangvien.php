<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Thêm giảng viên</title>
  <link rel="stylesheet" href="../../public/css/style.css">
    <link rel="stylesheet" href="../../public/css/form.css">
</head>
<body>
<div class="container">
  <h2>Thêm giảng viên</h2>

  <?php
  // Kết nối
require_once __DIR__ . '/../../config/db.php';


  if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $magv = trim($_POST['magv']);
    $hodem = trim($_POST['hodem']);
    $ten = trim($_POST['ten']);
    $hocvi = trim($_POST['hocvi']);
    $email = trim($_POST['email']);
    $dienthoai = trim($_POST['dienthoai']);
    $makhoa = trim($_POST['makhoa']);

    if ($magv === '' || $hodem === '' || $ten === '') {
      echo "<p style='color:red'>Vui lòng nhập đủ các trường bắt buộc (*).</p>";
    } else {
      $sql = "INSERT INTO t_giangvien (magv, hodem, ten, hocvi, email, dienthoai, makhoa)
              VALUES ('$magv', '$hodem', '$ten', ".($hocvi!==''?"'$hocvi'":"NULL").",
                      ".($email!==''?"'$email'":"NULL").",
                      ".($dienthoai!==''?"'$dienthoai'":"NULL").",
                      ".($makhoa!==''?"'$makhoa'":"NULL").")";
      if ($conn->query($sql) === TRUE) {
        header("Location: index.php"); exit;
      } else {
        echo "<p style='color:red'>Lỗi thêm giảng viên: ".$conn->error."</p>";
      }
    }
  }

  // Danh sách khoa cho select
  $khoa = $conn->query("SELECT makhoa, tenkhoa FROM t_khoa ORDER BY tenkhoa");
  ?>

  <form method="post" class="form-grid">
    <label>Mã giảng viên *</label>
    <input class="input" type="text" name="magv" required>

    <label>Họ đệm *</label>
    <input class="input" type="text" name="hodem" required>

    <label>Tên *</label>
    <input class="input" type="text" name="ten" required>

    <label>Học vị</label>
    <input class="input" type="text" name="hocvi" placeholder="ThS., TS., PGS.TS., ...">

    <label>Email</label>
    <input class="input" type="email" name="email">

    <label>Điện thoại</label>
    <input class="input" type="text" name="dienthoai">

    <label>Thuộc khoa</label>
    <select class="input" name="makhoa">
      <option value="">-- Không chọn --</option>
      <?php while($r=$khoa->fetch_assoc()): ?>
        <option value="<?= htmlspecialchars($r['makhoa']) ?>">
          <?= htmlspecialchars($r['makhoa'].' — '.$r['tenkhoa']) ?>
        </option>
      <?php endwhile; ?>
    </select>

    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Thêm mới</button>
      <a class="btn btn-ghost" href="index.php">Hủy</a>
    </div>
  </form>

  <?php $conn->close(); ?>
</div>
</body>
</html>
