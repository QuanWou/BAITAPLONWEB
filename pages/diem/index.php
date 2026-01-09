<?php
// pages/diem/index.php
require_once __DIR__ . '/../../includes/auth.php';
require_any_role(['giangvien', 'admin']); // chỉ GV + Admin
require_once __DIR__ . '/../../config/db.php';
include_once __DIR__ . '/../../includes/header.php';

$hoten = $_SESSION['hoten'] ?? $_SESSION['username'] ?? 'Người dùng';
$role  = $_SESSION['role'] ?? '';
$magv  = $_SESSION['magv'] ?? null;


$whereExtra = '';
if ($role === 'giangvien' && $magv) {
    $safeMagv   = $conn->real_escape_string($magv);
    $whereExtra = "WHERE d.magv_huongdan = '{$safeMagv}'";
}

$sql = "
    SELECT
        t.id,
        mh.mamon, mh.tenmon,
        l.malop, l.tenlop,
        sv.masv, sv.hodem, sv.ten,
        d.tendetai,
        t.diemso, t.trangthai
    FROM t_thuchien_btl t
    JOIN t_sinhvien sv ON t.masv = sv.masv
    JOIN t_detai d     ON t.madetai = d.madetai
    JOIN t_monhoc mh   ON d.mamon = mh.mamon
    LEFT JOIN t_lop l  ON sv.malop = l.malop
    $whereExtra
    ORDER BY l.tenlop, sv.masv, mh.tenmon
";
$rs = $conn->query($sql);


$byClass   = []; // key = malop (hoặc 'NOCLASS') => ['malop','tenlop','students'=>[masv=>...]]
$bySubject = []; // key = mamon => summary

if ($rs && $rs->num_rows > 0) {
    while ($r = $rs->fetch_assoc()) {

        // --- Group theo lớp ---
        $keyClass = $r['malop'] ?: 'NOCLASS';
        if (!isset($byClass[$keyClass])) {
            $byClass[$keyClass] = [
                'malop'    => $r['malop'],
                'tenlop'   => $r['tenlop'],
                'students' => []
            ];
        }

        // --- Group theo sinh viên (mỗi SV 1 dòng) ---
        $masv = $r['masv'] ?? '';
        if (!isset($byClass[$keyClass]['students'][$masv])) {
            $byClass[$keyClass]['students'][$masv] = [
                'masv'  => $r['masv'],
                'hoten' => trim(($r['hodem'] ?? '') . ' ' . ($r['ten'] ?? '')),
                'items' => [] // danh sách môn của SV
            ];
        }

        $byClass[$keyClass]['students'][$masv]['items'][] = [
            'id'        => $r['id'],
            'mamon'     => $r['mamon'],
            'tenmon'    => $r['tenmon'],
            'tendetai'  => $r['tendetai'],
            'diemso'    => $r['diemso'],
            'trangthai' => $r['trangthai'],
        ];

        // --- Tổng quan theo môn (chip) ---
        $keySubj = $r['mamon'] ?: 'NOSUBJ';
        if (!isset($bySubject[$keySubj])) {
            $bySubject[$keySubj] = [
                'mamon'           => $r['mamon'],
                'tenmon'          => $r['tenmon'],
                'sv_count'        => 0,
                'scored_count'    => 0,
                'sum_score'       => 0,
                'completed_count' => 0
            ];
        }
        $bySubject[$keySubj]['sv_count']++;

        if ($r['diemso'] !== null && $r['diemso'] !== '') {
            $bySubject[$keySubj]['scored_count']++;
            $bySubject[$keySubj]['sum_score'] += (float)$r['diemso'];
        }
        if (($r['trangthai'] ?? '') === 'Hoàn thành') {
            $bySubject[$keySubj]['completed_count']++;
        }
    }
}
?>
<div class="app-layout">
    <?php
    $current = 'diem';
    include __DIR__ . '/../../includes/sidebar.php';
    ?>

    <section class="main">
        <div class="topbar">
            <div class="topbar-left">
  <button type="button" class="menu-btn" id="sidebarToggle" aria-label="Thu/Mở sidebar">
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
      <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
    </svg>
  </button>

  <div class="topbar-title">
    <h1>Điểm nhóm bài tập lớn</h1>
    <span>Chấm điểm theo từng nhóm </span>
  </div>
