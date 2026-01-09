<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';
include_once __DIR__ . '/../../includes/header.php';
$role = $_SESSION['role'] ?? 'sinhvien';


$hoten = $_SESSION['hoten'] ?? $_SESSION['username'] ?? 'Người dùng';
$filter = $_GET['filter'] ?? 'hoc-ky';
$whereTime = '';
$today = date('Y-m-d');
$start7 = date('Y-m-d', strtotime('-6 days'));

$sqlSubmit = "
  SELECT DATE(ngaynop) AS d, COUNT(*) AS c
  FROM t_thuchien_btl
  WHERE ngaynop IS NOT NULL
    AND DATE(ngaynop) BETWEEN '$start7' AND '$today'
  GROUP BY DATE(ngaynop)
  ORDER BY d
";
$rsSubmit = $conn->query($sqlSubmit);

$mapSubmit = [];
if ($rsSubmit) {
  while ($r = $rsSubmit->fetch_assoc()) {
    $mapSubmit[$r['d']] = (int)$r['c'];
  }
}

$labelsSubmit = [];
$dataSubmit = [];
for ($i = 6; $i >= 0; $i--) {
  $d = date('Y-m-d', strtotime("-$i days"));
  $labelsSubmit[] = date('d/m', strtotime($d));
  $dataSubmit[]   = $mapSubmit[$d] ?? 0;
}


switch ($filter) {
  case 'hom-nay':
    $whereTime = "WHERE DATE(ngaynop) = '$today'";
    break;
  case 'tuan-nay':
    $whereTime = "WHERE ngaynop >= DATE_SUB('$today', INTERVAL 7 DAY)";
    break;
  default:
    $whereTime = ''; // học kỳ = tất cả
}

$total_sv = $conn->query("SELECT COUNT(*) AS c FROM t_sinhvien")->fetch_assoc()['c'];
$total_detai = $conn->query("SELECT COUNT(*) AS c FROM t_detai")->fetch_assoc()['c'];
$total_mon = $conn->query("SELECT COUNT(*) AS c FROM t_monhoc")->fetch_assoc()['c'];
$total_thuchien = $conn->query("SELECT COUNT(*) AS c FROM t_thuchien_btl")->fetch_assoc()['c'];

$avg_score = $conn->query("SELECT ROUND(AVG(diemso),2) AS avg FROM t_thuchien_btl WHERE diemso IS NOT NULL")->fetch_assoc()['avg'] ?? 0;

