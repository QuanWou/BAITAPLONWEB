<?php
// pages/giangvien/nhom_chamdiem.php

require_once __DIR__ . '/../../includes/auth.php';
require_gv(); // chỉ giảng viên được phép

require_once __DIR__ . '/../../config/db.php';
include_once __DIR__ . '/../../includes/header.php';

$hoten = $_SESSION['hoten'] ?? $_SESSION['username'] ?? 'Giảng viên';
$role  = $_SESSION['role'] ?? 'giangvien';
$magv  = $_SESSION['magv'] ?? null;

if (!$magv) {
    http_response_code(403);
    echo "<p>Không xác định được mã giảng viên trong phiên đăng nhập.</p>";
    exit;
}

// Lấy mã nhóm
$manhom = isset($_GET['manhom']) ? (int)$_GET['manhom'] : 0;
if ($manhom <= 0) {
    http_response_code(400);
    echo "<p>Thiếu hoặc sai tham số nhóm.</p>";
    exit;
}



$sqlInfo = "
    SELECT 
        nb.manhom,
        nb.ten_nhom,
        nb.trangthai,
        nb.malop,
        l.tenlop,
        nb.magv_huongdan,
        d.madetai,
        d.tendetai,
        d.mamon,
        m.tenmon
    FROM t_nhom_btl nb
    INNER JOIN t_detai  d ON nb.madetai = d.madetai
    INNER JOIN t_monhoc m ON d.mamon    = m.mamon
    LEFT  JOIN t_lop    l ON nb.malop   = l.malop
    WHERE nb.manhom = ?
      AND nb.magv_huongdan = ?
    LIMIT 1
";

$stmtInfo = $conn->prepare($sqlInfo);
if (!$stmtInfo) {
    die("Lỗi chuẩn bị câu lệnh thông tin nhóm.");
}
$stmtInfo->bind_param("is", $manhom, $magv);
$stmtInfo->execute();
$infoRes = $stmtInfo->get_result();
$info    = $infoRes->fetch_assoc();
$stmtInfo->close();

if (!$info) {
    http_response_code(403);
    echo "<p>Bạn không có quyền xem nhóm BTL này (hoặc nhóm không tồn tại).</p>";
    exit;
}

$madetai  = (int)$info['madetai'];
$mamon    = $info['mamon'];
$monLabel = trim($info['mamon'] . (($info['tenmon'] ?? '') ? ' — '.$info['tenmon'] : ''));
$lopLabel = trim(($info['malop'] ?? '') . (($info['tenlop'] ?? '') ? ' — '.$info['tenlop'] : ''));

$msg   = '';
$error = '';



