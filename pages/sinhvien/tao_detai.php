<?php
// pages/sinhvien/detai_tao.php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';
include_once __DIR__ . '/../../includes/header.php';

// Chỉ cho sinh viên
if (($_SESSION['role'] ?? '') !== 'sinhvien') {
    header("Location: ../dashboard/index.php");
    exit;
}
$masv = $_SESSION['masv'] ?? null;
if (!$masv) {
    echo "<div class='container'><p style='color:red;'>Tài khoản chưa gán mã sinh viên — không thể tạo đề tài.</p></div>";
    include_once __DIR__ . '/../../includes/footer.php';
    exit;
}

$loi = ""; $ok = "";

// Submit tạo đề tài
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $mamon  = trim($_POST['mamon'] ?? '');
    $tendetai = trim($_POST['tendetai'] ?? '');
    $mota   = trim($_POST['mota'] ?? '');
    $soluong = (int)($_POST['soluong_sv_max'] ?? 1);
    if ($soluong <= 0) $soluong = 1;
    $namhoc = trim($_POST['namhoc'] ?? '');

    if ($mamon === '' || $tendetai === '') {
        $loi = "Vui lòng chọn môn học và nhập tên đề tài.";
    } else {
        // 1) Thêm vào t_detai (magv_huongdan = NULL)
        $stmt = $conn->prepare(
          "INSERT INTO t_detai (tendetai, mota, soluong_sv_max, mamon, magv_huongdan, namhoc)
           VALUES (?, ?, ?, ?, NULL, ?)"
        );
        $stmt->bind_param("ssiss", $tendetai, $mota, $soluong, $mamon, $namhoc);
        if ($stmt->execute()) {
            $madetai_new = $stmt->insert_id;  // id auto-increment
            $stmt->close();

            // 2) Đăng ký chính SV này vào đề tài vừa tạo
            $creator_note = "creator:" . $masv;
            $stmt2 = $conn->prepare(
              "INSERT INTO t_thuchien_btl (masv, madetai, trangthai, ghichu)
               VALUES (?, ?, 'Đang thực hiện', ?)"
            );
            $stmt2->bind_param("sis", $masv, $madetai_new, $creator_note);
            if ($stmt2->execute()) {
                $ok = "Tạo đề tài và đăng ký thành công.";
                // Về danh sách BTL của tôi
                header("Location: btl_cua_toi.php");
                exit;
            } else {
                $loi = "Đã tạo đề tài, nhưng lỗi khi đăng ký: " . $conn->error;
            }
            $stmt2->close();

        } else {
            $loi = "Lỗi khi tạo đề tài: " . $conn->error;
            $stmt->close();
        }
    }
}

// Lấy danh sách môn học cho select
$monhoc = $conn->query("SELECT mamon, tenmon FROM t_monhoc ORDER BY tenmon");
?>
<div class="container" style="max-width:860px;margin:30px auto;background:#fff;border-radius:16px;padding:20px;box-shadow:0 10px 30px rgba(15,23,42,0.08);">
  <h2 style="margin-top:0;">Tạo đề tài BTL của tôi</h2>
  <p>Mã sinh viên: <strong><?= htmlspecialchars($masv) ?></strong></p>

  <?php if ($loi): ?><p style="color:red;"><?= htmlspecialchars($loi) ?></p><?php endif; ?>
  <?php if ($ok):  ?><p style="color:green;"><?= htmlspecialchars($ok)  ?></p><?php endif; ?>

  <form method="post" class="form-grid">
    <label>Thuộc môn học *</label>
    <select class="input" name="mamon" required>
      <option value="">-- Chọn môn học --</option>
      <?php while ($m = $monhoc->fetch_assoc()): ?>
        <?php $mm = htmlspecialchars($m['mamon']); $tm = htmlspecialchars($m['tenmon']); ?>
        <option value="<?= $mm ?>"><?= "$mm — $tm" ?></option>
      <?php endwhile; ?>
    </select>

    <label>Tên đề tài *</label>
    <input class="input" type="text" name="tendetai" required placeholder="VD: Xây dựng website quản lý BTL">

    <label>Mô tả / Phạm vi</label>
    <textarea class="input" name="mota" rows="4" placeholder="Mục tiêu, công nghệ, dữ liệu..."></textarea>

    <label>Số SV tối đa</label>
    <input class="input" type="number" name="soluong_sv_max" min="1" value="1">

    <label>Năm học</label>
    <input class="input" type="text" name="namhoc" placeholder="VD: 2025-2026">

    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Tạo đề tài</button>
      <a class="btn btn-ghost" href="home.php">Hủy</a>
    </div>
  </form>

  <p class="muted" style="margin-top:12px;">
    * Lưu ý: Đề tài do sinh viên tạo sẽ chưa có giảng viên hướng dẫn (giá trị NULL).
    Giảng viên/Quản trị có thể gán giảng viên sau. Bạn được tự động đăng ký vào đề tài vừa tạo.
  </p>
</div>

<?php include_once __DIR__ . '/../../includes/footer.php'; ?>
