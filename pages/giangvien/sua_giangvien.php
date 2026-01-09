<?php
// pages/giangvien/sua_giangvien.php
require_once __DIR__ . '/../../includes/auth.php';
require_admin(); 

require_once __DIR__ . '/../../config/db.php';

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$magv = $_GET['magv'] ?? '';
$magv = trim($magv);
if ($magv === '') { header("Location: index.php"); exit; }

$errors = [];
$success = "";

$khoaRs = $conn->query("SELECT makhoa, tenkhoa FROM t_khoa ORDER BY tenkhoa");

$stmt = $conn->prepare("SELECT magv, hodem, ten, hocvi, email, dienthoai, makhoa FROM t_giangvien WHERE magv=? LIMIT 1");
$stmt->bind_param("s", $magv);
$stmt->execute();
$gv = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$gv) {
  $conn->close();
  echo "<p style='color:red'>Không tìm thấy giảng viên có mã ".h($magv).".</p>";
  echo '<a class="btn btn-ghost" href="index.php">Quay lại</a>';
  exit;
}


$stats = [
  'so_lop' => 0, 'so_nhom' => 0, 'so_detai' => 0, 'so_mon' => 0,
  'ds_lop' => '', 'ds_mon' => ''
];

$sqlStats = "
  SELECT
    COUNT(DISTINCT nb.malop)   AS so_lop,
    COUNT(DISTINCT nb.manhom)  AS so_nhom,
    COUNT(DISTINCT nb.madetai) AS so_detai,
    COUNT(DISTINCT d.mamon)    AS so_mon,
    GROUP_CONCAT(DISTINCT CONCAT(l.tenlop, ' (', l.malop, ')')
                 ORDER BY l.tenlop SEPARATOR ' | ') AS ds_lop,
    GROUP_CONCAT(DISTINCT CONCAT(d.mamon, ' - ', mh.tenmon)
                 ORDER BY mh.tenmon SEPARATOR ' | ') AS ds_mon
  FROM t_nhom_btl nb
  LEFT JOIN t_detai d   ON d.madetai = nb.madetai
  LEFT JOIN t_monhoc mh ON mh.mamon  = d.mamon
  LEFT JOIN t_lop l     ON l.malop   = nb.malop
  WHERE nb.magv_huongdan = ?
";
$stmtS = $conn->prepare($sqlStats);
$stmtS->bind_param("s", $magv);
$stmtS->execute();
$tmp = $stmtS->get_result()->fetch_assoc();
$stmtS->close();
if ($tmp) $stats = array_merge($stats, $tmp);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $hodem     = trim($_POST['hodem'] ?? '');
  $ten       = trim($_POST['ten'] ?? '');
  $hocvi     = trim($_POST['hocvi'] ?? '');
  $email     = trim($_POST['email'] ?? '');
  $dienthoai = trim($_POST['dienthoai'] ?? '');
  $makhoa    = trim($_POST['makhoa'] ?? '');

  if ($hodem === '') $errors[] = "Vui lòng nhập <b>Họ đệm</b>.";
  if ($ten === '')   $errors[] = "Vui lòng nhập <b>Tên</b>.";

  if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Email không hợp lệ.";
  }

  if ($dienthoai !== '' && !preg_match('/^\+?[0-9]{9,15}$/', $dienthoai)) {
    $errors[] = "Điện thoại không hợp lệ (gợi ý: 9-15 chữ số, có thể có dấu +).";
  }

  // Nếu makhoa rỗng thì NULL
  $makhoaNull = ($makhoa === '') ? null : $makhoa;
  $hocviNull  = ($hocvi === '') ? null : $hocvi;
  $emailNull  = ($email === '') ? null : $email;
  $dtNull     = ($dienthoai === '') ? null : $dienthoai;

  if (empty($errors)) {
    $sqlUp = "
      UPDATE t_giangvien
      SET hodem=?, ten=?, hocvi=?, email=?, dienthoai=?, makhoa=?
      WHERE magv=?
    ";
    $stmtU = $conn->prepare($sqlUp);
    $stmtU->bind_param(
      "sssssss",
      $hodem, $ten,
      $hocviNull, $emailNull, $dtNull,
      $makhoaNull,
      $magv
    );

    if ($stmtU->execute()) {
      $success = "Cập nhật giảng viên thành công.";

      $gv['hodem'] = $hodem;
      $gv['ten'] = $ten;
      $gv['hocvi'] = $hocvi;
      $gv['email'] = $email;
      $gv['dienthoai'] = $dienthoai;
      $gv['makhoa'] = $makhoa;
    } else {
      $errors[] = "Lỗi cập nhật: " . h($stmtU->error);
    }
    $stmtU->close();
  }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Sửa giảng viên</title>
  <link rel="stylesheet" href="../../public/css/style.css">
  <link rel="stylesheet" href="../../public/css/form.css">
