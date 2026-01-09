<?php
require_once __DIR__ . '/../../includes/auth.php';
require_any_role(['giangvien', 'admin']); // chỉ GV + admin
require_once __DIR__ . '/../../config/db.php';

$role = $_SESSION['role'] ?? '';
$magvSession = $_SESSION['magv'] ?? null;

$madetai = isset($_GET['madetai']) ? (int)$_GET['madetai'] : 0;
if ($madetai <= 0) { header("Location: index.php"); exit; }

// Lấy thông tin đề tài
$sql_info = "SELECT d.*, m.tenmon FROM t_detai d
             LEFT JOIN t_monhoc m ON d.mamon = m.mamon
             WHERE d.madetai = ?";
$stmt = $conn->prepare($sql_info);
$stmt->bind_param("i", $madetai);
$stmt->execute();
$detai = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$detai) {
    die("<p style='color:red'> Không tìm thấy đề tài có mã $madetai.</p>
         <a class='btn btn-ghost' href='index.php'>⬅ Quay lại</a>");
}

// Nếu là giảng viên thì chỉ cho phép xóa đề tài của chính mình
if ($role === 'giangvien') {
    if (!$magvSession || $detai['magv_huongdan'] !== $magvSession) {
        die("<p style='color:red'> Bạn không có quyền xóa đề tài này (không phải giảng viên hướng dẫn).</p>
             <a class='btn btn-ghost' href='index.php'>⬅ Quay lại</a>");
    }
}

/*  Kiểm tra sinh viên đang tham gia đề tài qua nhóm BTL */
$sql_check_nhom = "
    SELECT COUNT(*) AS total
    FROM t_nhom_thanhvien nt
    JOIN t_nhom_btl nb ON nt.manhom = nb.manhom
    WHERE nb.madetai = ?
";
$stmt = $conn->prepare($sql_check_nhom);
$stmt->bind_param("i", $madetai);
$stmt->execute();
$so_sv_nhom = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Nếu bảng cũ còn dùng, lấy thêm (bạn có thể bỏ đoạn này nếu bỏ hẳn bảng t_thuchien_btl)
$sql_check_old = "SELECT COUNT(*) AS total FROM t_thuchien_btl WHERE madetai = ?";
$stmt = $conn->prepare($sql_check_old);
$stmt->bind_param("i", $madetai);
$stmt->execute();
$so_sv_old = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$so_sinhvien = max($so_sv_nhom, $so_sv_old);

/* Nếu submit xóa */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if ($so_sinhvien > 0) {
        echo "<div class='alert alert-warning'>
              ⚠ <b>Không thể xóa!</b> Đề tài này đang có <b>$so_sinhvien sinh viên</b> trong nhóm.<br>
              ➤ Vui lòng <u>xóa nhóm hoặc chuyển đề tài</u> trước khi xóa!
              </div>";
    } else {
        // Thực hiện xóa
        $stmt = $conn->prepare("DELETE FROM t_detai WHERE madetai = ?");
        $stmt->bind_param("i", $madetai);
        if ($stmt->execute()) {
            echo "<script>window.location.href='index.php?msg=Đã xóa đề tài thành công';</script>";
            exit;
        } else {
            echo "<p style='color:red'> Lỗi khi xóa: " . htmlspecialchars($conn->error) . "</p>";
        }
        $stmt->close();
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Xóa đề tài BTL</title>
  <link rel="stylesheet" href="../../public/css/style.css">
  <link rel="stylesheet" href="../../public/css/form.css">
</head>
<body>
<div class="container">
  <h2> Xóa đề tài bài tập lớn</h2>

  <div class="alert alert-info">
     <b>Lưu ý trước khi xóa:</b><br>
    - Không thể xóa đề tài nếu <u>đang có sinh viên thuộc nhóm thực hiện</u>.<br>
    - Phải <b>xóa nhóm BTL</b> hoặc <b>chuyển đề tài trước</b>.<br>
    <?php if ($so_sinhvien > 0): ?>
         Hiện có <b><?= $so_sinhvien ?></b> sinh viên đang dùng đề tài này.
    <?php else: ?>
         Có thể xóa, không có sinh viên nào trong nhóm.
    <?php endif; ?>
  </div>

  <ul>
      <li><b>Mã đề tài:</b> <?= htmlspecialchars($detai['madetai']) ?></li>
      <li><b>Tên đề tài:</b> <?= htmlspecialchars($detai['tendetai']) ?></li>
      <li><b>Môn học:</b> <?= htmlspecialchars($detai['tenmon']) ?></li>
      <li><b>Số SV tối đa:</b> <?= htmlspecialchars($detai['soluong_sv_max']) ?></li>
      <li><b>Năm học:</b> <?= htmlspecialchars($detai['namhoc']) ?></li>
  </ul>

  <form method="post" class="form-actions">
      <?php if ($so_sinhvien > 0): ?>
          <button type="submit" class="btn btn-primary" disabled> Không thể xóa</button>
      <?php else: ?>
          <button type="submit" class="btn btn-danger"> Xóa ngay</button>
      <?php endif; ?>
      <a href="index.php" class="btn btn-ghost">⬅ Quay lại</a>
  </form>
</div>
</body>
</html>
