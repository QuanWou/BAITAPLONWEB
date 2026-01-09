<?php
// pages/thuchien/them_thuchien.php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';
include_once __DIR__ . '/../../includes/header.php';

$hoten = $_SESSION['hoten'] ?? $_SESSION['username'] ?? 'Người dùng';

// Chỉ cho admin / giảng viên
$role = $_SESSION['role'] ?? 'sinhvien';
if (!in_array($role, ['admin', 'giangvien'], true)) {
    header("Location: ../dashboard/index.php");
    exit;
}
$magv = $_SESSION['magv'] ?? null;

$errors  = [];
$success = "";
$malop = $_POST['malop'] ?? ($_GET['malop'] ?? '');
$malop = trim($malop);

/* ==========================================================
   1. LẤY DANH SÁCH LỚP & ĐỀ TÀI
   ========================================================== */

// Lớp
$lopList = [];
$rsLop = $conn->query("SELECT malop, tenlop FROM t_lop ORDER BY tenlop");
if ($rsLop) {
    while ($r = $rsLop->fetch_assoc()) {
        $lopList[] = $r;
    }
}

// Đề tài: nếu đã chọn lớp -> chỉ lấy đề tài có nhóm trong lớp đó
$detaiList = [];

$sqlDt = "
  SELECT DISTINCT
         d.madetai, d.tendetai,
         mh.tenmon, d.soluong_sv_max
  FROM t_detai d
  LEFT JOIN t_monhoc mh ON d.mamon = mh.mamon
";

$typesDt  = '';
$paramsDt = [];

// Nếu chọn lớp: chỉ hiển thị đề tài đã có nhóm BTL trong lớp đó
if ($malop !== '') {
    $sqlDt .= " INNER JOIN t_nhom_btl nb ON nb.madetai = d.madetai AND nb.malop = ? ";
    $typesDt   .= 's';
    $paramsDt[] = $malop;
}

// Nếu là giảng viên: lọc theo GV hướng dẫn (kết hợp được với lọc lớp)
if ($role === 'giangvien' && $magv) {
    $sqlDt .= ($typesDt ? " AND " : " WHERE ") . " d.magv_huongdan = ? ";
    $typesDt   .= 's';
    $paramsDt[] = $magv;
}

$sqlDt .= " ORDER BY mh.tenmon, d.tendetai";

$stmtDt = $conn->prepare($sqlDt);
if ($typesDt) $stmtDt->bind_param($typesDt, ...$paramsDt);
$stmtDt->execute();

$rsDt = $stmtDt->get_result();
while ($r = $rsDt->fetch_assoc()) {
    $detaiList[(int)$r['madetai']] = $r;
}
$stmtDt->close();


/* ==========================================================
   2. ĐỌC THAM SỐ LỚP / ĐỀ TÀI (giữ lại khi submit)
   ========================================================== */

$malop   = $_POST['malop']   ?? ($_GET['malop']   ?? '');
$madetai = $_POST['madetai'] ?? ($_GET['madetai'] ?? '');

$malop   = trim($malop);
$madetai = trim($madetai);

// Ép mã đề tài về int (và validate trong danh sách cho GV)
$madetaiInt = $madetai !== '' ? (int)$madetai : 0;
if ($madetaiInt > 0 && !isset($detaiList[$madetaiInt])) {
    // Nếu POST/GET gửi 1 mã đề tài không thuộc quyền của GV (hoặc không tồn tại) → reset
    $madetaiInt = 0;
}

$chonManhom = isset($_POST['manhom']) ? (int)$_POST['manhom'] : 0;
$dtInited = []; // [madetai => bool]

// Chỉ tính trạng thái cho các đề tài đang có trong dropdown
if (!empty($detaiList)) {
    $ids = array_keys($detaiList);
    $in  = implode(',', array_fill(0, count($ids), '?'));

    $sqlInit = "
      SELECT nb.madetai,
             MAX(CASE WHEN th.id IS NOT NULL THEN 1 ELSE 0 END) AS inited
      FROM t_nhom_btl nb
      LEFT JOIN t_nhom_thanhvien nt ON nb.manhom = nt.manhom
      LEFT JOIN t_thuchien_btl th
             ON th.madetai = nb.madetai
            AND th.masv    = nt.masv
      WHERE nb.madetai IN ($in)
      " . ($malop !== '' ? " AND nb.malop = ? " : "") . "
      GROUP BY nb.madetai
    ";

    $stmtI = $conn->prepare($sqlInit);

    // bind dynamic
    $typesI = str_repeat('i', count($ids)) . ($malop !== '' ? 's' : '');
    $paramsI = $ids;
    if ($malop !== '') $paramsI[] = $malop;

    $stmtI->bind_param($typesI, ...$paramsI);
    $stmtI->execute();

    $rsI = $stmtI->get_result();
    while ($x = $rsI->fetch_assoc()) {
        $dtInited[(int)$x['madetai']] = ((int)$x['inited'] === 1);
    }
    $stmtI->close();
}



