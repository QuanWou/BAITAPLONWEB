<?php
// pages/thuchien/index.php

require_once __DIR__ . '/../../includes/auth.php';
require_any_role(['giangvien', 'admin']); // chỉ GV + admin
require_once __DIR__ . '/../../config/db.php';
include_once __DIR__ . '/../../includes/header.php';

$hoten = $_SESSION['hoten'] ?? $_SESSION['username'] ?? 'Người dùng';
$role  = $_SESSION['role'] ?? '';
$magv  = $_SESSION['magv'] ?? null;

// ====== LỌC THEO MÔN HỌC ======
$filter_mamon = isset($_GET['mamon']) ? trim($_GET['mamon']) : '';

// Lấy danh sách môn học để đổ dropdown
$monhoc = $conn->query("SELECT mamon, tenmon FROM t_monhoc ORDER BY tenmon");


$sql = "
    SELECT 
        nb.manhom,
        nb.madetai,
        d.tendetai,
        d.mamon,
        m.tenmon,
        gv.hodem AS gv_hodem,
        gv.ten   AS gv_ten,

        -- Trưởng nhóm
        MAX(CASE WHEN nt.is_leader = 1 THEN sv.masv END) AS masv_truongnhom,
        MAX(CASE WHEN nt.is_leader = 1 THEN CONCAT(sv.hodem, ' ', sv.ten) END) AS tentruongnhom,

        -- Danh sách thành viên
        GROUP_CONCAT(
            CONCAT(sv.hodem, ' ', sv.ten, ' (', sv.masv, ')')
            ORDER BY nt.is_leader DESC, sv.ten
            SEPARATOR ', '
        ) AS thanhvien,

        -- Thông tin nộp bài (gom từ t_thuchien_btl)
        MIN(th.ngaynop) AS ngaynop,
        MAX(th.trangthai) AS trangthai,
        GROUP_CONCAT(DISTINCT th.file_nop SEPARATOR ', ') AS file_nop,
        AVG(th.diemso) AS diem_tb
    FROM t_nhom_btl nb
    JOIN t_detai d        ON nb.madetai = d.madetai
    LEFT JOIN t_monhoc m  ON d.mamon = m.mamon
    LEFT JOIN t_giangvien gv ON nb.magv_huongdan = gv.magv
    LEFT JOIN t_nhom_thanhvien nt ON nb.manhom = nt.manhom
    LEFT JOIN t_sinhvien sv       ON nt.masv   = sv.masv
    LEFT JOIN t_thuchien_btl th 
           ON th.madetai = d.madetai AND th.masv = sv.masv
";

$where = [];
$types = '';
$params = [];

if ($role === 'giangvien' && $magv) {
  $where[] = "nb.magv_huongdan = ?";
  $types  .= "s";
  $params[] = $magv;
}

if ($filter_mamon !== '') {
  $where[] = "d.mamon = ?";
  $types  .= "s";
  $params[] = $filter_mamon;
}

if ($where) $sql .= " WHERE " . implode(" AND ", $where);

$sql .= "
  GROUP BY nb.manhom, nb.madetai, d.tendetai, d.mamon, m.tenmon, gv.hodem, gv.ten
  ORDER BY nb.manhom DESC
";

$stmt = $conn->prepare($sql);
if ($types) $stmt->bind_param($types, ...$params);
$stmt->execute();
$rs = $stmt->get_result();
$totalRows = $rs ? $rs->num_rows : 0;

?>
<div class="app-layout">
  <?php
  $current = 'thuchien';
  include __DIR__ . '/../../includes/sidebar.php';
  ?>

  <section class="main">
    <div class="topbar">
      <div class="topbar-left">
  <button type="button" class="menu-btn" id="sidebarToggle" aria-label="Thu/Mở sidebar">
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
      <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
    </svg>
  </button>

  <div class="topbar-title">
    <h1>Duyệt đề tài</h1>
    <span>Quản lý nhóm BTL, tình trạng thực hiện và nộp bài</span>
  </div>
