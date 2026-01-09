<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';
include_once __DIR__ . '/../../includes/header.php';

if (($_SESSION['role'] ?? '') !== 'sinhvien') {
    header("Location: ../dashboard/index.php");
    exit;
}

$masv = $_SESSION['masv'] ?? null;
if (!$masv) {
    echo "<p style='color:red;'>Không xác định được mã sinh viên.</p>";
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { header("Location: btl_cua_toi.php"); exit; }

$masv_safe = $conn->real_escape_string($masv);
$sql = "SELECT tb.*, d.tendetai, m.mamon, m.tenmon
        FROM t_thuchien_btl tb
        JOIN t_detai d ON tb.madetai = d.madetai
        JOIN t_monhoc m ON d.mamon = m.mamon
        WHERE tb.id = $id AND tb.masv = '$masv_safe'";
$row = $conn->query($sql)->fetch_assoc();

if (!$row) {
    echo "<p style='color:red;'>Không tìm thấy BTL hoặc bạn không có quyền sửa.</p>";
    echo '<a class="btn btn-ghost" href="btl_cua_toi.php">Quay lại</a>';
    exit;
}

$loi = "";
$thongbao = "";

// Kiểm tra nhóm trưởng
$isCreator = false;
if ($row['ghichu'] && str_starts_with($row['ghichu'], "creator:$masv")) {
    $isCreator = true;
}

// Nếu chưa có creator thì lần đầu sửa → đặt SV này là nhóm trưởng
if (!$isCreator && empty($row['ghichu'])) {
    $isCreator = true;
    $conn->query("UPDATE t_thuchien_btl SET ghichu='creator:$masv' WHERE id=$id");
}

// === Xử lý POST ===
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $ghichu   = trim($_POST['ghichu']);

    // Upload file
    $file_sql = "file_nop = file_nop";
    if (!empty($_FILES['file_nop']['name'])) {
        $targetDir = __DIR__ . "/../../public/uploads/btl/";
        if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);

        $filename = basename($_FILES["file_nop"]["name"]);
        $targetFile = $targetDir . $filename;

        if (move_uploaded_file($_FILES["file_nop"]["tmp_name"], $targetFile)) {
            $file_sql = "file_nop = '".$conn->real_escape_string($filename)."'";
        } else {
            $loi = "Không thể upload file.";
        }
    }

    if (!$loi) {
        $ghichu_sql = $ghichu !== '' ? "'".$conn->real_escape_string($ghichu)."'" : "NULL";
        $sqlUpd = "UPDATE t_thuchien_btl
                   SET $file_sql,
                       ghichu = $ghichu_sql,
                       ngaynop = NOW()
                   WHERE id = $id AND masv = '$masv_safe'";
        if ($conn->query($sqlUpd) === TRUE) {
            $thongbao = "Cập nhật thành công.";
            $row['file_nop'] = $_FILES['file_nop']['name'] ?? $row['file_nop'];
            $row['ghichu']   = $ghichu;
            $row['ngaynop']  = date('Y-m-d H:i:s');
        } else {
            $loi = "Lỗi cập nhật: " . $conn->error;
        }
    }
}
?>

<div class="container" style="max-width:650px;margin:30px auto;background:#fff;border-radius:16px;padding:20px;box-shadow:0 10px 30px rgba(15,23,42,0.08);">
  <h2 style="margin-top:0;">Cập nhật thông tin BTL</h2>

  <p><strong>Môn:</strong> <?= htmlspecialchars($row['mamon'].' — '.$row['tenmon']) ?></p>
  <p><strong>Đề tài:</strong> <?= htmlspecialchars($row['tendetai']) ?></p>
  <p><strong>Vai trò:</strong> 
    <?= $isCreator ? "<span style='color:#16a34a;'>Nhóm trưởng</span>" : "<span style='color:#2563eb;'>Thành viên</span>" ?>
  </p>

  <?php if ($loi): ?><p style="color:red;"><?= htmlspecialchars($loi) ?></p><?php endif; ?>
  <?php if ($thongbao): ?><p style="color:green;"><?= htmlspecialchars($thongbao) ?></p><?php endif; ?>

  <form method="post" enctype="multipart/form-data" class="form-grid">
    <label>File nộp</label>
    <input class="input" type="file" name="file_nop">

    <label>Ghi chú</label>
    <textarea class="input" name="ghichu" rows="3"><?= htmlspecialchars($row['ghichu']) ?></textarea>

    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Lưu</button>
      <a class="btn btn-ghost" href="btl_cua_toi.php">Hủy</a>
    </div>
  </form>
</div>

<?php include_once __DIR__ . '/../../includes/footer.php'; ?>
