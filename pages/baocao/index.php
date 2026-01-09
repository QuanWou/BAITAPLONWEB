<?php
// pages/baocao/index.php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';
include_once __DIR__ . '/../../includes/header.php';

$hoten = $_SESSION['hoten'] ?? $_SESSION['username'] ?? 'Người dùng';

// ===== LỌC DỮ LIỆU =====
$mamon = isset($_GET['mamon']) ? trim($_GET['mamon']) : '';
$malop = isset($_GET['malop']) ? trim($_GET['malop']) : '';

// Danh sách môn + lớp
$dsMon = $conn->query("SELECT mamon, tenmon FROM t_monhoc ORDER BY tenmon");
$dsLop = $conn->query("SELECT malop, tenlop FROM t_lop ORDER BY tenlop");

// Điều kiện lọc
$where = [];
if ($mamon !== '') $where[] = "mh.mamon = '" . $conn->real_escape_string($mamon) . "'";
if ($malop !== '') $where[] = "l.malop = '" . $conn->real_escape_string($malop) . "'";
$whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Truy vấn danh sách
$sql = "SELECT mh.mamon, mh.tenmon,
               l.malop, l.tenlop,
               sv.masv, sv.hodem, sv.ten,
               d.tendetai,
               t.diemso, t.trangthai
        FROM t_thuchien_btl t
        JOIN t_sinhvien sv ON t.masv = sv.masv
        JOIN t_detai d ON t.madetai = d.madetai
        JOIN t_monhoc mh ON d.mamon = mh.mamon
        LEFT JOIN t_lop l ON sv.malop = l.malop
        $whereSql
        ORDER BY mh.mamon, l.malop, sv.masv";

$rs = $conn->query($sql);

// ===== THỐNG KÊ =====
$summary = null;
$rows = [];
if ($rs && $rs->num_rows > 0) {
    $rs->data_seek(0);
    $count = 0; $sum = 0; $countScore = 0;
    $countCompleted = 0; $countInProgress = 0;
    
    while ($r = $rs->fetch_assoc()) {
        $count++;
        if (!empty($r['diemso'])) {
            $sum += (float)$r['diemso'];
            $countScore++;
        }
        if ($r['trangthai'] === 'Hoàn thành') $countCompleted++;
        elseif ($r['trangthai'] === 'Đang thực hiện') $countInProgress++;
        $rows[] = $r;
    }
    $summary = [
        'count' => $count,
        'avg' => $countScore > 0 ? round($sum / $countScore, 2) : 0,
        'countScore' => $countScore,
        'countCompleted' => $countCompleted,
        'countInProgress' => $countInProgress
    ];
}
?>
<div class="app-layout">
    <?php $current = 'baocao'; include __DIR__ . '/../../includes/sidebar.php'; ?>

    <section class="main">
        <div class="topbar">
            <div class="topbar-left">
  <button type="button" class="menu-btn" id="sidebarToggle" aria-label="Thu/Mở sidebar">
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
      <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
    </svg>
  </button>

  <div class="topbar-title">
    <h1>Báo cáo BTL</h1>
    <span>Thống kê sinh viên, nhóm thực hiện, trạng thái và điểm số</span>
  </div>
