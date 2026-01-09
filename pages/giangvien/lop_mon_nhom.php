<?php
// pages/giangvien/lop_mon_nhom.php

require_once __DIR__ . '/../../includes/auth.php';
require_gv(); 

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

$mamon = trim($_GET['mamon'] ?? '');
$malop = trim($_GET['malop'] ?? '');

if ($mamon === '' || $malop === '') {
    http_response_code(400);
    echo "<p>Thiếu tham số môn học hoặc lớp học.</p>";
    exit;
}

$magv_safe  = $conn->real_escape_string($magv);
$mamon_safe = $conn->real_escape_string($mamon);
$malop_safe = $conn->real_escape_string($malop);


$sqlInfo = "
    SELECT 
        d.mamon,
        m.tenmon,
        nb.malop,
        l.tenlop
    FROM t_nhom_btl nb
    INNER JOIN t_detai  d ON nb.madetai = d.madetai
    INNER JOIN t_monhoc m ON d.mamon    = m.mamon
    LEFT  JOIN t_lop    l ON nb.malop   = l.malop
    WHERE nb.magv_huongdan = '{$magv_safe}'
      AND d.mamon          = '{$mamon_safe}'
      AND nb.malop         = '{$malop_safe}'
    LIMIT 1
";

$infoRes = $conn->query($sqlInfo);
$info    = $infoRes ? $infoRes->fetch_assoc() : null;

if (!$info) {
    http_response_code(403);
    echo "<p>Bạn không có nhóm BTL nào cho môn <b>"
         . htmlspecialchars($mamon) . "</b> tại lớp <b>"
         . htmlspecialchars($malop) . "</b>.</p>";
    exit;
}

$monLabel = trim(($info['mamon'] ?? '') .
    (($info['tenmon'] ?? '') ? ' — '.$info['tenmon'] : ''));
$lopLabel = trim(($info['malop'] ?? '') .
    (($info['tenlop'] ?? '') ? ' — '.$info['tenlop'] : ''));



$sqlNhom = "
    SELECT 
        nb.manhom,
        nb.ten_nhom,
        nb.trangthai,
        d.madetai,
        d.tendetai,
        COUNT(DISTINCT nt.masv)                      AS so_sv,
        MAX(t.ngaynop)                               AS lan_nop_cuoi,
        AVG(CASE WHEN t.diemso IS NOT NULL THEN t.diemso END) AS diem_tb,
        MAX(t.file_nop)                              AS file_nop_moi
    FROM t_nhom_btl nb
    INNER JOIN t_detai d ON nb.madetai = d.madetai
    LEFT  JOIN t_nhom_thanhvien nt ON nb.manhom = nt.manhom
    LEFT  JOIN t_thuchien_btl t 
           ON t.madetai = d.madetai 
          AND t.masv = nt.masv
    WHERE nb.magv_huongdan = '{$magv_safe}'
      AND nb.malop         = '{$malop_safe}'
      AND d.mamon          = '{$mamon_safe}'
    GROUP BY 
        nb.manhom, nb.ten_nhom, nb.trangthai,
        d.madetai, d.tendetai
    ORDER BY nb.ten_nhom, nb.manhom
";

$rsNhom = $conn->query($sqlNhom);
$dsNhom = [];
if ($rsNhom) {
    while ($r = $rsNhom->fetch_assoc()) {
        $dsNhom[] = $r;
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Nhóm BTL - <?= htmlspecialchars($monLabel) ?> - <?= htmlspecialchars($lopLabel) ?></title>
    <link rel="stylesheet" href="../../public/css/style.css">
</head>
<body>
<div class="app-layout">
    <?php
    $current = 'dashboard'; 
    include __DIR__ . '/../../includes/sidebar.php';
    ?>

    <section class="main">
        <!-- TOPBAR -->
        <div class="topbar">
            <div class="topbar-left">
                <h1>Nhóm Bài tập lớn</h1>
                <span>Môn: <b><?= htmlspecialchars($monLabel) ?></b> — Lớp: <b><?= htmlspecialchars($lopLabel) ?></b></span>
            </div>
            <div class="topbar-right">
                <a href="home.php" class="btn-chip">← Về trang giảng viên</a>
            </div>
        </div>

        <!-- NỘI DUNG CHÍNH -->
        <div class="main-grid">
            <div class="card card-full">
                <div class="card-header">
                    <div>
                        <div class="card-title">Danh sách nhóm BTL</div>
                        <div class="card-sub">
                            Mỗi dòng là một nhóm BTL gắn với đề tài cụ thể, kèm số lượng sinh viên và tình trạng nộp bài.
                        </div>
                    </div>
                </div>

                <?php if (empty($dsNhom)): ?>
                    <p style="padding:10px; color:#666;">
                        Hiện chưa có nhóm Bài tập lớn nào trong lớp/môn này.
                    </p>
                <?php else: ?>
                    <div style="overflow-x:auto; margin-top:8px;">
                        <table style="width:100%; border-collapse:collapse; font-size:13px;">
                            <thead>
                            <tr style="text-align:left; border-bottom:1px solid #eceffa;">
                                <th style="padding:8px 6px;">STT</th>
                                <th style="padding:8px 6px;">Nhóm</th>
                                <th style="padding:8px 6px;">Đề tài</th>
                                <th style="padding:8px 6px;">Số SV</th>
                                <th style="padding:8px 6px;">Lần nộp cuối</th>
                                <th style="padding:8px 6px;">Điểm TB</th>
                                <th style="padding:8px 6px;">Trạng thái</th>
                                <th style="padding:8px 6px;">Bài nộp</th>
                                <th style="padding:8px 6px;">Thao tác</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php
                            $i = 1;
                            foreach ($dsNhom as $row):
                                $lanNop = $row['lan_nop_cuoi']
                                    ? date('d/m/Y H:i', strtotime($row['lan_nop_cuoi']))
                                    : 'Chưa nộp';
                                $diemTb = $row['diem_tb'] !== null
                                    ? number_format($row['diem_tb'], 2)
                                    : 'Chưa chấm';
                                $fileNop = $row['file_nop_moi'];
                                ?>
                                <tr style="border-bottom:1px solid #f0f2ff;">
                                    <td style="padding:7px 6px;"><?= $i++ ?></td>
                                    <td style="padding:7px 6px;">
                                        Nhóm <?= htmlspecialchars($row['ten_nhom']) ?>
                                        (#<?= (int)$row['manhom'] ?>)
                                    </td>
                                    <td style="padding:7px 6px;"><?= htmlspecialchars($row['tendetai']) ?></td>
                                    <td style="padding:7px 6px;"><?= (int)$row['so_sv'] ?></td>
                                    <td style="padding:7px 6px;"><?= htmlspecialchars($lanNop) ?></td>
                                    <td style="padding:7px 6px;"><?= htmlspecialchars($diemTb) ?></td>
                                    <td style="padding:7px 6px;"><?= htmlspecialchars($row['trangthai'] ?? '') ?></td>
                                    <td style="padding:7px 6px;">
                                        <?php if ($fileNop): ?>
                                            <a href="../../<?= htmlspecialchars($fileNop) ?>" target="_blank">
                                                Xem bài
                                            </a>
                                        <?php else: ?>
                                            <span style="color:#888;">Chưa có</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="padding:7px 6px;">
                                        <!-- Bước sau: làm trang chi tiết + chấm điểm theo nhóm -->
                                        <a href="nhom_chamdiem.php?manhom=<?= (int)$row['manhom'] ?>">
                                            Chi tiết / Chấm điểm
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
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
