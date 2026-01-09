<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';
include_once __DIR__ . '/../../includes/header.php';

// Chỉ cho sinh viên
if (($_SESSION['role'] ?? '') !== 'sinhvien') {
    header("Location: ../dashboard/index.php");
    exit;
}

$masv  = $_SESSION['masv'] ?? null;
$hoten = $_SESSION['hoten'] ?? $_SESSION['username'] ?? 'Sinh viên';

?>
<div class="container"
     style="max-width:950px;margin:30px auto;background:#fff;border-radius:16px;
            padding:20px;box-shadow:0 10px 30px rgba(15,23,42,0.08);">
  <h2 style="margin-top:0;">BTL của tôi</h2>
  <p>Xin chào <strong><?= htmlspecialchars($hoten) ?></strong></p>

  <?php if (!$masv): ?>
    <p style="color:red;">Tài khoản chưa gán mã sinh viên. Hãy liên hệ quản trị viên.</p>
  <?php else: ?>

    <?php
    
    $masv_safe = $conn->real_escape_string($masv);

    $sqlNhom = "
      SELECT 
        nt.manhom,
        nt.is_leader,
        nb.ten_nhom,
        nb.madetai,
        d.tendetai,
        m.mamon, 
        m.tenmon,
        gv.magv,
        gv.hodem AS gv_hodem,
        gv.ten   AS gv_ten,
        -- Thông tin thực hiện BTL của chính sinh viên đó
        th.diemso,
        th.trangthai,
        th.ngaynop,
        th.file_nop,
        th.ghichu,
        -- Đếm số thành viên trong nhóm
        tv_cnt.sl_tv
      FROM t_nhom_thanhvien nt
      JOIN t_nhom_btl nb   ON nt.manhom = nb.manhom
      JOIN t_detai d       ON nb.madetai = d.madetai
      LEFT JOIN t_monhoc m ON d.mamon = m.mamon
      LEFT JOIN t_giangvien gv ON nb.magv_huongdan = gv.magv
      LEFT JOIN t_thuchien_btl th 
             ON th.masv = nt.masv AND th.madetai = d.madetai
      LEFT JOIN (
        SELECT manhom, COUNT(*) AS sl_tv
        FROM t_nhom_thanhvien
        GROUP BY manhom
      ) tv_cnt ON tv_cnt.manhom = nb.manhom
      WHERE nt.masv = ?
      ORDER BY m.mamon, nb.manhom
    ";

    $stmtN = $conn->prepare($sqlNhom);
    $stmtN->bind_param("s", $masv_safe);
    $stmtN->execute();
    $rsNhom = $stmtN->get_result();
    $stmtN->close();

    if ($rsNhom->num_rows === 0):
    ?>
      <div style="margin-top:12px;padding:14px;border-radius:10px;
                  background:#f3f4ff;font-size:14px;">
        <b>Hiện bạn chưa tham gia nhóm BTL nào.</b><br>
        Hãy vào mục <i>Đăng ký BTL</i> để tạo nhóm hoặc đăng ký đề tài.
      </div>

      <div style="margin-top:18px;">
        <a class="btn btn-primary" href="btl_dangky.php"> Đăng ký BTL</a>
        <a class="btn btn-ghost" href="home.php">← Quay lại trang sinh viên</a>
      </div>

    <?php
    else:
        // Gom tất cả nhóm vào mảng
        $nhoms = [];
        while ($row = $rsNhom->fetch_assoc()) {
            $nhoms[] = $row;
        }
    ?>

      <p style="margin-top:10px;font-size:14px;color:#6b7280;">
        Bạn đang tham gia <strong><?= count($nhoms) ?></strong> nhóm BTL.
      </p>

      <?php foreach ($nhoms as $index => $infoNhom): 
          $manhom   = (int)$infoNhom['manhom'];
          $isLeader = ((int)$infoNhom['is_leader'] === 1);

          $diemso    = $infoNhom['diemso']    ?? null;
          $trangthai = $infoNhom['trangthai'] ?? 'Chưa có';
          $ngaynop   = $infoNhom['ngaynop']   ?? null;
          $file_nop  = $infoNhom['file_nop']  ?? '';
          $ghichu    = $infoNhom['ghichu']    ?? '';
          $so_tv     = (int)($infoNhom['sl_tv'] ?? 0);
      ?>

        <!-- Mỗi nhóm là một card riêng -->
        <div style="margin-top:18px;border-radius:14px;border:1px solid #e5e7eb;
                    padding:16px 14px;background:#f9fafb;">
          <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
            <h3 style="margin:0;font-size:16px;">
              Nhóm BTL <?= $index + 1 ?>:
              <span style="font-weight:600;">
                <?= htmlspecialchars($infoNhom['ten_nhom'] ?? ('Nhóm '.$manhom)) ?>
              </span>
            </h3>
            <div>
              <span style="font-size:12px;color:#6b7280;">
                Mã nhóm: <strong>#<?= htmlspecialchars($manhom) ?></strong>
              </span>
            </div>
          </div>

          <div style="display:flex;flex-wrap:wrap;gap:16px;margin-top:10px;">
            <!-- Thông tin nhóm -->
            <div style="flex:2;min-width:260px;
                        border-radius:10px;border:1px solid #e5e7eb;padding:10px;background:#fff;">
              <h4 style="margin:0 0 6px;font-size:14px;">Thông tin nhóm</h4>
              <p style="margin:2px 0;"><b>Vai trò của bạn:</b>
                <?php if ($isLeader): ?>
                  <span class="badge badge-success">Nhóm trưởng</span>
                <?php else: ?>
                  <span class="badge badge-info">Thành viên</span>
                <?php endif; ?>
              </p>
              <p style="margin:2px 0;"><b>Số thành viên:</b> <?= $so_tv ?></p>
            </div>

            <!-- Thông tin đề tài -->
            <div style="flex:3;min-width:260px;
                        border-radius:10px;border:1px solid #e5e7eb;padding:10px;background:#fff;">
              <h4 style="margin:0 0 6px;font-size:14px;">Thông tin đề tài</h4>
              <p style="margin:2px 0;"><b>Môn học:</b>
                <?= htmlspecialchars(($infoNhom['mamon'] ?? '').' — '.($infoNhom['tenmon'] ?? '')) ?>
              </p>
              <p style="margin:2px 0;"><b>Đề tài:</b> <?= htmlspecialchars($infoNhom['tendetai']) ?></p>
              <p style="margin:2px 0;"><b>Giảng viên hướng dẫn:</b>
                <?= htmlspecialchars(trim(($infoNhom['gv_hodem'] ?? '').' '.($infoNhom['gv_ten'] ?? ''))) ?: 'Chưa gán' ?>
              </p>
            </div>
          </div>

          <div style="margin-top:12px;border-radius:10px;border:1px solid #e5e7eb;
                      padding:10px;background:#fff;">
            <h4 style="margin-top:0;font-size:14px;">Tình trạng BTL của bạn (nhóm này)</h4>
            <p style="margin:2px 0;"><b>Trạng thái:</b>
              <span class="badge">
                <?= htmlspecialchars($trangthai) ?>
              </span>
            </p>
            <p style="margin:2px 0;"><b>Điểm:</b>
              <?= $diemso !== null ? '<strong>'.htmlspecialchars($diemso).'</strong>' : '-' ?>
            </p>
            <p style="margin:2px 0;"><b>Ngày nộp:</b>
              <?= $ngaynop ? htmlspecialchars($ngaynop) : 'Chưa nộp' ?>
            </p>
            <?php if ($file_nop): ?>
              <p style="margin:2px 0;"><b>File nộp:</b> <?= htmlspecialchars($file_nop) ?></p>
            <?php endif; ?>
            <?php if ($ghichu): ?>
              <p style="margin:2px 0;"><b>Nhận xét:</b> <?= nl2br(htmlspecialchars($ghichu)) ?></p>
            <?php endif; ?>
          </div>

          
          <div style="margin-top:12px;display:flex;flex-wrap:wrap;gap:8px;">
            <a class="btn btn-primary"
               href="nhom_phancong.php?manhom=<?= $manhom ?>&madetai=<?= (int)$infoNhom['madetai'] ?>">
               Phân công công việc
            </a>
            <a class="btn btn-primary"
               href="nhom_nopbai.php?manhom=<?= $manhom ?>&madetai=<?= (int)$infoNhom['madetai'] ?>">
               Nộp / cập nhật bài
            </a>
            <a class="btn btn-primary"
               href="nhom_quanly.php?manhom=<?= $manhom ?>">
               Nhóm & thành viên
            </a>
            <a class="btn btn-primary"
               href="nhom_tiendo.php?manhom=<?= $manhom ?>">
               Tiến độ nhóm
            </a>

            <?php if ($isLeader): ?>
              <a class="btn btn-danger"
                 href="btl_huy.php?manhom=<?= $manhom ?>"
                 onclick="return confirm('Bạn chắc chắn muốn hủy nhóm/đề tài BTL này?');">
                 Hủy nhóm / rút BTL (nhóm này)
              </a>
            <?php endif; ?>
          </div>
        </div>

      <?php endforeach; ?>

      <div style="margin-top:18px;">
        <a class="btn btn-ghost" href="home.php">← Về trang sinh viên</a>
      </div>

    <?php endif;  ?>
  <?php endif;  ?>
</div>

<?php
$conn->close();
include_once __DIR__ . '/../../includes/footer.php';
?>
