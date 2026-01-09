<?php
require_once __DIR__ . '/../../includes/auth.php';
require_any_role(['giangvien','admin']);
require_once __DIR__ . '/../../config/db.php';

header('Content-Type: application/json; charset=utf-8');

$mamon = trim($_GET['mamon'] ?? '');
$malop = trim($_GET['malop'] ?? '');

if ($mamon === '' || $malop === '') {
  echo json_encode(['ok' => true, 'data' => []], JSON_UNESCAPED_UNICODE);
  exit;
}

$stmt = $conn->prepare("
  SELECT sv.masv, sv.hodem, sv.ten
  FROM t_sinhvien sv
  WHERE sv.malop = ?
    AND sv.masv NOT IN (
      SELECT nt.masv
      FROM t_nhom_thanhvien nt
      JOIN t_nhom_btl nb ON nt.manhom = nb.manhom
      JOIN t_detai dt ON nb.madetai = dt.madetai
      WHERE dt.mamon = ?
    )
  ORDER BY sv.masv
");
$stmt->bind_param("ss", $malop, $mamon);
$stmt->execute();
$rs = $stmt->get_result();

$data = [];
while ($row = $rs->fetch_assoc()) {
  $data[] = [
    'masv'  => $row['masv'],
    'hodem' => $row['hodem'],
    'ten'   => $row['ten'],
  ];
}

$stmt->close();
$conn->close();

echo json_encode(['ok' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
