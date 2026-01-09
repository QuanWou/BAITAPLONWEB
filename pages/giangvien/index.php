<?php
// pages/giangvien/index.php
require_once __DIR__ . '/../../includes/auth.php';
require_admin(); 

require_once __DIR__ . '/../../config/db.php';
include_once __DIR__ . '/../../includes/header.php';

$hoten = $_SESSION['hoten'] ?? $_SESSION['username'] ?? 'Người dùng';

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$where = '';
if ($q !== '') {
  $safe = $conn->real_escape_string($q);
  $where = "WHERE g.magv LIKE '%$safe%'
            OR g.hodem LIKE '%$safe%'
            OR g.ten LIKE '%$safe%'
            OR g.email LIKE '%$safe%'
            OR g.dienthoai LIKE '%$safe%'
            OR g.makhoa LIKE '%$safe%'
            OR k.tenkhoa LIKE '%$safe%'";
}

$sql = "
  SELECT
    g.magv, g.hodem, g.ten, g.hocvi, g.email, g.dienthoai,
    g.makhoa, k.tenkhoa,

    /* ======= THỐNG KÊ HƯỚNG DẪN BTL ======= */
    COUNT(DISTINCT nb.malop)   AS so_lop_huongdan,
    COUNT(DISTINCT nb.manhom)  AS so_nhom_huongdan,
    COUNT(DISTINCT nb.madetai) AS so_detai_huongdan,
    COUNT(DISTINCT d.mamon)    AS so_mon_phu_trach,

    /* Danh sách môn/lớp (gọn) */
    GROUP_CONCAT(DISTINCT CONCAT(d.mamon, ' - ', mh.tenmon)
                 ORDER BY mh.tenmon SEPARATOR ' | ') AS ds_mon,
    GROUP_CONCAT(DISTINCT CONCAT(l.tenlop, ' (', l.malop, ')')
                 ORDER BY l.tenlop SEPARATOR ' | ') AS ds_lop

  FROM t_giangvien g
  LEFT JOIN t_khoa k     ON k.makhoa = g.makhoa

  /* nối nghiệp vụ hướng dẫn BTL */
  LEFT JOIN t_nhom_btl nb ON nb.magv_huongdan = g.magv
  LEFT JOIN t_detai d     ON d.madetai = nb.madetai
  LEFT JOIN t_monhoc mh   ON mh.mamon = d.mamon
  LEFT JOIN t_lop l       ON l.malop  = nb.malop

  $where
  GROUP BY g.magv, g.hodem, g.ten, g.hocvi, g.email, g.dienthoai, g.makhoa, k.tenkhoa
  ORDER BY g.ten, g.hodem
";

$rs = $conn->query($sql);
?>
<div class="app-layout">
  <?php $current = 'giangvien'; include __DIR__ . '/../../includes/sidebar.php'; ?>

  <section class="main">
    <!-- Topbar -->
    <div class="topbar">
      <div class="topbar-left">
  <button type="button" class="menu-btn" id="sidebarToggle" aria-label="Thu/Mở sidebar">
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
      <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
    </svg>
  </button>

  <div class="topbar-title">
    <h1>Danh mục giảng viên</h1>
    <span>Quản lý thông tin giảng viên khoa CNTT</span>
  </div>