</div>
      <div class="topbar-right">
        <!-- Bộ lọc theo môn học -->
        <form method="get" class="filter-bar" style="display:flex;align-items:center;gap:10px;margin-right:10px;">
  <div class="filter-field" style="display:flex;align-items:center;gap:8px;background:#fff;border:1px solid #e5e7eb;border-radius:999px;padding:6px 10px;box-shadow:0 1px 2px rgba(0,0,0,.04);">
    <span style="font-size:12px;color:#6b7280;white-space:nowrap;">Môn học</span>

    <select name="mamon"
            style="border:none;outline:none;background:transparent;font-size:13px;min-width:240px;">
      <option value="">-- Tất cả môn học --</option>
      <?php if ($monhoc && $monhoc->num_rows > 0): ?>
        <?php while ($mh = $monhoc->fetch_assoc()): ?>
          <option value="<?= htmlspecialchars($mh['mamon']) ?>"
              <?= $filter_mamon === $mh['mamon'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($mh['mamon'] . ' — ' . $mh['tenmon']) ?>
          </option>
        <?php endwhile; ?>
      <?php endif; ?>
    </select>
  </div>

  <button type="submit"
          class="btn btn-primary"
          style="padding:7px 14px;border-radius:999px;">
    Lọc
  </button>

  <?php if ($filter_mamon !== ''): ?>
    <a href="index.php"
       class="btn"
       style="padding:7px 14px;border-radius:999px;border:1px solid #e5e7eb;background:#fff;">
      Xóa lọc
    </a>
  <?php endif; ?>
</form>


        <a href="them_thuchien.php" class="btn-chip">
         + Duyệt/cập nhật đề tài cho nhóm
        </a>
        <div class="user-pill">
          <a href="../dashboard/index.php"><div class="user-avatar"><?= strtoupper(substr($hoten, 0, 1)) ?></div></a>
        </div>
      </div>
    </div>

    <div class="card card-full">
      <div class="card-header">
        <div>
          <div class="card-title">Danh sách nhóm thực hiện đề tài</div>
          
          <div class="card-sub" style="font-size:12px;color:#666;margin-top:4px;">
            <?= $filter_mamon !== '' 
                ? 'Đang lọc theo môn: <b>' . htmlspecialchars($filter_mamon) . '</b>. ' 
                : '' ?>
            Tổng số nhóm: <b><?= $totalRows ?></b>
          </div>
          <?php if ($role === 'giangvien'): ?>
            <div class="card-sub" style="font-size:12px;color:#666;">
              Chỉ hiển thị các nhóm của đề tài do bạn hướng dẫn.
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div style="overflow-x:auto;">
        <table style="width:100%; border-collapse:collapse; font-size:13px;">
          <thead>
            <tr style="text-align:left; border-bottom:1px solid #eceffa;">
              <th style="padding:8px 6px;">STT</th>
              <th style="padding:8px 6px;">Mã nhóm</th>
              <th style="padding:8px 6px;">Trưởng nhóm</th>
              <th style="padding:8px 6px;">Thành viên</th>
              <th style="padding:8px 6px;">Đề tài</th>
              <th style="padding:8px 6px;">Môn học</th>
              <th style="padding:8px 6px;">GV hướng dẫn</th>
              <th style="padding:8px 6px;">Ngày nộp</th>
              <th style="padding:8px 6px;">File</th>
              <th style="padding:8px 6px;">Trạng thái</th>
              <th style="padding:8px 6px;">Điểm TB</th>
              <th style="padding:8px 6px; text-align:center;">Thao tác</th>
            </tr>
          </thead>
          <tbody>
          <?php
          if ($rs && $rs->num_rows > 0) {
              $i = 1;
              while ($r = $rs->fetch_assoc()):
                  $manhom    = (int)$r['manhom'];
                  $fileList  = trim($r['file_nop'] ?? '');
                  $trangthai = $r['trangthai'] ?? '';
                  $diemTb    = $r['diem_tb'] !== null ? round($r['diem_tb'], 2) : null;

                  // tách file_nop (group_concat) thành mảng các path
                  $fileLinks = [];
                  if ($fileList !== '') {
                      $paths = array_filter(array_map('trim', explode(',', $fileList)));
                      foreach ($paths as $idx => $path) {
                          if ($path === '') continue;
                          $url = '../../' . ltrim($path, '/');
                          $label = 'File ' . ($idx + 1);
                          $fileLinks[] = [
                              'url'   => $url,
                              'label' => $label,
                              'raw'   => $path,
                          ];
                      }
                  }

                  // badge trạng thái
                  $badgeClass = 'badge-info';
                  if ($trangthai === 'Hoàn thành') {
                      $badgeClass = 'badge-success';
                  } elseif ($trangthai === 'Đang thực hiện' || $trangthai === 'Đang làm') {
                      $badgeClass = 'badge-warning';
                  } elseif ($trangthai === 'Chưa hoàn thành') {
                      $badgeClass = 'badge-danger';
                  }
          ?>
            <tr style="border-bottom:1px solid #f0f2ff;">
              <td style="padding:7px 6px;"><?= $i++ ?></td>
              <td style="padding:7px 6px;"><b>#<?= htmlspecialchars($manhom) ?></b></td>

              <!-- Trưởng nhóm -->
              <td style="padding:7px 6px;">
                  <b><?= htmlspecialchars($r['masv_truongnhom'] ?? '-') ?></b><br>
                  <?= htmlspecialchars($r['tentruongnhom'] ?? 'Chưa rõ') ?>
              </td>

              <!-- Thành viên -->
              <td style="padding:7px 6px;">
                  <small><?= htmlspecialchars($r['thanhvien'] ?? '') ?></small>
              </td>

              <td style="padding:7px 6px;"><?= htmlspecialchars($r['tendetai'] ?? '') ?></td>
              <td style="padding:7px 6px;"><?= htmlspecialchars($r['tenmon'] ?? '') ?></td>
              <td style="padding:7px 6px;">
                  <?= htmlspecialchars(trim(($r['gv_hodem'] ?? '') . ' ' . ($r['gv_ten'] ?? ''))) ?>
              </td>

              <td style="padding:7px 6px;"><?= htmlspecialchars($r['ngaynop'] ?: '-') ?></td>

              <!-- File: hiển thị link tải -->
              <td style="padding:7px 6px;">
                <?php if (!empty($fileLinks)): ?>
                  <div style="display:flex;flex-direction:column;gap:2px;">
                    <?php foreach ($fileLinks as $fl): ?>
                      <a href="<?= htmlspecialchars($fl['url']) ?>"
                         class="link"
                         target="_blank"
                         title="<?= htmlspecialchars($fl['raw']) ?>">
                        ⬇ <?= htmlspecialchars($fl['label']) ?>
                      </a>
                    <?php endforeach; ?>
                  </div>
                <?php else: ?>
                  -
                <?php endif; ?>
              </td>

              <td style="padding:7px 6px;">
                <?php if ($trangthai): ?>
                  <span class="badge <?= $badgeClass ?>">
                    <?= htmlspecialchars($trangthai) ?>
                  </span>
                <?php else: ?>
                  <span class="badge badge-secondary">Chưa nộp</span>
                <?php endif; ?>
              </td>

              <td style="padding:7px 6px;">
                <?= $diemTb !== null ? $diemTb : '-' ?>
              </td>

              <td style="padding:7px 6px; text-align:center; white-space:nowrap;">
                <a href="sua_thuchien.php?manhom=<?= $manhom ?>&popup=1"
                   class="link btn-edit"
                   data-link="sua_thuchien.php?manhom=<?= $manhom ?>&popup=1"
                   style="margin-right:8px; text-decoration:none;">
                  Sửa
                </a>

                <?php if ($role === 'admin'): ?>
                  <a href="xoa_thuchien.php?manhom=<?= $manhom ?>&popup=1"
                     class="link link-danger btn-del"
                     data-link="xoa_thuchien.php?manhom=<?= $manhom ?>&popup=1"
                     style="color:#d13438; text-decoration:none;">
                    Xóa
                  </a>
                <?php endif; ?>
              </td>
            </tr>
          <?php
              endwhile;
          } else {
              echo '<tr><td colspan="12" style="padding:10px 6px; color:#888;">Chưa có nhóm nào.</td></tr>';
          } ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</div>

<!-- Popup sửa / xóa -->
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
    // reload để cập nhật danh sách sau khi sửa / xóa
    location.reload();
  }

  document.querySelectorAll('.btn-edit, .btn-del').forEach(a=>{
    a.addEventListener('click', e=>{
      e.preventDefault();
      const link = a.dataset.link || a.href;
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

<?php
$conn->close();
include_once __DIR__ . '/../../includes/footer.php';
?>
