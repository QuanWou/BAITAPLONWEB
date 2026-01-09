<?php
// pages/thuchien/sua_thuchien.php
// Cập nhật thông tin THỰC HIỆN BTL theo NHÓM (ngày nộp, file, trạng thái, ghi chú)

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';

// Chỉ cho admin / giảng viên
$role = $_SESSION['role'] ?? '';
if (!in_array($role, ['admin', 'giangvien'], true)) {
    echo "<p style='color:red;margin:16px;'>Bạn không có quyền sửa bản ghi này.</p>";
    exit;
}

$magv   = $_SESSION['magv'] ?? null;
$popup  = isset($_GET['popup']);
$manhom = filter_input(INPUT_GET, 'manhom', FILTER_VALIDATE_INT);

if (!$manhom || $manhom <= 0) {
    echo "<p style='color:red;margin:16px;'>Tham số nhóm (manhom) không hợp lệ.</p>";
    exit;
}

/* ==========================================================
   1. LẤY THÔNG TIN NHÓM + ĐỀ TÀI + THỰC HIỆN TỔNG HỢP
   ========================================================== */

$sqlInfo = "
    SELECT 
        nb.manhom,
        nb.ten_nhom,
        nb.madetai,
        d.tendetai,
        m.tenmon,
        gv.magv      AS gv_magv,
        gv.hodem     AS gv_hodem,
        gv.ten       AS gv_ten,

        MAX(CASE WHEN nt.is_leader = 1 THEN sv.masv END) AS masv_truongnhom,
        MAX(CASE WHEN nt.is_leader = 1 THEN CONCAT(sv.hodem, ' ', sv.ten) END) AS tentruongnhom,

        GROUP_CONCAT(
            CONCAT(sv.hodem, ' ', sv.ten, ' (', sv.masv, ')')
            ORDER BY nt.is_leader DESC, sv.ten
            SEPARATOR ', '
        ) AS thanhvien,

        MIN(th.ngaynop) AS ngaynop,
        MAX(th.trangthai) AS trangthai,
        GROUP_CONCAT(DISTINCT th.file_nop SEPARATOR ', ') AS file_nop,
        MAX(th.ghichu) AS ghichu
    FROM t_nhom_btl nb
    JOIN t_detai d         ON nb.madetai = d.madetai
    LEFT JOIN t_monhoc m   ON d.mamon = m.mamon
    LEFT JOIN t_giangvien gv ON nb.magv_huongdan = gv.magv
    LEFT JOIN t_nhom_thanhvien nt ON nb.manhom = nt.manhom
    LEFT JOIN t_sinhvien sv       ON nt.masv   = sv.masv
    LEFT JOIN t_thuchien_btl th   ON th.madetai = nb.madetai AND th.masv = sv.masv
    WHERE nb.manhom = ?
    GROUP BY nb.manhom, nb.ten_nhom, nb.madetai, d.tendetai, m.tenmon, gv.magv, gv.hodem, gv.ten
";

$stmtInfo = $conn->prepare($sqlInfo);
$stmtInfo->bind_param("i", $manhom);
$stmtInfo->execute();
$resInfo = $stmtInfo->get_result();
$info    = $resInfo->fetch_assoc();
$stmtInfo->close();

if (!$info) {
    echo "<p style='color:red;margin:16px;'>Không tìm thấy thông tin nhóm.</p>";
    exit;
}

// Giảng viên chỉ sửa được nhóm thuộc đề tài mình hướng dẫn
if ($role === 'giangvien' && $magv && $info['gv_magv'] !== $magv) {
    echo "<p style='color:red;margin:16px;'>Bạn không có quyền sửa nhóm này (không phải đề tài do bạn hướng dẫn).</p>";
    exit;
}

// Kiểm tra nhóm đã có bản ghi trong t_thuchien_btl chưa
$sqlCount = "
    SELECT COUNT(*) AS c
    FROM t_thuchien_btl t
    JOIN t_nhom_thanhvien nt ON t.masv = nt.masv
    WHERE nt.manhom = ? AND t.madetai = ?
