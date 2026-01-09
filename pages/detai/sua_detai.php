<?php
// pages/detai/sua_detai.php

require_once __DIR__ . '/../../includes/auth.php';
require_any_role(['giangvien', 'admin']); // chỉ GV hoặc admin
require_once __DIR__ . '/../../config/db.php';

$hoten       = $_SESSION['hoten'] ?? $_SESSION['username'] ?? 'Người dùng';
$role        = $_SESSION['role'] ?? '';
$magvSession = $_SESSION['magv'] ?? null;

// Lấy mã đề tài từ GET
$madetai = isset($_GET['madetai']) ? (int)$_GET['madetai'] : 0;
if ($madetai <= 0) {
    header("Location: index.php");
    exit;
}

// Lấy thông tin đề tài
$sqlDt = "SELECT * FROM t_detai WHERE madetai = ?";
$stmt  = $conn->prepare($sqlDt);
$stmt->bind_param("i", $madetai);
$stmt->execute();
$resDt = $stmt->get_result();
$detai = $resDt->fetch_assoc();
$stmt->close();

if (!$detai) {
    include_once __DIR__ . '/../../includes/header.php';
    ?>
    <div class="app-layout">
        <?php
        $current = 'detai';
        include __DIR__ . '/../../includes/sidebar.php';
        ?>
        <section class="main">
            <div class="topbar">
                <div class="topbar-left">
                    <h1>Lỗi</h1>
                    <span>Không tìm thấy đề tài</span>
                </div>
            </div>
            <div class="card card-full">
                <div class="card-header">
                    <div class="card-title">Không tìm thấy đề tài</div>
                </div>
                <p style="padding:12px;color:#b91c1c;">
                    ❌ Không tìm thấy đề tài có mã <b><?= htmlspecialchars($madetai) ?></b>.
                </p>
                <div style="padding:0 12px 12px;">
                    <a href="index.php" class="btn btn-ghost">⬅ Quay lại danh sách đề tài</a>
                </div>
            </div>
        </section>
    </div>
    <?php
    include_once __DIR__ . '/../../includes/footer.php';
    $conn->close();
    exit;
}

// Nếu là giảng viên thì chỉ được sửa đề tài của chính mình
if ($role === 'giangvien') {
    $magvDetai = $detai['magv_huongdan'] ?? null;
    if (!$magvSession || $magvDetai !== $magvSession) {
        include_once __DIR__ . '/../../includes/header.php';
        ?>
        <div class="app-layout">
            <?php
            $current = 'detai';
            include __DIR__ . '/../../includes/sidebar.php';
            ?>
            <section class="main">
                <div class="topbar">
                    <div class="topbar-left">
                        <h1>Không có quyền</h1>
                        <span>Chỉnh sửa đề tài không thuộc quyền phụ trách</span>
                    </div>
                </div>
                <div class="card card-full">
                    <div class="card-header">
                        <div class="card-title">Bạn không có quyền chỉnh sửa</div>
                    </div>
                    <p style="padding:12px;color:#b91c1c;">
                         Đề tài này không do bạn hướng dẫn, nên bạn không được phép chỉnh sửa.
                    </p>
                    <div style="padding:0 12px 12px;">
                        <a href="index.php" class="btn btn-ghost">⬅ Quay lại danh sách đề tài</a>
                    </div>
                </div>
            </section>
        </div>
        <?php
        include_once __DIR__ . '/../../includes/footer.php';
        $conn->close();
        exit;
    }
}

/*
 * Tính số sinh viên đang tham gia đề tài này
 * - Qua nhóm: t_nhom_btl + t_nhom_thanhvien
 * - Cộng thêm bảng t_thuchien_btl (logic cũ) nếu còn dùng
 */

// Đếm theo nhóm BTL
$sqlCountNhom = "
    SELECT COUNT(DISTINCT nt.masv) AS c
    FROM t_nhom_thanhvien nt
    JOIN t_nhom_btl nb ON nt.manhom = nb.manhom
    WHERE nb.madetai = ?
";
$stmt = $conn->prepare($sqlCountNhom);
$stmt->bind_param("i", $madetai);
$stmt->execute();
$resCntNhom = $stmt->get_result()->fetch_assoc();
$stmt->close();
$cntNhom = (int)($resCntNhom['c'] ?? 0);

// Đếm theo bảng thực hiện BTL (nếu vẫn còn dùng)
$sqlCountTh = "SELECT COUNT(*) AS c FROM t_thuchien_btl WHERE madetai = ?";
$stmt = $conn->prepare($sqlCountTh);
$stmt->bind_param("i", $madetai);
$stmt->execute();
$resCntTh = $stmt->get_result()->fetch_assoc();
$stmt->close();
$cntThuchien = (int)($resCntTh['c'] ?? 0);

