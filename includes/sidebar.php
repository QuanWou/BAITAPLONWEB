<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$current = $current ?? '';
$hoten   = $_SESSION['hoten'] ?? $_SESSION['username'] ?? 'Người dùng';
$role    = $_SESSION['role'] ?? '';

// Xác định trang "home" theo role
$homeUrl = '../dashboard/index.php';
if ($role === 'giangvien') {
    $homeUrl = '../giangvien/home.php';
} elseif ($role === 'sinhvien') {
    $homeUrl = '../sinhvien/home.php';
}

// Label vai trò dưới footer
$roleLabel = 'Người dùng';
if ($role === 'admin') {
    $roleLabel = 'Admin';
} elseif ($role === 'giangvien') {
    $roleLabel = 'Giảng viên';
} elseif ($role === 'sinhvien') {
    $roleLabel = 'Sinh viên';
}
?>
<aside class="sidebar">
    <!-- Logo -->
    <div class="sidebar-logo">
        <div class="sidebar-logo-icon"><a href="<?= htmlspecialchars($homeUrl) ?>">
            <span class="brand-letter" style="color: #fff;">C</span>
        </a></div>
        <a href="<?= htmlspecialchars($homeUrl) ?>">
            <span class="sidebar-logo-text">CLASSWORK</span>
        </a>
    </div>


    <nav class="sidebar-nav">

        <!-- Dashboard / Tổng quan (ai cũng có) -->
        <a href="<?= htmlspecialchars($homeUrl) ?>"
           class="nav-item <?= $current === 'dashboard' ? 'active' : '' ?>">
            <span class="nav-item-icon">
                <!-- SVG giữ nguyên -->
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 21v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21m0 0h4.5V3.545M12.75 21h7.5V10.75M2.25 21h1.5m18 0h-18M2.25 9l4.5-1.636M18.75 3l-1.5.545m0 6.205 3 1m1.5.5-1.5-.5M6.75 7.364V3h-3v18m3-13.636 10.5-3.819" />
                </svg>
            </span>
            <span>Tổng quan</span>
        </a>

        <?php if ($role === 'admin' || $role === 'giangvien'): ?>
        <!-- Nhóm: Quản lý BTL (admin + giảng viên) -->

        <!-- Đề tài BTL -->
        <a href="../detai/index.php"
           class="nav-item <?= $current === 'detai' ? 'active' : '' ?>">
            <span class="nav-item-icon">
                <svg data-slot="icon" fill="none" stroke-width="1.5" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M15.59 14.37a6 6 0 0 1-5.84 7.38v-4.8m5.84-2.58a14.98 14.98 0 0 0 6.16-12.12A14.98 14.98 0 0 0 9.631 8.41m5.96 5.96a14.926 14.926 0 0 1-5.841 2.58m-.119-8.54a6 6 0 0 0-7.381 5.84h4.8m2.581-5.84a14.927 14.927 0 0 0-2.58 5.84m2.699 2.7c-.103.021-.207.041-.311.06a15.09 15.09 0 0 1-2.448-2.448 14.9 14.9 0 0 1 .06-.312m-2.24 2.39a4.493 4.493 0 0 0-1.757 4.306 4.493 4.493 0 0 0 4.306-1.758M16.5 9a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0Z"></path>
                </svg>
            </span>
            <span>Đề tài</span>
        </a>

        <?php if ($role === 'giangvien'): ?>
        <!-- Đề tài SV đề xuất (chỉ giảng viên) -->
        <a href="../giangvien/detai_de_xuat.php"
           class="nav-item <?= $current === 'gv_detai_de_xuat' ? 'active' : '' ?>">
            <span class="nav-item-icon">★</span>
            <span>Đề tài SV đề xuất</span>
        </a>
        <?php endif; ?>

        <!-- Tiến độ BTL: admin + giảng viên -->
        <a href="../thuchien/index.php"
           class="nav-item <?= $current === 'thuchien' ? 'active' : '' ?>">
            <span class="nav-item-icon">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M12 9.75v6.75m0 0-3-3m3 3 3-3m-8.25 6a4.5 4.5 0 0 1-1.41-8.775 5.25 5.25 0 0 1 10.233-2.33 3 3 0 0 1 3.758 3.848A3.752 3.752 0 0 1 18 19.5H6.75Z" />
                </svg>
            </span>
            <span>Duyệt đề tài</span>
        </a>

        <!-- Chấm điểm: admin + giảng viên -->
        <a href="../diem/index.php"
           class="nav-item <?= $current === 'diem' ? 'active' : '' ?>">
            <span class="nav-item-icon">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="size-5">
                  <path fill-rule="evenodd" d="M10 1c-1.828 0-3.623.149-5.371.435a.75.75 0 0 0-.629.74v.387c-.827.157-1.642.345-2.445.564a.75.75 0 0 0-.552.698 5 5 0 0 0 4.503 5.152 6 6 0 0 0 2.946 1.822A6.451 6.451 0 0 1 7.768 13H7.5A1.5 1.5 0 0 0 6 14.5V17h-.75C4.56 17 4 17.56 4 18.25c0 .414.336.75.75.75h10.5a.75.75 0 0 0 .75-.75c0-.69-.56-1.25-1.25-1.25H14v-2.5a1.5 1.5 0 0 0-1.5-1.5h-.268a6.453 6.453 0 0 1-.684-2.202 6 6 0 0 0 2.946-1.822 5 5 0 0 0 4.503-5.152.75.75 0 0 0-.552-.698A31.804 31.804 0 0 0 16 2.562v-.387a.75.75 0 0 0-.629-.74A33.227 33.227 0 0 0 10 1ZM2.525 4.422C3.012 4.3 3.504 4.19 4 4.09V5c0 .74.134 1.448.38 2.103a3.503 3.503 0 0 1-1.855-2.68Zm14.95 0a3.503 3.503 0 0 1-1.854 2.68C15.866 6.449 16 5.74 16 5v-.91c.496.099.988.21 1.475.332Z" clip-rule="evenodd" />
                </svg>
            </span>
            <span>Điểm số</span>
        </a>

        <!-- Báo cáo: admin + giảng viên -->
        <a href="../baocao/index.php"
           class="nav-item <?= $current === 'baocao' ? 'active' : '' ?>">
            <span class="nav-item-icon">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z" />
                </svg>
            </span>
            <span>Báo cáo</span>
        </a>
        <?php endif; ?>

        <?php if ($role === 'admin'): ?>
        <!-- Nhóm: Quản lý danh mục (chỉ admin) -->

        <!-- Lớp học -->
        <a href="../lop/index.php"
           class="nav-item <?= $current === 'lop' ? 'active' : '' ?>">
            <span class="nav-item-icon">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="size-5">
                  <path fill-rule="evenodd" d="M1 2.75A.75.75 0 0 1 1.75 2h10.5a.75.75 0 0 1 0 1.5H12v13.75a.75.75 0 0 1-.75.75h-1.5a.75.75 0 0 1-.75-.75v-2.5a.75.75 0 0 0-.75-.75h-2.5a.75.75 0 0 0-.75.75v2.5a.75.75 0 0 1-.75.75h-2.5a.75.75 0 0 1 0-1.5H2v-13h-.25A.75.75 0 0 1 1 2.75ZM4 5.5a.5.5 0 0 1 .5-.5h1a.5.5 0 0 1 .5.5v1a.5.5 0 0 1-.5.5h-1a.5.5 0 0 1-.5-.5v-1ZM4.5 9a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5h-1ZM8 5.5a.5.5 0 0 1 .5-.5h1a.5.5 0 0 1 .5.5v1a.5.5 0 0 1-.5.5h-1a.5.5 0 0 1-.5-.5v-1ZM8.5 9a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5h-1ZM14.25 6a.75.75 0 0 0-.75.75V17a1 1 0 0 0 1 1h3.75a.75.75 0 0 0 0-1.5H18v-9h.25a.75.75 0 0 0 0-1.5h-4Zm.5 3.5a.5.5 0 0 1 .5-.5h1a.5.5 0 0 1 .5.5v1a.5.5 0 0 1-.5.5h-1a.5.5 0 0 1-.5-.5v-1Zm.5 3.5a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5h-1Z" clip-rule="evenodd" />
                </svg>
            </span>
            <span>Lớp học</span>
        </a>

        <!-- Sinh viên -->
        <a href="../sinhvien/index.php"
           class="nav-item <?= $current === 'sinhvien' ? 'active' : '' ?>">
            <span class="nav-item-icon">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342M6.75 15a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Zm0 0v-3.675A55.378 55.378 0 0 1 12 8.443m-7.007 11.55A5.981 5.981 0 0 0 6.75 15.75v-1.5" />
                </svg>
            </span>
            <span>Sinh viên</span>
        </a>

        <!-- Giảng viên -->
        <a href="../giangvien/index.php"
           class="nav-item <?= $current === 'giangvien' ? 'active' : '' ?>">
            <span class="nav-item-icon">
                <svg data-slot="icon" fill="none" stroke-width="1.5" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z"></path>
                </svg>
            </span>
            <span>Giảng viên</span>
        </a>

        <!-- Môn học -->
        <a href="../monhoc/index.php"
           class="nav-item <?= $current === 'monhoc' ? 'active' : '' ?>">
            <span class="nav-item-icon">
                <!-- icon quyển sách / subject -->
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="size-5">
                  <path d="M4 4a2 2 0 0 1 2-2h8.5A1.5 1.5 0 0 1 16 3.5v11.879a1.5 1.5 0 0 1-2.146 1.342L11 15.618l-2.854 1.103A1.5 1.5 0 0 1 6 15.379V4Z" />
                  <path d="M4 4H3a1 1 0 0 0-1 1v10.5A1.5 1.5 0 0 0 3.5 17H4V4Z" />
                </svg>
            </span>
            <span>Môn học</span>
        </a>

        <!-- Cài đặt hệ thống: chỉ admin -->
        <a href="../settings/index.php"
           class="nav-item <?= $current === 'settings' ? 'active' : '' ?>">
            <span class="nav-item-icon">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17 17.25 21A2.652 2.652 0 0 0 21 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 1 1-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 0 0 4.486-6.336l-3.276 3.277a3.004 3.004 0 0 1-2.25-2.25l3.276-3.276a4.5 4.5 0 0 0-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085m-1.745 1.437L5.909 7.5H4.5L2.25 3.75l1.5-1.5L7.5 4.5v1.409l4.26 4.26m-1.745 1.437 1.745-1.437m6.615 8.206L15.75 15.75M4.867 19.125h.008v.008h-.008v-.008Z" />
                </svg>
            </span>
            <span>Cài đặt</span>
        </a>
        <?php endif; ?>
    </nav>

    <!-- footer -->
    <div class="sidebar-footer">
        <a href="../dashboard/index.php"><div class="sidebar-user">
            <div class="sidebar-user-avatar">
                <?= strtoupper(substr($hoten, 0, 1)) ?>
            </div>
            <div class="sidebar-user-info">
                <h4><?= htmlspecialchars($hoten) ?></h4>
                <p><?= htmlspecialchars($roleLabel) ?></p>
            </div>
        </div></a>
    </div>
</aside>
