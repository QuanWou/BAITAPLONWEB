<?php
// pages/sinhvien/nhom_nopbai.php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';

// Chỉ cho phép sinh viên (dùng helper)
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

// Lấy manhom từ URL (được truyền từ BTL_cuatoi: ?manhom=...&madetai=...)
$manhomParam = isset($_GET['manhom']) ? (int)$_GET['manhom'] : 0;

/* =====================================================
   1. KIỂM TRA ĐÃ CÓ BẢNG NỘP BÀI NHÓM CHƯA
   ===================================================== */
$hasTable = false;
$checkTbl = $conn->query("SHOW TABLES LIKE 't_nhom_nopbai'");
if ($checkTbl && $checkTbl->num_rows > 0) {
    $hasTable = true;
}

/* =====================================================
   2. XÁC ĐỊNH NHÓM HIỆN TẠI CỦA SINH VIÊN
   ===================================================== */

// Ưu tiên dùng manhom trên URL nếu có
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

// Nếu không có/không đúng manhom → lấy nhóm đầu tiên của SV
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
/* CHỈ CẦN 1 TRONG 2 (DB hoặc session) là leader */
$isLeader    = $isLeaderDB || $isLeaderSS;

/* =====================================================
   3. XỬ LÝ UPLOAD (CHỈ NHÓM TRƯỞNG + ĐÃ CÓ BẢNG + CÓ NHÓM)
   Bảng: t_nhom_nopbai
   ===================================================== */

if ($hasTable && $manhom && $isLeader && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $loaibai = trim($_POST['loaibai'] ?? '');
    $ghichu  = trim($_POST['ghichu'] ?? '');
    $allowedTypes = ['de_cuong','giua_ky','cuoi_ky','bao_cao','slide','source','khac'];

    if (!in_array($loaibai, $allowedTypes, true)) {
        $error = "Loại bài nộp không hợp lệ.";
    } elseif (!isset($_FILES['file_nop']) || $_FILES['file_nop']['error'] !== UPLOAD_ERR_OK) {
        $error = "Vui lòng chọn một file hợp lệ để nộp.";
    } else {
        $file = $_FILES['file_nop'];

        $originalName = $file['name'];
        $tmpName      = $file['tmp_name'];
        $size         = $file['size'];

        if ($size <= 0) {
            $error = "File rỗng hoặc không hợp lệ.";
        } else {
            $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

            // Cho phép một số định dạng phổ biến
            $allowedExt = ['pdf','doc','docx','ppt','pptx','zip','rar','7z'];
            if (!in_array($ext, $allowedExt, true)) {
                $error = "Định dạng file không được hỗ trợ. Hãy nén hoặc đổi sang .pdf/.zip.";
            } else {
                // Thư mục lưu file: /uploads/nhom/<manhom>/
                $uploadDir = __DIR__ . '/../../uploads/nhom/' . $manhom . '/';
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0777, true);
                }

                // Tên file mới: <loaibai>_<time>.<ext>
                $safeType = preg_replace('/[^a-z0-9_]+/i', '_', $loaibai);
                $newName  = $safeType . '_' . date('Ymd_His') . '.' . $ext;
                $fullPath = $uploadDir . $newName;

                if (!move_uploaded_file($tmpName, $fullPath)) {
                    $error = "Không thể lưu file lên máy chủ.";
                } else {
                    // Đường dẫn tương đối lưu trong DB
                    $filepathRel = 'uploads/nhom/' . $manhom . '/' . $newName;

                    $sqlInsert = "
                      INSERT INTO t_nhom_nopbai (manhom, loaibai, filename, filepath, nguoinop, ngaynop, ghichu)
                      VALUES (?, ?, ?, ?, ?, NOW(), ?)
                    ";
                    $stmt = $conn->prepare($sqlInsert);
                    if ($stmt) {
                        $stmt->bind_param(
                            "isssss",
                            $manhom,
                            $loaibai,
                            $originalName,
                            $filepathRel,
                            $masv,
                            $ghichu
                        );
                        if ($stmt->execute()) {
                            $msg = "Đã nộp file thành công cho loại bài này.";

                            // Nếu là bản cuối hoặc báo cáo => tự động cập nhật trạng thái nhóm/sinh viên
                            if (in_array($loaibai, ['cuoi_ky', 'bao_cao'], true)) {
                                $sqlUpd = "
                                  UPDATE t_thuchien_btl t
                                  JOIN t_nhom_thanhvien nt ON t.masv = nt.masv
                                  JOIN t_nhom_btl nb       ON nt.manhom = nb.manhom
                                  SET 
                                    t.trangthai = 'Hoàn thành',
                                    t.ngaynop   = NOW(),
                                    t.file_nop  = ?
                                  WHERE 
                                    nt.manhom = ?
                                    AND t.madetai = nb.madetai
                                ";
                                $stmtUpd = $conn->prepare($sqlUpd);
                                if ($stmtUpd) {
                                    $stmtUpd->bind_param("si", $filepathRel, $manhom);
                                    $stmtUpd->execute();
                                    $stmtUpd->close();
                                }
                            }
                        } else {
                            $error = "Lỗi ghi CSDL khi lưu thông tin nộp bài.";
                        }

                        $stmt->close();
                    } else {
                        $error = "Không thể chuẩn bị câu lệnh SQL để lưu thông tin nộp bài.";
                    }
                }
            }
        }
    }
}

