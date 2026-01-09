<?php
// pages/detai/index.php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';
include_once __DIR__ . '/../../includes/header.php';

// Chỉ cho phép giảng viên hoặc admin quản lý đề tài
require_any_role(['giangvien', 'admin']);

$hoten = $_SESSION['hoten'] ?? $_SESSION['username'] ?? 'Người dùng';
$role  = $_SESSION['role'] ?? '';
$magv  = $_SESSION['magv'] ?? null;

// Nếu là giảng viên nhưng chưa gán mã giảng viên => chặn luôn cho an toàn
if ($role === 'giangvien' && !$magv) {
  ?>
  <div class="app-layout">
    <?php $current = 'detai'; include __DIR__ . '/../../includes/sidebar.php'; ?>
    <section class="main">
      <div class="topbar">
        <div class="topbar-left">
          <h1>Danh mục đề tài BTL</h1>
          <span>Quản lý đề tài bài tập lớn theo môn học và giảng viên hướng dẫn</span>
        </div>
      </div>
      <div class="card card-full">
        <div class="card-header">
          <div class="card-title">Lỗi cấu hình tài khoản</div>
        </div>
        <p style="padding:12px;color:#b91c1c;">
          ❌ Tài khoản giảng viên <b><?= htmlspecialchars($hoten) ?></b> chưa được gán mã giảng viên (<code>magv</code>).
          Vui lòng liên hệ Admin để cấu hình lại.
        </p>
      </div>
    </section>
  </div>
  <?php
  include_once __DIR__ . '/../../includes/footer.php';
  $conn->close();
  exit;
}

// ===== XỬ LÝ TÌM KIẾM =====
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$whereParts = [];

if ($q !== '') {
  $safe = $conn->real_escape_string($q);
  $whereParts[] = "(
      d.madetai LIKE '%$safe%'
      OR d.tendetai LIKE '%$safe%'
      OR d.namhoc LIKE '%$safe%'
      OR d.trangthai_duyet LIKE '%$safe%'
      OR m.tenmon LIKE '%$safe%'
      OR g.hodem LIKE '%$safe%'
      OR g.ten LIKE '%$safe%'
      OR CONCAT(g.hodem, ' ', g.ten) LIKE '%$safe%'
  )";
}

// Giảng viên chỉ xem đề tài của mình
if ($role === 'giangvien' && $magv) {
  $safeMagv = $conn->real_escape_string($magv);
  $whereParts[] = "d.magv_huongdan = '$safeMagv'";
}

$where = !empty($whereParts) ? ('WHERE ' . implode(' AND ', $whereParts)) : '';

/*
  ====== Query chuẩn nghiệp vụ ======
  - SV đang làm: đếm DISTINCT sv thuộc các nhóm đã đăng ký đề tài (nb.madetai = d.madetai)
    -> Không phụ thuộc việc chỉ trưởng nhóm nộp hay mỗi SV có bản ghi thực hiện.
  - Số nhóm / số lớp: thống kê từ t_nhom_btl
  - Số nhóm đã khởi tạo thực hiện: dựa trên t_thuchien_btl của trưởng nhóm (is_truongnhom=1)
*/
$sql = "
  SELECT
    d.madetai,
    d.tendetai,
    d.mota,
    d.soluong_sv_max,
    d.namhoc,
    d.trangthai_duyet,
    d.lydo_tuchoi,

    m.mamon,
    m.tenmon,

    g.magv AS magv_hd,
    g.hodem AS gv_hodem,
    g.ten   AS gv_ten,

    COALESCE(agg.ds_nhom, '') AS ds_nhom_dangky,
    COALESCE(agg.so_lop, 0)  AS so_lop_tham_gia,
    COALESCE(agg.so_sv, 0)   AS so_sinhvien_dang_lam,
    COALESCE(agg.so_nhom_da_khoitao, 0) AS so_nhom_da_khoitao,
    COALESCE(agg.ds_lop, '') AS ds_lop_tham_gia

  FROM t_detai d
  LEFT JOIN t_monhoc m     ON d.mamon = m.mamon
  LEFT JOIN t_giangvien g  ON d.magv_huongdan = g.magv

  LEFT JOIN (
  SELECT
    nb.madetai,
    COUNT(DISTINCT nb.manhom) AS so_nhom,
    COUNT(DISTINCT nb.malop)  AS so_lop,

    GROUP_CONCAT(
      DISTINCT CONCAT(l.tenlop, ' (', l.malop, ')')
      ORDER BY l.tenlop
      SEPARATOR ', '
    ) AS ds_lop,
GROUP_CONCAT(
  DISTINCT  nb.ten_nhom
  ORDER BY nb.ten_nhom
  SEPARATOR ', '
) AS ds_nhom,

    COUNT(DISTINCT nt.masv)   AS so_sv,
    COUNT(DISTINCT CASE WHEN th.id IS NOT NULL THEN nb.manhom END) AS so_nhom_da_khoitao
  FROM t_nhom_btl nb
  LEFT JOIN t_lop l ON l.malop = nb.malop
  LEFT JOIN t_nhom_thanhvien nt ON nt.manhom = nb.manhom
  LEFT JOIN t_thuchien_btl th
    ON th.madetai = nb.madetai
   AND th.masv    = nt.masv
   AND th.is_truongnhom = 1
  GROUP BY nb.madetai
) agg ON agg.madetai = d.madetai



  $where
  ORDER BY d.madetai DESC
