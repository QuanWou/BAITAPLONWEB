<?php
// pages/thuchien/xoa_thuchien.php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';

// Chỉ admin và giảng viên có quyền
$role = $_SESSION['role'] ?? '';
if (!in_array($role, ['admin', 'giangvien'])) {
    echo "<p style='color:red;margin:16px;'>❌ Bạn không có quyền xóa nhóm thực hiện BTL.</p>";
    exit;
}

$popup  = isset($_GET['popup']);
$manhom = filter_input(INPUT_GET, 'manhom', FILTER_VALIDATE_INT);

if (!$manhom || $manhom <= 0) {
    echo "<p style='color:red;margin:16px;'>❌ Tham số nhóm không hợp lệ.</p>";
    exit;
}

// Lấy thông tin nhóm + đề tài + thành viên
$sql = "
    SELECT 
        nb.manhom, nb.ten_nhom,
        d.tendetai, m.tenmon,
        GROUP_CONCAT(CONCAT(sv.hodem, ' ', sv.ten, ' (', sv.masv, ')')
                     ORDER BY nt.is_leader DESC SEPARATOR ', ') AS thanhvien
    FROM t_nhom_btl nb
    LEFT JOIN t_detai d ON nb.madetai = d.madetai
    LEFT JOIN t_monhoc m ON d.mamon = m.mamon
    LEFT JOIN t_nhom_thanhvien nt ON nb.manhom = nt.manhom
    LEFT JOIN t_sinhvien sv ON nt.masv = sv.masv
    WHERE nb.manhom = ?
    GROUP BY nb.manhom, d.tendetai, m.tenmon
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $manhom);
$stmt->execute();
$info = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$info) {
    echo "<p style='color:red;margin:16px;'>❌ Không tìm thấy nhóm này.</p>";
    exit;
}

/* ==== XỬ LÝ KHI NHẤN XÓA ==== */
/* ==== XỬ LÝ KHI NHẤN XÓA ==== */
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
        //    - t_nhom_thanhvien, t_nhom_nopbai sẽ tự bị xóa nhờ FK ON DELETE CASCADE
        $sqlDelGroup = "DELETE FROM t_nhom_btl WHERE manhom = ?";
        $stmtDelGroup = $conn->prepare($sqlDelGroup);
        $stmtDelGroup->bind_param("i", $manhom);
        $stmtDelGroup->execute();
        $stmtDelGroup->close();

        $conn->commit();

        if ($popup) {
            echo "<script>window.parent.postMessage('closePopup','*');</script>";
            exit;
        } else {
            header("Location: index.php?msg=DaXoaNhom");
            exit;
        }

    } catch (Throwable $e) {
        $conn->rollback();
        echo "<p style='color:red;margin:16px;'>Lỗi khi xóa: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
}


$conn->close();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Xóa nhóm thực hiện BTL</title>
  <link rel="stylesheet" href="../../public/css/style.css">
  <link rel="stylesheet" href="../../public/css/form.css">
</head>
<body>
<div class="container">
  <h2>🗑 Xóa nhóm thực hiện BTL</h2>

  <div class="alert" style="margin-bottom:15px;">
    <div class="alert-icon">⚠️</div>
    <div class="alert-content">
      <p>
        Bạn có chắc chắn muốn <b style="color:#d13438;">xóa toàn bộ nhóm này</b> khỏi danh sách thực hiện không?<br>
        <span style="font-size:13px;color:#555;">
            Việc này sẽ xóa toàn bộ sinh viên khỏi thực hiện đề tài.
        </span>
      </p>
    </div>
  </div>

  <ul style="margin-left:20px;">
    <li><b>Mã nhóm:</b> <?= htmlspecialchars($info['manhom']) ?></li>
    <li><b>Đề tài:</b> <?= htmlspecialchars($info['tendetai']) ?></li>
    <li><b>Môn học:</b> <?= htmlspecialchars($info['tenmon']) ?></li>
    <li><b>Thành viên:</b> <?= htmlspecialchars($info['thanhvien']) ?></li>
  </ul>

  <form method="post" class="form-actions" style="margin-top:15px;">
    <button type="submit" class="btn btn-danger">Xóa toàn bộ nhóm</button>
    <?php if ($popup): ?>
        <button type="button" class="btn btn-ghost" onclick="window.parent.postMessage('closePopup','*')">Hủy</button>
    <?php else: ?>
        <a href="index.php" class="btn btn-ghost">Hủy</a>
    <?php endif; ?>
  </form>
</div>
</body>
</html>