/* ==========================================================
   3. LẤY DANH SÁCH NHÓM THEO LỚP + ĐỀ TÀI
   ========================================================== */

$groupList = [];
$groupMap  = [];

if ($malop !== '' && $madetaiInt > 0) {
    $sqlGroup = "
      SELECT 
          nb.manhom,
          nb.ten_nhom,
          COUNT(nt.masv) AS so_tv,
          MAX(CASE WHEN nt.is_leader = 1 THEN sv.masv END) AS masv_truongnhom,
          MAX(CASE WHEN nt.is_leader = 1 THEN CONCAT(sv.hodem, ' ', sv.ten) END) AS tentruongnhom,
          GROUP_CONCAT(
              CONCAT(sv.hodem, ' ', sv.ten, ' (', sv.masv, ')')
              ORDER BY nt.is_leader DESC, sv.ten
              SEPARATOR ', '
          ) AS thanhvien,
          COUNT(DISTINCT th.id) AS so_thuchien
      FROM t_nhom_btl nb
      LEFT JOIN t_nhom_thanhvien nt ON nb.manhom = nt.manhom
      LEFT JOIN t_sinhvien sv       ON nt.masv   = sv.masv
      LEFT JOIN t_thuchien_btl th   ON th.madetai = nb.madetai AND th.masv = sv.masv
      WHERE nb.malop = ? AND nb.madetai = ?
      GROUP BY nb.manhom, nb.ten_nhom
      ORDER BY nb.manhom DESC
    ";

    $stmtG = $conn->prepare($sqlGroup);
    $stmtG->bind_param("si", $malop, $madetaiInt);
    $stmtG->execute();
    $rsG = $stmtG->get_result();
    while ($g = $rsG->fetch_assoc()) {
        $manhomInt = (int)$g['manhom'];
        $groupList[]              = $g;
        $groupMap[$manhomInt]     = $g;
    }
    $stmtG->close();
}
$groupPending = [];
$groupDone    = [];

foreach ($groupList as $g) {
    $hasTh = (int)($g['so_thuchien'] ?? 0) > 0;
    if ($hasTh) $groupDone[] = $g;
    else       $groupPending[] = $g;
}


