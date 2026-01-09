<?php
// pages/monhoc/index.php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';
include_once __DIR__ . '/../../includes/header.php';

$hoten = $_SESSION['hoten'] ?? $_SESSION['username'] ?? 'Người dùng';

// ===== XỬ LÝ TÌM KIẾM =====
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$where = '';
if ($q !== '') {
    $safe = $conn->real_escape_string($q);
    $where = "WHERE m.mamon LIKE '%$safe%' 
              OR m.tenmon LIKE '%$safe%' 
              OR m.hinhthucthi LIKE '%$safe%'
              OR m.hocky LIKE '%$safe%'
              OR k.tenkhoa LIKE '%$safe%'";
}

// Lấy danh sách môn học
$sql = "SELECT m.mamon, m.tenmon, m.sotc, m.hinhthucthi, m.hocky, k.tenkhoa
        FROM t_monhoc m
        LEFT JOIN t_khoa k ON m.makhoa = k.makhoa
        $where
        ORDER BY m.mamon";
$result = $conn->query($sql);
?>
<div class="app-layout">
    <?php
    $current = 'monhoc';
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
    <h1>Danh mục môn học</h1>
    <span>Quản lý các môn có bài tập lớn trong khoa</span>
  </div>
</div>
            <div class="topbar-right">
                
                <form method="get" class="search-box" style="display:flex;align-items:center;gap:6px;">
                    <div class="input-search" style="display:flex;align-items:center;background:#fff;border:1px solid #ddd;border-radius:6px;padding:4px 8px;">
                        <svg width="20" height="20" viewBox="0 0 24 24"
       fill="none" stroke="currentColor" stroke-width="1.5"
       xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <path stroke-linecap="round" stroke-linejoin="round"
          d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
  </svg>
                        <input class="input" type="text" name="q"
                               placeholder="Tìm mã, tên môn, khoa..." 
                               value="<?= htmlspecialchars($q) ?>"
                               style="border:none;outline:none;min-width:200px;">
                    </div>
                    <button class="btn btn-primary" type="submit" style="padding:6px 14px;">Tìm</button>
                    <?php if ($q !== ''): ?>
                        <a class="btn btn-ghost" href="index.php" style="padding:6px 14px;">Xóa lọc</a>
                    <?php endif; ?>
                </form>

                <div class="user-pill">
          <a href="../dashboard/index.php"><div class="user-avatar"><?= strtoupper(substr($hoten, 0, 1)) ?></div></a>
        </div>
            </div>
        </div>

        <div class="card card-full">
            <div class="card-header">
                <div>
                    <div class="card-title">Danh sách môn học</div>
                    <div class="card-sub">
                    </div>
                </div>
                <a href="them_monhoc.php" class="btn-chip">+ Thêm môn học</a>

            </div>

            <?php if ($q !== ''): ?>
                <p style="margin:8px 0 0 12px; color:#555;">
                    Tìm thấy <b><?= $result ? $result->num_rows : 0 ?></b> môn học cho từ khóa "<em><?= htmlspecialchars($q) ?></em>".
                </p>
            <?php endif; ?>

            <div style="overflow-x:auto; margin-top:8px;">
                <table style="width:100%; border-collapse:collapse; font-size:13px;">
                    <thead>
                    <tr style="text-align:left; border-bottom:1px solid #eceffa;">
                        <th style="padding:8px 6px;">Mã môn</th>
                        <th style="padding:8px 6px;">Tên môn</th>
                        <th style="padding:8px 6px;">Số TC</th>
                        <th style="padding:8px 6px;">Hình thức thi</th>
                        <th style="padding:8px 6px;">Học kỳ</th>
                        <th style="padding:8px 6px;">Khoa</th>
                        <th style="padding:8px 6px; text-align:center;">Thao tác</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr style="border-bottom:1px solid #f0f2ff;">
                                <td style="padding:7px 6px;"><?php echo htmlspecialchars($row['mamon']); ?></td>
                                <td style="padding:7px 6px;"><?php echo htmlspecialchars($row['tenmon']); ?></td>
                                <td style="padding:7px 6px;"><?php echo htmlspecialchars($row['sotc']); ?></td>
                                <td style="padding:7px 6px;"><?php echo htmlspecialchars($row['hinhthucthi']); ?></td>
                                <td style="padding:7px 6px;"><?php echo htmlspecialchars($row['hocky']); ?></td>
                                <td style="padding:7px 6px;"><?php echo htmlspecialchars($row['tenkhoa']); ?></td>
                                <td style="padding:7px 6px; text-align:center;">
                                    <a href="sua_monhoc.php?mamon=<?= urlencode($row['mamon']) ?>" 
                                       style="margin-right:8px; text-decoration:none;">Sửa</a>

                                    <a href="xoa_monhoc.php?mamon=<?= urlencode($row['mamon']) ?>" 
                                       style="color:#d13438; text-decoration:none;">Xóa</a>

                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="padding:10px 6px; color:#888;">
                                <?php if ($q !== ''): ?>
                                    Không tìm thấy môn học nào khớp với từ khóa "<em><?= htmlspecialchars($q) ?></em>".
                                <?php else: ?>
                                    Chưa có dữ liệu môn học.
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
<script src="../../public/js/main.js?v=5"></script>

<?php
include_once __DIR__ . '/../../includes/footer.php';
?>