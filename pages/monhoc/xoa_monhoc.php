<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Xóa môn học</title>
  <link rel="stylesheet" href="../../public/css/style.css">
  <link rel="stylesheet" href="../../public/css/form.css">
</head>
<body>
<div class="container">
  <h2>Xóa môn học</h2>

  <?php
  require_once __DIR__ . '/../../config/db.php';


  $mamon = $_GET['mamon'] ?? '';
  if ($mamon === '') { header("Location: index.php"); exit; }

  $monhoc = $conn->query("SELECT * FROM t_monhoc WHERE mamon='$mamon'")->fetch_assoc();
  if (!$monhoc) {
      echo "<p style='color:red'>Không tìm thấy môn học có mã <b>$mamon</b>.</p>";
      echo '<a href="index.php" class="btn btn-ghost">Quay lại</a>';
      exit;
  }

  if ($_SERVER["REQUEST_METHOD"] === "POST") {
      $sql = "DELETE FROM t_monhoc WHERE mamon='$mamon'";
      if ($conn->query($sql) === TRUE) {
          header("Location: index.php");
          exit;
      } else {
          echo "<p style='color:red'>Lỗi xóa: " . $conn->error . "</p>";
      }
  }
  ?>

  <form method="post" class="form-grid">
    <p>Bạn có chắc muốn xóa môn học sau không?</p>

    <ul>
      <li><b>Mã môn:</b> <?= htmlspecialchars($monhoc['mamon']) ?></li>
      <li><b>Tên môn:</b> <?= htmlspecialchars($monhoc['tenmon']) ?></li>
      <li><b>Số tín chỉ:</b> <?= htmlspecialchars($monhoc['sotc']) ?></li>
      <li><b>Hình thức thi:</b> <?= htmlspecialchars($monhoc['hinhthucthi']) ?></li>
      <li><b>Học kỳ:</b> <?= htmlspecialchars($monhoc['hocky']) ?></li>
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