$classStats = $conn->query("
    SELECT l.tenlop, COUNT(s.masv) AS so_sv
    FROM t_lop l
    LEFT JOIN t_sinhvien s ON l.malop = s.malop
    GROUP BY l.tenlop
    ORDER BY so_sv DESC
");

$statusStats = $conn->query("
  SELECT trangthai_norm AS trangthai, COUNT(*) AS so
  FROM (
    SELECT
      CASE
        WHEN LOWER(TRIM(trangthai)) IN ('hoàn thành','da hoan thanh','đã hoàn thành') THEN 'Hoàn thành'
        WHEN LOWER(TRIM(trangthai)) LIKE '%đang%' THEN 'Đang thực hiện'
        ELSE 'Chưa hoàn thành'
      END AS trangthai_norm
    FROM t_thuchien_btl
  ) x
  GROUP BY trangthai_norm
");

$lineGroup = "YEARWEEK(t.ngaynop, 3)";
$lineLabel = "CONCAT('Tuần ', LPAD(WEEK(t.ngaynop, 3),2,'0'), '/', YEAR(t.ngaynop))";
$lineWhere = "t.ngaynop IS NOT NULL AND t.is_truongnhom = 1";

if ($filter === 'hom-nay') {
  $lineGroup = "HOUR(t.ngaynop)";
  $lineLabel = "CONCAT(LPAD(HOUR(t.ngaynop),2,'0'), ':00')";
  $lineWhere .= " AND DATE(t.ngaynop) = '$today'";
} elseif ($filter === 'tuan-nay') {
  $lineGroup = "DATE(t.ngaynop)";
  $lineLabel = "DATE_FORMAT(t.ngaynop, '%d/%m')";
  $lineWhere .= " AND t.ngaynop >= DATE_SUB('$today', INTERVAL 7 DAY)";
} else {
  $lineGroup = "DATE(t.ngaynop)";
$lineLabel = "DATE_FORMAT(t.ngaynop, '%d/%m')";
$lineWhere .= " AND t.ngaynop >= DATE_SUB('$today', INTERVAL 30 DAY)";

}

if (!empty($whereSearch)) {
  $lineWhere .= " AND ($whereSearch)";
}

$lineStats = $conn->query("
  SELECT
    $lineLabel AS label,
    COUNT(*) AS submissions
  FROM t_thuchien_btl t
  JOIN t_detai d   ON t.madetai = d.madetai
  JOIN t_monhoc mh ON d.mamon = mh.mamon
  JOIN t_sinhvien s ON t.masv = s.masv
  LEFT JOIN t_lop l ON s.malop = l.malop
  WHERE $lineWhere
  GROUP BY $lineGroup
  ORDER BY MIN(t.ngaynop)
");



?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Dashboard - Quản lý BTL</title>
  <link rel="stylesheet" href="../../public/css/style.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
  <button type="button" class="menu-btn" id="sidebarToggle" aria-label="Thu/Mở sidebar">
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
      <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
    </svg>
  </button>

  <div class="topbar-title">
    <h1>Tổng quan hệ thống</h1>
    <span>Quản lý đề tài & bài tập lớn</span>
  </div>
</div>

            <div class="topbar-right">
                <div class="btn-group-chip">
  <a href="?filter=hom-nay" class="btn-chip <?= $filter==='hom-nay'?'active':'' ?>">Hôm nay</a>
  <a href="?filter=tuan-nay" class="btn-chip <?= $filter==='tuan-nay'?'active':'' ?>">Tuần này</a>
  <a href="?filter=hoc-ky" class="btn-chip <?= $filter==='hoc-ky'?'active':'' ?>">Học kỳ</a>
  <a href="../baocao/index.php" class="btn-chip">Báo cáo</a>
</div>


                <form method="get" class="input-search" style="display:flex; align-items:center;">
  <input type="text" name="q" placeholder="Tìm đề tài, môn học, sinh viên..."
         value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
  <button type="submit" style="background:none;border:none;cursor:pointer;padding:0;display:flex;align-items:center;">
  <svg width="20" height="20" viewBox="0 0 24 24"
       fill="none" stroke="currentColor" stroke-width="1.5"
       xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <path stroke-linecap="round" stroke-linejoin="round"
          d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
  </svg>
</button>

</form>


                <div class="avatar-menu">
  <button class="avatar-btn" aria-haspopup="true">
    <?= strtoupper(substr($hoten, 0, 1)) ?>
  </button>
  <div class="menu" role="menu">
    <div class="menu-header">
      <strong><?= htmlspecialchars($hoten) ?></strong>
      <span class="role-badge"><?= strtoupper($role) ?></span>
    </div>
    <a href="" class="nav-item">
    <span class="nav-item-icon">
        <!-- icon user -->
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none"
             stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
            <circle cx="12" cy="7" r="4"></circle>
        </svg>
    </span>
    Trang cá nhân
</a>

<a href="../settings/index.php" class="nav-item">
    <span class="nav-item-icon">
        <!-- icon khóa -->
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none"
             stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
        </svg>
    </span>
    Đổi mật khẩu
</a>

<a href="../auth/logout.php" class="nav-item">
    <span class="nav-item-icon">
        <!-- icon đăng xuất -->
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none"
             stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
            <polyline points="16 17 21 12 16 7"></polyline>
            <line x1="21" y1="12" x2="9" y2="12"></line>
        </svg>
    </span>
    Đăng xuất
</a>

  </div>
</div>

            </div>
        </div>

        <div class="main-grid">

            
           
<?php
$q = trim($_GET['q'] ?? '');
$whereSearch = '';
if ($q !== '') {
  $safe = $conn->real_escape_string($q);
  $whereSearch = "(
    d.tendetai LIKE '%$safe%' OR
    mh.tenmon LIKE '%$safe%' OR
    s.hodem LIKE '%$safe%' OR
    s.ten LIKE '%$safe%' OR
    s.masv LIKE '%$safe%' OR
    l.tenlop LIKE '%$safe%'
  )";
}

$whereFull = '';
if ($whereTime !== '' && $whereSearch !== '') {
  $whereFull = $whereTime . " AND " . $whereSearch;
} elseif ($whereTime !== '') {
  $whereFull = $whereTime;
} elseif ($whereSearch !== '') {
  $whereFull = "WHERE " . $whereSearch;
}

$sqlRecent = "
  SELECT t.id, d.tendetai, mh.tenmon, l.tenlop, s.hodem, s.ten, t.ngaynop
  FROM t_thuchien_btl t
  JOIN t_detai d ON t.madetai = d.madetai
  JOIN t_monhoc mh ON d.mamon = mh.mamon
  JOIN t_sinhvien s ON t.masv = s.masv
  LEFT JOIN t_lop l ON s.malop = l.malop
  $whereFull
  ORDER BY t.ngaynop DESC
  LIMIT 2";
$recent = $conn->query($sqlRecent);


?>

<div class="card">
  <div class="card-header">
    <div>
      <div class="card-title">Bài tập lớn</div>
      <div class="card-sub">Đề tài nộp gần đây</div>
    </div>
  </div>

  <div class="tasks-list">
    <?php
    if ($recent && $recent->num_rows > 0) {
      while ($r = $recent->fetch_assoc()) {
        echo '<div class="task-item">
                <div class="task-main">
                  <div class="task-title">'.htmlspecialchars($r['tendetai']).'</div>
                  <div class="task-desc">Môn: '.htmlspecialchars($r['tenmon']).' — Lớp: '.htmlspecialchars($r['tenlop']).'</div>
                </div>
                <div class="task-tag">'.htmlspecialchars($r['hodem'].' '.$r['ten']).'</div>
              </div>';
      }
    } else {
      echo '<p style="padding:10px; color:#666;">Không có bài tập trong giai đoạn này.</p>';
    }
    ?>
  </div>
</div>


            <div class="card">
                <div class="card-header">
                    <div>
                        <div class="card-title">Tổng quan </div>
                        <div class="card-sub">Số lượng & trung bình điểm BTL</div>
                    </div>
                </div>
                <div class="stats">
                    <div class="stat-item">
                        <h3><?= $total_sv ?></h3><p>Sinh viên</p>
                    </div>
                    <div class="stat-item">
                        <h3><?= $total_detai ?></h3><p>Đề tài</p>
                    </div>
                    <div class="stat-item">
                        <h3><?= $total_mon ?></h3><p>Môn học</p>
                    </div>
                    <div class="stat-item">
                        <h3><?= $avg_score ?></h3><p>Điểm TB</p>
                    </div>
                </div>
                <canvas id="chartTrangThai" height="160"></canvas>
            </div>

<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">Biểu đồ</div>
            <div class="card-sub">Số lượt nộp theo ngày </div>
        </div>
    </div>

    <div style="height:180px;">
  <canvas id="chartSubmitDay"></canvas>
</div>


   <div class="card-sub">Số sinh viên theo lớp</div>
    <div style="margin-top:16px; height:160px;">
      <canvas id="chartLopCount"></canvas>
    </div>
</div>


            <div class="card card-full">
                <div class="card-header">
                    <div>
                        <div class="card-title">Báo cáo nhanh</div>
                        <div class="card-sub">Tổng hợp số lượng đề tài, sinh viên, trạng thái</div>
                    </div>
                </div>

               <?php
$mode = $_GET['mode'] ?? 'mon'; 

if ($mode === 'lop') {
  $sql = "
    SELECT 
      l.malop, l.tenlop,
      COUNT(DISTINCT d.madetai) AS so_detai,
      COUNT(DISTINCT t.masv)    AS so_sv,
      SUM(
        CASE
          WHEN LOWER(TRIM(t.trangthai)) LIKE '%đang%' THEN 1 
          ELSE 0 
        END
      ) AS danglam,
      SUM(
        CASE
          WHEN LOWER(TRIM(t.trangthai)) IN ('hoàn thành','da hoan thanh','đã hoàn thành') THEN 1 
          ELSE 0 
        END
      ) AS hoanthanh,
      SUM(
        CASE
          WHEN NOT (
            LOWER(TRIM(t.trangthai)) LIKE '%đang%' OR
            LOWER(TRIM(t.trangthai)) IN ('hoàn thành','da hoan thanh','đã hoàn thành')
          )
          THEN 1 ELSE 0
        END
      ) AS chuahoanthanh
    FROM t_thuchien_btl t
    LEFT JOIN t_sinhvien s ON t.masv = s.masv
    LEFT JOIN t_lop l      ON s.malop = l.malop
    LEFT JOIN t_detai d    ON t.madetai = d.madetai
    LEFT JOIN t_monhoc m   ON d.mamon = m.mamon
    GROUP BY l.malop, l.tenlop
    ORDER BY l.tenlop
  ";
  $th1 = 'Lớp';
} else {
  $sql = "
    SELECT m.mamon, m.tenmon,
           COUNT(DISTINCT d.madetai) AS so_detai,
       COUNT(DISTINCT t.masv)    AS so_sv,
       SUM(
         CASE
           WHEN LOWER(TRIM(t.trangthai)) LIKE '%đang%' THEN 1 ELSE 0
         END
       ) AS danglam,
       SUM(
         CASE
           WHEN LOWER(TRIM(t.trangthai)) IN ('hoàn thành','da hoan thanh','đã hoàn thành') THEN 1 ELSE 0
         END
       ) AS hoanthanh,
       SUM(
         CASE
           WHEN NOT (LOWER(TRIM(t.trangthai)) LIKE '%đang%' OR
                     LOWER(TRIM(t.trangthai)) IN ('hoàn thành','da hoan thanh','đã hoàn thành'))
           THEN 1 ELSE 0
         END
       ) AS chuahoanthanh
    FROM t_thuchien_btl t
    LEFT JOIN t_sinhvien s ON t.masv = s.masv
    LEFT JOIN t_lop l      ON s.malop = l.malop
    LEFT JOIN t_detai d    ON t.madetai = d.madetai
    LEFT JOIN t_monhoc m   ON d.mamon = m.mamon
    GROUP BY m.mamon, m.tenmon
    ORDER BY m.tenmon
  ";
  $th1 = 'Môn học';
}

$bc = $conn->query($sql);
?>

<div style="display:flex; gap:8px; align-items:center; margin:6px 0 10px;">
  <span style="font-size:13px;color:#666;">Chế độ:</span>
  <a class="btn-chip <?= $mode==='mon'?'active':'' ?>" href="?mode=mon">Theo môn</a>
  <a class="btn-chip <?= $mode==='lop'?'active':'' ?>" href="?mode=lop">Theo lớp</a>
</div>

<table style="width:100%; border-collapse:collapse; font-size:13px;">
  <thead>
    <tr style="text-align:left; border-bottom:1px solid #eceffa;">
      <th style="padding:8px 4px;"><?= htmlspecialchars($th1) ?></th>
      <th style="padding:8px 4px;">Tổng đề tài</th>
      <th style="padding:8px 4px;">Số SV thực hiện</th>
      <th style="padding:8px 4px;">Đang làm</th>
      <th style="padding:8px 4px;">Hoàn thành</th>
      <th style="padding:8px 4px;">Chưa hoàn thành</th>
    </tr>
  </thead>
  <tbody>
    <?php
    if ($bc && $bc->num_rows > 0) {
      while ($r = $bc->fetch_assoc()) {
        if ($mode === 'lop') {
          $label = trim(($r['malop'] ?? '').(($r['tenlop']??'') ? ' — '.$r['tenlop'] : ''));
        } else {
          $label = trim(($r['mamon'] ?? '').(($r['tenmon']??'') ? ' — '.$r['tenmon'] : ''));
        }
        echo "<tr>
          <td style='padding:6px 4px;'>".htmlspecialchars($label)."</td>
          <td style='padding:6px 4px;'>".$r['so_detai']."</td>
          <td style='padding:6px 4px;'>".$r['so_sv']."</td>
          <td style='padding:6px 4px; color:#f39c12;'>".$r['danglam']."</td>
          <td style='padding:6px 4px; color:#27ae60;'>".$r['hoanthanh']."</td>
          <td style='padding:6px 4px; color:#ba1b1b;'>".$r['chuahoanthanh']."</td>
        </tr>";
      }
    } else {
      echo "<tr><td colspan='6' style='padding:10px;'>Chưa có dữ liệu báo cáo.</td></tr>";
    }
    ?>
  </tbody>
</table>

            </div>
        </div>
    </section>
</div>



<script>
const chartDataLop = {
  labels: [<?php
    $lineStats->data_seek(0);
    $lbl = [];
    $sub = [];
    while ($r = $lineStats->fetch_assoc()) {
      $lbl[] = '"'.addslashes($r['label'] ?? '').'"';
      $sub[] = (int)($r['submissions'] ?? 0);
    }
    echo implode(',', $lbl);
  ?>],
  submissions: [<?= implode(',', $sub) ?>]
};
const chartDataSubmitDay = {
  labels: <?= json_encode($labelsSubmit, JSON_UNESCAPED_UNICODE) ?>,
  data: <?= json_encode($dataSubmit, JSON_UNESCAPED_UNICODE) ?>
};


const chartDataLopCount = {
  labels: [<?php
    $classStats->data_seek(0);
    $lbl2 = [];
    $dat2 = [];
    while ($r = $classStats->fetch_assoc()) {
      $lbl2[] = '"'.addslashes($r['tenlop'] ?? 'Chưa rõ').'"';
      $dat2[] = (int)$r['so_sv'];
    }
    echo implode(',', $lbl2);
  ?>],
  data: [<?= implode(',', $dat2) ?>]
};

const chartDataTrangThai = {
  labels: [<?php
    $statusStats->data_seek(0);
    $lbl3 = [];
    $dat3 = [];
    while ($r = $statusStats->fetch_assoc()) {
      $lbl3[] = '"'.addslashes($r['trangthai'] ?? 'Chưa rõ').'"';
      $dat3[] = (int)$r['so'];
    }
    echo implode(',', $lbl3);
  ?>],
  data: [<?= implode(',', $dat3) ?>]
};
</script>




<script src="../../public/js/dashboard.js"></script>
<script src="../../public/js/main.js?v=5"></script>
</body>
</html>
<?php
$conn->close();
include_once __DIR__ . '/../../includes/footer.php';

?>