<?php
// pages/lop/index.php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';
include_once __DIR__ . '/../../includes/header.php';

$hoten = $_SESSION['hoten'] ?? $_SESSION['username'] ?? 'Người dùng';

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$where = '';

if ($q !== '') {
    $safe = $conn->real_escape_string($q);
    $where = "
        WHERE  l.malop       LIKE '%$safe%'
            OR l.tenlop      LIKE '%$safe%'
            OR kh.tenkhoahoc LIKE '%$safe%'
            OR mh.tenmon     LIKE '%$safe%'
            OR CONCAT(gv.hodem, ' ', gv.ten) LIKE '%$safe%'
    ";
}


$sql = "
   SELECT 
    l.malop,
    l.tenlop,
    l.makhoahoc,
    kh.tenkhoahoc,

    -- Đếm số sinh viên trong lớp
    (
      SELECT COUNT(*) 
      FROM t_sinhvien sv 
      WHERE sv.malop = l.malop
    ) AS so_sv,

    -- Thống kê BTL
    COUNT(DISTINCT nb.manhom) AS so_nhom_btl,
    COUNT(DISTINCT d.madetai) AS so_detai_btl,

    GROUP_CONCAT(
        DISTINCT mh.tenmon
        ORDER BY mh.tenmon
        SEPARATOR ', '
    ) AS ds_mon_btl,

    GROUP_CONCAT(
        DISTINCT CONCAT(gv.hodem, ' ', gv.ten)
        ORDER BY gv.hodem, gv.ten
        SEPARATOR ', '
    ) AS ds_gv_btl,

    -- Số SV đã vào nhóm BTL
    (
      SELECT COUNT(DISTINCT nt2.masv)
      FROM t_nhom_btl nb2
      JOIN t_nhom_thanhvien nt2 ON nt2.manhom = nb2.manhom
      WHERE nb2.malop = l.malop
    ) AS so_sv_da_co_nhom,

    -- Số SV chưa có nhóm
    (
      (
        SELECT COUNT(*)
        FROM t_sinhvien sv2
        WHERE sv2.malop = l.malop
      )
      -
      (
        SELECT COUNT(DISTINCT nt3.masv)
        FROM t_nhom_btl nb3
        JOIN t_nhom_thanhvien nt3 ON nt3.manhom = nb3.manhom
        WHERE nb3.malop = l.malop
      )
    ) AS so_sv_chua_co_nhom,

    -- Số nhóm đã khởi tạo thực hiện (có t_thuchien_btl)
    COUNT(DISTINCT CASE WHEN th.id IS NOT NULL THEN nb.manhom END) AS so_nhom_da_khoitao,

    -- Số nhóm chưa khởi tạo
    (
      COUNT(DISTINCT nb.manhom) - COUNT(DISTINCT CASE WHEN th.id IS NOT NULL THEN nb.manhom END)
    ) AS so_nhom_chua_khoitao


    FROM t_lop l
    LEFT JOIN t_khoahoc   kh ON l.makhoahoc   = kh.makhoahoc

    -- LIÊN KẾT BTL
    LEFT JOIN t_nhom_btl  nb ON nb.malop      = l.malop
    LEFT JOIN t_detai     d  ON nb.madetai    = d.madetai
    LEFT JOIN t_monhoc    mh ON d.mamon       = mh.mamon
    LEFT JOIN t_giangvien gv ON d.magv_huongdan = gv.magv
LEFT JOIN t_nhom_thanhvien nt ON nt.manhom = nb.manhom
LEFT JOIN t_thuchien_btl th   ON th.madetai = nb.madetai AND th.masv = nt.masv

    $where

    GROUP BY 
        l.malop,
        l.tenlop,
        l.makhoahoc,
        kh.tenkhoahoc

    ORDER BY l.malop DESC
";

