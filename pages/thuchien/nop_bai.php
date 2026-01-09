<?php
// pages/thuchien/nop_bai.php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';

// Chỉ cho role = sinhvien
if (($_SESSION['role'] ?? '') !== 'sinhvien') {
  header("Location: ../dashboard/index.php"); exit;
}

$masv  = $_SESSION['masv'] ?? null;
if (!$masv) { header("Location: ../dashboard/index.php"); exit; }

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { header("Location: ../sinhvien/home.php"); exit; }

// Kiểm tra bản ghi thuộc về SV hiện tại
$masv_safe = $conn->real_escape_string($masv);
$row = $conn->query("
  SELECT t.id, t.file_nop, t.ngaynop, t.trangthai,
         d.tendetai, mh.tenmon
  FROM t_thuchien_btl t
  JOIN t_detai d   ON t.madetai = d.madetai
  JOIN t_monhoc mh ON d.mamon = mh.mamon
  WHERE t.id = $id AND t.masv = '$masv_safe'
")->fetch_assoc();

if (!$row) {
  header("Location: ../sinhvien/home.php?msg=" . urlencode("Không tìm thấy bản ghi BTL của bạn.")); exit;
}

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Tùy chọn 1: tải file lên
  $savedPath = null;

  if (!empty($_FILES['file_nop']['name'])) {
    // Tạo thư mục nếu chưa có
    $uploadDir = __DIR__ . '/../../uploads/btl/';
    if (!is_dir($uploadDir)) @mkdir($uploadDir, 0777, true);

    $origName = basename($_FILES['file_nop']['name']);
    $ext = pathinfo($origName, PATHINFO_EXTENSION);
    $safeName = preg_replace('/[^a-zA-Z0-9_\.-]/','_', pathinfo($origName, PATHINFO_FILENAME));
    $finalName = $safeName . '_' . time() . ($ext ? ('.'.$ext) : '');
    $target = $uploadDir . $finalName;

    if (is_uploaded_file($_FILES['file_nop']['tmp_name'])) {
      if (move_uploaded_file($_FILES['file_nop']['tmp_name'], $target)) {
        // Lưu đường dẫn tương đối để hiển thị
        $savedPath = 'uploads/btl/' . $finalName;
      } else {
        $err = "Không thể lưu tệp tải lên. Vui lòng thử lại.";
      }
    } else {
      $err = "Tệp tải lên không hợp lệ.";
    }
  }

  // Tùy chọn 2: dán link (ưu tiên file upload nếu có)
  $link = trim($_POST['link_nop'] ?? '');
  if (!$savedPath && $link !== '') {
    // cho phép link http(s) hoặc tên file thuần
    $savedPath = $link;
  }

  if (!$err) {
    if (!$savedPath) {
      $err = "Bạn chưa chọn tệp hoặc điền link nộp.";
    } else {
      // Cập nhật: file_nop, ngaynop = NOW(); (giữ nguyên trạng thái)
      $fileEsc = $conn->real_escape_string($savedPath);
      $sql = "UPDATE t_thuchien_btl
              SET file_nop='$fileEsc', ngaynop=NOW()
              WHERE id=$id AND masv='$masv_safe'";
      if ($conn->query($sql) === TRUE) {
        header("Location: ../sinhvien/home.php?msg=" . urlencode("Nộp bài thành công!"));
        exit;
      } else {
        $err = "Lỗi cập nhật: " . $conn->error;
      }
    }
  }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Nộp bài BTL</title>
  <link rel="stylesheet" href="../../public/css/style.css">
  <link rel="stylesheet" href="../../public/css/home.css">
</head>
<body>
<div class="container" style="max-width:720px;">
  <h2> Nộp bài BTL</h2>
  <p><b>Môn:</b> <?= htmlspecialchars($row['tenmon']) ?><br>
     <b>Đề tài:</b> <?= htmlspecialchars($row['tendetai']) ?></p>

  <?php if ($err): ?>
    <div class="alert" style="margin:12px 0;">
      <div class="alert-icon">⚠️</div>
      <div class="alert-content">
        <p><?= htmlspecialchars($err) ?></p>
      </div>
    </div>
  <?php endif; ?>

  <form method="post" enctype="multipart/form-data" class="form-grid">
    <label>Chọn tệp nộp (zip/pdf/docx...)</label>
    <input class="input" type="file" name="file_nop">

    <div style="text-align:center; color:#888; font-size:13px;">— hoặc —</div>

    <label>Dán link nộp (Google Drive/GitHub/...)</label>
    <input class="input" type="text" name="link_nop" placeholder="https://drive.google.com/.... hoặc tên file">

    <?php if (!empty($row['file_nop'])): ?>
      <p class="muted" style="margin-top:8px;">Lần nộp gần nhất: <code><?= htmlspecialchars($row['file_nop']) ?></code>
      <?= $row['ngaynop'] ? ' • '.htmlspecialchars($row['ngaynop']) : '' ?></p>
    <?php endif; ?>

    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Nộp bài</button>
      <a class="btn btn-ghost" href="../sinhvien/home.php">Hủy</a>
    </div>
  </form>

  <p class="muted" style="margin-top:12px;">
    Gợi ý: nén toàn bộ source + báo cáo thành 1 file <code>.zip</code> trước khi nộp.
  </p>
</div>
</body>
</html>
