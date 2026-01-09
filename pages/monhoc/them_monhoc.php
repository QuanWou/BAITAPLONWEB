<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Thêm môn học</title>
  <link rel="stylesheet" href="../../public/css/style.css">
  <link rel="stylesheet" href="../../public/css/form.css">
</head>
<body>
<div class="container">
  <h2>Thêm môn học</h2>

  <?php
require_once __DIR__ . '/../../config/db.php';
  if ($_SERVER["REQUEST_METHOD"] === "POST") {
      $mamon = trim($_POST['mamon']);
      $tenmon = trim($_POST['tenmon']);
      $sotc = (int)$_POST['sotc'];
      $hinhthucthi = trim($_POST['hinhthucthi']);
      $hocky = trim($_POST['hocky']);
      $makhoa = trim($_POST['makhoa']);

      if ($mamon === '' || $tenmon === '') {
          echo "<p style='color:red'>Vui lòng nhập đầy đủ thông tin bắt buộc.</p>";
      } else {
          $sql = "INSERT INTO t_monhoc (mamon, tenmon, sotc, hinhthucthi, hocky, makhoa)
                  VALUES ('$mamon', '$tenmon', '$sotc', '$hinhthucthi', '$hocky', '$makhoa')";
          if ($conn->query($sql) === TRUE) {
              header("Location: index.php");
              exit;
          } else {
              echo "<p style='color:red'>Lỗi thêm mới: " . $conn->error . "</p>";
          }
      }
  }


  $khoa = $conn->query("SELECT makhoa, tenkhoa FROM t_khoa ORDER BY tenkhoa");
  ?>

  <form method="post" class="form-grid">
    <label>Mã môn </label>
    <input class="input" type="text" name="mamon" required>

    <label>Tên môn </label>
    <input class="input" type="text" name="tenmon" required>

    <label>Số tín chỉ *</label>
    <input class="input" type="number" name="sotc" required>

    <label>Hình thức thi</label>
    <input class="input" type="text" name="hinhthucthi">

    <label>Học kỳ</label>
    <input class="input" type="text" name="hocky">

    <label>Thuộc khoa *</label>
    <select class="input" name="makhoa" required>
      <?php
      while ($r = $khoa->fetch_assoc()) {
          $mk = htmlspecialchars($r['makhoa']);
          $tk = htmlspecialchars($r['tenkhoa']);
          echo "<option value='$mk'>$mk — $tk</option>";
      }
      ?>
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
