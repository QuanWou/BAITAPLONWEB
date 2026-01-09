<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Xóa giảng viên</title>
  <link rel="stylesheet" href="../../public/css/style.css">
    <link rel="stylesheet" href="../../public/css/form.css">
</head>
<body>
<div class="container">
  <h2>Xóa giảng viên</h2>

  <?php
require_once __DIR__ . '/../../config/db.php';


  $magv = $_GET['magv'] ?? '';
  if ($magv===''){ header("Location: index.php"); exit; }

  // Lấy thông tin để xác nhận
  $sql = "SELECT g.magv, g.hodem, g.ten, g.hocvi, g.email, g.dienthoai,
                 g.makhoa, k.tenkhoa
          FROM t_giangvien g
          LEFT JOIN t_khoa k ON k.makhoa=g.makhoa
          WHERE g.magv='$magv'";
  $gv = $conn->query($sql)->fetch_assoc();

  if (!$gv){
    echo "<p style='color:red'>Không tìm thấy giảng viên có mã $magv.</p>";
    echo '<a class="btn btn-ghost" href="index.php">Quay lại</a>';
    exit;
  }

  if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Lưu ý: theo schema, t_detai.magv_huongdan ON DELETE SET NULL
    $del = "DELETE FROM t_giangvien WHERE magv='$magv'";
    if ($conn->query($del) === TRUE) {
      header("Location: index.php"); exit;
    } else {
      echo "<p style='color:red'>Lỗi xóa giảng viên: ".$conn->error."</p>";
    }
  }
  ?>

  <form method="post" class="form-grid">
    <p>Bạn có chắc chắn muốn xóa giảng viên sau?</p>
    <ul>
      <li><b>Mã GV:</b> <?= htmlspecialchars($gv['magv']) ?></li>
      <li><b>Họ tên:</b> <?= htmlspecialchars(trim($gv['hodem'].' '.$gv['ten'])) ?></li>
      <li><b>Học vị:</b> <?= htmlspecialchars($gv['hocvi']) ?></li>
      <li><b>Khoa:</b> <?= htmlspecialchars($gv['makhoa']) ?> <?= $gv['tenkhoa']?'— '.htmlspecialchars($gv['tenkhoa']):'' ?></li>
      <li><b>Email:</b> <?= htmlspecialchars($gv['email']) ?></li>
      <li><b>Điện thoại:</b> <?= htmlspecialchars($gv['dienthoai']) ?></li>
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