";

$result = $conn->query($sql);

function badge_duyet($st) {
  $st = (string)$st;
  if ($st === 'duyet') return '<span class="badge badge-success">Đã duyệt</span>';
  if ($st === 'cho_duyet') return '<span class="badge badge-warning">Chờ duyệt</span>';
  if ($st === 'tu_choi') return '<span class="badge badge-danger">Từ chối</span>';
  return '<span class="badge badge-secondary">Không rõ</span>';
}
?>
<div class="app-layout">
  <?php $current = 'detai'; include __DIR__ . '/../../includes/sidebar.php'; ?>

  <section class="main">
    <div class="topbar">
     <div class="topbar-left">
  <button type="button" class="menu-btn" id="sidebarToggle" aria-label="Thu/Mở sidebar">
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
      <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
    </svg>
  </button>

  <div class="topbar-title">
    <h1>Đề tài</h1>
    <span>Quản lý đề tài </span>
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
            <input class="input" type="text" name="q"
                   placeholder="Tìm mã/tên đề tài, môn, GV, năm học..."
                   value="<?= htmlspecialchars($q) ?>"
                   style="border:none;outline:none;min-width:260px;">
          </div>
          <button class="btn btn-primary" type="submit" style="padding:6px 14px;">Tìm</button>
          <?php if ($q !== ''): ?>
            <a class="btn btn-ghost" href="index.php" style="padding:6px 14px;">Xóa lọc</a>
          <?php endif; ?>
        </form>

        <a href="them_detai.php" class="btn-chip">+ Thêm đề tài</a>

        <div class="user-pill">
          <a href="../dashboard/index.php"><div class="user-avatar"><?= strtoupper(substr($hoten, 0, 1)) ?></div></a>
        </div>
      </div>
    </div>

    <div class="card card-full">
      <div class="card-header">
        <div>
          <div class="card-title">Danh sách đề tài</div>
          <div class="card-sub" style="font-size:12px;color:#666;margin-top:4px;">
            Tổng số: <b><?= $result ? $result->num_rows : 0 ?></b>
            <?php if ($role === 'giangvien'): ?>
              — Chỉ hiển thị đề tài do bạn phụ trách.
            <?php endif; ?>
          </div>
        </div>
      </div>

      <?php if ($q !== ''): ?>
        <p style="margin:8px 0 0 12px; color:#555;">
          Tìm thấy <b><?= $result ? $result->num_rows : 0 ?></b> đề tài cho từ khóa "<em><?= htmlspecialchars($q) ?></em>".
        </p>
      <?php endif; ?>

      <div style="overflow-x:auto; margin-top:8px;">
        <table style="width:100%; border-collapse:collapse; font-size:13px;">
          <thead>
            <tr style="border-bottom:1px solid #eceffa; text-align:left;">
              <th style="padding:8px 6px;">Mã</th>
              <th style="padding:8px 6px;">Tên đề tài</th>
              <th style="padding:8px 6px;">Môn học</th>
              <th style="padding:8px 6px;">GV hướng dẫn</th>

              <th style="padding:8px 6px; text-align:right;">SV tối đa</th>
              <th style="padding:8px 6px; text-align:right;">SV đang làm</th>

              <th style="padding:8px 6px; text-align:right;">Nhóm</th>
              <th style="padding:8px 6px; text-align:center;">Lớp</th>
              <th style="padding:8px 6px; text-align:right;">Nhóm đã KT</th>

              <th style="padding:8px 6px;">Duyệt</th>
              <th style="padding:8px 6px;">Năm học</th>
              <th style="padding:8px 6px; text-align:center;">Thao tác</th>
            </tr>
          </thead>
          <tbody>
          <?php if ($result && $result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()):
              $svMax  = (int)($row['soluong_sv_max'] ?? 0);
              $soSV   = (int)($row['so_sinhvien_dang_lam'] ?? 0);
              $isFull = ($svMax > 0 && $soSV >= $svMax);

              $soNhom = (int)($row['so_nhom_dang_lam'] ?? 0);
              $soLop  = (int)($row['so_lop_tham_gia'] ?? 0);
              $soNhomKT = (int)($row['so_nhom_da_khoitao'] ?? 0);

              $tenGv = trim(($row['gv_hodem'] ?? '') . ' ' . ($row['gv_ten'] ?? ''));
              $stDuyet = $row['trangthai_duyet'] ?? '';
              $lydo = $row['lydo_tuchoi'] ?? '';
            ?>
              <tr style="border-bottom:1px solid #f0f2ff; <?= $isFull ? 'background:#fff7ed;' : '' ?>">
  <!-- Mã đề tài -->
  <td style="padding:7px 6px;">
    <b><?= htmlspecialchars($row['madetai']) ?></b>
  </td>

  <!-- Tên đề tài + mô tả -->
  <td style="padding:7px 6px;">
    <?= htmlspecialchars($row['tendetai'] ?? '') ?>
    <?php if (!empty($row['mota'])): ?>
      <div style="font-size:12px;color:#6b7280;max-width:420px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"
           title="<?= htmlspecialchars($row['mota']) ?>">
        <?= htmlspecialchars($row['mota']) ?>
      </div>
    <?php endif; ?>
  </td>

  <!-- Môn học -->
  <td style="padding:7px 6px;">
    <?= htmlspecialchars($row['tenmon'] ?? '-') ?>
    <?php if (!empty($row['mamon'])): ?>
      <div style="font-size:12px;color:#6b7280;">
        <?= htmlspecialchars($row['mamon']) ?>
      </div>
    <?php endif; ?>
  </td>

  <!-- Giảng viên -->
  <td style="padding:7px 6px;">
    <?= htmlspecialchars($tenGv ?: '-') ?>
    <?php if (!empty($row['magv_hd'])): ?>
      <div style="font-size:12px;color:#6b7280;">
        <?= htmlspecialchars($row['magv_hd']) ?>
      </div>
    <?php endif; ?>
  </td>

  <!-- SV tối đa -->
  <td style="padding:7px 6px; text-align:right;">
    <?= (int)$svMax ?>
  </td>

  <!-- SV đang làm -->
  <td style="padding:7px 6px; text-align:right;">
    <?php if ($soSV > 0): ?>
      <span style="font-weight:600; color:<?= $isFull ? '#b45309' : '#111827' ?>;">
        <?= (int)$soSV ?>
      </span>
      <?php if ($isFull): ?>
        <span style="font-size:12px;color:#b45309;">(đã đủ)</span>
      <?php endif; ?>
    <?php else: ?>
      <span style="color:#059669;">0</span>
    <?php endif; ?>
  </td>