// Số SV đang thực sự dùng đề tài
$current_used = max($cntNhom, $cntThuchien);

// Xử lý submit cập nhật
$error = '';
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $tendetai       = trim($_POST['tendetai'] ?? '');
    $mota           = trim($_POST['mota'] ?? '');
    $soluong_sv_max = max(1, (int)($_POST['soluong_sv_max'] ?? 1));
    $mamon          = trim($_POST['mamon'] ?? '');
    $magv_huongdan  = trim($_POST['magv_huongdan'] ?? '');
    $namhoc         = trim($_POST['namhoc'] ?? '') ?: (date('Y') . '-' . (date('Y') + 1));

    // Nếu là giảng viên, luôn fix giảng viên hướng dẫn = chính mình
    if ($role === 'giangvien') {
        $magv_huongdan = $magvSession;
    }

    if ($tendetai === '' || $mamon === '') {
        $error = "❗ Vui lòng nhập đầy đủ thông tin bắt buộc.";
    } elseif ($soluong_sv_max < $current_used) {
        $error = "⚠ Không thể giảm số lượng sinh viên tối đa xuống <b>$current_used</b> vì đã có sinh viên tham gia đề tài này.";
    } else {
        $sqlUpdate = "
            UPDATE t_detai
            SET tendetai = ?,
                mota = ?,
                soluong_sv_max = ?,
                mamon = ?,
                magv_huongdan = ?,
                namhoc = ?
            WHERE madetai = ?
        ";

        // Nếu người dùng chọn trống (admin), set NULL
        $magvParam = ($magv_huongdan !== '') ? $magv_huongdan : null;

        $stmt = $conn->prepare($sqlUpdate);
        $stmt->bind_param(
            "ssisssi",
            $tendetai,
            $mota,
            $soluong_sv_max,
            $mamon,
            $magvParam,
            $namhoc,
            $madetai
        );

        if ($stmt->execute()) {
            $stmt->close();
            echo "<script>window.location.href='index.php?msg=" . rawurlencode("Đề tài đã được cập nhật") . "';</script>";
            $conn->close();
            exit;
        } else {
            $error = " Lỗi cập nhật: " . htmlspecialchars($stmt->error);
            $stmt->close();
        }
    }
}

// Lấy lại danh sách môn học, giảng viên cho form
$monhoc    = $conn->query("SELECT mamon, tenmon FROM t_monhoc ORDER BY tenmon");

// Danh sách giảng viên:
// - Admin: tất cả
// - Giảng viên: chỉ chính họ (chỉ để hiển thị, không đổi được)
$sqlGv = "SELECT magv, CONCAT(hodem,' ',ten) AS hoten FROM t_giangvien";
if ($role === 'giangvien' && $magvSession) {
    $safeMagv = $conn->real_escape_string($magvSession);
    $sqlGv   .= " WHERE magv = '$safeMagv'";
}
$sqlGv    .= " ORDER BY hodem, ten";
$giangvien = $conn->query($sqlGv);

include_once __DIR__ . '/../../includes/header.php';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Sửa đề tài BTL</title>
  <link rel="stylesheet" href="../../public/css/style.css">
  <link rel="stylesheet" href="../../public/css/form.css">
