<?php
// pages/sinhvien/nhom_tiendo.php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';

// Chỉ cho phép sinh viên (dùng helper chung)
require_sv();

$masv       = $_SESSION['masv'] ?? null;
$hoten_tk   = $_SESSION['hoten'] ?? $_SESSION['username'] ?? '';
$isLeaderSS = (bool)($_SESSION['is_leader'] ?? false);

if (!$masv) {
    echo "<p>Không xác định được mã sinh viên trong phiên đăng nhập.</p>";
    exit;
}


$manhomParam = isset($_GET['manhom']) ? (int)$_GET['manhom'] : 0;


if ($manhomParam > 0) {
    $sqlNhomOfSv = "
      SELECT nt.manhom, nt.is_leader,
             nb.ten_nhom, nb.madetai,
             d.tendetai
      FROM t_nhom_thanhvien nt
      JOIN t_nhom_btl nb ON nt.manhom = nb.manhom
      LEFT JOIN t_detai d ON nb.madetai = d.madetai
      WHERE nt.masv = ? AND nt.manhom = ?
      LIMIT 1
    ";
    $stmt = $conn->prepare($sqlNhomOfSv);
    $stmt->bind_param("si", $masv, $manhomParam);
    $stmt->execute();
    $resNhom = $stmt->get_result();
    $nhom = $resNhom->fetch_assoc();
    $stmt->close();
} else {
    $nhom = null;
}

// Nếu không có/không đúng manhom → fallback lấy nhóm đầu tiên của sinh viên
if (!$nhom) {
    $sqlNhomFirst = "
      SELECT nt.manhom, nt.is_leader,
             nb.ten_nhom, nb.madetai,
             d.tendetai
      FROM t_nhom_thanhvien nt
      JOIN t_nhom_btl nb ON nt.manhom = nb.manhom
      LEFT JOIN t_detai d ON nb.madetai = d.madetai
      WHERE nt.masv = ?
      ORDER BY nb.manhom
      LIMIT 1
    ";
    $stmt = $conn->prepare($sqlNhomFirst);
    $stmt->bind_param("s", $masv);
    $stmt->execute();
    $resNhom = $stmt->get_result();
    $nhom = $resNhom->fetch_assoc();
    $stmt->close();
}

$manhom      = $nhom['manhom'] ?? null;
$isLeaderDB  = $nhom ? ((int)$nhom['is_leader'] === 1) : false;

$isLeader    = $isLeaderDB || $isLeaderSS;



$members = [];
if ($manhom) {
    $sqlMembers = "
      SELECT nt.masv, nt.is_leader,
             sv.hodem, sv.ten, sv.malop, sv.email
      FROM t_nhom_thanhvien nt
      JOIN t_sinhvien sv ON nt.masv = sv.masv
      WHERE nt.manhom = ?
      ORDER BY nt.is_leader DESC, sv.ten
    ";
    $stmt = $conn->prepare($sqlMembers);
    $stmt->bind_param("i", $manhom);
    $stmt->execute();
    $rsMb = $stmt->get_result();
    if ($rsMb) {
        while ($r = $rsMb->fetch_assoc()) {
            $members[] = $r;
        }
    }
    $stmt->close();
}



$tasks = [];
$totalTasks       = 0;
$doingTasks       = 0;
$doneTasks        = 0;
$notStartedTasks  = 0;

if ($manhom) {
    $sqlTasks = "
      SELECT t.id, t.title, t.description, t.deadline, t.status,
             t.masv,
             sv.hodem, sv.ten
      FROM t_nhom_task t
      LEFT JOIN t_sinhvien sv ON t.masv = sv.masv
      WHERE t.manhom = ?
      ORDER BY 
        (t.deadline IS NULL),
        t.deadline ASC,
        t.id DESC
    ";
    $stmt = $conn->prepare($sqlTasks);
    $stmt->bind_param("i", $manhom);
    $stmt->execute();
    $rsTasks = $stmt->get_result();
    if ($rsTasks) {
        while ($r = $rsTasks->fetch_assoc()) {
            $tasks[] = $r;
            $totalTasks++;
            $st = $r['status'] ?? 'Chưa làm';
            if ($st === 'Hoàn thành')      $doneTasks++;
            elseif ($st === 'Đang làm')    $doingTasks++;
            else                           $notStartedTasks++;
        }
    }
    $stmt->close();
}


$percentDone = 0;
if ($totalTasks > 0) {
    $percentDone = round($doneTasks * 100 / $totalTasks);
}



$memberProgress = []; 

foreach ($members as $mb) {
    $key = $mb['masv'];
    $memberProgress[$key] = [
        'masv'  => $mb['masv'],
        'name'  => trim(($mb['hodem'] ?? '') . ' ' . ($mb['ten'] ?? '')),
        'total' => 0,
        'done'  => 0,
    ];
}

