<?php
// sinhvien/sidebar.php

$current_page = basename($_SERVER['PHP_SELF']);

// ====== LẤY THÔNG TIN NHÓM CỦA SINH VIÊN ======
$groupInfo = ['hasGroup' => false, 'isLeader' => false, 'manhom' => null];

if (($_SESSION['role'] ?? '') === 'sinhvien' && !empty($_SESSION['masv'])) {
    $stmt = $conn->prepare("
        SELECT manhom, is_leader 
        FROM t_nhom_thanhvien 
        WHERE masv = ? 
        LIMIT 1
    ");
    $stmt->bind_param("s", $_SESSION['masv']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $groupInfo = [
            'hasGroup' => true,
            'isLeader' => ((int)$row['is_leader'] === 1),
            'manhom' => (int)$row['manhom']
        ];
    }
    $stmt->close();
}
?>

<aside class="sidebar" id="sidebar">
    <!-- HEADER -->
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <i class="icon-graduation"></i>
            <span>Sinh viên</span>
        </div>
        <button class="sidebar-toggle" id="sidebarToggle">
            <i class="icon-menu"></i>
        </button>
    </div>

    <nav class="sidebar-nav">
        <!-- TỔNG QUAN -->
        <div class="nav-section">
            <div class="nav-section-title">TỔNG QUAN</div>

            <a href="home.php" class="nav-item <?= $current_page === 'home.php' ? 'active' : '' ?>">
                <i class="icon-home"></i> Trang chủ
            </a>

            <a href="btl_cua_toi.php" class="nav-item <?= $current_page === 'btl_cua_toi.php' ? 'active' : '' ?>">
                <i class="icon-book"></i> BTL của tôi
            </a>

            <?php if (!$groupInfo['hasGroup']): ?>
                <a href="btl_dangky.php" class="nav-item <?= $current_page === 'btl_dangky.php' ? 'active' : '' ?>">
                    <i class="icon-plus"></i> Đăng ký đề tài
                </a>
            <?php endif; ?>

            <a href="profile.php" class="nav-item <?= $current_page === 'profile.php' ? 'active' : '' ?>">
                <i class="icon-user"></i> Thông tin cá nhân
            </a>
        </div>

        <!-- CHỨC NĂNG NHÓM -->
        <?php if ($groupInfo['hasGroup']): ?>
            <div class="nav-section">
                <div class="nav-section-title">
                    NHÓM BTL
                    <?php if ($groupInfo['isLeader']): ?>
                        <span style="font-size:10px;color:#60a5fa;margin-left:6px;">(Nhóm trưởng)</span>
                    <?php endif; ?>
                </div>

                <a href="nhom_quanly.php" class="nav-item <?= $current_page === 'nhom_quanly.php' ? 'active' : '' ?>">
                    <i class="icon-users"></i> Nhóm & thành viên
                </a>

                <?php if ($groupInfo['isLeader']): ?>
                    <a href="nhom_phancong.php" class="nav-item <?= $current_page === 'nhom_phancong.php' ? 'active' : '' ?>">
                        <i class="icon-tasks"></i> Phân công công việc
                    </a>
                <?php endif; ?>

                <a href="nhom_tiendo.php" class="nav-item <?= $current_page === 'nhom_tiendo.php' ? 'active' : '' ?>">
                    <i class="icon-check"></i> Tiến độ nhóm
                </a>

                <a href="nhom_nopbai.php" class="nav-item <?= $current_page === 'nhom_nopbai.php' ? 'active' : '' ?>">
                    <i class="icon-folder"></i> Nộp bài nhóm
                </a>
            </div>
        <?php endif; ?>

        <!-- CÀI ĐẶT -->
        <div class="nav-section">
            <div class="nav-section-title">CÀI ĐẶT</div>
            
            <a href="../auth/change_password.php" class="nav-item">
                <i class="icon-lock"></i> Đổi mật khẩu
            </a>
            
            <a href="../auth/logout.php" class="nav-item nav-item-danger">
                <i class="icon-logout"></i> Đăng xuất
            </a>
        </div>
    </nav>
</aside>