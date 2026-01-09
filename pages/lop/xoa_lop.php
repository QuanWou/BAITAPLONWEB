<?php
// pages/lop/xoa_lop.php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';

// Không cho sinh viên vào trang quản lý
if (($_SESSION['role'] ?? '') === 'sinhvien') {
    header("Location: ../sinhvien/home.php");
    exit;
}

// Lấy mã lớp cần xóa
$malop = $_GET['malop'] ?? '';
$malop = trim($malop);

if ($malop === '') {
    header("Location: index.php");
    exit;
}

$loi = "";

// Lấy thông tin lớp + số sinh viên đang thuộc lớp
$malop_safe = $conn->real_escape_string($malop);
$sql = "
    SELECT l.malop, l.tenlop, l.makhoahoc,
           kh.tenkhoahoc,
           (
             SELECT COUNT(*) 
             FROM t_sinhvien sv 
             WHERE sv.malop = l.malop
           ) AS so_sv
    FROM t_lop l
    LEFT JOIN t_khoahoc kh ON l.makhoahoc = kh.makhoahoc
    WHERE l.malop = '$malop_safe'
";
$lop = $conn->query($sql)->fetch_assoc();

if (!$lop) {
    echo "<!DOCTYPE html><html lang='vi'><head>
            <meta charset='UTF-8'>
            <title>Lỗi</title>
            <link rel='stylesheet' href='../../public/css/style.css'>
            <link rel='stylesheet' href='../../public/css/form.css'>
          </head><body>
          <div class='container'>
            <p style='color:#d13438;'><strong>Không tìm thấy lớp có mã: "
         . htmlspecialchars($malop) .
         ".</strong></p>
            <a class='btn btn-ghost' href='index.php'>Quay lại danh sách lớp</a>
          </div>
          </body></html>";
    $conn->close();
    exit;
}

// Xử lý xác nhận xóa
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ((int)$lop['so_sv'] > 0) {
        $loi = "Không thể xóa lớp vì vẫn còn {$lop['so_sv']} sinh viên đang thuộc lớp này. 
                Hãy chuyển hoặc xóa sinh viên trước.";
    } else {
        $stmt = $conn->prepare("DELETE FROM t_lop WHERE malop = ?");
        $stmt->bind_param("s", $malop);
        if ($stmt->execute()) {
            header("Location: index.php");
            exit;
        } else {
            $loi = "Lỗi xóa lớp: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Xóa lớp học</title>
    <link rel="stylesheet" href="../../public/css/style.css">
    <link rel="stylesheet" href="../../public/css/form.css">
</head>
<body>
<div class="container">
    <h2>Xóa lớp học</h2>

    <?php if ($loi): ?>
        <p style="color:#d13438; margin-bottom:12px;"><?= nl2br(htmlspecialchars($loi)) ?></p>
    <?php endif; ?>

    <p>Bạn có chắc chắn muốn xóa lớp sau?</p>

    <ul>
        <li><strong>Mã lớp:</strong> <?= htmlspecialchars($lop['malop']) ?></li>
        <li><strong>Tên lớp:</strong> <?= htmlspecialchars($lop['tenlop']) ?></li>
        <li><strong>Khóa học:</strong> <?= htmlspecialchars($lop['tenkhoahoc'] ?: $lop['makhoahoc']) ?></li>
        <li><strong>Số sinh viên hiện tại:</strong> <?= (int)$lop['so_sv'] ?></li>
    </ul>

    <?php if ((int)$lop['so_sv'] > 0): ?>
        <p style="color:#f97316; font-size:14px; margin-top:8px;">
             Lớp còn sinh viên nên <b>không thể xóa</b>. 
            Hãy cập nhật lại lớp của sinh viên sang lớp khác trước khi xóa.
        </p>
        <div class="form-actions" style="margin-top:16px;">
            <a class="btn btn-ghost" href="index.php">Quay lại</a>
        </div>
    <?php else: ?>
        <form method="post" class="form-grid" style="margin-top:16px;">
            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Xóa lớp</button>
                <a class="btn btn-ghost" href="index.php">Hủy</a>
            </div>
        </form>
    <?php endif; ?>
</div>
</body>
</html>
<?php $conn->close(); ?>
