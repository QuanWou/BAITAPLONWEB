<?php
// pages/giangvien/home.php

require_once __DIR__ . '/../../includes/auth.php';
require_gv(); 

require_once __DIR__ . '/../../config/db.php';
include_once __DIR__ . '/../../includes/header.php';

$hoten = $_SESSION['hoten'] ?? $_SESSION['username'] ?? 'Giảng viên';
$role  = $_SESSION['role'] ?? 'giangvien';
$magv  = $_SESSION['magv'] ?? null;

if (!$magv) {
    echo "<p>Không xác định được mã giảng viên trong phiên đăng nhập. Vui lòng liên hệ quản trị.</p>";
    exit;
}



$stats = [
    'so_mon' => 0,
    'so_lop' => 0,
    'so_nhom' => 0,
    'so_sv' => 0,
    'da_khoi_tao' => 0,   // nhóm đã có bản ghi thực hiện
    'chua_khoi_tao' => 0  // nhóm chưa có bản ghi thực hiện
];

$stmt = $conn->prepare("
    SELECT
      COUNT(DISTINCT d.mamon)  AS so_mon,
      COUNT(DISTINCT nb.malop) AS so_lop,
      COUNT(DISTINCT nb.manhom) AS so_nhom,
      COUNT(DISTINCT nt.masv)   AS so_sv
    FROM t_nhom_btl nb
    INNER JOIN t_detai d ON nb.madetai = d.madetai
    LEFT JOIN t_nhom_thanhvien nt ON nb.manhom = nt.manhom
    WHERE nb.magv_huongdan = ?
");
$stmt->bind_param("s", $magv);
$stmt->execute();
$rowS = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($rowS) {
    $stats['so_mon']  = (int)$rowS['so_mon'];
    $stats['so_lop']  = (int)$rowS['so_lop'];
    $stats['so_nhom'] = (int)$rowS['so_nhom'];
    $stats['so_sv']   = (int)$rowS['so_sv'];
}

$stmt = $conn->prepare("
    SELECT
      SUM(g.has_th) AS da_khoi_tao,
      (COUNT(*) - SUM(g.has_th)) AS chua_khoi_tao
    FROM (
      SELECT nb.manhom,
             CASE WHEN COUNT(th.id) > 0 THEN 1 ELSE 0 END AS has_th
      FROM t_nhom_btl nb
      LEFT JOIN t_nhom_thanhvien nt ON nb.manhom = nt.manhom
      LEFT JOIN t_thuchien_btl th
             ON th.madetai = nb.madetai
            AND th.masv    = nt.masv
      WHERE nb.magv_huongdan = ?
      GROUP BY nb.manhom
    ) g
");
$stmt->bind_param("s", $magv);
$stmt->execute();
$rowK = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($rowK) {
    $stats['da_khoi_tao']   = (int)($rowK['da_khoi_tao'] ?? 0);
    $stats['chua_khoi_tao'] = (int)($rowK['chua_khoi_tao'] ?? 0);
}

$sqlLopMon = "
    SELECT 
        d.mamon,
        m.tenmon,
        nb.malop,
        l.tenlop,
        COUNT(DISTINCT nb.manhom) AS so_nhom,
        COUNT(DISTINCT nt.masv)   AS so_sv
    FROM t_nhom_btl nb
    INNER JOIN t_detai d     ON nb.madetai = d.madetai
    INNER JOIN t_monhoc m    ON d.mamon    = m.mamon
    LEFT  JOIN t_lop l       ON nb.malop   = l.malop
    LEFT  JOIN t_nhom_thanhvien nt ON nb.manhom = nt.manhom
    WHERE nb.magv_huongdan = ?
    GROUP BY d.mamon, m.tenmon, nb.malop, l.tenlop
    ORDER BY m.tenmon, l.tenlop
";
$stmt = $conn->prepare($sqlLopMon);
$stmt->bind_param("s", $magv);
$stmt->execute();
$rsLopMon = $stmt->get_result();
$lopMon = [];
while ($r = $rsLopMon->fetch_assoc()) $lopMon[] = $r;
$stmt->close();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Trang giảng viên - Bài tập lớn</title>
  <link rel="stylesheet" href="../../public/css/style.css">
  <style>
    .stat-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin:12px 0}
    .stat{border:1px solid #e5e7eb;border-radius:12px;background:#fff;padding:12px}
    .stat .k{font-size:12px;color:#6b7280}
    .stat .v{font-size:22px;font-weight:700;margin-top:6px}
    @media (max-width: 980px){.stat-grid{grid-template-columns:repeat(2,minmax(0,1fr));}}
    @media (max-width: 520px){.stat-grid{grid-template-columns:1fr;}}
  </style>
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
        <h1>Trang giảng viên</h1>
        <span>Tổng quan lớp &amp; môn bạn đang hướng dẫn Bài tập lớn</span>
      </div>
      <div class="topbar-right">
        <div class="avatar-menu">
          <button class="avatar-btn" aria-haspopup="true">
            <?= strtoupper(substr($hoten, 0, 1)) ?>
          </button>
          <div class="menu" role="menu">
            <div class="menu-header">
              <strong><?= htmlspecialchars($hoten) ?></strong>
              <span class="role-badge"><?= strtoupper($role) ?></span>
            </div>
            <a href="../auth/change_password.php" class="nav-item">Đổi mật khẩu</a>
            <a href="../auth/logout.php" class="nav-item">Đăng xuất</a>
          </div>
        </div>
      </div>
    </div>

    <div class="main-grid">
      <div class="stat-grid">
        <div class="stat">
          <div class="k">Số môn phụ trách</div>
          <div class="v"><?= (int)$stats['so_mon'] ?></div>
        </div>
        <div class="stat">
          <div class="k">Số lớp có nhóm BTL</div>
          <div class="v"><?= (int)$stats['so_lop'] ?></div>
        </div>
        <div class="stat">
          <div class="k">Tổng số nhóm</div>
          <div class="v"><?= (int)$stats['so_nhom'] ?></div>
        </div>
        <div class="stat">
          <div class="k">Tổng số SV tham gia</div>
          <div class="v"><?= (int)$stats['so_sv'] ?></div>
        </div>
      </div>

      <div class="card card-full">
        <div class="card-header">
          <div>
            <div class="card-title">Trạng thái khởi tạo thực hiện</div>
          </div>
        </div>
        <div style="padding:12px;display:flex;gap:10px;flex-wrap:wrap;">
          <span class="badge badge-success" style="padding:8px 10px;border-radius:10px;">
            Đã khởi tạo: <b><?= (int)$stats['da_khoi_tao'] ?></b>
          </span>
          <span class="badge badge-warning" style="padding:8px 10px;border-radius:10px;">
            Chưa khởi tạo: <b><?= (int)$stats['chua_khoi_tao'] ?></b>
          </span>
        </div>
      </div>

      <div class="card card-full">
        <div class="card-header">
          <div>
            <div class="card-title">Lớp &amp; môn phụ trách BTL</div>
            
          </div>
        </div>

        <?php if (empty($lopMon)): ?>
          <p style="padding:10px;color:#666;">
            Hiện chưa có nhóm BTL nào được gán cho giảng viên <strong><?= htmlspecialchars($hoten) ?></strong>.
          </p>
        <?php else: ?>
          <div style="overflow-x:auto;margin-top:8px;">
            <table style="width:100%;border-collapse:collapse;font-size:13px;">
              <thead>
                <tr style="text-align:left;border-bottom:1px solid #eceffa;">
                  <th style="padding:8px 6px;">STT</th>
                  <th style="padding:8px 6px;">Môn học</th>
                  <th style="padding:8px 6px;">Lớp</th>
                  <th style="padding:8px 6px;">Số nhóm BTL</th>
                  <th style="padding:8px 6px;">Số SV tham gia</th>
                </tr>
              </thead>
              <tbody>
                <?php $i=1; foreach ($lopMon as $row):
                  $monLabel = trim(($row['mamon'] ?? '').(($row['tenmon'] ?? '') ? ' — '.$row['tenmon'] : ''));
                  $lopLabel = trim(($row['malop'] ?? '').(($row['tenlop'] ?? '') ? ' — '.$row['tenlop'] : ''));
                ?>
                  <tr style="border-bottom:1px solid #f0f2ff;">
                    <td style="padding:7px 6px;"><?= $i++ ?></td>
                    <td style="padding:7px 6px;"><?= htmlspecialchars($monLabel) ?></td>
                    <td style="padding:7px 6px;"><?= htmlspecialchars($lopLabel) ?></td>
                    <td style="padding:7px 6px;"><?= (int)$row['so_nhom'] ?></td>
                    <td style="padding:7px 6px;"><?= (int)$row['so_sv'] ?></td>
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
?>
