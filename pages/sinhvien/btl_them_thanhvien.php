<?php
// pages/sinhvien/btl_them_thanhvien.php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';
include_once __DIR__ . '/../../includes/header.php';

if (($_SESSION['role'] ?? '') !== 'sinhvien') {
    header("Location: ../dashboard/index.php");
    exit;
}

$masv = $_SESSION['masv'] ?? null;
if (!$masv) {
    echo "<div class='container'><p style='color:red;'>Không xác định được mã sinh viên.</p></div>";
    include_once __DIR__ . '/../../includes/footer.php';
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0; 
if ($id <= 0) {
    header("Location: btl_cua_toi.php");
    exit;
}

$masv_safe = $conn->real_escape_string($masv);


$sqlInfo = "
    SELECT tb.*,
           d.tendetai,
           d.soluong_sv_max,
           d.mamon,
           m.tenmon,
           sv.malop,
           l.tenlop,
           (tb.ghichu LIKE CONCAT('creator:', tb.masv, '%')) AS is_leader
    FROM t_thuchien_btl tb
    JOIN t_detai d    ON tb.madetai = d.madetai
    JOIN t_monhoc m   ON d.mamon   = m.mamon
    JOIN t_sinhvien sv ON tb.masv  = sv.masv
    LEFT JOIN t_lop l  ON sv.malop = l.malop
    WHERE tb.id = $id
      AND tb.masv = '$masv_safe'
";
$info = $conn->query($sqlInfo)->fetch_assoc();

if (!$info) {
    echo "<div class='container'><p style='color:red;'>Không tìm thấy thông tin nhóm hoặc bạn không thuộc nhóm này.</p></div>";
    include_once __DIR__ . '/../../includes/footer.php';
    exit;
}

if (!(int)$info['is_leader']) {
    echo "<div class='container'><p style='color:red;'>Chỉ nhóm trưởng mới được thêm thành viên.</p></div>";
    include_once __DIR__ . '/../../includes/footer.php';
    exit;
}

$madetai   = (int)$info['madetai'];
$mamon     = $info['mamon'];
$malop     = $info['malop'];
$maxMembers = (int)$info['soluong_sv_max'];

$loi = "";
$thongbao = "";

// Đếm số thành viên hiện tại của đề tài
$sqlCount = "SELECT COUNT(*) AS c FROM t_thuchien_btl WHERE madetai = $madetai";
$rowCount = $conn->query($sqlCount)->fetch_assoc();
$currentCount = (int)($rowCount['c'] ?? 0);

// ===== XỬ LÝ SUBMIT THÊM THÀNH VIÊN =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selected = $_POST['members'] ?? [];
    if (!is_array($selected)) $selected = [];

    // lọc rỗng / trùng
    $selected = array_unique(array_filter(array_map('trim', $selected)));

    if (empty($selected)) {
        $loi = "Vui lòng chọn ít nhất một sinh viên.";
    } else {
        $so_muon_them = count($selected);
        if ($currentCount + $so_muon_them > $maxMembers) {
            $loi = "Vượt quá số lượng tối đa ($maxMembers). Nhóm hiện có $currentCount thành viên, bạn chỉ được thêm tối đa ".max(0, $maxMembers - $currentCount).".";
        } else {
            $ok = true;

            foreach ($selected as $sv_add) {
                $sv_add_safe = $conn->real_escape_string($sv_add);

                // kiểm tra lại: SV chưa ở đề tài này
                $chk1 = $conn->query("
                    SELECT 1 FROM t_thuchien_btl 
                    WHERE masv = '$sv_add_safe' AND madetai = $madetai
                    LIMIT 1
                ");
                if ($chk1 && $chk1->num_rows > 0) {
                    $loi = "Sinh viên $sv_add đã thuộc đề tài này.";
                    $ok = false;
                    break;
                }

                // kiểm tra chưa có BTL môn này
                $chk2 = $conn->query("
                    SELECT 1
                    FROM t_thuchien_btl t
                    JOIN t_detai d ON t.madetai = d.madetai
                    WHERE t.masv = '$sv_add_safe'
                      AND d.mamon = '".$conn->real_escape_string($mamon)."'
                    LIMIT 1
                ");
                if ($chk2 && $chk2->num_rows > 0) {
                    $loi = "Sinh viên $sv_add đã có BTL ở môn này rồi.";
                    $ok = false;
                    break;
                }

                // chèn
                if ($ok) {
                    $sqlIns = "
                        INSERT INTO t_thuchien_btl (masv, madetai, trangthai)
                        VALUES ('$sv_add_safe', $madetai, 'Đang thực hiện')
                    ";
                    if ($conn->query($sqlIns) !== TRUE) {
                        $loi = "Lỗi khi thêm sinh viên $sv_add: " . $conn->error;
                        $ok = false;
                        break;
                    }
                }
            }

            if ($ok) {
                header("Location: btl_nhom.php?id=".$id);
                exit;
            }
        }
    }
}

// Cùng lớp, chưa thuộc đề tài này, chưa có BTL trong môn này
$eligible = $conn->query("
    SELECT sv.masv, sv.hodem, sv.ten
    FROM t_sinhvien sv
    WHERE sv.malop = '".$conn->real_escape_string($malop)."'
      AND sv.masv <> '".$conn->real_escape_string($masv)."'
      AND NOT EXISTS (
          SELECT 1
          FROM t_thuchien_btl t1
          WHERE t1.masv = sv.masv
            AND t1.madetai = $madetai
      )
      AND NOT EXISTS (
          SELECT 1
          FROM t_thuchien_btl t2
          JOIN t_detai d2 ON t2.madetai = d2.madetai
          WHERE t2.masv = sv.masv
            AND d2.mamon = '".$conn->real_escape_string($mamon)."'
      )
    ORDER BY sv.hodem, sv.ten
");
?>
<div class="container" style="max-width:700px;margin:30px auto;background:#fff;border-radius:16px;padding:20px;box-shadow:0 10px 30px rgba(15,23,42,0.08);">
    <h2 style="margin-top:0;">Thêm thành viên nhóm BTL</h2>

    <p><strong>Đề tài:</strong> <?= htmlspecialchars($info['tendetai']) ?></p>
    <p><strong>Môn học:</strong> <?= htmlspecialchars($info['tenmon']) ?></p>
    <p><strong>Lớp:</strong> <?= htmlspecialchars($info['malop'].' — '.$info['tenlop']) ?></p>
    <p><strong>Số lượng hiện tại:</strong> <?= $currentCount ?> / <?= $maxMembers ?></p>

    <?php if ($loi): ?>
        <p style="color:red;"><?= htmlspecialchars($loi) ?></p>
    <?php endif; ?>

    <?php if (!$eligible || $eligible->num_rows === 0): ?>
        <p>Không còn sinh viên nào đủ điều kiện để thêm vào nhóm (cùng lớp, chưa có BTL môn này, chưa thuộc đề tài khác).</p>
    <?php else: ?>
        <form method="post" class="form-grid" style="margin-top:12px;">
            <label>Chọn sinh viên muốn thêm</label>
            <div style="max-height:260px;overflow:auto;border:1px solid #e5e7eb;border-radius:8px;padding:8px;">
                <?php while ($sv = $eligible->fetch_assoc()): ?>
                    <label style="display:flex;align-items:center;gap:8px;padding:4px 6px;">
                        <input type="checkbox" name="members[]" value="<?= htmlspecialchars($sv['masv']) ?>">
                        <span>
                            <strong><?= htmlspecialchars($sv['masv']) ?></strong> — 
                            <?= htmlspecialchars(trim($sv['hodem'].' '.$sv['ten'])) ?>
                        </span>
                    </label>
                <?php endwhile; ?>
            </div>

            <div class="form-actions" style="margin-top:12px;">
                <button class="btn btn-primary" type="submit">Thêm thành viên</button>
                <a class="btn btn-ghost" href="btl_nhom.php?id=<?= $id ?>">Hủy</a>
            </div>
        </form>
    <?php endif; ?>
</div>

<?php
include_once __DIR__ . '/../../includes/footer.php';
