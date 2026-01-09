<?php
// pages/sinhvien/btl_huy.php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';

// Chỉ cho sinh viên đăng nhập
require_sv();

$masv      = $_SESSION['masv'] ?? null;
$hoten_tk  = $_SESSION['hoten'] ?? $_SESSION['username'] ?? 'Sinh viên';

if (!$masv) {
    echo "<p style='color:red;margin:16px;'> Không xác định được mã sinh viên trong phiên đăng nhập.</p>";
    exit;
}

$manhom = filter_input(INPUT_GET, 'manhom', FILTER_VALIDATE_INT);
if (!$manhom || $manhom <= 0) {
    echo "<p style='color:red;margin:16px;'> Tham số nhóm không hợp lệ.</p>";
    exit;
}

// Lấy thông tin nhóm + kiểm tra sinh viên này có phải nhóm trưởng không
$sql = "
    SELECT 
        nb.manhom,
        nb.ten_nhom,
        d.tendetai,
        m.tenmon,
        gv.hodem AS gv_hodem,
        gv.ten   AS gv_ten,
        nt_lead.is_leader AS is_leader_here,
        GROUP_CONCAT(
          CONCAT(sv.hodem, ' ', sv.ten, ' (', sv.masv, ')')
          ORDER BY nt.is_leader DESC, sv.ten
          SEPARATOR ', '
        ) AS thanhvien
    FROM t_nhom_btl nb
    JOIN t_detai d       ON nb.madetai = d.madetai
    LEFT JOIN t_monhoc m ON d.mamon   = m.mamon
    LEFT JOIN t_giangvien gv ON nb.magv_huongdan = gv.magv
    -- thành viên để liệt kê
    LEFT JOIN t_nhom_thanhvien nt ON nb.manhom = nt.manhom
    LEFT JOIN t_sinhvien sv       ON nt.masv   = sv.masv
    -- bản ghi riêng của sinh viên đang đăng nhập, để kiểm tra có phải nhóm trưởng không
    LEFT JOIN t_nhom_thanhvien nt_lead 
           ON nt_lead.manhom = nb.manhom AND nt_lead.masv = ?
    WHERE nb.manhom = ?
    GROUP BY 
        nb.manhom, nb.ten_nhom,
        d.tendetai, m.tenmon,
        gv.hodem, gv.ten,
        nt_lead.is_leader
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("si", $masv, $manhom);
$stmt->execute();
$info = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$info) {
    echo "<p style='color:red;margin:16px;'> Không tìm thấy nhóm BTL này.</p>";
    exit;
}

// Kiểm tra có phải nhóm trưởng không
$isLeader = ((int)($info['is_leader_here'] ?? 0) === 1);
if (!$isLeader) {
    echo "<p style='color:red;margin:16px;'> Bạn không phải nhóm trưởng của nhóm này nên không được phép hủy.</p>";
    exit;
}

/* ==== XỬ LÝ KHI NHẤN HỦY ==== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $conn->begin_transaction();

        // 1. Xóa toàn bộ sinh viên trong nhóm này khỏi t_thuchien_btl
        $sqlDelTh = "
            DELETE t
            FROM t_thuchien_btl t
            JOIN t_nhom_thanhvien nt ON t.masv = nt.masv
            WHERE nt.manhom = ?
        ";
        $stmtDelTh = $conn->prepare($sqlDelTh);
        $stmtDelTh->bind_param("i", $manhom);
        $stmtDelTh->execute();
        $stmtDelTh->close();

        // 2. Xóa toàn bộ task của nhóm trong t_nhom_task
        $sqlDelTask = "DELETE FROM t_nhom_task WHERE manhom = ?";
        $stmtDelTask = $conn->prepare($sqlDelTask);
        $stmtDelTask->bind_param("i", $manhom);
        $stmtDelTask->execute();
        $stmtDelTask->close();

        // 3. Xóa bản ghi nhóm trong t_nhom_btl
        
        $sqlDelGroup = "DELETE FROM t_nhom_btl WHERE manhom = ?";
        $stmtDelGroup = $conn->prepare($sqlDelGroup);
        $stmtDelGroup->bind_param("i", $manhom);
        $stmtDelGroup->execute();
        $stmtDelGroup->close();

        $conn->commit();

        
        header("Location: btl_dangky.php?msg=" . urlencode("Đã hủy nhóm BTL thành công."));
        exit;

    } catch (Throwable $e) {
        $conn->rollback();
        echo "<p style='color:red;margin:16px;'>Lỗi khi hủy nhóm: " . htmlspecialchars($e->getMessage()) . "</p>";
        exit;
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Hủy nhóm / rút BTL</title>
  <link rel="stylesheet" href="../../public/css/style.css">
  <link rel="stylesheet" href="../../public/css/form.css">
</head>
<body>
<div class="container" style="max-width:600px;margin:30px auto;">
  <h2>Hủy nhóm / rút BTL</h2>

  <div class="alert" style="margin-bottom:15px;">
    <div class="alert-icon">⚠️</div>
    <div class="alert-content">
      <p>
        Bạn đang thực hiện thao tác <b style="color:#d13438;">hủy toàn bộ nhóm BTL này</b>.<br>
        <span style="font-size:13px;color:#555;">
          Việc này sẽ xóa:
          <ul style="margin-top:4px;margin-left:18px;">
            <li>Toàn bộ trạng thái thực hiện BTL của sinh viên trong nhóm (`t_thuchien_btl`).</li>
            <li>Các công việc nhóm (`t_nhom_task`).</li>
            <li>Nhóm BTL và thành viên, file nộp nhóm (qua ràng buộc khóa ngoại).</li>
          </ul>
          Sau khi hủy, bạn có thể vào mục <i>Đăng ký BTL</i> để đăng ký / tạo lại nhóm mới.
        </span>
      </p>
    </div>
  </div>

  <ul style="margin-left:20px;">
    <li><b>Mã nhóm:</b> <?= htmlspecialchars($info['manhom']) ?></li>
    <li><b>Tên nhóm:</b> <?= htmlspecialchars($info['ten_nhom'] ?? '') ?></li>
    <li><b>Đề tài:</b> <?= htmlspecialchars($info['tendetai'] ?? '') ?></li>
    <li><b>Môn học:</b> <?= htmlspecialchars($info['tenmon'] ?? '') ?></li>
    <li><b>Thành viên:</b> <?= htmlspecialchars($info['thanhvien'] ?? '') ?></li>
  </ul>

  <form method="post" class="form-actions" style="margin-top:18px;">
    <button type="submit" class="btn btn-danger">
      Đồng ý hủy toàn bộ nhóm
    </button>
    <a href="btl_cuatoi.php" class="btn btn-ghost">↩ Quay lại</a>
  </form>
</div>
</body>
</html>