</head>
<body>
<div class="container">
  <h2>Sửa giảng viên</h2>

  <?php if (!empty($errors)): ?>
    <div class="alert" style="margin:12px 0;">
      <div class="alert-icon">⚠️</div>
      <div class="alert-content">
        <ul style="margin:0 0 0 16px;">
          <?php foreach ($errors as $er): ?>
            <li><?= $er ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
  <?php endif; ?>

  <?php if ($success): ?>
    <div class="alert" style="margin:12px 0;">
      <div class="alert-icon">✅</div>
      <div class="alert-content"><p><?= h($success) ?></p></div>
    </div>
  <?php endif; ?>

  <!-- Thông tin nghiệp vụ (read-only) -->
  <div class="card" style="margin:12px 0; padding:12px;">
    <div style="font-weight:600; margin-bottom:6px;">Thông tin hướng dẫn BTL</div>
    <div style="display:flex; gap:14px; flex-wrap:wrap; font-size:13px; color:#374151;">
      <div><b><?= (int)$stats['so_lop'] ?></b> lớp</div>
      <div><b><?= (int)$stats['so_nhom'] ?></b> nhóm</div>
      <div><b><?= (int)$stats['so_detai'] ?></b> đề tài</div>
      <div><b><?= (int)$stats['so_mon'] ?></b> môn</div>
    </div>
    <div style="margin-top:8px; font-size:12px; color:#6b7280;">
      <div><b>Môn:</b> <?= h($stats['ds_mon'] ?: '-') ?></div>
      <div style="margin-top:4px;"><b>Lớp:</b> <?= h($stats['ds_lop'] ?: '-') ?></div>
    </div>
  </div>

  <form method="post" class="form-grid">
    <label>Mã giảng viên</label>
    <input class="input" type="text" value="<?= h($gv['magv']) ?>" disabled>

    <label>Họ đệm <span style="color:#d13438">*</span></label>
    <input class="input" type="text" name="hodem" required value="<?= h($gv['hodem']) ?>">

    <label>Tên <span style="color:#d13438">*</span></label>
    <input class="input" type="text" name="ten" required value="<?= h($gv['ten']) ?>">

    <label>Học vị</label>
    <input class="input" type="text" name="hocvi" value="<?= h($gv['hocvi']) ?>">

    <label>Email</label>
    <input class="input" type="email" name="email" value="<?= h($gv['email']) ?>">

    <label>Điện thoại</label>
    <input class="input" type="text" name="dienthoai" value="<?= h($gv['dienthoai']) ?>" placeholder="+84901234567">

    <label>Thuộc khoa</label>
    <select class="input" name="makhoa">
      <option value="">-- Không chọn --</option>
      <?php if ($khoaRs && $khoaRs->num_rows > 0): ?>
        <?php while($r = $khoaRs->fetch_assoc()):
          $mk = (string)$r['makhoa'];
          $tk = (string)$r['tenkhoa'];
          $sel = ($mk === (string)($gv['makhoa'] ?? '')) ? 'selected' : '';
        ?>
          <option value="<?= h($mk) ?>" <?= $sel ?>><?= h($mk.' — '.$tk) ?></option>
        <?php endwhile; ?>
      <?php endif; ?>
    </select>

    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Cập nhật</button>
      <a class="btn btn-ghost" href="index.php">Hủy</a>
    </div>
  </form>

  <?php $conn->close(); ?>
</div>
</body>
</html>
