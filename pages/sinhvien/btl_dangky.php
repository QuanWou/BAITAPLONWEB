<?php
// pages/sinhvien/btl_dangky.php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';
include_once __DIR__ . '/../../includes/header.php';

// Chỉ cho sinh viên
if (($_SESSION['role'] ?? '') !== 'sinhvien') {
  header("Location: ../dashboard/index.php");
  exit;
}

$masv  = $_SESSION['masv'] ?? null;
$hoten = $_SESSION['hoten'] ?? $_SESSION['username'] ?? 'Sinh viên';

if (!$masv) {
  echo "<div class='container'><p style='color:red;'> Tài khoản chưa gán mã sinh viên, không thể đăng ký BTL.</p></div>";
  include_once __DIR__ . '/../../includes/footer.php';
  exit;
}

$thongbao = '';
$loi = '';

/* =========================================================
   1) CHECK SV ĐÃ CÓ NHÓM CHƯA
   ========================================================= */
$isInGroup = false;

$stmt = $conn->prepare("SELECT COUNT(*) AS c FROM t_nhom_thanhvien WHERE masv = ?");
$stmt->bind_param("s", $masv);
$stmt->execute();
$c1 = (int)($stmt->get_result()->fetch_assoc()['c'] ?? 0);
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) AS c FROM t_thuchien_btl WHERE masv = ?");
$stmt->bind_param("s", $masv);
$stmt->execute();
$c2 = (int)($stmt->get_result()->fetch_assoc()['c'] ?? 0);
$stmt->close();

if ($c1 > 0 || $c2 > 0) $isInGroup = true;

if ($isInGroup) {
  ?>
  <div class="container" style="max-width:900px;margin:30px auto;background:#fff;border-radius:16px;padding:20px;box-shadow:0 10px 30px rgba(15,23,42,0.1);">
    <h2> Bạn đã thuộc một nhóm BTL</h2>
    <p>Vui lòng quản lý trong mục <b>“BTL của tôi”</b>.</p>
    <div style="margin-top:16px;display:flex;gap:10px;flex-wrap:wrap;">
      <a href="btl_cua_toi.php" class="btn btn-primary">🔍 Xem BTL của tôi</a>
      <a href="home.php" class="btn btn-ghost">⬅ Quay lại trang sinh viên</a>
    </div>
  </div>
  <?php
  include_once __DIR__ . '/../../includes/footer.php';
  exit;
}


