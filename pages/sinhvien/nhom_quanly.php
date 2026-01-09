<?php
// pages/sinhvien/nhom_quanly.php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';

if (($_SESSION['role'] ?? '') !== 'sinhvien') {
  header("Location: ../dashboard/index.php");
  exit;
}

$masv     = $_SESSION['masv'] ?? null;
$hoten_tk = $_SESSION['hoten'] ?? $_SESSION['username'] ?? '';

if (!$masv) {
  echo "<p>Không xác định được mã sinh viên trong phiên đăng nhập.</p>";
  exit;
}


$manhomParam = isset($_GET['manhom']) ? (int)$_GET['manhom'] : 0;
$nhom = null;

if ($manhomParam > 0) {
  $sql = "
    SELECT nt.manhom, nt.is_leader,
           nb.ten_nhom, nb.madetai,
           d.tendetai
    FROM t_nhom_thanhvien nt
    JOIN t_nhom_btl nb ON nt.manhom = nb.manhom
    LEFT JOIN t_detai d ON nb.madetai = d.madetai
    WHERE nt.masv = ? AND nt.manhom = ?
    LIMIT 1
  ";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("si", $masv, $manhomParam);
  $stmt->execute();
  $nhom = $stmt->get_result()->fetch_assoc();
  $stmt->close();
}

if (!$nhom) {
  $sql = "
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
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("s", $masv);
  $stmt->execute();
  $nhom = $stmt->get_result()->fetch_assoc();
  $stmt->close();
}

$manhom     = $nhom['manhom'] ?? null;
$madetai_nh = isset($nhom['madetai']) ? (int)$nhom['madetai'] : 0;

$isLeaderSS = (bool)($_SESSION['is_leader'] ?? false);
$isLeaderDB = $nhom ? ((int)$nhom['is_leader'] === 1) : false;
$isLeader   = $isLeaderDB || $isLeaderSS;


$groupMalop = '';
$groupTenlop = '';

