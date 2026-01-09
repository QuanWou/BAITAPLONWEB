<?php
// pages/lop/sua_lop.php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';

// Không cho sinh viên vào trang quản lý
if (($_SESSION['role'] ?? '') === 'sinhvien') {
    header("Location: ../sinhvien/home.php");
    exit;
}

// Lấy mã lớp cần sửa
$malop = $_GET['malop'] ?? '';
$malop = trim($malop);

if ($malop === '') {
    header("Location: index.php");
    exit;
}

$loi = "";

// Lấy danh sách khóa học để hiển thị trong combobox
$dsKhoahoc = $conn->query("
    SELECT makhoahoc, tenkhoahoc 
    FROM t_khoahoc 
    ORDER BY tenkhoahoc
");

// Lấy thông tin lớp hiện tại
$malop_safe = $conn->real_escape_string($malop);
$sqlLop = "
    SELECT l.malop, l.tenlop, l.makhoahoc, kh.tenkhoahoc
    FROM t_lop l
    LEFT JOIN t_khoahoc kh ON l.makhoahoc = kh.makhoahoc
    WHERE l.malop = '$malop_safe'
";
$lop = $conn->query($sqlLop)->fetch_assoc();

if (!$lop) {
    echo "<!DOCTYPE html><html lang='vi'><head>
            <meta charset='UTF-8'>
            <title>Lỗi</title>
            <link rel='stylesheet' href='../../public/css/style.css'>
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

// Xử lý submit cập nhật
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tenlop    = trim($_POST['tenlop'] ?? '');
    $makhoahoc = trim($_POST['makhoahoc'] ?? '');

    if ($tenlop === '' || $makhoahoc === '') {
        $loi = "Vui lòng nhập Tên lớp và chọn Khóa học.";
    } else {
        $stmt = $conn->prepare("
            UPDATE t_lop 
            SET tenlop = ?, makhoahoc = ?
            WHERE malop = ?
        ");
        $stmt->bind_param("sss", $tenlop, $makhoahoc, $malop);

        if ($stmt->execute()) {
            header("Location: index.php");
            exit;
        } else {
            $loi = "Lỗi cập nhật lớp: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Sửa lớp học</title>
    <link rel="stylesheet" href="../../public/css/style.css">
    <link rel="stylesheet" href="../../public/css/form.css">
</head>
<body>
<div class="container">
    <h2>Sửa thông tin lớp học</h2>

    <?php if ($loi): ?>
        <p style="color:#d13438; margin-bottom:12px;"><?= htmlspecialchars($loi) ?></p>
    <?php endif; ?>

    <form method="post" class="form-grid">
        <label>Mã lớp</label>
        <input class="input" type="text"
               value="<?= htmlspecialchars($lop['malop']) ?>"
               disabled>

        <label>Tên lớp *</label>
        <input class="input" type="text" name="tenlop"
               required
               value="<?= htmlspecialchars($_POST['tenlop'] ?? $lop['tenlop']) ?>">

        <label>Khóa học *</label>
        <select class="input" name="makhoahoc" required>
            <option value="">-- Chọn khóa học --</option>
            <?php
            if ($dsKhoahoc) {
                $makh_current = $_POST['makhoahoc'] ?? $lop['makhoahoc'];
                while ($kh = $dsKhoahoc->fetch_assoc()):
                    $mk  = htmlspecialchars($kh['makhoahoc']);
                    $ten = htmlspecialchars($kh['tenkhoahoc']);
                    $sel = ($mk === $makh_current) ? 'selected' : '';
                    echo "<option value=\"$mk\" $sel>$mk — $ten</option>";
                endwhile;
            }
            ?>
        </select>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Cập nhật</button>
            <a class="btn btn-ghost" href="index.php">Hủy</a>
        </div>
    </form>
</div>
</body>
</html>
<?php $conn->close(); ?>