</head>
<body>
<div class="app-layout">
    <?php
    $current = 'detai';
    include __DIR__ . '/../../includes/sidebar.php';
    ?>

    <section class="main">
        <div class="topbar">
            <div class="topbar-left">
                <h1> Sửa đề tài bài tập lớn</h1>
                <span>Điều chỉnh thông tin đề tài, số lượng sinh viên, môn học, giảng viên hướng dẫn.</span>
            </div>
            <div class="topbar-right">
                <div class="user-pill">
                    <div class="user-avatar"><?= strtoupper(substr($hoten, 0, 1)) ?></div>
                </div>
            </div>
        </div>

        <div class="card card-full">
            <div class="card-header">
                <div>
                    <div class="card-title">Thông tin đề tài #<?= htmlspecialchars($detai['madetai']) ?></div>
                    <div class="card-subtitle" style="font-size:12px;color:#6b7280;">
                        Hiện có <b><?= $current_used ?></b> sinh viên đang sử dụng đề tài này (theo nhóm / đăng ký).
                        Không thể giảm số lượng tối đa xuống thấp hơn con số này.
                    </div>
                </div>
                <a href="index.php" class="btn btn-ghost">⬅ Danh sách đề tài</a>
            </div>

            <div class="card-body">
                <div class="alert alert-info" style="margin-bottom:15px;">
                    📌 <b>Lưu ý:</b> Nếu đề tài là <b>dạng nhóm</b> → <u>Số sinh viên tối đa nên ≥ 2</u>.<br>
                    ✔ Đang có <b><?= $current_used ?></b> sinh viên tham gia đề tài này.<br>
                    ➤ Không thể giảm xuống nhỏ hơn số này.<br>
                    <?php if ($role === 'admin'): ?>
                        ➤ Admin có thể thay đổi giảng viên hướng dẫn nếu cần.<br>
                    <?php else: ?>
                        ➤ Giảng viên chỉ có thể chỉnh sửa đề tài do mình phụ trách, không đổi sang giảng viên khác.<br>
                    <?php endif; ?>
                </div>

                <?php if (!empty($error)): ?>
                    <div class="alert">
                        <div class="alert-icon">⚠️</div>
                        <div class="alert-content">
                            <p><?= $error ?></p>
                        </div>
                    </div>
                <?php endif; ?>

                <form method="post" class="form-grid">
                    <label>Mã đề tài</label>
                    <input class="input" type="text" value="<?= htmlspecialchars($detai['madetai']) ?>" disabled>

                    <label>Tên đề tài *</label>
                    <input class="input" type="text" name="tendetai" required
                           value="<?= htmlspecialchars($detai['tendetai']) ?>">

                    <label>Mô tả</label>
                    <textarea class="input" name="mota" rows="3"><?= htmlspecialchars($detai['mota']) ?></textarea>

                    <label>Số lượng SV tối đa *</label>
                    <input class="input" type="number" name="soluong_sv_max"
                           value="<?= htmlspecialchars($detai['soluong_sv_max']) ?>" min="1">

                    <label>Thuộc môn học *</label>
                    <select class="input" name="mamon" required>
                        <option value="">-- Chọn môn học --</option>
                        <?php while ($r = $monhoc->fetch_assoc()):
                            $sel = ($r['mamon'] === $detai['mamon']) ? 'selected' : ''; ?>
                            <option value="<?= htmlspecialchars($r['mamon']) ?>" <?= $sel ?>>
                                <?= htmlspecialchars($r['mamon'].' — '.$r['tenmon']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>

                    <label>Giảng viên hướng dẫn</label>
                    <?php if ($role === 'giangvien'): ?>
                        <!-- Giảng viên: luôn là chính mình, không cho đổi -->
                        <input type="hidden" name="magv_huongdan" value="<?= htmlspecialchars($magvSession ?? '') ?>">
                        <?php
                        // cố gắng tìm tên đầy đủ từ query giangvien
                        $gvLabel = $magvSession;
                        if ($giangvien && $giangvien->num_rows > 0) {
                            $gRow = $giangvien->fetch_assoc();
                            $gvLabel = ($gRow['magv'] ?? $magvSession) . ' — ' . ($gRow['hoten'] ?? $hoten);
                        }
                        ?>
                        <input class="input" type="text" value="<?= htmlspecialchars($gvLabel) ?>" disabled>
                        <p style="font-size:11px;color:#6b7280;margin-top:4px;">
                            (Giảng viên hướng dẫn cố định là tài khoản đang đăng nhập)
                        </p>
                    <?php else: ?>
                        <!-- Admin: chọn được bất kỳ giảng viên nào hoặc để trống -->
                        <select class="input" name="magv_huongdan">
                            <option value="">-- Không chọn --</option>
                            <?php
                            // reset con trỏ giangvien nếu đã fetch ở trên (trường hợp role=admin thì chưa fetch)
                            if ($giangvien && $giangvien->num_rows > 0) {
                                $giangvien->data_seek(0);
                            }
                            while ($r = $giangvien->fetch_assoc()):
                                $sel = ($r['magv'] === $detai['magv_huongdan']) ? 'selected' : ''; ?>
                                <option value="<?= htmlspecialchars($r['magv']) ?>" <?= $sel ?>>
                                    <?= htmlspecialchars($r['magv'].' — '.$r['hoten']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    <?php endif; ?>

                    <label>Năm học</label>
                    <input class="input" type="text" name="namhoc"
                           value="<?= htmlspecialchars($detai['namhoc']) ?>">

                    <div class="form-actions">
                        <button class="btn btn-primary" type="submit"> Cập nhật</button>
                        <a class="btn btn-ghost" href="index.php"> Hủy</a>
                    </div>
                </form>
            </div>
        </div>
    </section>
</div>
</body>
</html>
<?php
$conn->close();
include_once __DIR__ . '/../../includes/footer.php';
?>