";
$stmtCnt = $conn->prepare($sqlCount);
$stmtCnt->bind_param("ii", $manhom, $info['madetai']);
$stmtCnt->execute();
$resCnt = $stmtCnt->get_result()->fetch_assoc();
$stmtCnt->close();

$hasThuchien = ((int)($resCnt['c'] ?? 0)) > 0;

if (!$hasThuchien) {
    echo "<p style='margin:16px;color:#d13438;'>
            Nhóm này <b>chưa được khởi tạo thực hiện BTL</b> trong hệ thống.<br>
            Hãy quay lại màn <b>“Gán / cập nhật nộp bài cho nhóm”</b> để khởi tạo trước.
          </p>";
    exit;
}

/* ==========================================================
   2. XỬ LÝ SUBMIT CẬP NHẬT CHO CẢ NHÓM
   ========================================================== */

$err            = '';
$allowedStatus  = ['Đang thực hiện', 'Hoàn thành', 'Chưa hoàn thành'];
$ngaynop_val    = '';
$currentStatus  = $info['trangthai'] ?? '';
$currentFile    = $info['file_nop'] ?? '';
$currentNote    = $info['ghichu'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ngaynop_in = trim($_POST['ngaynop'] ?? '');
    $file_nop   = trim($_POST['file_nop'] ?? '');
    $trangthai  = trim($_POST['trangthai'] ?? '');
    $ghichu     = trim($_POST['ghichu'] ?? '');

    // Lưu lại giá trị đã nhập để hiển thị lại nếu có lỗi
    $currentFile   = $file_nop;
    $currentStatus = $trangthai !== '' ? $trangthai : $currentStatus;
    $currentNote   = $ghichu;

    // datetime-local -> DATETIME
    if ($ngaynop_in !== '') {
        // input dạng: 2025-12-05T20:30
        $ngaynop     = str_replace('T', ' ', $ngaynop_in) . ':00';
        $ngaynop_val = $ngaynop_in;
    } else {
        $ngaynop     = null;
        $ngaynop_val = '';
    }

    if ($trangthai !== '' && !in_array($trangthai, $allowedStatus, true)) {
        $err = "Trạng thái không hợp lệ.";
    }

    if ($err === '') {
        try {
            $conn->begin_transaction();

            $sqlUpd = "
              UPDATE t_thuchien_btl t
              JOIN t_nhom_thanhvien nt ON t.masv = nt.masv
              SET t.ngaynop   = ?,
                  t.file_nop  = ?,
                  t.trangthai = ?,
                  t.ghichu    = ?
              WHERE nt.manhom = ? AND t.madetai = ?
            ";

            $stmtUpd = $conn->prepare($sqlUpd);

            $ngaynopParam = $ngaynop ?: null;
            $fileParam    = $file_nop !== '' ? $file_nop : null;
            $statusParam  = $trangthai !== '' ? $trangthai : $info['trangthai'];
            $ghichuParam  = $ghichu !== '' ? $ghichu : null;
            $madetaiParam = (int)$info['madetai'];

            $stmtUpd->bind_param(
                "ssssii",
                $ngaynopParam,
                $fileParam,
                $statusParam,
                $ghichuParam,
                $manhom,
                $madetaiParam
            );

            $stmtUpd->execute();
            $stmtUpd->close();

            $conn->commit();

            if ($popup) {
                echo "<script>window.parent.postMessage('closePopup','*');</script>";
                exit;
            } else {
                header("Location: index.php?msg=CapNhatThanhCong");
                exit;
            }

        } catch (Throwable $e) {
            $conn->rollback();
            $err = "Lỗi cập nhật: " . htmlspecialchars($e->getMessage());
        }
    }
} else {
    // GET lần đầu: chuẩn hóa giá trị datetime-local từ DB
    if (!empty($info['ngaynop'])) {
        // ngaynop dạng: 2025-12-05 20:30:00
        $tmp          = substr($info['ngaynop'], 0, 16); // YYYY-MM-DD HH:MM
        $ngaynop_val  = str_replace(' ', 'T', $tmp);
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Cập nhật thực hiện BTL theo nhóm</title>
  <link rel="stylesheet" href="../../public/css/style.css">
  <link rel="stylesheet" href="../../public/css/form.css">
</head>
<body>
<div class="container" style="max-width:720px;margin:18px auto;">
  <h2 style="margin-bottom:10px;">Cập nhật thực hiện BTL - Nhóm #<?= htmlspecialchars($info['manhom']) ?></h2>

  <div style="font-size:13px; margin-bottom:12px; padding:10px; border-radius:8px; background:#f3f4ff;">
    <b>Đề tài:</b> <?= htmlspecialchars($info['tendetai']) ?> (Mã: <?= (int)$info['madetai'] ?>)<br>
    <b>Môn học:</b> <?= htmlspecialchars($info['tenmon'] ?? '') ?><br>
    <b>GV hướng dẫn:</b>
      <?= htmlspecialchars(trim(($info['gv_hodem'] ?? '').' '.($info['gv_ten'] ?? ''))) ?><br>
    <b>Nhóm trưởng:</b>
      <?= htmlspecialchars($info['tentruongnhom'] ?? 'Chưa rõ') ?>
      (<?= htmlspecialchars($info['masv_truongnhom'] ?? '-') ?>)<br>
    <b>Thành viên:</b>
      <span><?= htmlspecialchars($info['thanhvien'] ?? '') ?></span>
  </div>

  <div style="font-size:12px;color:#6b7280;margin-bottom:10px;">
    ⚠ Thao tác này sẽ cập nhật <b>cùng một lúc</b> cho <u>tất cả sinh viên trong nhóm</u>
    (ngày nộp, đường dẫn file, trạng thái, ghi chú).  
    
  </div>

  <?php if ($err): ?>
    <div class="alert" style="margin-bottom:10px;">
      <div class="alert-icon">⚠️</div>
      <div class="alert-content">
        <p><?= $err ?></p>
      </div>
    </div>
  <?php endif; ?>

  <form method="post" class="form-grid">
    <label>Ngày nộp (chung cho nhóm)</label>
    <input class="input" type="datetime-local" name="ngaynop"
           value="<?= htmlspecialchars($ngaynop_val) ?>">

    <label>File nộp (link / đường dẫn chung)</label>
    <input class="input" type="text" name="file_nop"
           value="<?= htmlspecialchars($currentFile) ?>"
           placeholder="Link Drive hoặc đường dẫn file (nếu cần)">

    <label>Trạng thái nhóm</label>
    <select class="input" name="trangthai">
      <option value="">-- Không đổi --</option>
      <?php foreach ($allowedStatus as $st): ?>
        <option value="<?= htmlspecialchars($st) ?>"
          <?= ($st === $currentStatus ? 'selected' : '') ?>>
          <?= htmlspecialchars($st) ?>
        </option>
      <?php endforeach; ?>
    </select>

    <label>Ghi chú chung</label>
    <textarea class="input" name="ghichu" rows="3"
              placeholder="Nhận xét chung cho nhóm..."><?= htmlspecialchars($currentNote) ?></textarea>

    <div class="form-actions">
      <button class="btn btn-primary" type="submit">💾 Cập nhật cho cả nhóm</button>
      <?php if (!$popup): ?>
        <a class="btn btn-ghost" href="index.php">Hủy</a>
      <?php else: ?>
        <button type="button" class="btn btn-ghost"
                onclick="window.parent.postMessage('closePopup','*')">
          Đóng
        </button>
      <?php endif; ?>
    </div>
  </form>
</div>
</body>
</html>
<?php
$conn->close();