if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $diemArr      = $_POST['diem']      ?? [];
    $trangthaiArr = $_POST['trangthai'] ?? [];
    $ghichuArr    = $_POST['ghichu']    ?? [];

    if (!is_array($diemArr))      $diemArr      = [];
    if (!is_array($trangthaiArr)) $trangthaiArr = [];
    if (!is_array($ghichuArr))    $ghichuArr    = [];

    $conn->begin_transaction();
    try {
        foreach ($diemArr as $masv => $diemStr) {
            $masv = trim($masv);
            if ($masv === '') continue;

            $diemStr   = trim($diemStr);
            $trangthai = trim($trangthaiArr[$masv] ?? '');
            $ghichu    = trim($ghichuArr[$masv] ?? '');

            if ($diemStr === '') {
                $diemVal = null;
            } else {
                $diemVal = (float)$diemStr;
            }

            if ($trangthai === '') {
                $trangthai = null;
            }

            $sqlCheck = "SELECT id FROM t_thuchien_btl WHERE masv = ? AND madetai = ? LIMIT 1";
            $stmtCheck = $conn->prepare($sqlCheck);
            if (!$stmtCheck) {
                throw new Exception("Lỗi chuẩn bị SELECT t_thuchien_btl.");
            }
            $stmtCheck->bind_param("si", $masv, $madetai);
            $stmtCheck->execute();
            $resCheck = $stmtCheck->get_result();
            $rowCheck = $resCheck->fetch_assoc();
            $stmtCheck->close();

            if ($rowCheck) {
                
                $sqlUpdate = "
                    UPDATE t_thuchien_btl
                    SET diemso = ?, trangthai = ?, ghichu = ?
                    WHERE masv = ? AND madetai = ?
                ";
                $stmtUp = $conn->prepare($sqlUpdate);
                if (!$stmtUp) {
                    throw new Exception("Lỗi chuẩn bị UPDATE t_thuchien_btl.");
                }

                
                $stmtUp->bind_param(
                    "dsssi",
                    $diemVal,
                    $trangthai,
                    $ghichu,
                    $masv,
                    $madetai
                );
                // nếu NULL -> bind_param với "d" sẽ convert thành 0, nên ta xử lý riêng
                if ($diemVal === null) {
                    // trick: set type string, nhưng cột float tự convert; hoặc dùng set NULL bằng query khác
                    $stmtUp->close();

                    $sqlUpdate2 = "
                        UPDATE t_thuchien_btl
                        SET diemso = NULL, trangthai = ?, ghichu = ?
                        WHERE masv = ? AND madetai = ?
                    ";
                    $stmtUp2 = $conn->prepare($sqlUpdate2);
                    if (!$stmtUp2) {
                        throw new Exception("Lỗi UPDATE NULL điểm.");
                    }
                    $stmtUp2->bind_param(
                        "sssi",
                        $trangthai,
                        $ghichu,
                        $masv,
                        $madetai
                    );
                    $stmtUp2->execute();
                    $stmtUp2->close();
                } else {
                    $stmtUp->execute();
                    $stmtUp->close();
                }

            } else {
                // INSERT mới 
                $sqlIns = "
                    INSERT INTO t_thuchien_btl(masv, is_truongnhom, madetai, diemso, trangthai, ghichu)
                    VALUES (?, 0, ?, ?, ?, ?)
                ";
                $stmtIns = $conn->prepare($sqlIns);
                if (!$stmtIns) {
                    throw new Exception("Lỗi chuẩn bị INSERT t_thuchien_btl.");
                }

                if ($diemVal === null) {
                    // INSERT với NULL điểm
                    $sqlIns2 = "
                        INSERT INTO t_thuchien_btl(masv, is_truongnhom, madetai, diemso, trangthai, ghichu)
                        VALUES (?, 0, ?, NULL, ?, ?)
                    ";
                    $stmtIns2 = $conn->prepare($sqlIns2);
                    if (!$stmtIns2) {
                        throw new Exception("Lỗi INSERT NULL điểm.");
                    }
                    $stmtIns2->bind_param("siss", $masv, $madetai, $trangthai, $ghichu);
                    $stmtIns2->execute();
                    $stmtIns2->close();
                    $stmtIns->close();
                } else {
                    $stmtIns->bind_param("sidss", $masv, $madetai, $diemVal, $trangthai, $ghichu);
                    $stmtIns->execute();
                    $stmtIns->close();
                }
            }
        }

        $conn->commit();
        $msg = "Đã cập nhật điểm và nhận xét cho nhóm thành công.";
    } catch (Throwable $e) {
        $conn->rollback();
        $error = "Lỗi khi lưu điểm: " . $e->getMessage();
    }
}



$sqlSv = "
    SELECT 
        s.masv,
        s.hodem,
        s.ten,
        s.malop,
        l.tenlop      AS tenlop_sv,
        nt.is_leader,
        t.diemso,
        t.trangthai,
        t.ghichu,
        t.ngaynop,
        t.file_nop
    FROM t_nhom_thanhvien nt
    INNER JOIN t_sinhvien s ON nt.masv = s.masv
    LEFT  JOIN t_lop      l ON s.malop = l.malop
    LEFT  JOIN t_thuchien_btl t 
           ON t.masv = s.masv AND t.madetai = ?
    WHERE nt.manhom = ?
    ORDER BY nt.is_leader DESC, s.masv
";

$stmtSv = $conn->prepare($sqlSv);
$stmtSv->bind_param("ii", $madetai, $manhom);
$stmtSv->execute();
$rsSv = $stmtSv->get_result();
$svList = [];
while ($row = $rsSv->fetch_assoc()) {
    $svList[] = $row;
}
$stmtSv->close();



$sqlFiles = "
    SELECT id, loaibai, filename, filepath, nguoinop, ngaynop, ghichu
    FROM t_nhom_nopbai
    WHERE manhom = ?
    ORDER BY ngaynop DESC, id DESC
";
$stmtF = $conn->prepare($sqlFiles);
$stmtF->bind_param("i", $manhom);
$stmtF->execute();
$rsFiles = $stmtF->get_result();
$fileList = [];
while ($row = $rsFiles->fetch_assoc()) {
    $fileList[] = $row;
}
$stmtF->close();