$stmt = $conn->prepare("
  SELECT sv.malop, l.tenlop
  FROM t_sinhvien sv
  LEFT JOIN t_lop l ON sv.malop = l.malop
  WHERE sv.masv = ?
  LIMIT 1
");
$stmt->bind_param("s", $masv);
$stmt->execute();
$rowClass = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($rowClass) {
  $groupMalop  = $rowClass['malop'] ?? '';
  $groupTenlop = $rowClass['tenlop'] ?? '';
}
$groupLabel = $groupMalop !== ''
  ? ($groupTenlop !== '' ? ($groupMalop . ' — ' . $groupTenlop) : $groupMalop)
  : '';


$max_sv = 0;
if ($madetai_nh > 0) {
  $stmt = $conn->prepare("SELECT soluong_sv_max FROM t_detai WHERE madetai = ? LIMIT 1");
  $stmt->bind_param("i", $madetai_nh);
  $stmt->execute();
  $max_sv = (int)($stmt->get_result()->fetch_assoc()['soluong_sv_max'] ?? 0);
  $stmt->close();
}
if ($max_sv <= 0) $max_sv = 5;

$msg = '';
$error = '';


$currentCount = 0;
if ($manhom) {
  $stmt = $conn->prepare("SELECT COUNT(*) AS c FROM t_nhom_thanhvien WHERE manhom = ?");
  $stmt->bind_param("i", $manhom);
  $stmt->execute();
  $currentCount = (int)($stmt->get_result()->fetch_assoc()['c'] ?? 0);
  $stmt->close();
}
$isFull = ($currentCount >= $max_sv);


if (isset($_GET['ajax_get_sv'])) {
  header('Content-Type: application/json; charset=utf-8');

  if (!$manhom || !$isLeader || $groupMalop === '' || $isFull) {
    echo json_encode([]);
    exit;
  }

  $sqlGetSV = "
    SELECT sv.masv, sv.hodem, sv.ten
    FROM t_sinhvien sv
    WHERE sv.malop = ?
      AND sv.masv NOT IN (SELECT masv FROM t_nhom_thanhvien)
    ORDER BY sv.ten ASC
  ";
  $stmt = $conn->prepare($sqlGetSV);
  $stmt->bind_param("s", $groupMalop);
  $stmt->execute();
  $res = $stmt->get_result();

  $data = [];
  while ($row = $res->fetch_assoc()) $data[] = $row;

  $stmt->close();
  echo json_encode($data);
  exit;
}


if ($manhom && $isLeader && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = $_POST['action'] ?? '';

  if ($action === 'add_member') {
    $newMasv = trim($_POST['new_masv'] ?? '');

    // re-count để chắc chắn (tránh race condition)
    $stmt = $conn->prepare("SELECT COUNT(*) AS c FROM t_nhom_thanhvien WHERE manhom = ?");
    $stmt->bind_param("i", $manhom);
    $stmt->execute();
    $currentCount = (int)($stmt->get_result()->fetch_assoc()['c'] ?? 0);
    $stmt->close();

    if ($currentCount >= $max_sv) {
      $error = "Nhóm đã đủ số lượng ($currentCount/$max_sv). Không thể thêm nữa.";
    } elseif ($groupMalop === '') {
      $error = "Không xác định được lớp của bạn (malop). Không thể thêm thành viên theo ràng buộc lớp.";
    } elseif ($newMasv === '') {
      $error = "Vui lòng chọn sinh viên cần thêm.";
    } else {
      // 1) SV tồn tại + lấy malop
      $stmt = $conn->prepare("
        SELECT masv, hodem, ten, malop, email
        FROM t_sinhvien
        WHERE masv = ?
        LIMIT 1
      ");
      $stmt->bind_param("s", $newMasv);
      $stmt->execute();
      $rowSv = $stmt->get_result()->fetch_assoc();
      $stmt->close();

      if (!$rowSv) {
        $error = "Không tìm thấy sinh viên với mã: " . htmlspecialchars($newMasv);
      } elseif (($rowSv['malop'] ?? '') !== $groupMalop) {
        $error = "Không thể thêm SV khác lớp. Nhóm chỉ nhận SV lớp: " . htmlspecialchars($groupLabel ?: $groupMalop) . ".";
      } else {
        // 2) check SV đã thuộc nhóm nào chưa
        $stmt = $conn->prepare("SELECT manhom FROM t_nhom_thanhvien WHERE masv = ? LIMIT 1");
        $stmt->bind_param("s", $newMasv);
        $stmt->execute();
        $rowAny = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($rowAny && (int)$rowAny['manhom'] !== (int)$manhom) {
          $error = "Sinh viên " . htmlspecialchars($newMasv) . " đã thuộc nhóm BTL #" . (int)$rowAny['manhom'] . " khác.";
        } else {
          // 3) check đã trong nhóm này chưa
          $stmt = $conn->prepare("SELECT id FROM t_nhom_thanhvien WHERE manhom = ? AND masv = ? LIMIT 1");
          $stmt->bind_param("is", $manhom, $newMasv);
          $stmt->execute();
          $rowIn = $stmt->get_result()->fetch_assoc();
          $stmt->close();

          if ($rowIn) {
            $error = "Sinh viên " . htmlspecialchars($newMasv) . " đã thuộc nhóm này.";
          } else {
            // 4) (giữ ràng buộc cũ) check đã có thuchien_btl chưa
            $stmt = $conn->prepare("SELECT COUNT(*) AS c FROM t_thuchien_btl WHERE masv = ?");
            $stmt->bind_param("s", $newMasv);
            $stmt->execute();
            $c = (int)($stmt->get_result()->fetch_assoc()['c'] ?? 0);
            $stmt->close();

            if ($c > 0) {
              $error = "Sinh viên " . htmlspecialchars($newMasv) . " đã được gán BTL khác, không thể thêm.";
            } else {
              try {
                $conn->begin_transaction();

                // insert thành viên
                $stmt = $conn->prepare("INSERT INTO t_nhom_thanhvien (manhom, masv, is_leader) VALUES (?, ?, 0)");
                $stmt->bind_param("is", $manhom, $newMasv);
                $stmt->execute();
                $stmt->close();

                // tạo thuchien_btl nếu nhóm có đề tài
                if ($madetai_nh > 0) {
                  $stmt = $conn->prepare("
                    INSERT INTO t_thuchien_btl
                      (masv, madetai, diemso, ngaynop, file_nop, trangthai, ghichu, is_truongnhom)
                    VALUES
                      (?, ?, NULL, NULL, NULL, 'Đang thực hiện', NULL, 0)
                  ");
                  $stmt->bind_param("si", $newMasv, $madetai_nh);
                  $stmt->execute();
                  $stmt->close();
                }

                $conn->commit();

                $hotenSv = trim(($rowSv['hodem'] ?? '') . ' ' . ($rowSv['ten'] ?? ''));
                $msg = "Đã thêm sinh viên " . htmlspecialchars($newMasv) . " - " . htmlspecialchars($hotenSv) . " vào nhóm.";

                // update count after add
                $currentCount++;
                $isFull = ($currentCount >= $max_sv);

              } catch (Throwable $e) {
                $conn->rollback();
                $error = "Lỗi khi thêm thành viên: " . $e->getMessage();
              }
            }
          }
        }
      }
    }
  }

  if ($action === 'remove_member') {
    $rmId = (int)($_POST['member_id'] ?? 0);

    if ($rmId > 0) {
      $stmt = $conn->prepare("
        SELECT id, masv, is_leader
        FROM t_nhom_thanhvien
        WHERE id = ? AND manhom = ?
        LIMIT 1
      ");
      $stmt->bind_param("ii", $rmId, $manhom);
      $stmt->execute();
      $rowCheck = $stmt->get_result()->fetch_assoc();
      $stmt->close();

      if (!$rowCheck) {
        $error = "Thành viên không tồn tại trong nhóm.";
      } elseif ((int)$rowCheck['is_leader'] === 1) {
        $error = "Không thể xóa chính Nhóm trưởng khỏi nhóm.";
      } else {
        $masv_rm = $rowCheck['masv'];

        try {
          $conn->begin_transaction();

          $stmt = $conn->prepare("DELETE FROM t_nhom_thanhvien WHERE id = ? AND manhom = ?");
          $stmt->bind_param("ii", $rmId, $manhom);
          $stmt->execute();
          $stmt->close();

          if ($madetai_nh > 0) {
            $stmt = $conn->prepare("DELETE FROM t_thuchien_btl WHERE masv = ? AND madetai = ?");
            $stmt->bind_param("si", $masv_rm, $madetai_nh);
            $stmt->execute();
            $stmt->close();
          }

          $conn->commit();
          $msg = "Đã xóa sinh viên " . htmlspecialchars($masv_rm) . " khỏi nhóm.";

          // update count after remove
          $currentCount = max(0, $currentCount - 1);
          $isFull = ($currentCount >= $max_sv);

        } catch (Throwable $e) {
          $conn->rollback();
          $error = "Không thể xóa thành viên: " . $e->getMessage();
        }
      }
    }
  }
}


$members = [];
if ($manhom) {
  $sqlMembers = "
    SELECT nt.id, nt.masv, nt.is_leader,
           sv.hodem, sv.ten, sv.email, sv.malop,
           l.tenlop
    FROM t_nhom_thanhvien nt
    JOIN t_sinhvien sv ON nt.masv = sv.masv
    LEFT JOIN t_lop l ON sv.malop = l.malop
    WHERE nt.manhom = ?
    ORDER BY nt.is_leader DESC, sv.ten
  ";
  $stmt = $conn->prepare($sqlMembers);
  $stmt->bind_param("i", $manhom);
  $stmt->execute();
  $rsMb = $stmt->get_result();
  while ($r = $rsMb->fetch_assoc()) $members[] = $r;
  $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Quản lý nhóm BTL - Sinh viên</title>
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
          <h1>Quản lý nhóm BTL</h1>
          <p style="font-size:13px;color:#666;margin-top:4px;">
            Tài khoản: <strong><?= htmlspecialchars($hoten_tk) ?></strong> (<?= htmlspecialchars($masv) ?>)
          </p>
        </div>
      </div>
    </div>

    <div class="container">

      <?php if (!empty($msg)): ?>
        <div class="alert" style="margin-bottom:10px;">
          <div class="alert-icon">✅</div>
          <div class="alert-content"><p><?= $msg ?></p></div>
        </div>
      <?php endif; ?>

      <?php if (!empty($error)): ?>
        <div class="alert" style="background:#fdecea;border-color:#f5c2c7;margin-bottom:10px;">
          <div class="alert-icon">⚠️</div>
          <div class="alert-content"><p><?= $error ?></p></div>
        </div>
      <?php endif; ?>

      <?php if (!$manhom): ?>
        <div class="card col-12">
          <div class="card-header">
            <div class="card-title">Bạn chưa thuộc nhóm BTL nào</div>
            <div class="card-subtitle">
              Hãy liên hệ giảng viên để được thêm vào một nhóm, hoặc nhờ giảng viên tạo nhóm và gán bạn làm Nhóm trưởng.
            </div>
          </div>
          <div class="empty-state">
            <div class="empty-state-icon">📭</div>
            <p>Hiện tại hệ thống không tìm thấy nhóm nào gắn với tài khoản của bạn.</p>
          </div>
        </div>
      <?php else: ?>

        <div class="dashboard-grid">
          <div class="card col-4">
            <div class="card-header">
              <div class="card-title">Thông tin nhóm</div>
              <div class="card-subtitle">Mã nhóm: #<?= htmlspecialchars($manhom) ?></div>
            </div>
            <div style="padding:12px;">
              <table style="font-size:13px; width:100%;">
                <tr>
                  <td style="padding:4px 0;">Tên nhóm</td>
                  <td><strong><?= htmlspecialchars($nhom['ten_nhom'] ?? ('Nhóm '.$manhom)) ?></strong></td>
                </tr>
                <tr>
                  <td style="padding:4px 0;">Đề tài</td>
                  <td><?= htmlspecialchars($nhom['tendetai'] ?? 'Chưa gán đề tài') ?></td>
                </tr>
                <tr>
                  <td style="padding:4px 0;">Lớp của nhóm</td>
                  <td><strong><?= htmlspecialchars($groupLabel ?: '-') ?></strong></td>
                </tr>
                <tr>
                  <td style="padding:4px 0;">Số lượng</td>
                  <td><strong><?= (int)$currentCount ?> / <?= (int)$max_sv ?></strong></td>
                </tr>
                <tr>
                  <td style="padding:4px 0;">Vai trò của bạn</td>
                  <td>
                    <?php if ($isLeader): ?>
                      <span class="badge badge-success">Nhóm trưởng</span>
                    <?php else: ?>
                      <span class="badge badge-info">Thành viên</span>
                    <?php endif; ?>
                  </td>
                </tr>
              </table>
              <?php if ($isFull): ?>
                <div style="margin-top:10px;padding:10px;border-radius:10px;background:#fff7ed;border:1px solid #fed7aa;color:#9a3412;font-size:12px;">
                  ⚠️ Nhóm đã đủ số lượng thành viên. Không thể thêm nữa.
                </div>
              <?php endif; ?>
            </div>
          </div>

          <div class="card col-8">
            <div class="card-header">
              <div>
                <div class="card-title">Danh sách thành viên</div>
                <div class="card-subtitle">Các sinh viên thuộc nhóm BTL này</div>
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
                    <th>Email</th>
                    <th style="width:120px;text-align:center;">Vai trò</th>
                    <?php if ($isLeader): ?>
                      <th style="width:80px;text-align:center;">Xử lý</th>
                    <?php endif; ?>
                  </tr>
                </thead>
                <tbody>
                  <?php if (count($members) === 0): ?>
                    <tr>
                      <td colspan="<?= $isLeader ? 7 : 6 ?>" class="empty-state">
                        <div class="empty-state-icon">📭</div>
                        <p>Nhóm chưa có thành viên nào.</p>
                      </td>
                    </tr>
                  <?php else: ?>
                    <?php $i=1; foreach ($members as $mb): ?>
                      <?php
                        $lopLabel = ($mb['malop'] ?? '') !== ''
                          ? ((($mb['tenlop'] ?? '') !== '') ? ($mb['malop'].' — '.$mb['tenlop']) : $mb['malop'])
                          : '-';
                      ?>
                      <tr>
                        <td><?= $i++ ?></td>
                        <td><?= htmlspecialchars($mb['masv']) ?></td>
                        <td><?= htmlspecialchars(trim($mb['hodem'].' '.$mb['ten'])) ?></td>
                        <td><?= htmlspecialchars($lopLabel) ?></td>
                        <td><?= htmlspecialchars($mb['email']) ?></td>
                        <td style="text-align:center;">
                          <?php if ((int)$mb['is_leader'] === 1): ?>
                            <span class="badge badge-success">Nhóm trưởng</span>
                          <?php else: ?>
                            <span class="badge badge-info">Thành viên</span>
                          <?php endif; ?>
                        </td>

                        <?php if ($isLeader): ?>
                          <td style="text-align:center;">
                            <?php if ((int)$mb['is_leader'] === 0): ?>
                              <form method="post" style="display:inline;">
                                <input type="hidden" name="action" value="remove_member">
                                <input type="hidden" name="member_id" value="<?= (int)$mb['id'] ?>">
                                <button type="submit" class="btn btn-secondary btn-sm"
                                        onclick="return confirm('Xóa sinh viên này khỏi nhóm?');">
                                  ✖
                                </button>
                              </form>
                            <?php endif; ?>
                          </td>
                        <?php endif; ?>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>

            <?php if ($isLeader): ?>
            <div style="margin-top:16px; padding:10px 12px; border-top:1px solid #eee;">
              <h4 style="margin-bottom:6px;font-size:14px;">Thêm thành viên vào nhóm</h4>

              <form method="post" style="display:flex;flex-wrap:wrap;gap:8px;align-items:flex-end;">
                <input type="hidden" name="action" value="add_member">

                <div style="display:flex; flex-direction:column; gap:2px; min-width:260px;">
                  <label style="font-size:11px;color:#666;">Lớp (cố định theo nhóm)</label>
                  <input class="input" value="<?= htmlspecialchars($groupLabel ?: '') ?>" disabled>
                </div>

                <div style="display:flex; flex-direction:column; gap:2px; flex:1;">
                  <label style="font-size:11px;color:#666;">
                    Chọn Sinh viên (chưa có nhóm, cùng lớp)
                    <span style="color:#6b7280;">— <?= (int)$currentCount ?>/<?= (int)$max_sv ?></span>
                  </label>
                  <select name="new_masv" id="select_student" required
                          style="padding:6px; border-radius:4px; border:1px solid #ddd; width:100%;"
                          <?= $isFull ? 'disabled' : '' ?>>
                    <option value=""><?= $isFull ? 'Nhóm đã đủ số lượng' : '-- Nhấn để tải danh sách --' ?></option>
                  </select>
                </div>

                <button type="submit" class="btn btn-primary btn-sm" style="height:32px;"
                        <?= $isFull ? 'disabled' : '' ?>>
                  + Thêm
                </button>
              </form>

              
            </div>
            <?php endif; ?>

          </div>
        </div>

      <?php endif; ?>

    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const selStudent = document.getElementById('select_student');
  if (!selStudent) return;
  if (selStudent.disabled) return;

  let loaded = false;
  selStudent.addEventListener('focus', function() {
    if (loaded) return;
    loaded = true;

    selStudent.innerHTML = '<option value="">Đang tải...</option>';

    fetch('?ajax_get_sv=1')
      .then(r => r.json())
      .then(data => {
        selStudent.innerHTML = '';
        if (!Array.isArray(data) || data.length === 0) {
          const opt = document.createElement('option');
          opt.value = "";
          opt.textContent = "Không có SV phù hợp";
          selStudent.appendChild(opt);
          return;
        }

        const def = document.createElement('option');
        def.value = "";
        def.textContent = "-- Chọn sinh viên --";
        selStudent.appendChild(def);

        data.forEach(sv => {
          const opt = document.createElement('option');
          opt.value = sv.masv;
          opt.textContent = `${sv.masv} - ${sv.hodem} ${sv.ten}`;
          selStudent.appendChild(opt);
        });
      })
      .catch(err => {
        console.error(err);
        selStudent.innerHTML = '<option value="">Lỗi tải dữ liệu</option>';
      });
  });
});
</script>

<?php $conn->close(); ?>
</body>
</html>
