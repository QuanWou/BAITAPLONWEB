<?php
// pages/diem/sua_diem.php
require_once __DIR__ . '/../../includes/auth.php';
require_any_role(['giangvien','admin']);
require_once __DIR__ . '/../../config/db.php';

$id    = (int)($_GET['id'] ?? 0);
$popup = isset($_GET['popup']) ? 1 : 0;

if ($id <= 0) die('ID không hợp lệ');

$role = $_SESSION['role'] ?? '';
$magv = $_SESSION['magv'] ?? null;

function h($s){ return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }

$stmt = $conn->prepare("
  SELECT t.id, t.madetai, t.trangthai,
         d.tendetai, d.magv_huongdan,
         mh.mamon, mh.tenmon,
         l.malop, l.tenlop
  FROM t_thuchien_btl t
  JOIN t_detai d ON t.madetai = d.madetai
  JOIN t_monhoc mh ON d.mamon = mh.mamon
  LEFT JOIN t_lop l ON l.malop = (
      SELECT sv.malop FROM t_sinhvien sv WHERE sv.masv = t.masv LIMIT 1
  )
  WHERE t.id = ?
");
$stmt->bind_param("i",$id);
$stmt->execute();
$current = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$current) die('Không tìm thấy bản ghi');

/* ===== PHÂN QUYỀN GV ===== */
if ($role === 'giangvien') {
    if (!$magv || $current['magv_huongdan'] !== $magv) {
        die(' Không có quyền chấm điểm đề tài này');
    }
}

$members = [];
$stmt = $conn->prepare("
  SELECT t.id, sv.masv, sv.hodem, sv.ten,
         t.diemso, t.trangthai
  FROM t_thuchien_btl t
  JOIN t_sinhvien sv ON sv.masv = t.masv
  WHERE t.madetai = ?
  ORDER BY sv.masv
");
$stmt->bind_param("i",$current['madetai']);
$stmt->execute();
$rs = $stmt->get_result();
while ($row = $rs->fetch_assoc()) $members[] = $row;
$stmt->close();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    foreach ($members as $m) {
        $key = 'diem_'.$m['id'];
        $raw = str_replace(',', '.', trim($_POST[$key] ?? ''));

        if ($raw === '') continue;

        if (!is_numeric($raw)) {
            $errors[] = "Điểm của SV {$m['masv']} không hợp lệ";
            continue;
        }

        $diem = (float)$raw;
        if ($diem < 0 || $diem > 10) {
            $errors[] = "Điểm của SV {$m['masv']} phải trong 0–10";
            continue;
        }

        $up = $conn->prepare("
          UPDATE t_thuchien_btl
          SET diemso = ?
          WHERE id = ?
        ");
        $up->bind_param("di",$diem,$m['id']);
        $up->execute();
        $up->close();
    }

    if (empty($errors)) {
        if ($popup) {
            echo "<script>
              window.parent.postMessage('closePopup','*');
            </script>";
            exit;
        }
        header("Location: index.php");
        exit;
    }
}
$conn->close();
?>

<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<title>Chấm điểm nhóm</title>
<style>
body{font-family:system-ui;margin:0;background:#f6f7fb}
.wrap{max-width:900px;margin:20px auto;padding:0 12px}
.card{background:#fff;border-radius:14px;border:1px solid #e5e7eb}
.hd{padding:14px 16px;border-bottom:1px solid #eef2ff}
.bd{padding:14px 16px}
table{width:100%;border-collapse:collapse}
th,td{padding:10px;border-bottom:1px solid #eef2ff;text-align:left}
input{padding:8px;border:1px solid #e5e7eb;border-radius:8px;width:80px}
.btn{padding:8px 14px;border-radius:10px;border:0;background:#81a3eb;color:#fff;cursor:pointer}
.err{background:#fef2f2;color:#991b1b;padding:10px;border-radius:10px;margin-bottom:10px}
.muted{color:#6b7280;font-size:13px}
</style>
</head>
<body>
<div class="wrap">

<div class="card">
  <div class="hd">
    <h3>Chấm điểm nhóm</h3>
    <div class="muted">
      Lớp: <b><?=h($current['malop'])?></b> —
      Môn: <b><?=h($current['tenmon'])?></b><br>
      Đề tài: <b><?=h($current['tendetai'])?></b>
    </div>
  </div>
  <div class="bd">

    <?php if ($errors): ?>
      <div class="err">
        <?php foreach ($errors as $e) echo "<div>".h($e)."</div>"; ?>
      </div>
    <?php endif; ?>

    <form method="post">
      <table>
        <thead>
          <tr>
            <th>Mã SV</th>
            <th>Họ tên</th>
            <th>Trạng thái</th>
            <th>Điểm</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($members as $m): ?>
          <tr>
            <td><?=h($m['masv'])?></td>
            <td><?=h(trim($m['hodem'].' '.$m['ten']))?></td>
            <td><?=h($m['trangthai'])?></td>
            <td>
              <input
                type="text"
                name="diem_<?= $m['id'] ?>"
                value="<?= ($m['diemso']!==null)?h($m['diemso']):'' ?>"
                <?= ($m['trangthai']!=='Hoàn thành')?'disabled':'' ?>
              >
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

      <div style="margin-top:14px">
        <button class="btn" type="submit">Lưu điểm</button>
        <?php if ($popup): ?>
          <button type="button" class="btn" onclick="window.parent.postMessage('closePopup','*')">Đóng</button>
        <?php endif; ?>
      </div>
    </form>

  </div>
</div>

</div>
</body>
</html>