<!-- NHÓM ĐANG LÀM -->
<td style="padding:7px 6px;text-align:center;">
  <small>
    <?= !empty($row['ds_nhom_dangky'])
        ? htmlspecialchars($row['ds_nhom_dangky'])
        : '<span style="color:#9ca3af;">-</span>' ?>
  </small>
</td>


  <!-- LỚP ĐANG LÀM (CHỈ 1 CỘT, KHÔNG TRÙNG) -->
  <td style="padding:7px 6px;text-align:center;">
    <small>
      <?= !empty($row['ds_lop_tham_gia'])
          ? htmlspecialchars($row['ds_lop_tham_gia'])
          : '<span style="color:#9ca3af;">-</span>' ?>
    </small>
  </td>

  <!-- Nhóm đã khởi tạo -->
  <td style="padding:7px 6px; text-align:right;">
    <?= (int)$soNhomKT ?>
  </td>

  <!-- Trạng thái duyệt -->
  <td style="padding:7px 6px;">
    <span title="<?= $stDuyet === 'tu_choi' ? htmlspecialchars($lydo ?: 'Không có lý do') : '' ?>">
      <?= badge_duyet($stDuyet) ?>
    </span>
  </td>

  <!-- Năm học -->
  <td style="padding:7px 6px;">
    <?= htmlspecialchars($row['namhoc'] ?? '') ?>
  </td>

  <!-- Thao tác -->
  <td style="padding:7px 6px; text-align:center; white-space:nowrap;">
    <a href="sua_detai.php?madetai=<?= urlencode($row['madetai']) ?>"
       style="margin-right:8px; text-decoration:none;">
      Sửa
    </a>
    <a href="xoa_detai.php?madetai=<?= urlencode($row['madetai']) ?>"
       style="color:#d13438; text-decoration:none;">
      Xóa
  </td>

</tr>

            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="12" style="padding:10px 6px; color:#888;">
                <?php if ($q !== ''): ?>
                  Không tìm thấy đề tài với từ khóa "<em><?= htmlspecialchars($q) ?></em>".
                <?php else: ?>
                  Chưa có đề tài nào trong hệ thống.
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
