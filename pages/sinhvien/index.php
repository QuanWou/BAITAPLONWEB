<?php
// pages/sinhvien/index.php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';
include_once __DIR__ . '/../../includes/header.php';

$hoten = $_SESSION['hoten'] ?? $_SESSION['username'] ?? 'Người dùng';

// ===== XỬ LÝ TÌM KIẾM =====
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$where = '';
if ($q !== '') {
  $safe = $conn->real_escape_string($q);
  $where = "WHERE sv.masv LIKE '%$safe%' 
            OR sv.hodem LIKE '%$safe%' 
            OR sv.ten LIKE '%$safe%'
            OR sv.gioitinh LIKE '%$safe%' 
            OR sv.namsinh LIKE '%$safe%' 
            OR sv.diachi LIKE '%$safe%'
            OR sv.email LIKE '%$safe%' 
            OR sv.dienthoai LIKE '%$safe%' 
            OR sv.malop LIKE '%$safe%' 
            OR l.tenlop LIKE '%$safe%'
            OR nb.ten_nhom LIKE '%$safe%'
            OR d.tendetai LIKE '%$safe%'
            OR mh.tenmon LIKE '%$safe%'
            OR gv.hodem LIKE '%$safe%'
            OR gv.ten LIKE '%$safe%'";
}


$sql = "
  SELECT
    sv.masv, sv.hodem, sv.ten, sv.gioitinh, sv.namsinh,
    sv.diachi, sv.email, sv.dienthoai,
    l.tenlop, kh.tenkhoahoc,

    -- Nhóm hiện tại (nếu có)
    nt.manhom,
    nt.is_leader,
    nb.ten_nhom,
    nb.madetai,

    d.tendetai,
    d.mamon,
    mh.tenmon,

    nb.magv_huongdan,
    CONCAT(gv.hodem, ' ', gv.ten) AS ten_gv

  FROM t_sinhvien sv
  LEFT JOIN t_lop l ON sv.malop = l.malop
  LEFT JOIN t_khoahoc kh ON l.makhoahoc = kh.makhoahoc

  -- Lấy manhom mới nhất của SV (tránh nhân dòng)
  LEFT JOIN (
    SELECT masv, MAX(manhom) AS manhom
    FROM t_nhom_thanhvien
    GROUP BY masv
  ) lastg ON lastg.masv = sv.masv

  LEFT JOIN t_nhom_thanhvien nt 
         ON nt.masv = sv.masv AND nt.manhom = lastg.manhom

  LEFT JOIN t_nhom_btl nb ON nb.manhom = nt.manhom
  LEFT JOIN t_detai d     ON d.madetai = nb.madetai
  LEFT JOIN t_monhoc mh   ON mh.mamon  = d.mamon
  LEFT JOIN t_giangvien gv ON gv.magv  = nb.magv_huongdan

  $where
  ORDER BY sv.ten, sv.hodem
";