</div>
            <div class="topbar-right">
                <button class="btn btn-primary" onclick="window.print()">🖨 In báo cáo</button>
                <div class="user-pill">
          <a href="../dashboard/index.php"><div class="user-avatar"><?= strtoupper(substr($hoten, 0, 1)) ?></div></a>
        </div>
            </div>
        </div>

        <div style="padding: 24px;">
            <!-- BỘ LỌC -->
            <div class="card">
                <div class="card-header">
                    <div>
                        <div class="card-title"> Bộ lọc báo cáo</div>
                        <div class="card-sub">Chọn *môn học* và *lớp* để xem báo cáo</div>
                    </div>
                </div>

                <form method="get" class="form-grid">
                    <label>Môn học</label>
                    <select class="input" name="mamon">
                        <option value="">-- Chọn môn --</option>
                        <?php while ($m = $dsMon->fetch_assoc()): ?>
                            <option value="<?= $m['mamon'] ?>" <?= $mamon === $m['mamon'] ? 'selected' : '' ?>>
                                <?= $m['mamon'] ?> — <?= $m['tenmon'] ?>
                            </option>
                        <?php endwhile; ?>
                    </select>

                    <label>Lớp</label>
                    <select class="input" name="malop">
                        <option value="">-- Chọn lớp --</option>
                        <?php while ($l = $dsLop->fetch_assoc()): ?>
                            <option value="<?= $l['malop'] ?>" <?= $malop === $l['malop'] ? 'selected' : '' ?>>
                                <?= $l['malop'] ?> — <?= $l['tenlop'] ?>
                            </option>
                        <?php endwhile; ?>
                    </select>

                    <div class="form-actions">
                        <button class="btn btn-primary" type="submit">Xem</button>
                        <a class="btn btn-ghost" href="index.php">Xóa lọc</a>
                    </div>
                </form>
            </div>

            <!-- HƯỚNG DẪN -->
            <?php if (!$summary): ?>
            <div style="margin-top:20px;padding:20px;border:1px dashed #ccc;border-radius:8px;text-align:center;color:#666;">
                <h3>📌 Chưa có dữ liệu báo cáo</h3>
                <p>Vui lòng chọn <b>môn học</b> và <b>lớp</b> để xem báo cáo cụ thể.</p>
            </div>
            <?php endif; ?>

            <!-- THỐNG KÊ -->
            <?php if ($summary): ?>
            <div class="summary-box" style="display:flex;gap:20px;margin-top:25px;">
                <div class="summary-item"><h3><?= $summary['count'] ?></h3><p>Tổng SV</p></div>
                <div class="summary-item"><h3><?= $summary['countScore'] ?></h3><p>Đã chấm điểm</p></div>
                <div class="summary-item"><h3><?= $summary['avg'] ?></h3><p>Điểm TB</p></div>
                <div class="summary-item"><h3><?= $summary['countCompleted'] ?></h3><p>Hoàn thành</p></div>
                <div class="summary-item"><h3><?= $summary['countInProgress'] ?></h3><p>Đang làm</p></div>
            </div>
            <?php endif; ?>

            <!-- BẢNG DỮ LIỆU -->
            <?php if ($summary && !empty($rows)): ?>
            <div class="card" style="margin-top:25px;">
                <div class="card-header">
                    <div class="card-title"> Chi tiết thực hiện</div>
                </div>

                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th><th>Môn học</th><th>Lớp</th>
                            <th>Mã SV</th><th>Sinh viên</th>
                            <th>Đề tài</th><th>Điểm</th><th>Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
<?php
$i = 1;
foreach ($rows as $r):

    // Xử lý màu điểm
    $scoreColor = '#718096';
    if ($r['diemso'] !== null && $r['diemso'] !== '') {
        $score = (float)$r['diemso'];
        if ($score >= 8) $scoreColor = '#10B981';       // Xuất sắc
        elseif ($score >= 6.5) $scoreColor = '#3B82F6'; // Khá
        elseif ($score >= 5) $scoreColor = '#F59E0B';   // Trung bình
        else $scoreColor = '#EF4444';                  // Yếu
    }

    // Xử lý màu trạng thái
    $badgeClass = 'badge-info';
    if ($r['trangthai'] === 'Hoàn thành') $badgeClass = 'badge-success';
    elseif ($r['trangthai'] === 'Đang thực hiện') $badgeClass = 'badge-warning';
?>
    <tr>
        <td><?= $i++ ?></td>
        <td><?= htmlspecialchars($r['mamon']) ?><br>
            <small style="color:#64748b"><?= htmlspecialchars($r['tenmon']) ?></small>
        </td>
        <td><?= htmlspecialchars($r['tenlop']) ?></td>
        <td><b style="color:#6C5CE7"><?= htmlspecialchars($r['masv']) ?></b></td>
        <td><?= htmlspecialchars(trim($r['hodem'].' '.$r['ten'])) ?></td>
        <td><?= htmlspecialchars($r['tendetai']) ?></td>
        <td style="text-align:center;">
            <?php if ($r['diemso'] !== null && $r['diemso'] !== ''): ?>
                <span style="font-weight:600;color:<?= $scoreColor ?>;">
                    <?= htmlspecialchars($r['diemso']) ?>
                </span>
            <?php else: ?>
                <span style="color:#CBD5E0;">—</span>
            <?php endif; ?>
        </td>
        <td>
            <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($r['trangthai']) ?></span>
        </td>
    </tr>
<?php endforeach; ?>
</tbody>

                </table>
            </div>
            <?php endif; ?>
        </div>
    </section>
</div>
<script src="../../public/js/main.js?v=5"></script>

<?php
$conn->close();
include_once __DIR__ . '/../../includes/footer.php';
?>
