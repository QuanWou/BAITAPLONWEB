<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';
include_once __DIR__ . '/../../includes/header.php';

if (($_SESSION['role'] ?? '') !== 'sinhvien') {
    header("Location: ../dashboard/index.php");
    exit;
}

$masv = $_SESSION['masv'] ?? null;
if (!$masv) die("Không xác định được sinh viên");

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) die("Tham số không hợp lệ");

// Lấy thông tin đề tài + quyền
$sql = "
    SELECT tb.*, d.tendetai, d.soluong_sv_max, m.tenmon,
        (tb.ghichu LIKE CONCAT('creator:', tb.masv, '%')) AS is_leader
    FROM t_thuchien_btl tb
    JOIN t_detai d ON tb.madetai = d.madetai
    JOIN t_monhoc m ON d.mamon = m.mamon
    WHERE tb.id = $id AND tb.masv = '".$conn->real_escape_string($masv)."'
";
$info = $conn->query($sql)->fetch_assoc();

if (!$info) {
    echo "<p style='color:red;'>Không tìm thấy thông tin nhóm.</p>";
    include_once __DIR__ . '/../../includes/footer.php';
    exit;
}

$isLeader = (int)$info['is_leader'] === 1;
$maxMembers = (int)$info['soluong_sv_max'];
$madetai = (int)$info['madetai'];

// Lấy danh sách thành viên nhóm
$sqlMembers = "
    SELECT tb.id, tb.masv, tb.trangthai, tb.ghichu, sv.hodem, sv.ten
    FROM t_thuchien_btl tb
    JOIN t_sinhvien sv ON tb.masv = sv.masv
    WHERE tb.madetai = $madetai
    ORDER BY (tb.ghichu LIKE CONCAT('creator:', tb.masv, '%')) DESC, sv.masv
";
$members = $conn->query($sqlMembers);
?>

<div class="container" style="max-width:650px;margin:30px auto;background:#fff;border-radius:16px;padding:20px;box-shadow:0 10px 30px rgba(15,23,42,0.08);">
    <h2 style="margin-top:0;">Quản lý nhóm BTL</h2>

    <p><strong>Đề tài:</strong> <?= htmlspecialchars($info['tendetai']) ?></p>
    <p><strong>Môn học:</strong> <?= htmlspecialchars($info['tenmon']) ?></p>
    <p><strong>Số lượng tối đa:</strong> <?= $maxMembers ?> thành viên</p>

    <?php if ($isLeader): ?>
        <p style="color:green;"><strong>Bạn là nhóm trưởng.</strong></p>
    <?php else: ?>
        <p><em>Bạn là thành viên, không có quyền quản lý nhóm.</em></p>
    <?php endif; ?>

    <table style="width:100%;border-collapse:collapse;margin-top:15px;">
        <thead>
            <tr style="border-bottom:1px solid #ddd;">
                <th style="padding:6px;">Mã SV</th>
                <th style="padding:6px;">Họ tên</th>
                <th style="padding:6px;">Vai trò</th>
                <th style="padding:6px;">Trạng thái</th>
                <?php if ($isLeader): ?>
                    <th style="padding:6px;text-align:center;">Thao tác</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php while ($m = $members->fetch_assoc()): ?>
                <?php
                    $isMemberLeader = str_starts_with($m['ghichu'], "creator:");
                    $isSelf = $m['masv'] == $masv;
                ?>
                <tr style="border-bottom:1px solid #f2f2f2;">
                    <td style="padding:6px;"><?= htmlspecialchars($m['masv']) ?></td>
                    <td style="padding:6px;"><?= htmlspecialchars(trim($m['hodem'].' '.$m['ten'])) ?></td>
                    <td style="padding:6px;">
                        <?php if ($isMemberLeader): ?>
                            <span style="color:#d97706;font-weight:bold;">Nhóm trưởng</span>
                        <?php else: ?>
                            Thành viên
                        <?php endif; ?>
                    </td>
                    <td style="padding:6px;"><?= htmlspecialchars($m['trangthai']) ?></td>

                    <?php if ($isLeader): ?>
                        <td style="padding:6px;text-align:center;">
                            <?php if (!$isMemberLeader): ?>
                                <a class="btn btn-danger"
                                   href="btl_xoa_thanhvien.php?id=<?= (int)$m['id'] ?>&nhom=<?= $id ?>"
                                   onclick="return confirm('Xóa thành viên này khỏi nhóm?');">Xóa</a>
                            <?php else: ?>
                                <span style="color:#888;">Không thể xóa</span>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <?php if ($isLeader && $members->num_rows < $maxMembers): ?>
        <div style="margin-top:15px;">
            <a class="btn btn-primary" href="btl_them_thanhvien.php?id=<?= $id ?>">+ Thêm thành viên</a>
        </div>
    <?php else: ?>
        <p style="margin-top:15px;color:#555;">
            <?php if (!$isLeader): ?>
                Bạn không có quyền thêm thành viên.
            <?php else: ?>
                Nhóm đã đủ số lượng.
            <?php endif; ?>
        </p>
    <?php endif; ?>

    <div style="margin-top:20px;">
        <a class="btn btn-ghost" href="btl_cua_toi.php">← Quay lại</a>
    </div>
</div>

<?php include_once __DIR__ . '/../../includes/footer.php'; ?>