foreach ($tasks as $t) {
    $ownerMasv = $t['masv'] ?? null;
    if ($ownerMasv && isset($memberProgress[$ownerMasv])) {
        $memberProgress[$ownerMasv]['total']++;
        if (($t['status'] ?? '') === 'Hoàn thành') {
            $memberProgress[$ownerMasv]['done']++;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Tiến độ nhóm BTL</title>
  <link rel="stylesheet" href="../../public/css/style.css">
  <link rel="stylesheet" href="../../public/css/home.css">
  <style>
    .progress-wrapper {
        width: 100%;
        background: #e5e7eb;
        border-radius: 999px;
        overflow: hidden;
        height: 10px;
        margin-top: 4px;
    }
    .progress-bar-inner {
        height: 10px;
        border-radius: 999px;
        background: linear-gradient(90deg, #22c55e, #3b82f6);
        transition: width 0.3s ease;
    }
    .progress-bar-warning {
        background: linear-gradient(90deg, #f97316, #facc15);
    }
    .progress-label {
        font-size: 11px;
        color: #4b5563;
        margin-top: 2px;
    }
  </style>
</head>
<body>
<div class="layout">
  <?php include_once __DIR__ . '/../sinhvien/sidebarr.php'; ?>

  <div class="main-content">
    <div class="topbar">
      <div class="topbar-content">
        <div class="topbar-left">
          <h1> Tiến độ nhóm BTL</h1>
          <p style="font-size:13px;color:#666;margin-top:4px;">
            Tài khoản:
            <strong><?= htmlspecialchars($hoten_tk) ?></strong>
            (<?= htmlspecialchars($masv) ?>)
            <?php if ($isLeader): ?>
              • Vai trò: <span class="badge badge-success">Nhóm trưởng</span>
            <?php else: ?>
              • Vai trò: <span class="badge badge-info">Thành viên nhóm</span>
            <?php endif; ?>
          </p>
        </div>
      </div>
    </div>

    <div class="container">

      <?php if (!$manhom): ?>
        <div class="card col-12">
          <div class="card-header">
            <div class="card-title">Bạn chưa thuộc nhóm BTL nào</div>
            <div class="card-subtitle">
              Hãy liên hệ giảng viên hoặc nhóm trưởng để được thêm vào nhóm trước khi theo dõi tiến độ.
            </div>
          </div>
          <div class="empty-state">
            <div class="empty-state-icon">📭</div>
            <p>Không có dữ liệu tiến độ khi chưa có nhóm.</p>
          </div>
        </div>

      <?php else: ?>

        <!-- Hàng 1: Thông tin nhóm + Tổng quan tiến độ -->
        <div class="dashboard-grid">
          <!-- Thông tin nhóm -->
          <div class="card col-4">
            <div class="card-header">
              <div class="card-title">Thông tin nhóm</div>
              <div class="card-subtitle">Mã nhóm: #<?= htmlspecialchars($manhom) ?></div>
            </div>
            <div style="padding:12px;">
              <table style="font-size:13px;width:100%;">
                <tr>
                  <td style="padding:4px 0;">Tên nhóm</td>
                  <td><strong><?= htmlspecialchars($nhom['ten_nhom'] ?? ('Nhóm '.$manhom)) ?></strong></td>
                </tr>
                <tr>
                  <td style="padding:4px 0;">Đề tài</td>
                  <td><?= htmlspecialchars($nhom['tendetai'] ?? 'Chưa gán đề tài') ?></td>
                </tr>
                <tr>
                  <td style="padding:4px 0;">Số thành viên</td>
                  <td><?= count($members) ?></td>
                </tr>
                <tr>
                  <td style="padding:4px 0;">Tổng số task</td>
                  <td><?= $totalTasks ?></td>
                </tr>
              </table>
            </div>
          </div>

          <!-- Tổng quan tiến độ -->
          <div class="card col-8">
            <div class="card-header">
              <div class="card-title">Tổng quan tiến độ nhóm</div>
              <div class="card-subtitle">Tự động tính từ trạng thái các công việc trong nhóm</div>
            </div>

            <div class="stats-grid">
              <div class="stat-card primary">
                <h3><?= $totalTasks ?></h3>
                <p> Tổng công việc</p>
              </div>
              <div class="stat-card success">
                <h3><?= $doneTasks ?></h3>
                <p> Hoàn thành</p>
              </div>
              <div class="stat-card warning">
                <h3><?= $doingTasks ?></h3>
                <p> Đang làm</p>
              </div>
              <div class="stat-card">
                <h3><?= $notStartedTasks ?></h3>
                <p> Chưa bắt đầu</p>
              </div>
            </div>

            <div style="margin-top:16px;padding:0 12px 12px;">
              <p style="font-size:13px;margin-bottom:4px;">
                Tiến độ hoàn thành ước tính:
                <strong><?= $percentDone ?>%</strong>
              </p>
              <div class="progress-wrapper">
                <div class="progress-bar-inner" style="width: <?= $percentDone ?>%;"></div>
              </div>
              <div class="progress-label">
                <span>0%</span>
                <span style="float:right;">100%</span>
              </div>
              <p style="font-size:12px;color:#6b7280;margin-top:6px;">
                (*) Tính theo: <b>% task ở trạng thái "Hoàn thành"</b> trên tổng số task của nhóm.
              </p>
            </div>
          </div>
        </div>

        <!-- Hàng 2: Tiến độ theo từng thành viên -->
        <div class="dashboard-grid">
          <div class="card col-12">
            <div class="card-header">
              <div class="card-title">Tiến độ theo từng thành viên</div>
              <div class="card-subtitle">
                Mỗi thành viên được tính theo số lượng công việc được giao và đã hoàn thành.
              </div>
            </div>

            <div style="overflow-x:auto;">
              <table class="data-table">
                <thead>
                  <tr>
                    <th style="width:40px;">#</th>
                    <th>Mã SV</th>
                    <th>Họ tên</th>
                    <th>Lớp</th>
                    <th style="width:80px;">Tổng task</th>
                    <th style="width:80px;">Hoàn thành</th>
                    <th style="width:220px;">Tiến độ</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($memberProgress)): ?>
                    <tr>
                      <td colspan="7" class="empty-state">
                        <div class="empty-state-icon">📭</div>
                        <p>Nhóm chưa có thành viên hoặc chưa có phân công công việc.</p>
                      </td>
                    </tr>
                  <?php else: ?>
                    <?php
                    $i = 1;
                    foreach ($members as $mb):
                      $mp = $memberProgress[$mb['masv']] ?? null;
                      $totalMb   = $mp['total'] ?? 0;
                      $doneMb    = $mp['done'] ?? 0;
                      $percentMb = ($totalMb > 0) ? round($doneMb * 100 / $totalMb) : 0;
                    ?>
                      <tr>
                        <td><?= $i++ ?></td>
                        <td><?= htmlspecialchars($mb['masv']) ?></td>
                        <td>
                          <?= htmlspecialchars(trim(($mb['hodem'] ?? '').' '.($mb['ten'] ?? ''))) ?>
                          <?php if ((int)$mb['is_leader'] === 1): ?>
                            <span class="badge badge-success" style="margin-left:4px;">Nhóm trưởng</span>
                          <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($mb['malop'] ?? '') ?></td>
                        <td><?= $totalMb ?></td>
                        <td><?= $doneMb ?></td>
                        <td>
                          <div class="progress-wrapper">
                            <div class="progress-bar-inner <?= $percentMb < 100 ? 'progress-bar-warning' : '' ?>"
                                 style="width: <?= $percentMb ?>%;"></div>
                          </div>
                          <div class="progress-label">
                            <?= $percentMb ?>%
                            <?php if ($totalMb === 0): ?>
                              (Chưa được giao task)
                            <?php endif; ?>
                          </div>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Hàng 3: Danh sách chi tiết công việc -->
        <div class="dashboard-grid">
          <div class="card col-12">
            <div class="card-header">
              <div class="card-title">Chi tiết công việc trong nhóm</div>
              <div class="card-subtitle">
                Danh sách tất cả task để cả nhóm nắm được tình hình chung.
              </div>
            </div>

            <div style="overflow-x:auto;">
              <table class="data-table">
                <thead>
                  <tr>
                    <th style="width:40px;">#</th>
                    <th>Công việc</th>
                    <th style="width:150px;">Giao cho</th>
                    <th style="width:110px;">Deadline</th>
                    <th style="width:130px;">Trạng thái</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($tasks)): ?>
                    <tr>
                      <td colspan="5" class="empty-state">
                        <div class="empty-state-icon">📭</div>
                        <p>Nhóm chưa có công việc nào.</p>
                      </td>
                    </tr>
                  <?php else: ?>
                    <?php
                    $i = 1;
                    foreach ($tasks as $t):
                      $ownerName = $t['masv']
                          ? trim(($t['hodem'] ?? '').' '.($t['ten'] ?? ''))
                          : 'Chưa gán';
                      $ownerLabel = $t['masv']
                          ? htmlspecialchars($t['masv'].' - '.$ownerName)
                          : 'Chưa gán';

                      $statusClass = 'info';
                      if ($t['status'] === 'Hoàn thành')      $statusClass = 'success';
                      elseif ($t['status'] === 'Đang làm')    $statusClass = 'warning';
                    ?>
                      <tr>
                        <td><?= $i++ ?></td>
                        <td>
                          <div style="font-weight:600;font-size:13px;">
                            <?= htmlspecialchars($t['title']) ?>
                          </div>
                          <?php if (!empty($t['description'])): ?>
                            <div style="font-size:12px;color:#6b7280;margin-top:2px;">
                              <?= nl2br(htmlspecialchars($t['description'])) ?>
                            </div>
                          <?php endif; ?>
                        </td>
                        <td><?= $ownerLabel ?></td>
                        <td><?= htmlspecialchars($t['deadline'] ?: '-') ?></td>
                        <td>
                          <span class="badge badge-<?= $statusClass ?>">
                            <?= htmlspecialchars($t['status'] ?? 'Chưa làm') ?>
                          </span>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

      <?php endif; ?>

    </div>
  </div>
</div>

<?php
$conn->close();
?>
</body>
</html>
