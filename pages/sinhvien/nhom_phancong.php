<?php
// pages/sinhvien/nhom_phancong.php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';

// Chỉ cho phép sinh viên đăng nhập
require_sv();

$masv       = $_SESSION['masv'] ?? null;
$hoten_tk   = $_SESSION['hoten'] ?? $_SESSION['username'] ?? '';
$isLeaderSS = (bool)($_SESSION['is_leader'] ?? false);

if (!$masv) {
    echo "<p>Không xác định được mã sinh viên trong phiên đăng nhập.</p>";
    exit;
}

$msg   = '';
$error = '';

// manhom được truyền từ BTL_cuatoi: nhom_phancong.php?manhom=...&madetai=...
$manhomParam = isset($_GET['manhom']) ? (int)$_GET['manhom'] : 0;

/* =====================================================
   1. XÁC ĐỊNH NHÓM HIỆN TẠI CỦA SINH VIÊN
   ===================================================== */

// Nếu có manhom trên URL, ưu tiên kiểm tra nó trước
if ($manhomParam > 0) {
    $sqlNhomOfSv = "
      SELECT nt.manhom, nt.is_leader,
             nb.ten_nhom, nb.madetai, d.tendetai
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

// Nếu không tìm được nhóm theo manhomParam → lấy nhóm đầu tiên của SV
if (!$nhom) {
    $sqlNhomFirst = "
      SELECT nt.manhom, nt.is_leader,
             nb.ten_nhom, nb.madetai, d.tendetai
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
// CHỈ CẦN 1 TRONG 2 (DB hoặc session) là leader
$isLeader    = $isLeaderDB || $isLeaderSS;

/* =====================================================
   2. LẤY THÀNH VIÊN NHÓM
   ===================================================== */

$members   = [];
$memberIds = []; // để check nhanh assignee có thuộc nhóm không

if ($manhom) {
    $sqlMembers = "
      SELECT nt.masv, nt.is_leader,
             sv.hodem, sv.ten, sv.email, sv.malop
      FROM t_nhom_thanhvien nt
      JOIN t_sinhvien sv ON nt.masv = sv.masv
      WHERE nt.manhom = ?
      ORDER BY nt.is_leader DESC, sv.ten
    ";
    $stmt = $conn->prepare($sqlMembers);
    $stmt->bind_param("i", $manhom);
    $stmt->execute();
    $rsMb = $stmt->get_result();
    while ($r = $rsMb->fetch_assoc()) {
        $members[] = $r;
        $memberIds[$r['masv']] = true;
    }
    $stmt->close();
}
/* =====================================================
   2.5. LẤY DANH SÁCH THÀNH VIÊN ĐÃ ĐƯỢC GIAO TASK (để ẩn khỏi select)
   ===================================================== */
$assignedInGroup = []; // [masv => true]

if ($manhom) {
    $stmtA = $conn->prepare("
        SELECT DISTINCT masv
        FROM t_nhom_task
        WHERE manhom = ? AND masv IS NOT NULL
    ");
    $stmtA->bind_param("i", $manhom);
    $stmtA->execute();
    $rsA = $stmtA->get_result();
    while ($a = $rsA->fetch_assoc()) {
        $assignedInGroup[$a['masv']] = true;
    }
    $stmtA->close();
}

/* =====================================================
   3. XỬ LÝ FORM (THÊM TASK / CẬP NHẬT TRẠNG THÁI)
   Bảng: t_nhom_task
   ===================================================== */

$allowedStatus = ['Chưa làm', 'Đang làm', 'Hoàn thành'];

if ($manhom && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // --- Nhóm trưởng thêm task ---
    if ($action === 'add_task' && $isLeader) {
        $title    = trim($_POST['title'] ?? '');
        $desc     = trim($_POST['description'] ?? '');
        $assignee = trim($_POST['assignee'] ?? '');
        $deadline = trim($_POST['deadline'] ?? '');

        if ($title === '') {
            $error = "Vui lòng nhập tiêu đề công việc.";
        } else {
            // Xử lý assignee: cho phép null, nhưng nếu có thì phải là thành viên nhóm
            $assignee_val = $assignee !== '' ? $assignee : null;
            if ($assignee_val !== null && !isset($memberIds[$assignee_val])) {
                $error = "Sinh viên được giao việc phải thuộc nhóm BTL này.";
            } else {
                // Deadline có thể null
                $deadline_val = $deadline !== '' ? $deadline : null;

                $sqlInsert = "
                  INSERT INTO t_nhom_task (manhom, masv, title, description, deadline, status, created_at)
                  VALUES (?, ?, ?, ?, ?, 'Chưa làm', NOW())
                ";
                $stmt = $conn->prepare($sqlInsert);
                // cho phép masv & deadline null
                $stmt->bind_param(
                    "issss",
                    $manhom,
                    $assignee_val,
                    $title,
                    $desc,
                    $deadline_val
                );

                if ($stmt->execute()) {
                    $msg = "Đã tạo công việc mới cho nhóm.";
                } else {
                    $error = "Lỗi khi tạo công việc: " . $stmt->error;
                }
                $stmt->close();
            }
        }
    }

    // --- Thành viên / Nhóm trưởng cập nhật trạng thái ---
    if ($action === 'update_status') {
        $taskId    = (int)($_POST['task_id'] ?? 0);
        $newStatus = trim($_POST['status'] ?? '');

        if ($taskId <= 0 || !in_array($newStatus, $allowedStatus, true)) {
            $error = "Dữ liệu không hợp lệ khi cập nhật trạng thái.";
        } else {
            // check task thuộc nhóm
            $sqlCheckTask = "
              SELECT id, manhom, masv
              FROM t_nhom_task
              WHERE id = ? AND manhom = ?
              LIMIT 1
            ";
            $stmt = $conn->prepare($sqlCheckTask);
            $stmt->bind_param("ii", $taskId, $manhom);
            $stmt->execute();
            $resTask = $stmt->get_result();
            $task = $resTask->fetch_assoc();
            $stmt->close();

            if (!$task) {
                $error = "Không tìm thấy công việc trong nhóm.";
            } else {
                $ownerMasv = $task['masv'] ?? null;

                // Nhóm trưởng hoặc chính người được giao mới được sửa
                if ($isLeader || ($ownerMasv !== null && $ownerMasv === $masv)) {
                    $sqlUpd = "UPDATE t_nhom_task SET status = ? WHERE id = ?";
                    $stmt = $conn->prepare($sqlUpd);
                    $stmt->bind_param("si", $newStatus, $taskId);
                    if ($stmt->execute()) {
                        $msg = "Đã cập nhật trạng thái công việc.";
                    } else {
                        $error = "Không thể cập nhật trạng thái: " . $stmt->error;
                    }
                    $stmt->close();
                } else {
                    $error = "Bạn không có quyền cập nhật công việc này.";
                }
            }
        }
    }
}

/* =====================================================
   4. LẤY DANH SÁCH TASK
   ===================================================== */

$onlyMine = isset($_GET['my']) && $_GET['my'] === '1';

$tasks = [];
if ($manhom) {
    $baseSql = "
      SELECT t.id, t.title, t.description, t.deadline, t.status,
             t.masv,
             sv.hodem, sv.ten
      FROM t_nhom_task t
      LEFT JOIN t_sinhvien sv ON t.masv = sv.masv
      WHERE t.manhom = ?
    ";

    if ($onlyMine) {
        // Chỉ task giao cho mình hoặc chưa giao ai (cho dễ theo dõi)
        $baseSql .= " AND (t.masv = ? OR t.masv IS NULL)";
        $baseSql .= " ORDER BY (t.deadline IS NULL), t.deadline ASC, t.id DESC";

        $stmt = $conn->prepare($baseSql);
        $stmt->bind_param("is", $manhom, $masv);
    } else {
        $baseSql .= " ORDER BY (t.deadline IS NULL), t.deadline ASC, t.id DESC";

        $stmt = $conn->prepare($baseSql);
        $stmt->bind_param("i", $manhom);
    }

    $stmt->execute();
    $rsTasks = $stmt->get_result();
    while ($r = $rsTasks->fetch_assoc()) {
        $tasks[] = $r;
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Phân công công việc - Nhóm BTL</title>
  <link rel="stylesheet" href="../../public/css/style.css">
  <link rel="stylesheet" href="../../public/css/home.css">
</head>
<body>
<div class="layout">
  <?php include_once __DIR__ . '/../sinhvien/sidebarr.php'; ?>

  <div class="main-content">
    <div class="topbar">
      <div class="topbar-content">
        <div class="topbar-left">
          <h1> Phân công công việc nhóm BTL</h1>
          <p style="font-size:13px;color:#666;margin-top:4px;">
            Tài khoản: <strong><?= htmlspecialchars($hoten_tk) ?></strong> (<?= htmlspecialchars($masv) ?>)
            <?php if ($isLeader): ?>
              • Vai trò: <span class="badge badge-success">Nhóm trưởng</span>
            <?php else: ?>
              • Vai trò: <span class="badge badge-info">Thành viên</span>
            <?php endif; ?>
          </p>
        </div>
      </div>
    </div>

    <div class="container">

      <?php if (!empty($msg)): ?>
        <div class="alert" style="margin-bottom:10px;">
          <div class="alert-icon">✅</div>
          <div class="alert-content">
            <p><?= htmlspecialchars($msg) ?></p>
          </div>
        </div>
      <?php endif; ?>

      <?php if (!empty($error)): ?>
        <div class="alert" style="background:#fdecea;border-color:#f5c2c7;margin-bottom:10px;">
          <div class="alert-icon">⚠️</div>
          <div class="alert-content">
            <p><?= htmlspecialchars($error) ?></p>
          </div>
        </div>
      <?php endif; ?>

      <?php if (!$manhom): ?>
        <div class="card col-12">
          <div class="card-header">
            <div class="card-title">Bạn chưa thuộc nhóm BTL nào</div>
            <div class="card-subtitle">
              Hãy liên hệ giảng viên hoặc nhóm trưởng của bạn để được thêm vào nhóm.
            </div>
          </div>
          <div class="empty-state">
            <div class="empty-state-icon">📭</div>
            <p>Không thể phân công công việc khi chưa có nhóm.</p>
          </div>
        </div>
      <?php else: ?>

        <div class="dashboard-grid">

          <!-- Cột trái: Thông tin nhóm + Form tạo task -->
          <div class="card col-4">
            <div class="card-header">
              <div class="card-title">Thông tin nhóm</div>
              <div class="card-subtitle">
                Mã nhóm: #<?= htmlspecialchars($manhom) ?>
              </div>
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
              </table>
            </div>

            <?php if ($isLeader): ?>
            <div style="padding:12px; border-top:1px solid #eee;">
              <h4 style="margin-bottom:6px;font-size:14px;">Tạo công việc mới</h4>
              <form method="post" style="display:flex;flex-direction:column;gap:8px;">
                <input type="hidden" name="action" value="add_task">

                <div>
                  <label style="display:block;font-size:13px;margin-bottom:2px;">Tiêu đề công việc</label>
                  <input type="text" name="title" required
                         placeholder="VD: Thiết kế CSDL, Code module đăng nhập..."
                         style="width:100%;padding:6px 8px;border-radius:6px;border:1px solid #ddd;">
                </div>

                <div>
                  <label style="display:block;font-size:13px;margin-bottom:2px;">Giao cho</label>
                  <select name="assignee"
                          style="width:100%;padding:6px 8px;border-radius:6px;border:1px solid #ddd;">
                    <option value="">-- Chưa gán ai --</option>
                    <?php foreach ($members as $mb): ?>
  <?php
    $mbMasv = $mb['masv'];
    if (isset($assignedInGroup[$mbMasv])) continue; 
  ?>
  <option value="<?= htmlspecialchars($mbMasv) ?>">
    <?= htmlspecialchars($mbMasv.' - '.trim($mb['hodem'].' '.$mb['ten'])) ?>
    <?= (int)$mb['is_leader'] === 1 ? ' (Nhóm trưởng)' : '' ?>
  </option>
<?php endforeach; ?>

                  </select>
                </div>

                <div>
    <label style="display:block;font-size:13px;margin-bottom:2px;">Deadline (dự kiến)</label>
    <input type="date" name="deadline" style="width:100%;padding:6px 8px;border-radius:6px;border:1px solid #ddd;">
</div>

                <div>
                  <label style="display:block;font-size:13px;margin-bottom:2px;">Mô tả chi tiết</label>
                  <textarea name="description" rows="3"
                            placeholder="Mô tả nội dung công việc, tài liệu tham khảo, yêu cầu cụ thể..."
                            style="width:100%;padding:6px 8px;border-radius:6px;border:1px solid #ddd;resize:vertical;"></textarea>
                </div>

                <button type="submit" class="btn btn-primary btn-sm" style="margin-top:4px;">
                  ➕ Thêm công việc
                </button>
              </form>
            </div>
            <?php else: ?>
              <div style="padding:10px 12px;border-top:1px solid #eee;font-size:12px;color:#777;">
                Chỉ Nhóm trưởng mới có thể tạo công việc mới cho nhóm.
                Bạn có thể cập nhật trạng thái những task được giao cho mình.
              </div>
            <?php endif; ?>
          </div>

          <!-- Cột phải: Danh sách task -->
          <div class="card col-8">
            <div class="card-header">
              <div>
                <div class="card-title">Danh sách công việc</div>
                <div class="card-subtitle">
                  Các task trong nhóm BTL này. Bạn có thể lọc chỉ những công việc liên quan đến mình.
                </div>
              </div>
              <div style="display:flex;gap:6px;align-items:center;">
                <a href="nhom_phancong.php?manhom=<?= (int)$manhom ?>"
                   class="btn-chip <?= !$onlyMine ? 'active' : '' ?>">Tất cả</a>
                <a href="nhom_phancong.php?manhom=<?= (int)$manhom ?>&my=1"
                   class="btn-chip <?= $onlyMine ? 'active' : '' ?>">Của tôi</a>
              </div>
            </div>

            <div style="overflow-x:auto;">
              <table class="data-table">
                <thead>
                  <tr>
                    <th style="width:40px;">#</th>
                    <th>Công việc</th>
                    <th style="width:130px;">Giao cho</th>
                    <th style="width:110px;">Deadline</th>
                    <th style="width:140px;">Trạng thái</th>
                    <th style="width:130px;text-align:center;">Cập nhật</th>
                  </tr>
                </thead>
                <tbody>
                <?php if (count($tasks) === 0): ?>
                  <tr>
                    <td colspan="6" class="empty-state">
                      <div class="empty-state-icon">📭</div>
                      <p>Chưa có công việc nào trong nhóm.</p>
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
                      if ($t['status'] === 'Hoàn thành') $statusClass = 'success';
                      elseif ($t['status'] === 'Đang làm') $statusClass = 'warning';

                      // Nhóm trưởng hoặc chính người được giao mới có quyền cập nhật
                      $canUpdate = $isLeader || ($t['masv'] !== null && $t['masv'] === $masv);
                  ?>
                  <tr>
                    <td><?= $i++ ?></td>
                    <td>
                      <div style="font-weight:600; font-size:13px;">
                        <?= htmlspecialchars($t['title']) ?>
                      </div>
                      <?php if (!empty($t['description'])): ?>
                        <div style="font-size:12px;color:#666;margin-top:2px;">
                          <?= nl2br(htmlspecialchars($t['description'])) ?>
                        </div>
                      <?php endif; ?>
                    </td>
                    <td><?= $ownerLabel ?></td>
                    <td><?= htmlspecialchars($t['deadline'] ?: '-') ?></td>
                    <td>
                      <span class="badge badge-<?= $statusClass ?>">
                        <?= htmlspecialchars($t['status']) ?>
                      </span>
                    </td>
                    <td style="text-align:center;">
                      <?php if ($canUpdate): ?>
                      <form method="post" style="display:inline-flex;gap:4px;align-items:center;justify-content:center;">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="task_id" value="<?= (int)$t['id'] ?>">
                        <select name="status"
                                style="font-size:12px;padding:3px 4px;border-radius:4px;border:1px solid #ddd;">
                          <?php foreach ($allowedStatus as $st): ?>
                            <option value="<?= htmlspecialchars($st) ?>"
                              <?= $st === $t['status'] ? 'selected' : '' ?>>
                              <?= htmlspecialchars($st) ?>
                            </option>
                          <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-secondary btn-sm">Lưu</button>
                      </form>
                      <?php else: ?>
                        <span style="font-size:12px;color:#999;">Không thể sửa</span>
                      <?php endif; ?>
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