$rs = $conn->query($sql);
?>
<div class="app-layout">
    <?php
    $current = 'lop';
    include __DIR__ . '/../../includes/sidebar.php';
    ?>

    <section class="main">
        <!-- TOPBAR -->
        <div class="topbar">
            <div class="topbar-left">
  <button type="button" class="menu-btn" id="sidebarToggle" aria-label="Thu/Mở sidebar">
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
      <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
    </svg>
  </button>

  <div class="topbar-title">
    <h1>Danh mục lớp</h1>
    <span>Quản lý danh sách lớp, khóa học, số lượng sinh viên và các môn / giảng viên đang có BTL.</span>
  </div>
</div>
            <div class="topbar-right">
                <a href="them_lop.php" class="btn-chip">+ Thêm lớp</a>
                <div class="user-pill">
          <a href="../dashboard/index.php"><div class="user-avatar"><?= strtoupper(substr($hoten, 0, 1)) ?></div></a>
        </div>
            </div>
        </div>

        <!-- NỘI DUNG CHÍNH -->
        <div class="card card-full">
            <div class="card-header">
                <div>
                    <div class="card-title">Danh sách lớp</div>
                    
                </div>

                <!-- Ô tìm kiếm -->
                <form method="get" class="search-box" style="display:flex;align-items:center;gap:6px;">
                    <div class="input-search" style="display:flex;align-items:center;background:#fff;border:1px solid #ddd;border-radius:6px;padding:4px 8px;">
                        <svg width="20" height="20" viewBox="0 0 24 24"
       fill="none" stroke="currentColor" stroke-width="1.5"
       xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <path stroke-linecap="round" stroke-linejoin="round"
          d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
  </svg>
                        <input class="input" type="text" name="q"
                               placeholder="Tìm theo lớp, khóa, môn BTL, giảng viên BTL..."
                               value="<?= htmlspecialchars($q) ?>"
                               style="border:none;outline:none;min-width:260px;">
                    </div>
                    <button class="btn btn-primary" type="submit" style="padding:6px 14px;">Tìm</button>
                    <?php if ($q !== ''): ?>
                        <a class="btn btn-ghost" href="index.php" style="padding:6px 14px;">Xóa lọc</a>
                    <?php endif; ?>
                </form>
            </div>

            <?php if ($q !== ''): ?>
                <p style="margin:8px 0 0 12px; color:#555;">
                    Tìm thấy <b><?= $rs ? $rs->num_rows : 0 ?></b> lớp cho từ khóa
                    "<em><?= htmlspecialchars($q) ?></em>".
                </p>
            <?php endif; ?>

            <div style="overflow-x:auto; margin-top:8px;">
                <table style="width:100%; border-collapse:collapse; font-size:13px;">
                    <thead>
                    <tr style="text-align:left; border-bottom:1px solid #eceffa;">
                        <th style="padding:8px 6px;">Mã lớp</th>
                        <th style="padding:8px 6px;">Tên lớp</th>
                        <th style="padding:8px 6px;">Khóa học</th>
                        <th style="padding:8px 6px; text-align:right;">Số SV</th>
                        <th style="padding:8px 6px; text-align:right;">Số nhóm BTL</th>
                        <th style="padding:8px 6px; text-align:right;">Số đề tài BTL</th>
                        <th style="padding:8px 6px; text-align:right;">SV có nhóm</th>
                        <th style="padding:8px 6px;">Tiến độ thực hiện</th>

                        <th style="padding:8px 6px;">Môn học có BTL</th>
                        <th style="padding:8px 6px;">Giảng viên BTL</th>
                        <th style="padding:8px 6px; text-align:center;">Thao tác</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($rs && $rs->num_rows > 0): ?>
                        <?php while ($row = $rs->fetch_assoc()): 
                            $soNhom  = (int)($row['so_nhom_btl'] ?? 0);
                            $soDetai = (int)($row['so_detai_btl'] ?? 0);
                            $dsMon   = $row['ds_mon_btl'] ?? '';
                            $dsGv    = $row['ds_gv_btl'] ?? '';
                        ?>
                            <tr style="border-bottom:1px solid #f0f2ff;">
                                <td style="padding:7px 6px; font-weight:600;">
                                    <?= htmlspecialchars($row['malop']) ?>
                                </td>
                                <td style="padding:7px 6px;">
                                    <?= htmlspecialchars($row['tenlop']) ?>
                                </td>
                                <td style="padding:7px 6px;">
                                    <?= htmlspecialchars($row['tenkhoahoc'] ?? '') ?>
                                </td>
                                <td style="padding:7px 6px; text-align:right;">
                                    <?= (int)$row['so_sv'] ?>
                                </td>
                               <td style="padding:7px 6px; text-align:right;">
                         <?php if ($soNhom > 0): ?>
        <span style="font-weight:600;"><?= $soNhom ?></span>
        <div style="font-size:12px;color:#6b7280;">
            / <?= (int)$row['so_sv'] ?> SV
        </div>
    <?php else: ?>
        <span style="color:#9ca3af;">0</span>
        <div style="font-size:12px;color:#9ca3af;">
            / <?= (int)$row['so_sv'] ?> SV
        </div>
    <?php endif; ?>
