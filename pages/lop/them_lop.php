<?php
// pages/lop/them_lop.php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';
include_once __DIR__ . '/../../includes/header.php';

$role = $_SESSION['role'] ?? 'sinhvien';
if ($role === 'sinhvien') {
    header("Location: ../sinhvien/home.php");
    exit;
}

$hoten = $_SESSION['hoten'] ?? $_SESSION['username'] ?? 'Người dùng';

$loi = "";

// Lấy danh sách khóa học cho
$dsKhoahoc = $conn->query("
    SELECT makhoahoc, tenkhoahoc 
    FROM t_khoahoc 
    ORDER BY tenkhoahoc
");

// Xử lý submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $malop     = trim($_POST['malop'] ?? '');
    $tenlop    = trim($_POST['tenlop'] ?? '');
    $makhoahoc = trim($_POST['makhoahoc'] ?? '');

    if ($malop === '' || $tenlop === '' || $makhoahoc === '') {
        $loi = "Vui lòng nhập đầy đủ <b>Mã lớp</b>, <b>Tên lớp</b> và chọn <b>Khóa học</b>.";
    } else {
        // Kiểm tra trùng mã lớp bằng prepared statement
        $stmtCheck = $conn->prepare("SELECT 1 FROM t_lop WHERE malop = ?");
        $stmtCheck->bind_param("s", $malop);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            $loi = "Mã lớp <b>" . htmlspecialchars($malop) . "</b> đã tồn tại. Vui lòng dùng mã khác.";
        } else {
            // Thêm mới
            $stmt = $conn->prepare("
                INSERT INTO t_lop (malop, tenlop, makhoahoc)
                VALUES (?, ?, ?)
            ");
            $stmt->bind_param("sss", $malop, $tenlop, $makhoahoc);

            if ($stmt->execute()) {
                // quay về danh sách lớp
                header("Location: index.php");
                exit;
            } else {
                $loi = "Lỗi thêm lớp: " . htmlspecialchars($conn->error);
            }

            $stmt->close();
        }

        $stmtCheck->close();
    }
}
?>
<div class="app-layout">
    <?php
    // đánh dấu menu Lớp đang active
    $current = 'lop';
    include __DIR__ . '/../../includes/sidebar.php';
    ?>

    <section class="main">
        <!-- TOPBAR -->
        <div class="topbar">
            <div class="topbar-left">
                <h1>Thêm lớp học</h1>
                <span>Tạo mới lớp và gắn với khóa học tương ứng. Thống kê BTL sẽ tự động tính theo sinh viên của lớp.</span>
            </div>
            <div class="topbar-right">
                <a href="index.php" class="btn-chip">← Quay lại danh sách lớp</a>
                <div class="user-pill">
                    <div class="user-avatar"><?= strtoupper(substr($hoten, 0, 1)) ?></div>
                </div>
            </div>
        </div>

        <!-- CARD NỘI DUNG -->
        <div class="card card-full">
            <div class="card-header">
                <div>
                    <div class="card-title">Thông tin lớp học</div>
                    <div class="card-sub">
                        Điền đầy đủ thông tin bên dưới. Các lớp mới sẽ xuất hiện trong bảng thống kê cùng với số SV, môn BTL, giảng viên hướng dẫn.
                    </div>
                </div>
            </div>

            <div style="padding:16px 18px 22px;">
                <?php if ($loi): ?>
                    <div class="alert" style="margin-bottom:14px;">
                        <div class="alert-icon">⚠️</div>
                        <div class="alert-content">
                            <p><?= $loi ?></p>
                        </div>
                    </div>
                <?php endif; ?>

                <form method="post" class="form-grid" style="max-width:520px;">
                    <div style="grid-column: span 2;">
                        <label>Mã lớp *</label>
                        <input class="input" type="text" name="malop"
                               value="<?= htmlspecialchars($_POST['malop'] ?? '') ?>"
                               required placeholder="VD: D23CQCN01-N">
                    </div>

                    <div style="grid-column: span 2;">
                        <label>Tên lớp *</label>
                        <input class="input" type="text" name="tenlop"
                               value="<?= htmlspecialchars($_POST['tenlop'] ?? '') ?>"
                               required placeholder="VD: Công nghệ thông tin K23-01">
                    </div>

                    <div style="grid-column: span 2;">
                        <label>Khóa học *</label>
                        <select class="input" name="makhoahoc" required>
                            <option value="">-- Chọn khóa học --</option>
                            <?php if ($dsKhoahoc): ?>
                                <?php
                                $makh_post = $_POST['makhoahoc'] ?? '';
                                while ($kh = $dsKhoahoc->fetch_assoc()):
                                    $mk  = htmlspecialchars($kh['makhoahoc']);
                                    $ten = htmlspecialchars($kh['tenkhoahoc']);
                                    $sel = ($mk === $makh_post) ? 'selected' : '';
                                    echo "<option value=\"$mk\" $sel>$mk — $ten</option>";
                                endwhile;
                                ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="form-actions" style="grid-column: span 2; margin-top:8px;">
                        <button class="btn btn-primary" type="submit">Lưu lớp</button>
                        <a class="btn btn-ghost" href="index.php">Hủy</a>
                    </div>
                </form>
            </div>
        </div>
    </section>
</div>

<?php
$conn->close();
include_once __DIR__ . '/../../includes/footer.php';
?>