function label_loaibai($code) {
    switch ($code) {
        case 'de_cuong': return 'Đề cương';
        case 'giua_ky':  return 'Giữa kỳ';
        case 'cuoi_ky':  return 'Cuối kỳ';
        case 'bao_cao':  return 'Báo cáo';
        case 'slide':    return 'Slide';
        case 'source':   return 'Source code';
        case 'khac':     return 'Khác';
        default:         return $code;
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Chấm điểm nhóm #<?= (int)$manhom ?> - <?= htmlspecialchars($info['tendetai']) ?></title>
    <link rel="stylesheet" href="../../public/css/style.css">
</head>
<body>
<div class="app-layout">
    <?php
    $current = 'diem'; 
    include __DIR__ . '/../../includes/sidebar.php';
    ?>

    <section class="main">
        <div class="topbar">
            <div class="topbar-left">
                <h1>Chấm điểm nhóm Bài tập lớn</h1>
                <span>
                    Môn: <b><?= htmlspecialchars($monLabel) ?></b> — 
                    Lớp: <b><?= htmlspecialchars($lopLabel) ?></b> — 
                    Nhóm: <b><?= htmlspecialchars($info['ten_nhom']) ?> (#<?= (int)$info['manhom'] ?>)</b>
                </span>
            </div>
            <div class="topbar-right">
                <a href="home.php" class="btn-chip">← Về trang giảng viên</a>
            </div>
        </div>

        <div class="main-grid">

            <div class="card">
                <div class="card-header">
                    <div>
                        <div class="card-title">Thông tin đề tài</div>
                        <div class="card-sub">
                            Xem đề tài, lớp, môn và các lần nộp bài của nhóm.
                        </div>
                    </div>
                </div>

                <div style="padding:10px 8px;">
                    <p><b>Đề tài:</b> <?= htmlspecialchars($info['tendetai']) ?></p>
                    <p><b>Môn học:</b> <?= htmlspecialchars($monLabel) ?></p>
                    <p><b>Lớp thực hiện:</b> <?= htmlspecialchars($lopLabel) ?></p>
                    <p><b>Trạng thái nhóm:</b> <?= htmlspecialchars($info['trangthai'] ?? '') ?></p>
                </div>

                <div style="padding:10px 8px;">
                    <h4 style="margin-bottom:6px;">Các lần nộp bài của nhóm</h4>
                    <?php if (empty($fileList)): ?>
                        <p style="color:#666;">Nhóm chưa có file nộp nào.</p>
                    <?php else: ?>
                        <div style="overflow-x:auto;">
                            <table style="width:100%; border-collapse:collapse; font-size:13px;">
                                <thead>
                                <tr style="text-align:left; border-bottom:1px solid #eceffa;">
                                    <th style="padding:6px 4px;">Loại bài</th>
                                    <th style="padding:6px 4px;">Tên file</th>
                                    <th style="padding:6px 4px;">Người nộp</th>
                                    <th style="padding:6px 4px;">Ngày nộp</th>
                                    <th style="padding:6px 4px;">Ghi chú</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($fileList as $f): ?>
                                    <tr style="border-bottom:1px solid #f0f2ff;">
                                        <td style="padding:6px 4px;"><?= htmlspecialchars(label_loaibai($f['loaibai'])) ?></td>
                                        <td style="padding:6px 4px;">
                                            <?php if (!empty($f['filepath'])): ?>
                                                <a href="../../<?= htmlspecialchars($f['filepath']) ?>" target="_blank">
                                                    <?= htmlspecialchars($f['filename']) ?>
                                                </a>
                                            <?php else: ?>
                                                <?= htmlspecialchars($f['filename']) ?>
                                            <?php endif; ?>
                                        </td>
                                        <td style="padding:6px 4px;"><?= htmlspecialchars($f['nguoinop']) ?></td>
                                        <td style="padding:6px 4px;">
                                            <?= htmlspecialchars(date('d/m/Y H:i', strtotime($f['ngaynop']))) ?>
                                        </td>
                                        <td style="padding:6px 4px;"><?= nl2br(htmlspecialchars($f['ghichu'] ?? '')) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card card-full">
                <div class="card-header">
                    <div>
                        <div class="card-title">Chấm điểm & nhận xét theo sinh viên</div>
                        <div class="card-sub">
                            Nhập điểm, trạng thái và ghi chú cho từng sinh viên trong nhóm rồi bấm <b>Lưu điểm</b>.
                        </div>
                    </div>
                </div>

                <?php if ($msg): ?>
                    <div style="margin:10px 8px; padding:8px; background:#e6ffed; border:1px solid #a5d6a7; border-radius:6px; color:#256029;">
                        <?= htmlspecialchars($msg) ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div style="margin:10px 8px; padding:8px; background:#ffebee; border:1px solid #ef9a9a; border-radius:6px; color:#b71c1c;">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <?php if (empty($svList)): ?>
                    <p style="padding:10px; color:#666;">Nhóm chưa có sinh viên nào.</p>
                <?php else: ?>
                    <form method="post">
                        <div style="overflow-x:auto; margin-top:8px;">
                            <table style="width:100%; border-collapse:collapse; font-size:13px;">
                                <thead>
                                <tr style="text-align:left; border-bottom:1px solid #eceffa;">
                                    <th style="padding:8px 4px;">MSSV</th>
                                    <th style="padding:8px 4px;">Họ tên</th>
                                    <th style="padding:8px 4px;">Lớp</th>
                                    <th style="padding:8px 4px;">Nhóm trưởng</th>
                                    <th style="padding:8px 4px;">Điểm</th>
                                    <th style="padding:8px 4px;">Trạng thái</th>
                                    <th style="padding:8px 4px;">Nhận xét</th>
                                    <th style="padding:8px 4px;">Lần nộp cuối</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($svList as $sv): 
                                    $fullName = trim(($sv['hodem'] ?? '') . ' ' . ($sv['ten'] ?? ''));
                                    $diem     = $sv['diemso'];
                                    $tt      = $sv['trangthai'] ?? '';
                                    $gc      = $sv['ghichu'] ?? '';
                                    $isLeader = (int)$sv['is_leader'] === 1;
                                    $lanNop   = $sv['ngaynop'] 
                                            ? date('d/m/Y H:i', strtotime($sv['ngaynop']))
                                            : 'Chưa nộp';
                                ?>
                                    <tr style="border-bottom:1px solid #f0f2ff; vertical-align:top;">
                                        <td style="padding:7px 4px;"><?= htmlspecialchars($sv['masv']) ?></td>
                                        <td style="padding:7px 4px;"><?= htmlspecialchars($fullName) ?></td>
                                        <td style="padding:7px 4px;">
                                            <?= htmlspecialchars($sv['malop'] ?? '') ?>
                                            <?php if (!empty($sv['tenlop_sv'])): ?>
                                                — <?= htmlspecialchars($sv['tenlop_sv']) ?>
                                            <?php endif; ?>
                                        </td>
                                        <td style="padding:7px 4px; text-align:center;">
                                            <?= $isLeader ? '<span style="color:#1e88e5;font-weight:600;">Trưởng nhóm</span>' : '' ?>
                                        </td>
                                        <td style="padding:7px 4px; width:80px;">
                                            <input 
                                                type="number" step="0.1" min="0" max="10"
                                                name="diem[<?= htmlspecialchars($sv['masv']) ?>]"
                                                value="<?= $diem !== null ? htmlspecialchars($diem) : '' ?>"
                                                style="width:70px; padding:3px 4px; border:1px solid #ddd; border-radius:4px;">
                                        </td>
                                        <td style="padding:7px 4px; width:150px;">
                                            <select 
                                                name="trangthai[<?= htmlspecialchars($sv['masv']) ?>]"
                                                style="width:140px; padding:3px 4px; border:1px solid #ddd; border-radius:4px;">
                                                <?php
                                                $opts = [
                                                    ''                => '--- Chọn ---',
                                                    'Đang thực hiện'  => 'Đang thực hiện',
                                                    'Hoàn thành'      => 'Hoàn thành',
                                                    'Chưa hoàn thành' => 'Chưa hoàn thành',
                                                ];
                                                foreach ($opts as $val => $label):
                                                    $sel = ($tt === $val) ? 'selected' : '';
                                                ?>
                                                    <option value="<?= htmlspecialchars($val) ?>" <?= $sel ?>>
                                                        <?= htmlspecialchars($label) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                        <td style="padding:7px 4px; width:250px;">
                                            <textarea
                                                name="ghichu[<?= htmlspecialchars($sv['masv']) ?>]"
                                                rows="2"
                                                style="width:100%; padding:4px; border:1px solid #ddd; border-radius:4px; resize:vertical;"
                                            ><?= htmlspecialchars($gc) ?></textarea>
                                        </td>
                                        <td style="padding:7px 4px;"><?= htmlspecialchars($lanNop) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div style="padding:10px 8px; text-align:right;">
                            <button type="submit" class="btn btn-primary">
                                Lưu điểm & nhận xét
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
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