</td>

                                <td style="padding:7px 6px; text-align:right;">
                                    <?php if ($soDetai > 0): ?>
                                        <span style="font-weight:600;"><?= $soDetai ?></span>
                                    <?php else: ?>
                                        <span style="color:#9ca3af;">0</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding:7px 6px; text-align:right;">
  <b><?= (int)$row['so_sv_da_co_nhom'] ?></b>
  <div style="font-size:12px;color:#6b7280;">
    Chưa có: <?= (int)$row['so_sv_chua_co_nhom'] ?>
  </div>
</td>

<td style="padding:7px 6px;">
  <?php
    $done = (int)($row['so_nhom_da_khoitao'] ?? 0);
    $pend = (int)($row['so_nhom_chua_khoitao'] ?? 0);
    $total = (int)($row['so_nhom_btl'] ?? 0);
  ?>
  <?php if ($total > 0): ?>
    <span class="badge badge-success">Đã KT: <?= $done ?></span>
    <span class="badge badge-secondary" style="margin-left:6px;">Chưa KT: <?= $pend ?></span>
  <?php else: ?>
    <span style="font-size:12px;color:#9ca3af;">Chưa có BTL</span>
  <?php endif; ?>
</td>

                                <td style="padding:7px 6px;">
                                    <?php if ($dsMon): ?>
                                        <span style="font-size:12px; color:#374151;">
                                            <?= htmlspecialchars($dsMon) ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="font-size:12px; color:#9ca3af;">Chưa có BTL</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding:7px 6px;">
                                    <?php if ($dsGv): ?>
                                        <span style="font-size:12px; color:#374151;">
                                            <?= htmlspecialchars($dsGv) ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="font-size:12px; color:#9ca3af;">Chưa có giảng viên BTL</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding:7px 6px; text-align:center; white-space:nowrap;">
                                    <a href="sua_lop.php?malop=<?= urlencode($row['malop']) ?>"
                                       style="margin-right:8px; text-decoration:none;">
                                        Sửa
                                    </a>
                                    <a href="xoa_lop.php?malop=<?= urlencode($row['malop']) ?>"
                                       style="color:#d13438; text-decoration:none;">
                                        Xóa
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="11" style="padding:10px 6px; color:#888;">
                                <?php if ($q !== ''): ?>
                                    Không tìm thấy lớp nào khớp với từ khóa
                                    "<em><?= htmlspecialchars($q) ?></em>".
                                <?php else: ?>
                                    Chưa có lớp nào trong hệ thống.
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
<script src="../../public/js/main.js?v=5"></script>

<?php
$conn->close();
include_once __DIR__ . '/../../includes/footer.php';
?>