$result = $conn->query($sql);
?>
<div class="app-layout">
  <?php $current = 'sinhvien'; include __DIR__ . '/../../includes/sidebar.php'; ?>

  <section class="main">
    <div class="topbar">
      <div class="topbar-left">
  <button type="button" class="menu-btn" id="sidebarToggle" aria-label="Thu/Mở sidebar">
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
      <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
    </svg>
  </button>

  <div class="topbar-title">
    <h1>Danh mục sinh viên</h1>
    <span>Quản lý danh sách sinh viên, lớp, khóa và thông tin nhóm BTL</span>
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
                   placeholder="Tìm SV, lớp, nhóm, đề tài, môn, GV..."
                   value="<?= htmlspecialchars($q) ?>"
                   style="border:none;outline:none;min-width:260px;">
          </div>
          <button class="btn btn-primary" type="submit" style="padding:6px 14px;">Tìm</button>
          <?php if ($q !== ''): ?>
            <a class="btn btn-ghost" href="index.php" style="padding:6px 14px;">Xóa lọc</a>
          <?php endif; ?>
        </form>

        <div class="user-pill">
          <a href="../dashboard/index.php"><div class="user-avatar"><?= strtoupper(substr($hoten, 0, 1)) ?></div></a>
        </div>
      </div>
    </div>

    <div class="card card-full">
      <div class="card-header">
        <div>
          <div class="card-title">Danh sách sinh viên</div>
          <div class="card-sub" style="font-size:12px;color:#666;">
            Tổng số: <b><?= $result ? $result->num_rows : 0 ?></b>
          </div>
        </div>
        <a href="them_sinhvien.php" class="btn-chip">+ Thêm sinh viên</a>
      </div>

      <?php if ($q !== ''): ?>
        <p style="margin:8px 0 0 12px; color:#555;">
          Tìm thấy <b><?= $result ? $result->num_rows : 0 ?></b> sinh viên cho từ khóa "<em><?= htmlspecialchars($q) ?></em>".
        </p>
      <?php endif; ?>

      <div style="overflow-x:auto; margin-top:8px;">
        <table style="width:100%; border-collapse:collapse; font-size:13px;">
          <thead>
            <tr style="text-align:left; border-bottom:1px solid #eceffa;">
              <th style="padding:8px 6px;">STT</th>
              <th style="padding:8px 6px;">Mã SV</th>
              <th style="padding:8px 6px;">Họ tên</th>
              <th style="padding:8px 6px;">Lớp / Khóa</th>

              <th style="padding:8px 6px;">Nhóm BTL</th>
              <th style="padding:8px 6px;">Đề tài</th>
              <th style="padding:8px 6px;">Môn học</th>
              <th style="padding:8px 6px;">GV hướng dẫn</th>

              <th style="padding:8px 6px;">Email</th>
              <th style="padding:8px 6px;">Điện thoại</th>
              <th style="padding:8px 6px; text-align:center;">Thao tác</th>
            </tr>
          </thead>
          <tbody>
          <?php
          if ($result && $result->num_rows > 0) {
            $i = 1;
            while ($row = $result->fetch_assoc()):
              $manhom = $row['manhom'] ?? null;
              $isLeader = (int)($row['is_leader'] ?? 0) === 1;
          ?>
            <tr style="border-bottom:1px solid #f0f2ff;">
              <td style="padding:7px 6px;"><?= $i++ ?></td>

              <td style="padding:7px 6px;"><b><?= htmlspecialchars($row['masv']) ?></b></td>

              <td style="padding:7px 6px;">
                <?= htmlspecialchars(trim($row['hodem'] . ' ' . $row['ten'])) ?>
                <div style="font-size:12px;color:#6b7280;">
                  <?= htmlspecialchars($row['gioitinh'] ?? '') ?>
                  <?= $row['namsinh'] ? ' • ' . htmlspecialchars(substr($row['namsinh'], 0, 10)) : '' ?>
                </div>
              </td>

              <td style="padding:7px 6px;">
                <?= htmlspecialchars($row['tenlop'] ?? '-') ?>
                <div style="font-size:12px;color:#6b7280;">
                  <?= htmlspecialchars($row['tenkhoahoc'] ?? '') ?>
                </div>
              </td>

              <!-- Nhóm BTL -->
              <td style="padding:7px 6px;">
                <?php if ($manhom): ?>
                  <b>#<?= (int)$manhom ?></b>
                  <?= $isLeader ? '<span class="badge badge-success" style="margin-left:6px;">Trưởng nhóm</span>' : '<span class="badge badge-secondary" style="margin-left:6px;">Thành viên</span>' ?>
                  <div style="font-size:12px;color:#6b7280;margin-top:2px;">
                    <?= htmlspecialchars($row['ten_nhom'] ?? '') ?>
                  </div>
                <?php else: ?>
                  <span class="badge badge-warning">Chưa có nhóm</span>
                <?php endif; ?>
              </td>

              <td style="padding:7px 6px;">
                <?= $row['tendetai'] ? htmlspecialchars($row['tendetai']) : '-' ?>
              </td>

              <td style="padding:7px 6px;">
                <?= $row['tenmon'] ? htmlspecialchars($row['tenmon']) : '-' ?>
                <?php if (!empty($row['mamon'])): ?>
                  <div style="font-size:12px;color:#6b7280;"><?= htmlspecialchars($row['mamon']) ?></div>
                <?php endif; ?>
              </td>

              <td style="padding:7px 6px;">
                <?= !empty($row['ten_gv']) ? htmlspecialchars($row['ten_gv']) : '-' ?>
                <?php if (!empty($row['magv_huongdan'])): ?>
                  <div style="font-size:12px;color:#6b7280;"><?= htmlspecialchars($row['magv_huongdan']) ?></div>
                <?php endif; ?>
              </td>

              <td style="padding:7px 6px;"><?= htmlspecialchars($row['email'] ?? '') ?></td>
              <td style="padding:7px 6px;"><?= htmlspecialchars($row['dienthoai'] ?? '') ?></td>

              <td style="padding:7px 6px; text-align:center; white-space:nowrap;">
                <a href="sua_sinhvien.php?masv=<?= urlencode($row['masv']) ?>"
                   class="link btn-edit"
                   data-link="sua_sinhvien.php?masv=<?= urlencode($row['masv']) ?>"
                   style="margin-right:8px; text-decoration:none;">Sửa</a>

                <a href="xoa_sinhvien.php?masv=<?= urlencode($row['masv']) ?>"
                   class="link link-danger btn-del"
                   data-link="xoa_sinhvien.php?masv=<?= urlencode($row['masv']) ?>"
                   style="color:#d13438; text-decoration:none;">Xóa</a>
              </td>
            </tr>
          <?php
            endwhile;
          } else {
            echo '<tr><td colspan="11" style="padding:10px 6px; color:#888;">Không có sinh viên nào.</td></tr>';
          }
          ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</div>

<!-- Popup iframe dùng lại trang sua_sinhvien / xoa_sinhvien -->
<div id="popup" class="modal hidden" aria-hidden="true">
  <div class="modal__backdrop" data-close></div>
  <div class="modal__box">
    <button class="modal__close" title="Đóng" data-close>&times;</button>
    <iframe id="popupFrame" src="about:blank"></iframe>
  </div>
</div>
<script src="../../public/js/main.js?v=5"></script>

<script>
(function(){
  const popup = document.getElementById('popup');
  const frame = document.getElementById('popupFrame');

  function openPopup(url){
    frame.src = url;
    popup.classList.remove('hidden');
    popup.setAttribute('aria-hidden','false');
  }
  function closePopup(){
    popup.classList.add('hidden');
    popup.setAttribute('aria-hidden','true');
    frame.src = 'about:blank';
    location.reload();
  }

  document.querySelectorAll('.btn-edit, .btn-del').forEach(a=>{
    a.addEventListener('click', e=>{
      e.preventDefault();
      const link = a.dataset.link;
      if(link) openPopup(link);
    });
  });

  popup.addEventListener('click', e=>{
    if (e.target.hasAttribute('data-close')) closePopup();
  });

  window.addEventListener('message', ev=>{
    if (ev.data === 'closePopup') closePopup();
  });
})();
</script>

<?php include_once __DIR__ . '/../../includes/footer.php'; ?>