/* =====================================================
   4. LẤY DANH SÁCH FILE ĐÃ NỘP CỦA NHÓM
   ===================================================== */

$submissions = [];
if ($hasTable && $manhom) {
    $sqlList = "
      SELECT id, manhom, loaibai, filename, filepath, nguoinop, ngaynop, ghichu
      FROM t_nhom_nopbai
      WHERE manhom = ?
      ORDER BY ngaynop DESC, id DESC
    ";
    $stmt = $conn->prepare($sqlList);
    $stmt->bind_param("i", $manhom);
    $stmt->execute();
    $rs = $stmt->get_result();
    if ($rs && $rs->num_rows > 0) {
        while ($r = $rs->fetch_assoc()) {
            $submissions[] = $r;
        }
    }
    $stmt->close();
}

// Helper: map loaibai -> text
function label_loaibai($code) {
    switch ($code) {
        case 'de_cuong': return 'Đề cương';
        case 'giua_ky':  return 'Bản giữa kỳ';
        case 'cuoi_ky':  return 'Bản cuối cùng';
        case 'bao_cao':  return 'Báo cáo/Bản word';
        case 'slide':    return 'Slide thuyết trình';
        case 'source':   return 'Source code';
        default:         return 'Khác';
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Nộp bài nhóm BTL</title>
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
          <h1> Nộp bài nhóm BTL</h1>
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

      <?php if (!$hasTable): ?>
        <div class="card col-12">
          <div class="card-header">
            <div class="card-title">Chưa cấu hình bảng nộp bài nhóm</div>
            <div class="card-subtitle">
              Hệ thống chưa tìm thấy bảng <code>t_nhom_nopbai</code> trong CSDL.
            </div>
          </div>
          <div style="padding:12px;font-size:13px;color:#4b5563;">
            Vui lòng thêm bảng <code>t_nhom_nopbai</code> (lưu file nhóm: manhom, loaibai, filename, filepath, nguoinop, ngaynop, ghichu)
            để sử dụng chức năng nộp bài nhóm.
          </div>
        </div>

      <?php elseif (!$manhom): ?>
        <div class="card col-12">
          <div class="card-header">
            <div class="card-title">Bạn chưa thuộc nhóm BTL nào</div>
            <div class="card-subtitle">
              Liên hệ giảng viên hoặc nhóm trưởng để được thêm vào nhóm trước khi nộp bài nhóm.
            </div>
          </div>
          <div class="empty-state">
            <div class="empty-state-icon">📭</div>
            <p>Không thể nộp bài nhóm khi chưa có nhóm.</p>
          </div>
        </div>

      <?php else: ?>

        <!-- Hàng 1: Thông tin nhóm + Form nộp bài -->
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
              </table>
            </div>
            <div style="padding:10px 12px;border-top:1px solid #eee;font-size:12px;color:#6b7280;">
              Nhóm trưởng là người chịu trách nhiệm nộp các bản:
              đề cương, giữa kỳ, bản cuối, báo cáo, slide, source code...
            </div>
          </div>

          <!-- Form nộp bài (chỉ nhóm trưởng) -->
          <div class="card col-8">
            <div class="card-header">
              <div class="card-title">Nộp file cho nhóm</div>
              <div class="card-subtitle">
                Bạn có thể nộp nhiều lần cho các mốc khác nhau (đề cương, giữa kỳ, bản cuối...).
              </div>
            </div>

            <?php if ($isLeader): ?>
              <form method="post" enctype="multipart/form-data"
                    style="padding:12px;display:flex;flex-direction:column;gap:10px;">
                <div>
                  <label style="display:block;font-size:13px;margin-bottom:4px;">Loại bài nộp</label>
                  <select name="loaibai"
                          required
                          style="width:100%;padding:6px 8px;border-radius:6px;border:1px solid #ddd;">
                    <option value="de_cuong">Đề cương</option>
                    <option value="giua_ky">Bản giữa kỳ</option>
                    <option value="cuoi_ky">Bản cuối cùng</option>
                    <option value="bao_cao">Báo cáo / Word</option>
                    <option value="slide">Slide thuyết trình</option>
                    <option value="source">Source code (zip)</option>
                    <option value="khac">Khác</option>
                  </select>
                </div>

                <div>
                  <label style="display:block;font-size:13px;margin-bottom:4px;">Chọn file</label>
                  <input type="file" name="file_nop" required
                         style="width:100%;padding:6px 8px;border-radius:6px;border:1px solid #ddd;background:#fff;">
                  <p style="font-size:11px;color:#6b7280;margin-top:2px;">
                    Nên nộp các định dạng: .pdf, .docx, .pptx, .zip. Nếu nhiều file hãy nén lại.
                  </p>
                </div>

                <div>
                  <label style="display:block;font-size:13px;margin-bottom:4px;">Ghi chú (không bắt buộc)</label>
                  <textarea name="ghichu" rows="2"
                            style="width:100%;padding:6px 8px;border-radius:6px;border:1px solid #ddd;resize:vertical;"
                            placeholder="VD: Bản cuối, đã fix theo góp ý của cô..."></textarea>
                </div>

                <div>
                  <button type="submit" class="btn btn-primary btn-sm">
                    📤 Nộp file
                  </button>
                </div>
              </form>
            <?php else: ?>
              <div style="padding:12px;font-size:13px;color:#6b7280;">
                Chỉ <b>Nhóm trưởng</b> mới có quyền nộp file cho nhóm.  
                Bạn vẫn có thể xem và tải các file nhóm đã nộp ở bảng bên dưới.
              </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Hàng 2: Danh sách file đã nộp -->
        <div class="dashboard-grid">
          <div class="card col-12">
            <div class="card-header">
              <div class="card-title">Lịch sử nộp bài của nhóm</div>
              <div class="card-subtitle">
                Các lần nộp file theo từng mốc (đề cương, giữa kỳ, bản cuối, slide...).
              </div>
            </div>

            <div style="overflow-x:auto;">
              <table class="data-table">
                <thead>
                  <tr>
                    <th style="width:40px;">#</th>
                    <th>Loại bài</th>
                    <th>Tên file</th>
                    <th style="width:150px;">Người nộp</th>
                    <th style="width:150px;">Thời gian nộp</th>
                    <th style="width:120px;text-align:center;">Tải về</th>
                    <th>Ghi chú</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($submissions)): ?>
                    <tr>
                      <td colspan="7" class="empty-state">
                        <div class="empty-state-icon">📭</div>
                        <p>Nhóm chưa nộp file nào.</p>
                      </td>
                    </tr>
                  <?php else: ?>
                    <?php
                    $i = 1;
                    foreach ($submissions as $sub):
                      $label   = label_loaibai($sub['loaibai']);
                      $fileUrl = '../../' . ltrim($sub['filepath'], '/');
                    ?>
                      <tr>
                        <td><?= $i++ ?></td>
                        <td><?= htmlspecialchars($label) ?></td>
                        <td><?= htmlspecialchars($sub['filename']) ?></td>
                        <td><?= htmlspecialchars($sub['nguoinop']) ?></td>
                        <td><?= htmlspecialchars($sub['ngaynop']) ?></td>
                        <td style="text-align:center;">
                          <?php if (!empty($sub['filepath'])): ?>
                            <a href="<?= htmlspecialchars($fileUrl) ?>"
                               class="btn btn-secondary btn-sm"
                               target="_blank">
                              ⬇ Tải
                            </a>
                          <?php else: ?>
                            -
                          <?php endif; ?>
                        </td>
                        <td><?= nl2br(htmlspecialchars($sub['ghichu'] ?? '')) ?></td>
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
