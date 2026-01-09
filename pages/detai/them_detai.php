<?php
require_once __DIR__ . '/../../includes/auth.php';
require_any_role(['giangvien', 'admin']);
require_once __DIR__ . '/../../config/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

$hoten = $_SESSION['hoten'] ?? $_SESSION['username'] ?? 'Người dùng';
$role  = $_SESSION['role'] ?? '';
$magv  = $_SESSION['magv'] ?? null;

/* ====== CSRF ====== */
if (empty($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

/* ====== Chặn giảng viên thiếu magv ====== */
if ($role === 'giangvien' && !$magv) {
  include_once __DIR__ . '/../../includes/header.php';
  ?>
  <div class="app-layout">
    <?php $current = 'detai'; include __DIR__ . '/../../includes/sidebar.php'; ?>
    <section class="main">
      <div class="topbar">
        <div class="topbar-left">
          <h1>Thêm đề tài BTL</h1>
          <span>Cấu hình tài khoản không hợp lệ</span>
        </div>
      </div>
      <div class="card card-full">
        <div class="card-header">
          <div class="card-title">Lỗi cấu hình tài khoản</div>
        </div>
        <p style="padding:12px;color:#b91c1c;">
          ❌ Tài khoản giảng viên <b><?= htmlspecialchars($hoten) ?></b> chưa được gán
          <code>magv</code>. Vui lòng liên hệ Admin để cấu hình lại.
        </p>
        <div style="padding:0 12px 12px;">
          <a href="index.php" class="btn btn-ghost">⬅ Quay lại danh sách đề tài</a>
        </div>
      </div>
    </section>
  </div>
  <?php
  include_once __DIR__ . '/../../includes/footer.php';
  $conn->close();
  exit;
}

/* ===================== Helpers ===================== */
function validateForm(array $data): ?string {
  if (empty($data['tendetai']) || empty($data['mamon']) || empty($data['malop'])) {
    return "❗ Vui lòng điền đầy đủ các trường bắt buộc (Tên đề tài, Môn, Lớp).";
  }
  if (empty($data['ten_nhom'])) {
    return "⚠ Vui lòng nhập mã / tên nhóm.";
  }
  if (count($data['members']) === 0) {
    return "⚠ Bạn phải chọn ít nhất 1 sinh viên.";
  }
  if (count($data['members']) > (int)$data['soluong_sv_max']) {
    return "⚠ Chỉ được chọn tối đa {$data['soluong_sv_max']} thành viên.";
  }
  if (!in_array($data['leader'], $data['members'], true)) {
    return "⚠ Phải chọn 1 thành viên làm nhóm trưởng.";
  }
  return null;
}

function createDetaiAndNhom(mysqli $conn, array $data, string $role, ?string $magvSession): void {
  $conn->begin_transaction();
  try {
    $magv = null;
    if ($role === 'giangvien') {
      $magv = $magvSession;
    } else {
      $magv = $data['magv_huongdan'] ?: null;
    }

    // Thêm đề tài
    $stmt = $conn->prepare("
      INSERT INTO t_detai (tendetai, mota, soluong_sv_max, mamon, magv_huongdan, namhoc)
      VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param(
      "ssisss",
      $data['tendetai'],
      $data['mota'],
      $data['soluong_sv_max'],
      $data['mamon'],
      $magv,
      $data['namhoc']
    );
    $stmt->execute();
    $madetai = $stmt->insert_id;
    $stmt->close();

    // Tạo nhóm
    $ten_nhom = $data['ten_nhom'] ?: ("Nhóm BTL " . $madetai);

    $stmt = $conn->prepare("
      INSERT INTO t_nhom_btl (ten_nhom, madetai, magv_huongdan, malop)
      VALUES (?, ?, ?, ?)
    ");
    $stmt->bind_param("siss", $ten_nhom, $madetai, $magv, $data['malop']);
    $stmt->execute();
    $manhom = $stmt->insert_id;
    $stmt->close();

    // Thành viên
    $stmt = $conn->prepare("
      INSERT INTO t_nhom_thanhvien (manhom, masv, is_leader)
      VALUES (?, ?, ?)
    ");
    foreach ($data['members'] as $sv) {
      $isLeader = ($sv === $data['leader']) ? 1 : 0;
      $stmt->bind_param("isi", $manhom, $sv, $isLeader);
      $stmt->execute();
    }
    $stmt->close();

    $conn->commit();
  } catch (Throwable $e) {
    $conn->rollback();
    throw $e;
  }
}

/* ===================== Data init ===================== */
$error = '';

$postedMagv = trim($_POST['magv_huongdan'] ?? '');

$formData = [
  'tendetai'       => trim($_POST['tendetai'] ?? ''),
  'mota'           => trim($_POST['mota'] ?? ''),
  'soluong_sv_max' => max(1, (int)($_POST['soluong_sv_max'] ?? 3)),
  'mamon'          => trim($_POST['mamon'] ?? ''),
  'malop'          => trim($_POST['malop'] ?? ''),
  'magv_huongdan'  => ($role === 'giangvien') ? ($magv ?? '') : $postedMagv,
  'namhoc'         => trim($_POST['namhoc'] ?? '') ?: (date('Y') . '-' . (date('Y') + 1)),
  'ten_nhom'       => trim($_POST['ten_nhom'] ?? ''),
  'members'        => $_POST['members'] ?? [],
  'leader'         => $_POST['leader'] ?? '',
];

/* ===================== Submit ===================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // CSRF check
  $token = $_POST['csrf_token'] ?? '';
  if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
    $error = "❗ CSRF token không hợp lệ. Vui lòng tải lại trang và thử lại.";
  } else {
    $error = validateForm($formData) ?? '';
    if (!$error) {
      try {
        createDetaiAndNhom($conn, $formData, $role, $magv);
        header("Location: index.php?msg=" . urlencode("Thêm đề tài & nhóm thành công"));
        exit;
      } catch (Throwable $e) {
        $error = "❗ Lỗi hệ thống: " . $e->getMessage();
      }
    }
  }
}

/* ===================== Dropdown data ===================== */
$monhoc = $conn->query("SELECT mamon, tenmon FROM t_monhoc ORDER BY tenmon");
$lop    = $conn->query("SELECT malop, tenlop FROM t_lop ORDER BY tenlop");

$sqlGv = "SELECT magv, CONCAT(hodem, ' ', ten) AS hoten FROM t_giangvien";
if ($role === 'giangvien' && $magv) {
  $safeMagv = $conn->real_escape_string($magv);
  $sqlGv .= " WHERE magv = '$safeMagv'";
}
$sqlGv .= " ORDER BY hodem, ten";
$giangvien = $conn->query($sqlGv);

include_once __DIR__ . '/../../includes/header.php';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Thêm đề tài BTL</title>
  <link rel="stylesheet" href="../../public/css/style.css">
  <link rel="stylesheet" href="../../public/css/form.css">
  
</head>
<body>
<div class="app-layout">
  <?php $current = 'detai'; include __DIR__ . '/../../includes/sidebar.php'; ?>

  <section class="main">
    <div class="topbar">
      <div class="topbar-left">
        <h1>Thêm đề tài bài tập lớn</h1>
      </div>
      <div class="topbar-right">
        <div class="user-pill">
          <div class="user-avatar"><?= strtoupper(substr($hoten, 0, 1)) ?></div>
        </div>
      </div>
    </div>

    <div class="card card-full">
      <div class="card-header">
        <div>
          <div class="card-title">Tạo đề tài & nhóm mới</div>
          <div class="card-subtitle" style="font-size:12px;color:#6b7280;">
            Sau khi lưu, hệ thống tạo đề tài, nhóm BTL và gán các thành viên đã chọn.
          </div>
        </div>
        <a href="index.php" class="btn btn-ghost">⬅ Danh sách đề tài</a>
      </div>

      <div class="card-body">
        <?php if ($error): ?>
          <div class="alert">
            <div class="alert-icon">⚠️</div>
            <div class="alert-content"><p><?= htmlspecialchars($error) ?></p></div>
          </div>
        <?php endif; ?>

        <form method="post" id="frmDetai" class="form-grid" style="grid-template-columns: 1fr 1fr; gap:16px 20px;">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

          <!-- THÔNG TIN ĐỀ TÀI -->
          <div class="section-card" style="grid-column: span 2;">
            <div class="section-title">1. Thông tin đề tài</div>
            <div class="section-sub">Các trường có dấu * là bắt buộc.</div>
            <div class="form-grid" style="grid-template-columns: 1fr 1fr; gap:12px 16px;">
              <div style="grid-column: span 2;">
                <label>Tên đề tài </label>
                <input class="input" type="text" name="tendetai" value="<?= htmlspecialchars($formData['tendetai']) ?>" required>
              </div>
              <div style="grid-column: span 2;">
                <label>Mô tả</label>
                <textarea class="input" name="mota" rows="2" placeholder="Mô tả ngắn gọn..."><?= htmlspecialchars($formData['mota']) ?></textarea>
              </div>
              <div>
                <label>Sinh viên tối đa *</label>
                <input class="input" type="number" name="soluong_sv_max" id="soluong_sv_max"
                       value="<?= (int)$formData['soluong_sv_max'] ?>" min="1">
              </div>
              <div>
                <label>Năm học</label>
                <input class="input" type="text" name="namhoc" value="<?= htmlspecialchars($formData['namhoc']) ?>" placeholder="2024-2025">
              </div>
            </div>
          </div>

          <!-- MÔN HỌC & LỚP -->
          <div class="section-card" style="grid-column: span 2;">
            <div class="section-title">2. Thiết lập môn học & lớp</div>
            

            <div class="form-grid" style="grid-template-columns: 1fr 1fr 1fr; gap:12px 16px;">
              <div>
                <label>Môn học *</label>
                <select class="input" name="mamon" id="mamon" required>
                  <option value="">-- Chọn môn --</option>
                  <?php while ($r = $monhoc->fetch_assoc()): ?>
                    <option value="<?= $r['mamon'] ?>" <?= $formData['mamon'] === $r['mamon'] ? 'selected' : '' ?>>
                      <?= htmlspecialchars($r['mamon'] . ' — ' . $r['tenmon']) ?>
                    </option>
                  <?php endwhile; ?>
                </select>
              </div>

              <div>
                <label>Lớp *</label>
                <select class="input" name="malop" id="malop" required>
                  <option value="">-- Chọn lớp --</option>
                  <?php while ($l = $lop->fetch_assoc()): ?>
                    <option value="<?= $l['malop'] ?>" <?= $formData['malop'] === $l['malop'] ? 'selected' : '' ?>>
                      <?= htmlspecialchars($l['malop'] . ' — ' . $l['tenlop']) ?>
                    </option>
                  <?php endwhile; ?>
                </select>
              </div>

              <div>
                <label>Giảng viên hướng dẫn</label>
                <?php if ($role === 'giangvien'): ?>
                  <input type="hidden" name="magv_huongdan" value="<?= htmlspecialchars($magv ?? '') ?>">
                  <input class="input" type="text" value="<?= htmlspecialchars(($magv ?? '') . ' — ' . $hoten) ?>" disabled>
                  <p style="font-size:11px;color:#6b7280;margin-top:4px;">(Mặc định là  bạn)</p>
                <?php else: ?>
                  <select class="input" name="magv_huongdan">
                    <option value="">-- Chưa chọn --</option>
                    <?php while ($g = $giangvien->fetch_assoc()): ?>
                      <option value="<?= $g['magv'] ?>" <?= $formData['magv_huongdan'] === $g['magv'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($g['magv'] . ' — ' . $g['hoten']) ?>
                      </option>
                    <?php endwhile; ?>
                  </select>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <!-- THÀNH VIÊN -->
          <div class="section-card" style="grid-column: span 2;">
            <div class="section-title">3. Chọn thành viên nhóm</div>
            <div class="section-sub">Có tìm kiếm, kéo sang cột “Đã chọn”, chọn nhóm trưởng. Không vượt quá số lượng tối đa.</div>

            <div style="margin-bottom:10px;">
              <label>Mã / tên nhóm </label>
              <input class="input" type="text" name="ten_nhom" id="ten_nhom"
                     value="<?= htmlspecialchars($formData['ten_nhom']) ?>"
                     placeholder="VD: N3-Ocean" required>
            </div>

            <div class="members-grid">
              <!-- AVAILABLE -->
              <div class="box">
                <div class="box-head">
                  <div>
                    <div class="box-title">Chưa chọn</div>
                    <div class="box-sub">Danh sách SV đủ điều kiện</div>
                  </div>
                  <div class="search">
                    <input type="text" id="qAvailable" placeholder="Tìm theo mã SV / tên...">
                  </div>
                </div>
                <div class="box-body">
                  <div class="sticky-tools">
                    <span class="pill">Trạng thái: <strong id="loadState">Chưa chọn môn/lớp</strong></span>
                  </div>
                  <div class="list" id="availableList">
                    <div class="row"><div class="left"><span class="txt" style="color:#6b7280;"> Chọn môn + lớp để tải danh sách.</span></div></div>
                  </div>
                </div>
              </div>

              <!-- SELECTED -->
              <div class="box">
                <div class="box-head">
                  <div>
                    <div class="box-title">Đã chọn</div>
                    <div class="box-sub">Chọn nhóm trưởng tại đây</div>
                  </div>
                  <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap; justify-content:flex-end;">
                    <span class="pill">Đã chọn <strong id="selectedCount">0</strong> / <strong id="maxCount"><?= (int)$formData['soluong_sv_max'] ?></strong></span>
                    <button type="button" class="btn-mini" id="btnClear">Xóa chọn</button>
                  </div>
                </div>
                <div class="box-body">
                  <div class="list" id="selectedList">
                    <div class="row"><div class="left"><span class="txt" style="color:#6b7280;">Chưa có sinh viên nào.</span></div></div>
                  </div>

                  <!-- Hidden inputs (populate on submit) -->
                  <div id="hiddenMembers"></div>
                  <input type="hidden" name="leader" id="leaderHidden" value="">
                </div>
              </div>
            </div>

            <p style="font-size:12px;color:#6b7280;margin-top:10px;">
              Gợi ý: Nếu bạn đổi môn/lớp, hệ thống sẽ reset danh sách đã chọn để tránh sai dữ liệu.
            </p>
          </div>

          <div class="form-actions" style="grid-column: span 2; margin-top:4px;">
            <button type="submit" class="btn btn-primary" id="btnSubmit"> Tạo đề tài + nhóm</button>
            <a href="index.php" class="btn btn-ghost"> Hủy</a>
          </div>
        </form>
      </div>
    </div>
  </section>
</div>

<div class="toast-wrap" id="toastWrap"></div>

<script>
(function () {
  const mamonEl = document.getElementById('mamon');
  const malopEl = document.getElementById('malop');
  const maxInput = document.getElementById('soluong_sv_max');

  const qAvailable = document.getElementById('qAvailable');
  const loadState = document.getElementById('loadState');

  const availableList = document.getElementById('availableList');
  const selectedList  = document.getElementById('selectedList');

  const selectedCountEl = document.getElementById('selectedCount');
  const maxCountEl = document.getElementById('maxCount');

  const hiddenMembers = document.getElementById('hiddenMembers');
  const leaderHidden  = document.getElementById('leaderHidden');

  const btnClear = document.getElementById('btnClear');
  const frm = document.getElementById('frmDetai');
  const btnSubmit = document.getElementById('btnSubmit');

  // state
  let available = [];              // [{masv, hodem, ten}]
  let selected = new Map();        // masv -> {masv, name}
  let leader = '';                 // masv
  let lastKey = '';                // mamon|malop
  let loading = false;

  

  function escapeHtml(s) {
    return String(s)
      .replaceAll('&', '&amp;')
      .replaceAll('<', '&lt;')
      .replaceAll('>', '&gt;')
      .replaceAll('"', '&quot;')
      .replaceAll("'", '&#039;');
  }

  function toast(msg, sub='') {
    const wrap = document.getElementById('toastWrap');
    const el = document.createElement('div');
    el.className = 'toast';
    el.innerHTML = `<div>${escapeHtml(msg)}</div>${sub ? `<small>${escapeHtml(sub)}</small>` : ''}`;
    wrap.appendChild(el);
    setTimeout(() => { el.style.opacity = '0.0'; el.style.transform = 'translateY(6px)'; }, 2400);
    setTimeout(() => { el.remove(); }, 3000);
  }

  function getMax() {
    const v = Math.max(1, parseInt(maxInput.value || '1') || 1);
    return v;
  }

  function updateCounter() {
    selectedCountEl.textContent = String(selected.size);
    maxCountEl.textContent = String(getMax());
  }

  function enforceMax() {
    const max = getMax();
    if (selected.size > max) {
      // cắt bớt (ưu tiên giữ leader)
      const keys = Array.from(selected.keys());
      const keep = new Set();
      if (leader && selected.has(leader)) keep.add(leader);
      for (const k of keys) {
        if (keep.size >= max) break;
        keep.add(k);
      }
      const newSelected = new Map();
      for (const k of keep) newSelected.set(k, selected.get(k));
      selected = newSelected;
      if (leader && !selected.has(leader)) leader = '';
      toast('Đã giảm bớt thành viên', 'Vì vượt quá số SV tối đa.');
    }
  }

  function renderAvailable() {
    const q = (qAvailable.value || '').trim().toLowerCase();
    const selectedIds = new Set(selected.keys());
    let list = available.filter(x => !selectedIds.has(x.masv));

    if (q) {
      list = list.filter(x => {
        const name = `${x.hodem} ${x.ten}`.toLowerCase();
        return x.masv.toLowerCase().includes(q) || name.includes(q);
      });
    }

    if (!mamonEl.value || !malopEl.value) {
      availableList.innerHTML = `<div class="row"><div class="left"><span class="txt" style="color:#6b7280;">⛔ Chọn môn + lớp để tải danh sách.</span></div></div>`;
      return;
    }

    if (loading) {
      availableList.innerHTML = `<div class="row"><div class="left"><span class="txt" style="color:#6b7280;">⏳ Đang tải danh sách...</span></div></div>`;
      return;
    }

    if (list.length === 0) {
      availableList.innerHTML = `<div class="row"><div class="left"><span class="txt" style="color:#6b7280;">Không còn sinh viên phù hợp (hoặc đã chọn hết).</span></div></div>`;
      return;
    }

    const max = getMax();
    const atMax = selected.size >= max;

    availableList.innerHTML = list.map(x => {
      const name = `${x.hodem} ${x.ten}`.trim();
      return `
        <div class="row">
          <div class="left">
            <span class="txt"><strong>${escapeHtml(x.masv)}</strong> — ${escapeHtml(name)}</span>
          </div>
          <button type="button" class="btn-mini" data-add="${escapeHtml(x.masv)}" ${atMax ? 'disabled' : ''}>
            ${atMax ? 'Đủ số' : 'Thêm'}
          </button>
        </div>
      `;
    }).join('');

    availableList.querySelectorAll('[data-add]').forEach(btn => {
      btn.addEventListener('click', () => addMember(btn.getAttribute('data-add')));
    });
  }

  function renderSelected() {
    if (selected.size === 0) {
      selectedList.innerHTML = `<div class="row"><div class="left"><span class="txt" style="color:#6b7280;">Chưa có sinh viên nào.</span></div></div>`;
      return;
    }

    // render: mỗi row có remove + radio leader
    selectedList.innerHTML = Array.from(selected.values()).map(x => {
      const checked = (leader === x.masv) ? 'checked' : '';
      return `
        <div class="row">
          <div class="left">
            <span class="txt"><strong>${escapeHtml(x.masv)}</strong> — ${escapeHtml(x.name)}</span>
          </div>
          <div style="display:flex; align-items:center; gap:10px;">
            <label style="font-size:12px;color:#4b5563; display:flex; align-items:center; gap:6px; cursor:pointer;">
              <input type="radio" name="leader_ui" value="${escapeHtml(x.masv)}" ${checked}>
              Nhóm trưởng
            </label>
            <button type="button" class="btn-mini" data-remove="${escapeHtml(x.masv)}">Bỏ</button>
          </div>
        </div>
      `;
    }).join('');

    selectedList.querySelectorAll('[data-remove]').forEach(btn => {
      btn.addEventListener('click', () => removeMember(btn.getAttribute('data-remove')));
    });

    selectedList.querySelectorAll('input[name="leader_ui"]').forEach(r => {
      r.addEventListener('change', () => {
        leader = r.value;
        toast('Đã chọn nhóm trưởng', leader);
      });
    });
  }

  function syncHiddenInputs() {
    // members[]
    hiddenMembers.innerHTML = '';
    for (const masv of selected.keys()) {
      const inp = document.createElement('input');
      inp.type = 'hidden';
      inp.name = 'members[]';
      inp.value = masv;
      hiddenMembers.appendChild(inp);
    }
    // leader
    leaderHidden.value = leader || '';
  }

  function addMember(masv) {
    const max = getMax();
    if (selected.size >= max) {
      toast('Không thể thêm', `Đã đạt tối đa ${max} SV.`);
      return;
    }
    const sv = available.find(x => x.masv === masv);
    if (!sv) return;

    selected.set(masv, { masv, name: `${sv.hodem} ${sv.ten}`.trim() });
    // auto set leader nếu chưa có
    if (!leader) leader = masv;

    updateCounter();
    renderSelected();
    renderAvailable();
  }

  function removeMember(masv) {
    selected.delete(masv);
    if (leader === masv) {
      // auto chuyển leader sang 1 thành viên còn lại
      leader = selected.size ? Array.from(selected.keys())[0] : '';
    }
    updateCounter();
    renderSelected();
    renderAvailable();
  }

  function clearSelected() {
    selected.clear();
    leader = '';
    updateCounter();
    renderSelected();
    renderAvailable();
    toast('Đã xóa danh sách đã chọn');
  }

  async function loadMembersByFilter(resetSelected = true) {
    const mamon = mamonEl.value;
    const malop = malopEl.value;
    const key = `${mamon}|${malop}`;

    if (!mamon || !malop) {
      available = [];
      if (resetSelected) clearSelected();
      loadState.textContent = 'Chưa chọn môn/lớp';
      renderAvailable();
      return;
    }

    // nếu đổi filter khác => reset selection để tránh sai dữ liệu
    if (resetSelected && lastKey && lastKey !== key) {
      clearSelected();
      toast('Đã reset thành viên', 'Vì bạn vừa đổi môn/lớp.');
    }
    lastKey = key;

    loading = true;
    loadState.textContent = 'Đang tải...';
    renderAvailable();

    try {
      const url = `api_get_sinhvien.php?mamon=${encodeURIComponent(mamon)}&malop=${encodeURIComponent(malop)}`;
      const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
      const json = await res.json();
      available = (json && json.ok) ? (json.data || []) : [];
      loadState.textContent = `Đã tải ${available.length} SV`;
    } catch (e) {
      available = [];
      loadState.textContent = 'Lỗi tải dữ liệu';
      toast('Không tải được danh sách SV', 'Kiểm tra đường dẫn api_get_sinhvien.php');
    } finally {
      loading = false;
      renderAvailable();
    }
  }

  // events
  mamonEl.addEventListener('change', () => loadMembersByFilter(true));
  malopEl.addEventListener('change', () => loadMembersByFilter(true));

  qAvailable.addEventListener('input', renderAvailable);

  maxInput.addEventListener('change', () => {
    if (maxInput.value < 1) maxInput.value = 1;
    enforceMax();
    updateCounter();
    renderSelected();
    renderAvailable();
  });

  btnClear.addEventListener('click', clearSelected);

  frm.addEventListener('submit', (e) => {
    // sync hidden inputs before submit
    syncHiddenInputs();

    // client-side quick check (server vẫn check lại)
    const mamon = mamonEl.value;
    const malop = malopEl.value;
    const tenNhom = (document.getElementById('ten_nhom').value || '').trim();

    if (!mamon || !malop) {
      e.preventDefault();
      toast('Thiếu thông tin', 'Bạn chưa chọn môn và lớp.');
      return;
    }
    if (!tenNhom) {
      e.preventDefault();
      toast('Thiếu thông tin', 'Bạn chưa nhập mã/tên nhóm.');
      return;
    }
    if (selected.size === 0) {
      e.preventDefault();
      toast('Chưa chọn sinh viên', 'Chọn ít nhất 1 sinh viên.');
      return;
    }
    if (!leader) {
      e.preventDefault();
      toast('Chưa chọn nhóm trưởng', 'Chọn 1 thành viên làm nhóm trưởng.');
      return;
    }

    // lock submit
    btnSubmit.classList.add('btn-loading');
    btnSubmit.disabled = true;
  });

  // init
  updateCounter();
  renderSelected();
  renderAvailable();
  loadMembersByFilter(false);
})();
</script>

</body>
</html>
<?php
$conn->close();
include_once __DIR__ . '/../../includes/footer.php';
