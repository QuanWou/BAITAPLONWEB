<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';

// Chỉ cho role = sinhvien
if (($_SESSION['role'] ?? '') !== 'sinhvien') {
    header("Location: ../dashboard/index.php");
    exit;
}

$masv  = $_SESSION['masv'] ?? null;
$hoten_tk = $_SESSION['hoten'] ?? $_SESSION['username'] ?? '';

$sv = null;
if ($masv) {
    $masv_safe = $conn->real_escape_string($masv);
    $sql = "SELECT sv.*, l.tenlop, kh.tenkhoahoc
            FROM t_sinhvien sv
            LEFT JOIN t_lop l ON sv.malop = l.malop
            LEFT JOIN t_khoahoc kh ON l.makhoahoc = kh.makhoahoc
            WHERE sv.masv = '$masv_safe'";
    $sv = $conn->query($sql)->fetch_assoc();
}

// Xác định có phải nhóm trưởng
$isLeader = false;
if (isset($_SESSION['is_leader'])) {
    $isLeader = (bool)$_SESSION['is_leader'];
}

// Thống kê cá nhân
$my_total = $my_avg = $my_done = $my_doing = $my_notdone = 0;
$recent = null;

if ($sv) {
    // Tổng & điểm TB
    $rowTotal = $conn->query("SELECT COUNT(*) c FROM t_thuchien_btl WHERE masv='$masv_safe'")->fetch_assoc();
    $my_total = (int)($rowTotal['c'] ?? 0);

    $rowAvg = $conn->query("SELECT ROUND(AVG(diemso),2) avg FROM t_thuchien_btl WHERE masv='$masv_safe' AND diemso IS NOT NULL")->fetch_assoc();
    $my_avg = $rowAvg['avg'] ?? 0;

    // Thống kê trạng thái
    $statusStats = $conn->query("
        SELECT trangthai, COUNT(*) so
        FROM t_thuchien_btl
        WHERE masv='$masv_safe'
        GROUP BY trangthai
    ");

    $map = ['Đang thực hiện'=>0,'Hoàn thành'=>0,'Chưa hoàn thành'=>0];
    if ($statusStats) {
        while ($r = $statusStats->fetch_assoc()) {
            $name = $r['trangthai'] ?? 'Chưa hoàn thành';
            if (!isset($map[$name])) $map[$name] = 0;
            $map[$name] += (int)$r['so'];
        }
    }
    $my_doing    = $map['Đang thực hiện'] ?? 0;
    $my_done     = $map['Hoàn thành'] ?? 0;
    $my_notdone  = $map['Chưa hoàn thành'] ?? 0;

    // 5 BTL gần đây
    $recent = $conn->query("
      SELECT t.id, t.diemso, t.trangthai, t.ngaynop,
             d.tendetai, mh.tenmon,
             gv.hodem AS gv_hodem, gv.ten AS gv_ten
      FROM t_thuchien_btl t
      JOIN t_detai d   ON t.madetai = d.madetai
      JOIN t_monhoc mh ON d.mamon = mh.mamon
      LEFT JOIN t_giangvien gv ON d.magv_huongdan = gv.magv
      WHERE t.masv = '$masv_safe'
      ORDER BY COALESCE(t.ngaynop, '1000-01-01') DESC, t.id DESC
      LIMIT 5
    ");
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Trang sinh viên - BTL System</title>
  <link rel="stylesheet" href="../../public/css/style.css">
  <link rel="stylesheet" href="../../public/css/home.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<div class="layout">
    <?php include_once __DIR__ . '/../sinhvien/sidebarr.php'; ?>

    <div class="main-content">
        <div class="topbar">
            <div class="topbar-content">
                <div class="topbar-left">
                    <h1> Xin chào, <?= htmlspecialchars($hoten_tk) ?></h1>
                    <p style="margin-top:4px; font-size:13px; color:#666;">
                      Vai trò:
                      <strong><?= $isLeader ? 'Nhóm trưởng' : 'Thành viên nhóm' ?></strong>
                    </p>
                </div>
            </div>
        </div>

        <div class="container">
            <?php if (!$sv): ?>
                <div class="alert">
                    <div class="alert-icon">⚠️</div>
                    <div class="alert-content">
                        <h3>Tài khoản chưa liên kết sinh viên</h3>
                        <p>Hãy báo quản trị viên gán <code>masv_lienket</code> trong bảng <code>t_taikhoan</code> để sử dụng đầy đủ tính năng.</p>
                    </div>
                </div>
            <?php else: ?>

                <?php if (!empty($_GET['msg'])): ?>
                  <div class="alert" style="margin-bottom:12px;">
                    <div class="alert-icon">✅</div>
                    <div class="alert-content">
                      <p><?= htmlspecialchars($_GET['msg']) ?></p>
                    </div>
                  </div>
                <?php endif; ?>

                <div class="dashboard-grid">
                    <!-- Profile Card -->
                    <div class="card col-4">
                        <div class="card-header">
                            <div class="card-title">Thông tin cá nhân</div>
                            <div class="card-subtitle">Mã SV: <?= htmlspecialchars($sv['masv']) ?></div>
                        </div>

                        <div class="profile-avatar">
                            <?= strtoupper(substr($sv['ten'], 0, 1)) ?>
                        </div>

                        <div class="profile-info">
                            <table>
                                <tr>
                                    <td>Họ tên</td>
                                    <td><strong><?= htmlspecialchars(trim($sv['hodem'].' '.$sv['ten'])) ?></strong></td>
                                </tr>
                                <tr>
                                    <td>Lớp</td>
                                    <td><?= htmlspecialchars($sv['tenlop']) ?></td>
                                </tr>
                                <tr>
                                    <td>Khóa học</td>
                                    <td><?= htmlspecialchars($sv['tenkhoahoc']) ?></td>
                                </tr>
                                <tr>
                                    <td>Email</td>
                                    <td><?= htmlspecialchars($sv['email']) ?></td>
                                </tr>
                                <tr>
                                    <td>Điện thoại</td>
                                    <td><?= htmlspecialchars($sv['dienthoai']) ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <!-- Stats Card -->
                    <div class="card col-8">
                        <div class="card-header">
                            <div class="card-title">Thống kê BTL của bạn</div>
                            <div class="card-subtitle">Tổng quan tình trạng bài tập lớn</div>
                        </div>

                        <div class="stats-grid">
                            <div class="stat-card primary">
                                <h3><?= $my_total ?></h3>
                                <p> Tổng BTL</p>
                            </div>
                            <div class="stat-card">
                                <h3><?= number_format($my_avg, 2) ?></h3>
                                <p> Điểm trung bình</p>
                            </div>
                            <div class="stat-card warning">
                                <h3><?= $my_doing ?></h3>
                                <p> Đang thực hiện</p>
                            </div>
                            <div class="stat-card success">
                                <h3><?= $my_done ?></h3>
                                <p> Hoàn thành</p>
                            </div>
                        </div>

                        <div class="chart-container">
                            <canvas id="chartTrangThaiSV"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Hàng 2: Quick actions + BTL gần đây -->
                <div class="dashboard-grid">
                    <!-- Quick actions -->
                    <div class="card col-4">
                        <div class="card-header">
                            <div class="card-title">🔗 Chức năng nhanh</div>
                            <div class="card-subtitle">Các mục bạn hay dùng</div>
                        </div>
                        <div style="padding:12px; display:flex; flex-direction:column; gap:8px;">
                            <a class="btn btn-primary" href="btl_dangky.php"> Đăng ký BTL</a>
                            <a class="btn btn-secondary" href="btl_cua_toi.php"> BTL của tôi</a>
                            <hr style="border:none;border-top:1px solid #e5e7eb; margin:8px 0;">
                            <a class="btn btn-ghost" href="nhom_quanly.php"> Nhóm & thành viên</a>
                            <a class="btn btn-ghost" href="nhom_phancong.php"> Phân công công việc</a>
                            <a class="btn btn-ghost" href="nhom_tiendo.php"> Tiến độ nhóm</a>
                            <a class="btn btn-ghost" href="nhom_nopbai.php"> Nộp bài nhóm</a>
                        </div>
                    </div>

                    <!-- Recent BTL -->
                    <div class="card col-8">
                        <div class="card-header">
                            <div class="card-title"> BTL gần đây</div>
                            <div class="card-subtitle">5 bài tập gần nhất của bạn</div>
                        </div>

                        <div class="tasks-list">
                            <?php
                            if ($recent && $recent->num_rows > 0) {
                                while ($r = $recent->fetch_assoc()) {
                                    $gv = trim(($r['gv_hodem'] ?? '').' '.($r['gv_ten'] ?? ''));
                                    $statusClass = 'info';
                                    if ($r['trangthai'] === 'Hoàn thành') $statusClass = 'success';
                                    elseif ($r['trangthai'] === 'Đang thực hiện') $statusClass = 'warning';
                                    
                                    echo '<div class="task-item">
                                            <div class="task-main">
                                                <div class="task-title">'.htmlspecialchars($r['tendetai']).'</div>
                                                <div class="task-desc">
                                                     '.htmlspecialchars($r['tenmon']).
                                                    ($gv ? '  '.htmlspecialchars($gv) : '').
                                                    ($r['diemso'] ? '  '.htmlspecialchars($r['diemso']).' điểm' : '').
                                                    ($r['ngaynop'] ? '  '.htmlspecialchars($r['ngaynop']) : '').
                                                '</div>
                                            </div>
                                            <span class="badge badge-'.$statusClass.'">'.htmlspecialchars($r['trangthai'] ?: 'Chưa rõ').'</span>
                                          </div>';
                                }
                                echo '<div style="padding:8px 12px 12px;font-size:13px;">
                                        <a href="btl_cua_toi.php" class="link">Xem chi tiết tất cả BTL →</a>
                                      </div>';
                            } else {
                                echo '<div class="empty-state">
                                        <div class="empty-state-icon">🎡</div>
                                        <p>Chưa có BTL nào. Hãy đăng ký đề tài để bắt đầu!</p>
                                      </div>';
                            }
                            ?>
                        </div>
                    </div>
                </div>

            <?php endif; ?>
        </div>
    </div>
</div>

<script>
<?php if ($sv): ?>
const labels = ['Đang thực hiện','Hoàn thành','Chưa hoàn thành'];
const dataVals = [<?= (int)$my_doing ?>, <?= (int)$my_done ?>, <?= (int)$my_notdone ?>];
const colors = ['#fbbf24', '#34d399', '#f87171'];

const ctx = document.getElementById('chartTrangThaiSV').getContext('2d');
new Chart(ctx, {
  type: 'doughnut',
  data: {
    labels: labels,
    datasets: [{
      data: dataVals,
      backgroundColor: colors,
      borderWidth: 0
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
      legend: { 
        position: 'bottom',
        labels: {
          padding: 15,
          font: { size: 12 }
        }
      }
    },
    cutout: '65%'
  }
});
<?php endif; ?>
</script>

<?php
$conn->close();
?>
</body>
</html>