/* ==========================================================
   4. XỬ LÝ SUBMIT: KHỞI TẠO THỰC HIỆN CHO 1 NHÓM
   ========================================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if ($malop === '' || $madetaiInt <= 0) {
        $errors[] = "Vui lòng chọn <b>lớp</b> và <b>đề tài</b>.";
    }

    if ($chonManhom <= 0) {
        $errors[] = "Vui lòng chọn <b>một nhóm BTL</b> để khởi tạo thực hiện.";
    } elseif (!isset($groupMap[$chonManhom])) {
        $errors[] = "Nhóm được chọn không tồn tại hoặc không thuộc lớp / đề tài này.";
    } else {
        $infoNhom = $groupMap[$chonManhom];
        if ((int)$infoNhom['so_thuchien'] > 0) {
            $errors[] = "Nhóm này đã có bản ghi thực hiện BTL, không thể khởi tạo lại.";
        }
    }

    // Nếu không có lỗi đến đây mới đi lấy thành viên
    $members = [];
    if (empty($errors) && $chonManhom > 0) {
        $stmtM = $conn->prepare("
            SELECT masv, is_leader
            FROM t_nhom_thanhvien
            WHERE manhom = ?
        ");
        $stmtM->bind_param("i", $chonManhom);
        $stmtM->execute();
        $rsM = $stmtM->get_result();
        while ($r = $rsM->fetch_assoc()) {
            $members[] = $r;
        }
        $stmtM->close();

        if (empty($members)) {
            $errors[] = "Nhóm này chưa có thành viên, không thể khởi tạo thực hiện.";
        }
    }

    if (empty($errors) && !empty($members)) {
        try {
            $conn->begin_transaction();

            $sqlIns = "
              INSERT INTO t_thuchien_btl
                (masv, is_truongnhom, madetai, diemso, ngaynop, file_nop, trangthai, ghichu)
              VALUES (?, ?, ?, NULL, NULL, NULL, 'Đang thực hiện', ?)
            ";
            $stmtIns = $conn->prepare($sqlIns);

            $ghichuBase = 'creator:' . ($_SESSION['username'] ?? 'system');

            foreach ($members as $mb) {
                $masv     = $mb['masv'];
                $isLeader = (int)$mb['is_leader'];
                $ghichu   = $ghichuBase;

                $stmtIns->bind_param("siis", $masv, $isLeader, $madetaiInt, $ghichu);
                $stmtIns->execute();
            }

            $stmtIns->close();
            $conn->commit();

            $tenDt = $detaiList[$madetaiInt]['tendetai'] ?? ('Đề tài #' . $madetaiInt);
            $success = "Đã khởi tạo thực hiện BTL cho <b>nhóm #$chonManhom</b> (đề tài <b>" .
                       htmlspecialchars($tenDt) . "</b>).";

            // refresh danh sách nhóm để hiển thị trạng thái mới
            header("Location: them_thuchien.php?malop=" . urlencode($malop) . "&madetai=" . urlencode($madetaiInt) . "&msg=1");
            exit;

        } catch (Throwable $e) {
            $conn->rollback();
            $errors[] = "Có lỗi khi lưu dữ liệu: " . htmlspecialchars($e->getMessage());
        }
    }
}

// Hiển thị thông báo sau redirect (nếu có)
if (isset($_GET['msg']) && $_GET['msg'] === '1' && !$success) {
    $success = "Khởi tạo thực hiện BTL cho nhóm thành công.";
}
?>
<div class="app-layout">
  <?php $current = 'thuchien'; include __DIR__ . '/../../includes/sidebar.php'; ?>

  <section class="main">
    <!-- Topbar -->
    <div class="topbar">
      <div class="topbar-left">
        <h1>Khởi tạo thực hiện BTL cho nhóm</h1>
        <span>Chọn lớp, đề tài và nhóm BTL để tạo bản ghi thực hiện (trạng thái &#34;Đang thực hiện&#34;).</span>
      </div>
      <div class="topbar-right">
        <a href="index.php" class="btn-chip">← Quay lại danh sách</a>
        <div class="user-pill">
          <div class="user-avatar"><?= strtoupper(substr($hoten, 0, 1)) ?></div>
          <span><?= htmlspecialchars($hoten) ?></span>
        </div>
      </div>
    </div>

    <div class="main-grid">
      <div class="card card-full">
        <div class="card-header">
          <div>
            <div class="card-title">Chọn lớp & đề tài</div>
            <div class="card-sub">
              Hệ thống sẽ liệt kê các nhóm BTL đã được tạo (từ bước đăng ký đề tài).  
              Bạn chọn <b>1 nhóm</b> để khởi tạo bản ghi thực hiện.
            </div>
          </div>
        </div>

        <?php if (!empty($errors)): ?>
          <div class="alert" style="margin:12px;">
            <div class="alert-icon">⚠️</div>
            <div class="alert-content">
              <ul style="margin:0 0 0 16px; padding-left:0; font-size:13px;">
                <?php foreach ($errors as $er): ?>
                  <li><?= $er ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($success): ?>
          <div class="alert" style="margin:12px;">
            <div class="alert-icon">✅</div>
            <div class="alert-content">
              <p><?= $success ?></p>
            </div>
          </div>
        <?php endif; ?>

        <form method="post" action="" style="padding:16px 16px 24px;">
          <!-- Hàng chọn lớp + đề tài -->
          <div style="display:flex; gap:16px; flex-wrap:wrap; margin-bottom:16px;">
            <div style="flex:1; min-width:220px;">
              <label style="font-size:13px; font-weight:600; display:block; margin-bottom:4px;">Lớp</label>
              <select name="malop" onchange="this.form.madetai.value=''; this.form.submit()"
                      style="width:100%; padding:8px; border-radius:6px; border:1px solid #ddd;">
                <option value="">-- Chọn lớp --</option>
                <?php foreach ($lopList as $lop): ?>
                  <option value="<?= htmlspecialchars($lop['malop']) ?>"
                    <?= $malop === $lop['malop'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($lop['tenlop'].' ('.$lop['malop'].')') ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div style="flex:2; min-width:260px;">
              <label style="font-size:13px; font-weight:600; display:block; margin-bottom:4px;">Đề tài BTL</label>
              <select name="madetai" onchange="this.form.submit()"
                      style="width:100%; padding:8px; border-radius:6px; border:1px solid #ddd;">
                <option value="">-- Chọn đề tài --</option>
               <?php foreach ($detaiList as $dt): ?>
  <?php
  $label = ($dt['tenmon'] ? $dt['tenmon'].' - ' : '') . $dt['tendetai'];

  $flag = $dtInited[(int)$dt['madetai']] ?? false;
  $label .= $flag ? " (Đã khởi tạo)" : " (Chưa khởi tạo)";

  $max   = (int)($dt['soluong_sv_max'] ?? 0);
  ?>
                  <option value="<?= (int)$dt['madetai'] ?>" <?= ($madetaiInt === (int)$dt['madetai'] ? 'selected' : '') ?>>
                    <?= htmlspecialchars($label) ?>
                    <?= $max > 0 ? ' — tối đa '.$max.' SV' : '' ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <!-- Danh sách nhóm -->
          <?php if ($malop !== '' && $madetaiInt > 0): ?>
            <?php if (!empty($groupList)): ?>
              <h3 style="font-size:14px; margin-bottom:8px;">Chọn nhóm BTL</h3>
              <table style="width:100%; border-collapse:collapse; font-size:13px; margin-bottom:16px;">
                <thead>
                  <tr style="border-bottom:1px solid #eceffa;">
                    <th style="padding:6px;">Chọn</th>
                    <th style="padding:6px;">Mã nhóm</th>
                    <th style="padding:6px;">Trưởng nhóm</th>
                    <th style="padding:6px;">Thành viên</th>
                    <th style="padding:6px;">Trạng thái thực hiện</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($groupList as $g): ?>
                    <?php
                      $manhom   = (int)$g['manhom'];
                      $hasTh    = (int)$g['so_thuchien'] > 0;
                    ?>
                    <tr style="border-bottom:1px solid #f0f2ff;">
                      <td style="padding:6px;">
                        <input type="radio" name="manhom" value="<?= $manhom ?>"
                               <?= ($chonManhom === $manhom ? 'checked' : '') ?>
                               <?= $hasTh ? 'disabled' : '' ?>>
                      </td>
                      <td style="padding:6px;">
                        <b>#<?= htmlspecialchars($manhom) ?></b><br>
                        <small><?= htmlspecialchars($g['ten_nhom'] ?? '') ?></small>
                      </td>
                      <td style="padding:6px;">
                        <b><?= htmlspecialchars($g['masv_truongnhom'] ?? '-') ?></b><br>
                        <?= htmlspecialchars($g['tentruongnhom'] ?? 'Chưa rõ') ?>
                      </td>
                      <td style="padding:6px;">
                        <small><?= htmlspecialchars($g['thanhvien'] ?? '') ?></small>
                      </td>
                      <td style="padding:6px;">
                        <?php if ($hasTh): ?>
                          <span class="badge badge-success">Đã khởi tạo</span>
                        <?php else: ?>
                          <span class="badge badge-secondary">Chưa khởi tạo</span>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>

              <div style="margin-top:8px;">
                <button type="submit" class="btn btn-primary">
                  💾 Khởi tạo thực hiện cho nhóm đã chọn
                </button>
              </div>
            <?php else: ?>
              <p style="font-size:13px;color:#6b7280;margin-top:8px;">
                Chưa có nhóm BTL nào cho lớp <b><?= htmlspecialchars($malop) ?></b> với đề tài đã chọn.
                Hãy đảm bảo bạn đã tạo nhóm ở bước đăng ký đề tài.
              </p>
            <?php endif; ?>
          <?php else: ?>
            <p style="font-size:13px;color:#6b7280;margin-top:8px;">
              Hãy chọn <b>lớp</b> và <b>đề tài</b>. Hệ thống sẽ liệt kê các nhóm tương ứng.
            </p>
          <?php endif; ?>
        </form>
      </div>
    </div>
  </section>
</div>

<?php
$conn->close();
include_once __DIR__ . '/../../includes/footer.php';
?>