</div>
            <div class="topbar-right">
                <div class="user-pill">
          <a href="../dashboard/index.php"><div class="user-avatar"><?= strtoupper(substr($hoten, 0, 1)) ?></div></a>
        </div>
            </div>
        </div>

        <div class="card card-full">
            <div class="card-header">
                <div>
                    <div class="card-title">Tổng quan điểm BTL</div>
                    <div class="card-sub">
                        Chọn <b>môn học</b> để lọc thẻ môn trong từng sinh viên.
                        Đang xem: <b id="currentSubjectLabel">Tất cả môn học</b>
                    </div>
                </div>
            </div>

            <style>
                .subject-filters{display:flex;flex-wrap:wrap;gap:10px;padding:10px 12px 4px;}
                .subject-chip{
                    border-radius:999px;border:1px solid #e5e7eb;padding:6px 10px;font-size:12px;background:#fff;
                    cursor:pointer;display:flex;flex-direction:column;align-items:flex-start;min-width:170px;
                    box-shadow:0 1px 2px rgba(15,23,42,0.04);transition:background .15s,border-color .15s,box-shadow .15s;
                }
                .subject-chip:hover{border-color:#4f46e5;box-shadow:0 3px 8px rgba(79,70,229,0.15);}
                .subject-chip.active{border-color:#4f46e5;background:#eef2ff;}
                .subject-chip-title{font-weight:600;}
                .subject-chip-meta{font-size:11px;color:#6b7280;margin-top:2px;line-height:1.4;}

                /* thẻ môn trong 1 SV */
                .sv-item{
                    margin:6px 0;padding:8px 10px;border:1px solid #e5e7eb;border-radius:12px;background:#fff;
                }
                .sv-item-head{display:flex;gap:8px;align-items:center;flex-wrap:wrap;}
                .sv-item-title{font-weight:600;font-size:13px;}
                .sv-item-sub{font-size:12px;color:#6b7280;margin-top:4px;line-height:1.45;}

                .mini-badge{
                    font-size:11px;padding:3px 8px;border-radius:999px;border:1px solid #e5e7eb;background:#f8fafc;
                }
                .mini-badge.success{background:#ecfdf5;border-color:#a7f3d0;color:#065f46;}
                .mini-badge.warning{background:#fffbeb;border-color:#fcd34d;color:#92400e;}
                .mini-badge.danger{background:#fef2f2;border-color:#fecaca;color:#991b1b;}
                .mini-badge.info{background:#eff6ff;border-color:#bfdbfe;color:#1e40af;}
                .score-low{color:#dc2626;}
                .score-ok{color:#0f5132;}
            </style>

            <?php if (!empty($bySubject)): ?>
                <div style="padding:0 12px;color:#111827;font-weight:600;margin-top:8px;">Bộ lọc theo môn học</div>
                <div class="subject-filters">
                    <div class="subject-chip active" data-subject="" data-label="Tất cả môn học">
                        <span class="subject-chip-title">Tất cả môn học</span>
                        <span class="subject-chip-meta">
                            Tổng lượt SV-môn:
                            <?php
                            $totalSv = 0;
                            foreach ($bySubject as $s) $totalSv += $s['sv_count'];
                            echo (int)$totalSv;
                            ?>
                        </span>
                    </div>

                    <?php foreach ($bySubject as $s):
                        $avg = ($s['scored_count'] > 0) ? round($s['sum_score'] / $s['scored_count'], 1) : null;
                        $rate = ($s['sv_count'] > 0) ? round($s['completed_count'] * 100 / $s['sv_count']) : 0;
                    ?>
                        <div class="subject-chip"
                             data-subject="<?= htmlspecialchars($s['mamon']) ?>"
                             data-label="<?= htmlspecialchars($s['mamon'].' — '.$s['tenmon']) ?>">
                            <span class="subject-chip-title">
                                <?= htmlspecialchars($s['mamon'].' — '.$s['tenmon']) ?>
                            </span>
                            <span class="subject-chip-meta">
                                Lượt: <b><?= (int)$s['sv_count'] ?></b>
                                <?php if ($avg !== null): ?>
                                    &nbsp;|&nbsp; TB: <b><?= $avg ?></b>
                                <?php endif; ?>
                                &nbsp;|&nbsp; Hoàn thành: <b><?= $rate ?>%</b>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div style="padding:10px 12px;color:#888;">
                    Chưa có dữ liệu điểm BTL để tổng hợp.
                </div>
            <?php endif; ?>

            <hr style="border:none;border-top:1px solid #e5e7eb;margin:10px 0 0;">

            <?php if (empty($byClass)): ?>
                <div style="padding:10px 12px; color:#888;">Chưa có dữ liệu BTL.</div>
            <?php else: ?>
                <div style="display:flex;flex-direction:column;gap:24px;padding:12px;">
                    <?php foreach ($byClass as $clsKey => $cls): ?>
                        <?php
                        $malop  = $cls['malop'] ?: '(Chưa có mã lớp)';
                        $tenlop = $cls['tenlop'] ?: '(Chưa có tên lớp)';
                        $students = $cls['students']; // [masv => student]
                        ?>
                        <div class="class-block" data-class-block
                             style="border:1px solid #e5e7eb;border-radius:12px;padding:12px;">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                                <div>
                                    <h3 style="margin:0;font-size:15px;">
                                        Lớp: <strong><?= htmlspecialchars($malop) ?></strong> — <?= htmlspecialchars($tenlop) ?>
                                    </h3>
                                    <div style="font-size:12px;color:#6b7280;margin-top:2px;">
                                        Số sinh viên: <?= count($students) ?>
                                    </div>
                                </div>
                            </div>

                            <div style="overflow-x:auto;">
                                <table style="width:100%; border-collapse:collapse; font-size:13px;">
                                    <thead>
                                    <tr style="text-align:left; border-bottom:1px solid #eceffa;">
                                        <th style="padding:8px 6px;width:50px;">#</th>
                                        <th style="padding:8px 6px;width:120px;">Mã SV</th>
                                        <th style="padding:8px 6px;width:220px;">Họ tên</th>
                                        <th style="padding:8px 6px;">Kết quả theo môn</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php $i = 1; foreach ($students as $sv): ?>
                                        <tr style="border-bottom:1px solid #f0f2ff;" data-student-row>
                                            <td style="padding:10px 6px;vertical-align:top;"><?= $i++ ?></td>
                                            <td style="padding:10px 6px;vertical-align:top;"><?= htmlspecialchars($sv['masv']) ?></td>
                                            <td style="padding:10px 6px;vertical-align:top;"><?= htmlspecialchars($sv['hoten']) ?></td>
                                            <td style="padding:10px 6px;">
                                                <?php foreach ($sv['items'] as $it):
                                                    $status = $it['trangthai'] ?? '';
                                                    $statusClass = 'info';
                                                    if ($status === 'Hoàn thành') $statusClass = 'success';
                                                    elseif ($status === 'Đang thực hiện' || $status === 'Đang làm') $statusClass = 'warning';
                                                    elseif ($status === 'Chưa hoàn thành') $statusClass = 'danger';

                                                    $score = $it['diemso'];
                                                    $scoreCls = '';
                                                    if ($score !== null && $score !== '') {
                                                        $scoreCls = ((float)$score < 5) ? 'score-low' : 'score-ok';
                                                    }
                                                ?>
                                                    <div class="sv-item" data-item-subject="<?= htmlspecialchars($it['mamon']) ?>">
                                                        <div class="sv-item-head">
                                                            <span class="sv-item-title">
                                                                <?= htmlspecialchars(($it['mamon'] ?? '').' — '.($it['tenmon'] ?? '')) ?>
                                                            </span>
                                                            <span class="mini-badge <?= $statusClass ?>">
                                                                <?= htmlspecialchars($status !== '' ? $status : 'Chưa nộp') ?>
                                                            </span>
                                                            <?php if ($score !== null && $score !== ''): ?>
                                                                <span class="mini-badge">
                                                                    Điểm: <b class="<?= $scoreCls ?>"><?= htmlspecialchars($score) ?></b>
                                                                </span>
                                                            <?php else: ?>
                                                                <span class="mini-badge">Điểm: <b>-</b></span>
                                                            <?php endif; ?>
                                                        </div>

                                                        <div class="sv-item-sub">
                                                            Đề tài: <?= htmlspecialchars($it['tendetai'] ?? '-') ?>
                                                            <?php if (($it['trangthai'] ?? '') === 'Hoàn thành'): ?>
                                                                &nbsp;|&nbsp;
                                                                <a href="sua_diem.php?id=<?= urlencode($it['id']) ?>&popup=1"
                                                                   class="btn btn-secondary btn-sm">Chấm điểm</a>
                                                            <?php else: ?>
                                                                &nbsp;|&nbsp;<span style="color:#999;">Chưa hoàn thành</span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<div id="popup" class="modal hidden" aria-hidden="true">
  <div class="modal__backdrop" data-close></div>
  <div class="modal__box">
    <button class="modal__close" title="Đóng" data-close>&times;</button>
    <iframe id="popupFrame" src="about:blank"></iframe>
  </div>
</div>
<script src="../../public/js/main.js?v=5"></script>

<script>
(function(){
  const popup = document.getElementById('popup');
  const frame = document.getElementById('popupFrame');

  function openPopup(url){
    frame.src = url;
    popup.classList.remove('hidden');
    popup.setAttribute('aria-hidden','false');
  }
  function closePopup(){
    popup.classList.add('hidden');
    popup.setAttribute('aria-hidden','true');
    frame.src = 'about:blank';
    location.reload();
  }

  document.addEventListener('click', function(e){
    const a = e.target.closest('a.btn-sm');
    if (!a) return;
    e.preventDefault();
    openPopup(a.href);
  });

  popup.addEventListener('click', e=>{
    if (e.target.hasAttribute('data-close')) closePopup();
  });

  window.addEventListener('message', ev=>{
    if (ev.data === 'closePopup') closePopup();
  });
})();


(function(){
  const chips       = document.querySelectorAll('.subject-chip');
  const classBlocks = document.querySelectorAll('[data-class-block]');
  const labelEl     = document.getElementById('currentSubjectLabel');

  if (!chips.length) return;

  function applyFilter(subject, label){
    // 1) Ẩn/hiện item theo môn
    document.querySelectorAll('[data-item-subject]').forEach(item=>{
      const s = item.dataset.itemSubject || '';
      item.style.display = (!subject || s === subject) ? '' : 'none';
    });

    // 2) Ẩn dòng SV nếu không còn item nào hiển thị
    document.querySelectorAll('tr[data-student-row]').forEach(row=>{
      const visibleItem = row.querySelector('[data-item-subject]:not([style*="display: none"])');
      row.style.display = visibleItem ? '' : 'none';
    });

    // 3) Ẩn block lớp nếu không còn SV nào hiển thị
    classBlocks.forEach(block=>{
      const visibleRow = block.querySelector('tbody tr[data-student-row]:not([style*="display: none"])');
      block.style.display = visibleRow ? '' : 'none';
    });

    // 4) Update label
    if (labelEl) labelEl.textContent = label || 'Tất cả môn học';
  }

  chips.forEach(chip=>{
    chip.addEventListener('click', function(){
      const subj  = this.dataset.subject || '';
      const label = this.dataset.label || 'Tất cả môn học';
      chips.forEach(c=>c.classList.remove('active'));
      this.classList.add('active');
      applyFilter(subj, label);
    });
  });

  // Mặc định: Tất cả
  const active = document.querySelector('.subject-chip.active') || chips[0];
  if (active) applyFilter(active.dataset.subject || '', active.dataset.label || 'Tất cả môn học');
})();
</script>

<?php
$conn->close();
include_once __DIR__ . '/../../includes/footer.php';
?>
