<?php
// pages/giangvien/detai_de_xuat.php
require_once __DIR__ . '/../../includes/auth.php';
require_gv(); 

require_once __DIR__ . '/../../config/db.php';
include_once __DIR__ . '/../../includes/header.php';
$current = 'gv_detai_de_xuat';
include __DIR__ . '/../../includes/sidebar.php';

$hoten  = $_SESSION['hoten'] ?? $_SESSION['username'] ?? 'Giảng viên';
$role   = $_SESSION['role'] ?? 'giangvien';
$magv   = $_SESSION['magv'] ?? null;
$makhoa = $_SESSION['makhoa'] ?? null;

if (!$magv) {
    echo "<p style='padding:20px;color:red;'> Không xác định được mã giảng viên trong phiên đăng nhập. Vui lòng liên hệ quản trị.</p>";
    include_once __DIR__ . '/../../includes/footer.php';
    exit;
}

$magv_safe   = $conn->real_escape_string($magv);
$makhoa_safe = $makhoa ? $conn->real_escape_string($makhoa) : null;

$msg_success = "";
$msg_error   = "";


function tao_nhom_cho_sv_gv(mysqli $conn, string $masv, int $madetai, string $magv): void {
    // Lấy lớp của sinh viên
    $malop = null;
    $stmtLop = $conn->prepare("SELECT malop FROM t_sinhvien WHERE masv = ?");
    $stmtLop->bind_param("s", $masv);
    $stmtLop->execute();
    $rowLop = $stmtLop->get_result()->fetch_assoc();
    $stmtLop->close();
    if ($rowLop && !empty($rowLop['malop'])) {
        $malop = $rowLop['malop'];
    }

    // Tên nhóm gợi nhớ
    $tenNhom = "Nhóm của " . $masv;

    // 1) Tạo nhóm BTL (gán madetai, magv_huongdan, malop nếu có)
    $stmtN = $conn->prepare("
        INSERT INTO t_nhom_btl (madetai, ten_nhom, magv_huongdan, malop)
        VALUES (?, ?, ?, ?)
    ");
    $stmtN->bind_param("isis", $madetai, $tenNhom, $magv, $malop);
    $stmtN->execute();
    $stmtN->close();

    $manhom = (int)$conn->insert_id;

    // 2) Thêm sinh viên vào nhóm, đánh dấu là nhóm trưởng
    $stmtTV = $conn->prepare("
        INSERT INTO t_nhom_thanhvien (manhom, masv, is_leader)
        VALUES (?, ?, 1)
    ");
    $stmtTV->bind_param("is", $manhom, $masv);
    $stmtTV->execute();
    $stmtTV->close();

    // 3) Tạo bản ghi thực hiện BTL cho sinh viên
    $stmtTH = $conn->prepare("
        INSERT INTO t_thuchien_btl (masv, madetai, diemso, ngaynop, file_nop, trangthai, ghichu)
        VALUES (?, ?, NULL, NULL, NULL, 'Đang thực hiện', 'creator:gv_duyet')
    ");
    $stmtTH->bind_param("si", $masv, $madetai);
    $stmtTH->execute();
    $stmtTH->close();
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = $_POST['action'] ?? '';
    $madetai = isset($_POST['madetai']) ? (int)$_POST['madetai'] : 0;

    if ($madetai <= 0) {
        $msg_error = "Mã đề tài không hợp lệ.";
    } else {
        // Lấy thông tin đề tài + môn + sinh viên đề xuất
        $sqlOne = "
            SELECT d.*, 
                   m.tenmon, m.makhoa AS mon_makhoa,
                   sv.masv AS sv_masv, sv.hodem AS sv_hodem, sv.ten AS sv_ten, sv.malop
            FROM t_detai d
            JOIN t_monhoc m ON d.mamon = m.mamon
            LEFT JOIN t_sinhvien sv ON d.nguoi_de_xuat = sv.masv
            WHERE d.madetai = ?
              AND d.nguoi_de_xuat IS NOT NULL
        ";
        $stmtOne = $conn->prepare($sqlOne);
        $stmtOne->bind_param("i", $madetai);
        $stmtOne->execute();
        $detai = $stmtOne->get_result()->fetch_assoc();
        $stmtOne->close();

        if (!$detai) {
            $msg_error = "Không tìm thấy đề tài SV đề xuất.";
        } else {
            if ($makhoa_safe && $detai['mon_makhoa'] && $detai['mon_makhoa'] !== $makhoa_safe) {
                $msg_error = "Bạn không có quyền duyệt đề tài thuộc khoa khác.";
            } else {
                $masv_de_xuat = $detai['nguoi_de_xuat'] ?? null;

                if ($action === 'approve') {
                    if (!$masv_de_xuat) {
                        $msg_error = "Đề tài này không có sinh viên đề xuất.";
                    } elseif ($detai['trangthai_duyet'] === 'duyet') {
                        $msg_error = "Đề tài này đã được duyệt trước đó.";
                    } else {
                        $stmtChk = $conn->prepare("
                            SELECT COUNT(*) AS c
                            FROM t_nhom_thanhvien
                            WHERE masv = ?
                        ");
                        $stmtChk->bind_param("s", $masv_de_xuat);
                        $stmtChk->execute();
                        $rowChk = $stmtChk->get_result()->fetch_assoc();
                        $stmtChk->close();
                        $alreadyInGroup = (int)($rowChk['c'] ?? 0) > 0;

                        if ($alreadyInGroup) {
                            $msg_error = "Sinh viên đã thuộc một nhóm BTL khác, không thể duyệt đề tài này.";
                        } else {
                            try {
                                $conn->begin_transaction();

                                $stmtUp = $conn->prepare("
                                    UPDATE t_detai
                                    SET trangthai_duyet = 'duyet',
                                        lydo_tuchoi     = NULL,
                                        magv_huongdan   = ?
                                    WHERE madetai = ?
                                ");
                                $stmtUp->bind_param("si", $magv, $madetai);
                                $stmtUp->execute();
                                $stmtUp->close();

                                tao_nhom_cho_sv_gv($conn, $masv_de_xuat, $madetai, $magv);

                                $conn->commit();
                                $msg_success = "Đã duyệt đề tài và tạo nhóm BTL cho sinh viên $masv_de_xuat.";
                            } catch (Throwable $e) {
                                $conn->rollback();
                                $msg_error = "Lỗi khi duyệt đề tài: " . $e->getMessage();
                            }
                        }
                    }
                } elseif ($action === 'reject') {
                    $lydo = trim($_POST['lydo_tuchoi'] ?? '');
                    if ($lydo === '') {
                        $msg_error = "Vui lòng nhập lý do từ chối.";
                    } else {
                        try {
                            $conn->begin_transaction();

                            $stmtUp = $conn->prepare("
                                UPDATE t_detai
                                SET trangthai_duyet = 'tu_choi',
                                    lydo_tuchoi     = ?
                                WHERE madetai = ?
                            ");
                            $stmtUp->bind_param("si", $lydo, $madetai);
                            $stmtUp->execute();
                            $stmtUp->close();

                            $conn->commit();
                            $msg_success = "Đã từ chối đề tài, lý do đã được lưu.";
                        } catch (Throwable $e) {
                            $conn->rollback();
                            $msg_error = "Lỗi khi cập nhật trạng thái từ chối: " . $e->getMessage();
                        }
                    }
                }
            }
        }
    }
}


$trangthai = $_GET['trangthai'] ?? 'cho_duyet'; 

$allowedTrangthai = ['cho_duyet', 'duyet', 'tu_choi', 'all'];
if (!in_array($trangthai, $allowedTrangthai, true)) {
    $trangthai = 'cho_duyet';
}

$where = "d.nguoi_de_xuat IS NOT NULL";

if ($trangthai !== 'all') {
    $trangthai_sql = $conn->real_escape_string($trangthai);
    $where .= " AND d.trangthai_duyet = '{$trangthai_sql}'";
}

if ($makhoa_safe) {
    // GV chỉ xem đề tài thuộc khoa mình (theo môn học)
    $where .= " AND (m.makhoa = '{$makhoa_safe}')";
}

$sqlList = "
    SELECT d.madetai, d.tendetai, d.soluong_sv_max,
           d.nguoi_de_xuat, d.trangthai_duyet, d.lydo_tuchoi,
           d.mamon,
           m.tenmon, m.makhoa AS mon_makhoa,
           sv.masv AS sv_masv, sv.hodem AS sv_hodem, sv.ten AS sv_ten, sv.malop,
           gv.magv AS gv_magv, gv.hodem AS gv_hodem, gv.ten AS gv_ten
    FROM t_detai d
    JOIN t_monhoc m ON d.mamon = m.mamon
    LEFT JOIN t_sinhvien sv ON d.nguoi_de_xuat = sv.masv
    LEFT JOIN t_giangvien gv ON d.magv_huongdan = gv.magv
    WHERE $where
    ORDER BY d.trangthai_duyet, m.tenmon, d.tendetai
";

$rs = $conn->query($sqlList);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đề tài sinh viên đề xuất - Giảng viên</title>
    <link rel="stylesheet" href="../../public/css/style.css">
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
                <h1>Đề tài sinh viên đề xuất</h1>
                <span>Giảng viên xem, duyệt hoặc từ chối các đề tài BTL do sinh viên gửi lên.</span>
            </div>
            <div class="topbar-right">
                <div class="avatar-menu">
                    <button class="avatar-btn" aria-haspopup="true">
                        <?= strtoupper(substr($hoten, 0, 1)) ?>
                    </button>
                    <div class="menu" role="menu">
                        <div class="menu-header">
                            <strong><?= htmlspecialchars($hoten) ?></strong>
                            <span class="role-badge"><?= strtoupper($role) ?></span>
                        </div>
                        <a href="../auth/change_password.php" class="nav-item">
                            <span class="nav-item-icon"></span>
                            Đổi mật khẩu
                        </a>
                        <a href="../auth/logout.php" class="nav-item">
                            <span class="nav-item-icon"></span>
                            Đăng xuất
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- NỘI DUNG CHÍNH -->
        <div class="main-grid">
            <div class="card card-full">
                <div class="card-header">
                    <div>
                        <div class="card-title">Danh sách đề tài SV đề xuất</div>
                        <div class="card-sub">
                            Lọc theo trạng thái duyệt. Chỉ hiển thị các đề tài thuộc khoa của bạn.
                        </div>
                    </div>
                </div>

                <!-- THÔNG BÁO -->
                <?php if ($msg_success): ?>
                    <div style="margin:10px 0;padding:8px 12px;border-radius:8px;background:#ecfdf3;color:#166534;font-size:13px;">
                        <?= htmlspecialchars($msg_success) ?>
                    </div>
                <?php endif; ?>

                <?php if ($msg_error): ?>
                    <div style="margin:10px 0;padding:8px 12px;border-radius:8px;background:#fef2f2;color:#b91c1c;font-size:13px;">
                        <?= htmlspecialchars($msg_error) ?>
                    </div>
                <?php endif; ?>

                <!-- FILTER TRẠNG THÁI -->
                <div style="display:flex;gap:8px;align-items:center;margin:6px 0 12px;">
                    <span style="font-size:13px;color:#6b7280;">Trạng thái:</span>
                    <a href="?trangthai=cho_duyet" class="btn-chip <?= $trangthai==='cho_duyet'?'active':'' ?>">Chờ duyệt</a>
                    <a href="?trangthai=duyet" class="btn-chip <?= $trangthai==='duyet'?'active':'' ?>">Đã duyệt</a>
                    <a href="?trangthai=tu_choi" class="btn-chip <?= $trangthai==='tu_choi'?'active':'' ?>">Từ chối</a>
                    <a href="?trangthai=all" class="btn-chip <?= $trangthai==='all'?'active':'' ?>">Tất cả</a>
                </div>

                <div style="overflow-x:auto;">
                    <table style="width:100%;border-collapse:collapse;font-size:13px;">
                        <thead>
                        <tr style="border-bottom:1px solid #e5e7eb;text-align:left;">
                            <th style="padding:8px 6px;">STT</th>
                            <th style="padding:8px 6px;">Môn học</th>
                            <th style="padding:8px 6px;">Tên đề tài</th>
                            <th style="padding:8px 6px;">SV đề xuất</th>
                            <th style="padding:8px 6px;">Trạng thái</th>
                            <th style="padding:8px 6px;">GV phụ trách</th>
                            <th style="padding:8px 6px;text-align:center;">Thao tác</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php
                        if ($rs && $rs->num_rows > 0):
                            $i = 1;
                            while ($r = $rs->fetch_assoc()):
                                $monLabel = trim(($r['mamon'] ?? '') .
                                            (($r['tenmon'] ?? '') ? ' — '.$r['tenmon'] : ''));
                                $svName = null;
                                if (!empty($r['sv_masv'])) {
                                    $svName = $r['sv_masv'] . ' — ' .
                                              trim(($r['sv_hodem'] ?? '').' '.($r['sv_ten'] ?? '')) .
                                              (!empty($r['malop']) ? ' ('.$r['malop'].')' : '');
                                }
                                $gvLabel = '';
                                if (!empty($r['gv_magv'])) {
                                    $gvLabel = $r['gv_magv'].' — '.
                                               trim(($r['gv_hodem'] ?? '').' '.($r['gv_ten'] ?? ''));
                                }

                                $statusText = 'Chờ duyệt';
                                $statusColor = '#b45309';
                                if ($r['trangthai_duyet'] === 'duyet') {
                                    $statusText = 'Đã duyệt';
                                    $statusColor = '#15803d';
                                } elseif ($r['trangthai_duyet'] === 'tu_choi') {
                                    $statusText = 'Đã từ chối';
                                    $statusColor = '#b91c1c';
                                }
                        ?>
                            <tr style="border-bottom:1px solid #f1f5f9;">
                                <td style="padding:7px 6px;"><?= $i++ ?></td>
                                <td style="padding:7px 6px;"><?= htmlspecialchars($monLabel) ?></td>
                                <td style="padding:7px 6px;"><?= htmlspecialchars($r['tendetai']) ?></td>
                                <td style="padding:7px 6px;">
                                    <?= $svName ? htmlspecialchars($svName) : '<span style="color:#9ca3af;">(Không rõ)</span>' ?>
                                </td>
                                <td style="padding:7px 6px;">
                                    <span style="font-weight:500;color:<?= $statusColor ?>;">
                                        <?= htmlspecialchars($statusText) ?>
                                    </span>
                                    <?php if ($r['trangthai_duyet'] === 'tu_choi' && !empty($r['lydo_tuchoi'])): ?>
                                        <div style="font-size:12px;color:#6b7280;margin-top:2px;">
                                            Lý do: <?= htmlspecialchars($r['lydo_tuchoi']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td style="padding:7px 6px;">
                                    <?= $gvLabel ? htmlspecialchars($gvLabel) : '<span style="color:#9ca3af;">Chưa gán</span>' ?>
                                </td>
                                <td style="padding:7px 6px;text-align:center;">
                                    <?php if ($r['trangthai_duyet'] === 'cho_duyet'): ?>
                                        <!-- Form duyệt -->
                                        <form method="post" style="display:inline-block;margin-right:4px;">
                                            <input type="hidden" name="madetai" value="<?= (int)$r['madetai'] ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit"
                                                    class="btn btn-primary btn-sm"
                                                    onclick="return confirm('Duyệt đề tài này và tạo nhóm BTL cho sinh viên?');">
                                                Duyệt
                                            </button>
                                        </form>

                                        <!-- Form từ chối -->
                                        <form method="post" style="display:inline-block;max-width:220px;">
                                            <input type="hidden" name="madetai" value="<?= (int)$r['madetai'] ?>">
                                            <input type="hidden" name="action" value="reject">
                                            <input type="text" name="lydo_tuchoi"
                                                   placeholder="Lý do từ chối"
                                                   style="width:120px;padding:3px 6px;font-size:12px;margin-right:4px;"
                                                   required>
                                            <button type="submit"
                                                    class="btn btn-ghost btn-sm"
                                                    style="border-color:#f97316;color:#c2410c;">
                                                Từ chối
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span style="font-size:12px;color:#9ca3af;">Không có thao tác</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php
                            endwhile;
                        else:
                        ?>
                            <tr>
                                <td colspan="7" style="padding:14px;text-align:center;color:#9ca3af;">
                                    Hiện chưa có đề tài nào do sinh viên đề xuất (hoặc không thuộc khoa của bạn).
                                </td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
</div>

<script src="../../public/js/main.js?v=5"></script>
</body>
</html>
<?php
$conn->close();
include_once __DIR__ . '/../../includes/footer.php';
?>