</div>
      <div class="topbar-right">
        <form method="get" class="search-box" style="display:flex;align-items:center;gap:6px;">
            <div class="input-search" style="display:flex;align-items:center;background:#fff;border:1px solid #ddd;border-radius:6px;padding:4px 8px;">
                <svg width="20" height="20" viewBox="0 0 24 24"
       fill="none" stroke="currentColor" stroke-width="1.5"
       xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <path stroke-linecap="round" stroke-linejoin="round"
          d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
  </svg>
                <input class="input" type="text" name="q" placeholder="Tìm mã GV, tên, khoa..."
                       value="<?= htmlspecialchars($q) ?>" style="border:none;outline:none;min-width:200px;">
            </div>
            <button class="btn btn-primary" type="submit" style="padding:6px 14px;">Tìm</button>

          <?php if ($q !== ''): ?>
            <a class="btn btn-ghost" href="index.php">Xóa lọc</a>
          <?php endif; ?>
        </form>
       <div class="user-pill">
          <a href="../dashboard/index.php"><div class="user-avatar"><?= strtoupper(substr($hoten, 0, 1)) ?></div></a>
        </div>
      </div>
    </div>

    <!-- Card danh sách -->
    <div class="card card-full">
      <div class="card-header">
        <div>
          <div class="card-title">Danh sách giảng viên</div>
          <div class="card-sub">Các cột: Mã GV, Họ tên, Học vị, Khoa, Email, Điện thoại.</div>
        </div>
        <a href="them_giangvien.php" class="btn-chip">+ Thêm giảng viên</a>
      </div>

      <?php if ($q !== ''): ?>
        <p style="margin:8px 0 0 12px; color:#555;">
          Tìm thấy <b><?= $rs ? $rs->num_rows : 0 ?></b> giảng viên cho từ khóa "<em><?= htmlspecialchars($q) ?></em>".
        </p>
      <?php endif; ?>

      <div style="overflow-x:auto; margin-top:8px;">
        <table style="width:100%; border-collapse:collapse; font-size:13px;">
          <thead>
            <tr style="text-align:left; border-bottom:1px solid #eceffa;">
              <th style="padding:8px 6px;">STT</th>
              <th style="padding:8px 6px;">Mã GV</th>
              <th style="padding:8px 6px;">Họ tên</th>
              <th style="padding:8px 6px;">Học vị</th>
              <th style="padding:8px 6px;">Khoa</th>
              <th style="padding:8px 6px;">Hướng dẫn BTL</th>
              <th style="padding:8px 6px;">Môn / Lớp đang hướng dẫn</th>
              <th style="padding:8px 6px;">Email</th>
              <th style="padding:8px 6px;">Điện thoại</th>
              <th style="padding:8px 6px; text-align:center;">Thao tác</th>
            </tr>
          </thead>
          <tbody>
          <?php
          if ($rs && $rs->num_rows > 0) {
            $i = 1;
            while ($r = $rs->fetch_assoc()):
          ?>
            <tr style="border-bottom:1px solid #f0f2ff;">
              <td style="padding:7px 6px;"><?= $i++ ?></td>
              <td style="padding:7px 6px;"><?= htmlspecialchars($r['magv']) ?></td>
              <td style="padding:7px 6px;"><?= htmlspecialchars(trim($r['hodem'].' '.$r['ten'])) ?></td>
              <td style="padding:7px 6px;"><?= htmlspecialchars($r['hocvi']) ?></td>
              <td style="padding:7px 6px;">
                <?= htmlspecialchars($r['makhoa']) ?>
                <?= $r['tenkhoa'] ? ' — '.htmlspecialchars($r['tenkhoa']) : '' ?>
              </td>
              <td style="padding:7px 6px;">
  <div style="display:flex;flex-direction:column;gap:2px;">
    <span><b><?= (int)$r['so_lop_huongdan'] ?></b> lớp</span>
    <span><b><?= (int)$r['so_nhom_huongdan'] ?></b> nhóm</span>
    <span><b><?= (int)$r['so_detai_huongdan'] ?></b> đề tài</span>
  </div>
</td>

<td style="padding:7px 6px; max-width:380px;">
  <?php
    $dsMon = trim((string)($r['ds_mon'] ?? ''));
    $dsLop = trim((string)($r['ds_lop'] ?? ''));
  ?>
  <div style="display:flex;flex-direction:column;gap:4px;">
    <div>
      <span class="badge badge-info">Môn</span>
      <small style="color:#374151;"><?= htmlspecialchars($dsMon !== '' ? $dsMon : '-') ?></small>
    </div>
    <div>
      <span class="badge badge-secondary">Lớp</span>
      <small style="color:#374151;"><?= htmlspecialchars($dsLop !== '' ? $dsLop : '-') ?></small>
    </div>
  </div>
</td>

              <td style="padding:7px 6px;"><?= htmlspecialchars($r['email']) ?></td>
              <td style="padding:7px 6px;"><?= htmlspecialchars($r['dienthoai']) ?></td>
              <td style="padding:7px 6px; text-align:center;">
                <a href="sua_giangvien.php?magv=<?= urlencode($r['magv']) ?>" style="margin-right:8px; text-decoration:none;">Sửa</a>
                <a href="xoa_giangvien.php?magv=<?= urlencode($r['magv']) ?>" style="color:#d13438; text-decoration:none;">Xóa</a>
              </td>
            </tr>
          <?php
            endwhile;
          } else {
            echo '<tr><td colspan="8" style="padding:10px 6px; color:#888;">Chưa có giảng viên nào.</td></tr>';
          }
          ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</div>
<script src="../../public/js/main.js?v=5"></script>

<?php include_once __DIR__ . '/../../includes/footer.php'; ?>