function tao_nhom_cho_sv(mysqli $conn, string $masv, int $madetai, ?string $magv): void {
  $tenNhom = "Nhóm của " . $masv;


  $stmtN = $conn->prepare("
    INSERT INTO t_nhom_btl (madetai, ten_nhom, magv_huongdan)
    VALUES (?, ?, ?)
  ");
  $stmtN->bind_param("iss", $madetai, $tenNhom, $magv);
  $stmtN->execute();
  $stmtN->close();

  $manhom = (int)$conn->insert_id;

  // add leader
  $stmtTV = $conn->prepare("
    INSERT INTO t_nhom_thanhvien (manhom, masv, is_leader)
    VALUES (?, ?, 1)
  ");
  $stmtTV->bind_param("is", $manhom, $masv);
  $stmtTV->execute();
  $stmtTV->close();

  // tạo thực hiện BTL
  $stmtTH = $conn->prepare("
    INSERT INTO t_thuchien_btl (masv, madetai, diemso, ngaynop, file_nop, trangthai, ghichu)
    VALUES (?, ?, NULL, NULL, NULL, 'Đang thực hiện', NULL)
  ");
  $stmtTH->bind_param("si", $masv, $madetai);
  $stmtTH->execute();
  $stmtTH->close();
}

/* =========================================================
   3) POST: ĐĂNG KÝ ĐỀ TÀI CÓ SẴN
   ========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'dangky_detai') {
  $madetai = (int)($_POST['madetai'] ?? 0);

  if ($madetai <= 0) {
    $loi = " Mã đề tài không hợp lệ.";
  } else {
    // Lấy info đề tài + số lượng đã đăng ký
    $stmt = $conn->prepare("
      SELECT
        d.madetai,
        d.tendetai,
        d.soluong_sv_max,
        d.magv_huongdan,
        COALESCE(d.trangthai_duyet,'duyet') AS trangthai_duyet,
        COALESCE(x.sl_dk,0) AS sl_dk
      FROM t_detai d
      LEFT JOIN (
        SELECT madetai, COUNT(*) AS sl_dk
        FROM t_thuchien_btl
        GROUP BY madetai
      ) x ON x.madetai = d.madetai
      WHERE d.madetai = ?
      LIMIT 1
    ");
    $stmt->bind_param("i", $madetai);
    $stmt->execute();
    $info = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$info) {
      $loi = " Không tìm thấy đề tài.";
    } elseif ($info['trangthai_duyet'] !== 'duyet') {
      $loi = " Đề tài này chưa được duyệt.";
    } elseif ((int)$info['sl_dk'] >= (int)$info['soluong_sv_max']) {
      $loi = " Đề tài này đã đủ số lượng sinh viên.";
    } else {
      try {
        $conn->begin_transaction();
        tao_nhom_cho_sv($conn, $masv, (int)$info['madetai'], $info['magv_huongdan'] ?? null);
        $conn->commit();

        header("Location: btl_cua_toi.php?msg=" . urlencode("Đăng ký đề tài thành công! Bạn là nhóm trưởng."));
        exit;
      } catch (Throwable $e) {
        $conn->rollback();
        $loi = " Lỗi khi đăng ký: " . $e->getMessage();
      }
    }
  }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'de_xuat') {
  $tendetai = trim($_POST['tendetai'] ?? '');
  $mamon    = trim($_POST['mamon'] ?? '');
  $magv     = trim($_POST['magv_huongdan'] ?? '');
  $max_sv   = (int)($_POST['soluong_sv_max'] ?? 5);
  if ($max_sv < 1) $max_sv = 1;

  if ($tendetai === '' || $mamon === '') {
    $loi = " Vui lòng nhập Tên đề tài và chọn Môn học.";
  } else {
    $magv = ($magv !== '') ? $magv : null;

    try {
      $conn->begin_transaction();

      $stmt = $conn->prepare("
        INSERT INTO t_detai
          (tendetai, mamon, soluong_sv_max, magv_huongdan, namhoc, nguoi_de_xuat, trangthai_duyet, lydo_tuchoi)
        VALUES
          (?, ?, ?, ?, ?, ?, 'cho_duyet', NULL)
      ");
      $namhoc = date('Y') . '-' . (date('Y') + 1);
      $stmt->bind_param("ssisss", $tendetai, $mamon, $max_sv, $magv, $namhoc, $masv);
      $stmt->execute();
      $stmt->close();

      $conn->commit();
      $thongbao = " Đã gửi đề tài mới để duyệt. Khi giảng viên/admin duyệt, hệ thống mới tạo nhóm.";
    } catch (Throwable $e) {
      $conn->rollback();
      $loi = " Lỗi khi đề xuất đề tài: " . $e->getMessage();
    }
  }
}


$monhoc = $conn->query("SELECT mamon, tenmon FROM t_monhoc ORDER BY tenmon");
$giangvien = $conn->query("SELECT magv, hodem, ten FROM t_giangvien ORDER BY hodem, ten");


$f_mamon = trim($_GET['mamon'] ?? '');
$f_magv  = trim($_GET['magv'] ?? '');
$tab     = $_GET['tab'] ?? 'chon'; // chon | dexuat

$where = [];
$params = [];
$types = '';

$where[] = "(d.trangthai_duyet IS NULL OR d.trangthai_duyet = 'duyet')";

// lọc theo môn
if ($f_mamon !== '') {
  $where[] = "d.mamon = ?";
  $types .= 's';
  $params[] = $f_mamon;
}

// lọc theo gv
if ($f_magv !== '') {
  $where[] = "d.magv_huongdan = ?";
  $types .= 's';
  $params[] = $f_magv;
}

$whereSql = implode(' AND ', $where);

// danh sách đề tài còn slot
$sqlList = "
  SELECT
    d.madetai,
    d.tendetai,
    d.soluong_sv_max,
    d.mamon, m.tenmon,
    d.magv_huongdan, gv.hodem AS gv_hodem, gv.ten AS gv_ten,
    COALESCE(x.sl_dk,0) AS sl_dk
  FROM t_detai d
  LEFT JOIN t_monhoc m ON d.mamon = m.mamon
  LEFT JOIN t_giangvien gv ON d.magv_huongdan = gv.magv
  LEFT JOIN (
    SELECT madetai, COUNT(*) AS sl_dk
    FROM t_thuchien_btl
    GROUP BY madetai
  ) x ON x.madetai = d.madetai
  WHERE $whereSql
    AND COALESCE(x.sl_dk,0) < d.soluong_sv_max
  ORDER BY m.tenmon, d.tendetai
";

$stmtList = $conn->prepare($sqlList);
if ($types !== '') $stmtList->bind_param($types, ...$params);
$stmtList->execute();
$rs = $stmtList->get_result();
?>

<div class="container" style="max-width:1100px;margin:30px auto;background:#fff;border-radius:16px;padding:20px;box-shadow:0 10px 30px rgba(15,23,42,0.1);">
  <h2 style="margin-top:0;"> Đăng ký đề tài BTL</h2>
  <p><b><?= htmlspecialchars($masv) ?></b> — <?= htmlspecialchars($hoten) ?></p>

  <?php if ($loi): ?>
    <div style="margin-top:10px;padding:12px;border-radius:12px;background:#fff1f2;border:1px solid #fecdd3;color:#9f1239;">
      <?= htmlspecialchars($loi) ?>
    </div>
  <?php endif; ?>

  <?php if ($thongbao): ?>
    <div style="margin-top:10px;padding:12px;border-radius:12px;background:#ecfdf5;border:1px solid #bbf7d0;color:#065f46;white-space:pre-line;">
      <?= htmlspecialchars($thongbao) ?>
    </div>
  <?php endif; ?>

  <!-- Tabs -->
  <div style="margin-top:14px;display:flex;gap:10px;flex-wrap:wrap;">
    <a class="btn btn-primary" style="<?= $tab==='chon'?'':'opacity:.7' ?>" href="?tab=chon"> Chọn đề tài có sẵn</a>
    <a class="btn btn-primary" style="<?= $tab==='dexuat'?'':'opacity:.7' ?>" href="?tab=dexuat"> Đề xuất đề tài mới</a>
    <a class="btn btn-ghost" href="home.php">⬅ Về trang sinh viên</a>
  </div>

  <?php if ($tab === 'chon'): ?>
    <div style="margin-top:18px;">
      <h3 style="margin:0 0 8px;"> Chọn đề tài có sẵn</h3>
      <p style="margin:0 0 12px;color:#6b7280;font-size:13px;">
        Chọn đề tài → hệ thống tạo nhóm mới → bạn là <b>nhóm trưởng</b>.
      </p>

      <form method="get" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;margin-bottom:12px;">
        <input type="hidden" name="tab" value="chon">

        <div style="min-width:220px;">
          <label style="font-size:12px;color:#6b7280;">Môn học</label>
          <select class="input" name="mamon">
            <option value="">-- Tất cả môn --</option>
            <?php $monhoc->data_seek(0); while ($m = $monhoc->fetch_assoc()): ?>
              <option value="<?= htmlspecialchars($m['mamon']) ?>" <?= $f_mamon===$m['mamon']?'selected':'' ?>>
                <?= htmlspecialchars($m['mamon'].' — '.$m['tenmon']) ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>

        <div style="min-width:220px;">
          <label style="font-size:12px;color:#6b7280;">Giảng viên</label>
          <select class="input" name="magv">
            <option value="">-- Tất cả giảng viên --</option>
            <?php $giangvien->data_seek(0); while ($g = $giangvien->fetch_assoc()): ?>
              <option value="<?= htmlspecialchars($g['magv']) ?>" <?= $f_magv===$g['magv']?'selected':'' ?>>
                <?= htmlspecialchars($g['magv'].' — '.$g['hodem'].' '.$g['ten']) ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>

        <button class="btn btn-primary" type="submit">Lọc</button>
        <a class="btn btn-ghost" href="?tab=chon">Reset</a>
      </form>

      <div style="overflow-x:auto;">
        <table class="data-table" style="min-width:860px;">
          <thead>
          <tr>
            <th>Môn học</th>
            <th>Đề tài</th>
            <th>Giảng viên</th>
            <th style="width:140px;">Số lượng</th>
            <th style="width:140px;text-align:center;">Thao tác</th>
          </tr>
          </thead>
          <tbody>
          <?php if ($rs && $rs->num_rows > 0): ?>
            <?php while ($r = $rs->fetch_assoc()): ?>
              <?php
                $sl = (int)$r['sl_dk'];
                $max = (int)$r['soluong_sv_max'];
                $remain = max(0, $max - $sl);
                $gvName = trim(($r['gv_hodem'] ?? '') . ' ' . ($r['gv_ten'] ?? ''));
              ?>
              <tr>
                <td><?= htmlspecialchars(($r['mamon'] ?? '').' — '.($r['tenmon'] ?? '')) ?></td>
                <td><?= htmlspecialchars($r['tendetai'] ?? '') ?></td>
                <td><?= htmlspecialchars(($r['magv_huongdan'] ? ($r['magv_huongdan'].' — '.$gvName) : 'Chưa gán')) ?></td>
                <td><?= $sl ?> / <?= $max ?> <span style="color:#6b7280;font-size:12px;">(còn <?= $remain ?>)</span></td>
                <td style="text-align:center;">
                  <form method="post" style="display:inline;" onsubmit="return confirm('Xác nhận chọn đề tài này? Hệ thống sẽ tạo nhóm mới và bạn là nhóm trưởng.');">
                    <input type="hidden" name="action" value="dangky_detai">
                    <input type="hidden" name="madetai" value="<?= (int)$r['madetai'] ?>">
                    <button class="btn btn-primary btn-sm" type="submit">Chọn đề tài</button>
                  </form>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="5" style="padding:16px;text-align:center;color:#94a3b8;">
                 Không có đề tài phù hợp bộ lọc hoặc tất cả đã đủ số lượng.
              </td>
            </tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  <?php else: ?>
    <div style="margin-top:18px;">
      <h3 style="margin:0 0 8px;"> Đề xuất đề tài mới (chờ duyệt)</h3>
      <p style="margin:0 0 12px;color:#6b7280;font-size:13px;">
        Bạn chọn môn + giảng viên mong muốn → hệ thống tạo đề tài ở trạng thái <b>chờ duyệt</b>.
      </p>

      <form method="post" class="form-grid" style="max-width:860px;">
        <input type="hidden" name="action" value="de_xuat">

        <label>Tên đề tài *</label>
        <input class="input" type="text" name="tendetai" required placeholder="VD: Web quản lý ... / App ...">

        <label>Môn học *</label>
        <select class="input" name="mamon" required>
          <option value="">-- Chọn môn --</option>
          <?php $monhoc->data_seek(0); while ($m = $monhoc->fetch_assoc()): ?>
            <option value="<?= htmlspecialchars($m['mamon']) ?>">
              <?= htmlspecialchars($m['mamon'].' — '.$m['tenmon']) ?>
            </option>
          <?php endwhile; ?>
        </select>

        <label>Giảng viên mong muốn</label>
        <select class="input" name="magv_huongdan">
          <option value="">-- Giang viên hướng dẫn --</option>
          <?php $giangvien->data_seek(0); while ($g = $giangvien->fetch_assoc()): ?>
            <option value="<?= htmlspecialchars($g['magv']) ?>">
              <?= htmlspecialchars($g['magv'].' — '.$g['hodem'].' '.$g['ten']) ?>
            </option>
          <?php endwhile; ?>
        </select>

        <label>Số SV tối đa (nhóm)</label>
        <input class="input" type="number" name="soluong_sv_max" min="1" value="5" style="max-width:180px;">

        <div class="form-actions" style="grid-column:span 2;">
          <button type="submit" class="btn btn-primary"> Gửi đề tài chờ duyệt</button>
          <a class="btn btn-ghost" href="?tab=dexuat">Reset</a>
        </div>
      </form>
    </div>
  <?php endif; ?>
</div>

<?php
$stmtList->close();
$conn->close();
include_once __DIR__ . '/../../includes/footer.php';
?>
