<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Sửa môn học</title>
  <link rel="stylesheet" href="../../public/css/style.css">
  <link rel="stylesheet" href="../../public/css/form.css">
</head>
<body>
<div class="container">
  <h2>Sửa môn học</h2>

  <?php
  // Kết nối
  require_once __DIR__ . '/../../config/db.php';


  $conn = new mysqli($host, $user, $password, $database, $port);
  if ($conn->connect_error) die("<p style='color:red'>Kết nối thất bại: " . $conn->connect_error . "</p>");
  $conn->set_charset("utf8mb4");

  // Lấy mã môn cần sửa
  $mamon = $_GET['mamon'] ?? '';
  if ($mamon === '') { header("Location: index.php"); exit; }

  // Xử lý khi submit form
  if ($_SERVER["REQUEST_METHOD"] === "POST") {
      $tenmon = $_POST['tenmon'];
      $sotc = $_POST['sotc'];
      $hinhthucthi = $_POST['hinhthucthi'];
      $hocky = $_POST['hocky'];
      $makhoa = $_POST['makhoa'];

      $sql = "UPDATE t_monhoc 
              SET tenmon='$tenmon', sotc='$sotc', hinhthucthi='$hinhthucthi',
                  hocky='$hocky', makhoa='$makhoa'
              WHERE mamon='$mamon'";

      if ($conn->query($sql) === TRUE) {
          header("Location: index.php");
          exit;
      } else {
          echo "<p style='color:red'>Lỗi cập nhật: " . $conn->error . "</p>";
      }
  }

  // Lấy dữ liệu môn học & danh sách khoa
  $monhoc = $conn->query("SELECT * FROM t_monhoc WHERE mamon='$mamon'")->fetch_assoc();
  $khoa = $conn->query("SELECT makhoa, tenkhoa FROM t_khoa ORDER BY tenkhoa");
  ?>

  <form method="post" class="form-grid">
    <label>Mã môn</label>
    <input class="input" type="text" value="<?= htmlspecialchars($monhoc['mamon']) ?>" disabled>

    <label>Tên môn</label>
    <input class="input" type="text" name="tenmon" required value="<?= htmlspecialchars($monhoc['tenmon']) ?>">

    <label>Số tín chỉ</label>
    <input class="input" type="number" name="sotc" required value="<?= htmlspecialchars($monhoc['sotc']) ?>">

    <label>Hình thức thi</label>
    <input class="input" type="text" name="hinhthucthi" value="<?= htmlspecialchars($monhoc['hinhthucthi']) ?>">

    <label>Học kỳ</label>
    <input class="input" type="text" name="hocky" value="<?= htmlspecialchars($monhoc['hocky']) ?>">

    <label>Thuộc khoa *</label>
    <select class="input" name="makhoa" required>
      <?php
      while ($r = $khoa->fetch_assoc()) {
          $mk = htmlspecialchars($r['makhoa']);
          $tk = htmlspecialchars($r['tenkhoa']);
          $sel = ($mk === $monhoc['makhoa']) ? 'selected' : '';
          echo "<option value='$mk' $sel>$mk — $tk</option>";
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
