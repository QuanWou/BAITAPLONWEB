<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';

// Chỉ cho role = sinhvien
if (($_SESSION['role'] ?? '') !== 'sinhvien') {
    header("Location: ../dashboard/index.php");
    exit;
}

$masv = $_SESSION['masv'] ?? null;
$hoten_tk = $_SESSION['hoten'] ?? $_SESSION['username'] ?? '';

// Khởi tạo biến
$sv = null;
$message = '';
$messageType = '';

if (!$masv) {
    $message = 'Tài khoản chưa liên kết với sinh viên. Vui lòng liên hệ quản trị viên.';
    $messageType = 'error';
} else {
    $masv_safe = $conn->real_escape_string($masv);
    
    // Xử lý cập nhật thông tin
    if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action']) && $_POST['action'] === 'update') {
        $hodem = trim($_POST['hodem']);
        $ten = trim($_POST['ten']);
        $gioitinh = trim($_POST['gioitinh']);
        $namsinh = $_POST['namsinh'];
        $diachi = trim($_POST['diachi']);
        $email = trim($_POST['email']);
        $dienthoai = trim($_POST['dienthoai']);

        if ($hodem === '' || $ten === '') {
            $message = 'Vui lòng nhập đầy đủ họ tên!';
            $messageType = 'error';
        } else {
            $sql = "UPDATE t_sinhvien SET 
                    hodem = '$hodem',
                    ten = '$ten',
                    gioitinh = '$gioitinh',
                    namsinh = " . ($namsinh !== '' ? "'$namsinh'" : "NULL") . ",
                    diachi = '$diachi',
                    email = '$email',
                    dienthoai = '$dienthoai'
                    WHERE masv = '$masv_safe'";
            
            if ($conn->query($sql) === TRUE) {
                $message = 'Cập nhật thông tin thành công!';
                $messageType = 'success';
                
                // Cập nhật session nếu cần
                $_SESSION['hoten'] = trim($hodem . ' ' . $ten);
            } else {
                $message = 'Lỗi cập nhật: ' . $conn->error;
                $messageType = 'error';
            }
        }
    }

    // Lấy thông tin sinh viên
    $sql = "SELECT sv.*, l.tenlop, l.malop, kh.tenkhoahoc
            FROM t_sinhvien sv
            LEFT JOIN t_lop l ON sv.malop = l.malop
            LEFT JOIN t_khoahoc kh ON l.makhoahoc = kh.makhoahoc
            WHERE sv.masv = '$masv_safe'";
    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        $sv = $result->fetch_assoc();
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Thông tin cá nhân - BTL System</title>
  <link rel="stylesheet" href="../../public/css/style.css">
  <link rel="stylesheet" href="../../public/css/form.css">
  <style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
        background: #f8fafc;
        color: #1e293b;
    }

    .layout {
        display: flex;
        min-height: 100vh;
    }

    .main-content {
        flex: 1;
        margin-left: 260px;
        transition: margin-left 0.3s ease;
    }

    .topbar {
        background: white;
        padding: 24px 32px;
        border-bottom: 1px solid #e2e8f0;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }

    .topbar-content {
        max-width: 900px;
        margin: 0 auto;
    }

    .topbar h1 {
        font-size: 24px;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 4px;
    }

    .topbar-subtitle {
        color: #64748b;
        font-size: 14px;
    }

    .container {
        max-width: 900px;
        margin: 0 auto;
        padding: 32px;
    }

    /* Alert Messages */
    .alert {
        padding: 16px 20px;
        border-radius: 10px;
        margin-bottom: 24px;
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 14px;
        animation: slideDown 0.3s ease;
    }

    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .alert-success {
        background: #dcfce7;
        color: #166534;
        border: 1px solid #86efac;
    }

    .alert-error {
        background: #fef2f2;
        color: #991b1b;
        border: 1px solid #fca5a5;
    }

    .alert-icon {
        font-size: 20px;
    }

    /* Profile Card */
    .profile-card {
        background: white;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.08);
        border: 1px solid #e2e8f0;
        overflow: hidden;
        margin-bottom: 24px;
    }

    .profile-header {
        background: linear-gradient(135deg, #3b82f6, #8b5cf6);
        padding: 40px 32px;
        text-align: center;
        color: white;
    }

    .profile-avatar {
        width: 100px;
        height: 100px;
        border-radius: 50%;
        background: rgba(255,255,255,0.2);
        backdrop-filter: blur(10px);
        border: 4px solid white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 40px;
        font-weight: 700;
        margin: 0 auto 16px;
    }

    .profile-name {
        font-size: 24px;
        font-weight: 700;
        margin-bottom: 4px;
    }

    .profile-id {
        font-size: 14px;
        opacity: 0.9;
    }

    .profile-body {
        padding: 32px;
    }

    /* Info Grid */
    .info-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
        margin-bottom: 32px;
        padding: 24px;
        background: #f8fafc;
        border-radius: 10px;
    }

    .info-item {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .info-label {
        font-size: 12px;
        color: #64748b;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .info-value {
        font-size: 15px;
        color: #0f172a;
        font-weight: 500;
    }

    /* Form Styles */
    .form-section {
        margin-bottom: 32px;
    }

    .section-title {
        font-size: 18px;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 20px;
        padding-bottom: 12px;
        border-bottom: 2px solid #e2e8f0;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .form-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 20px;
    }

    .form-row {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
    }

    .form-group {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .form-label {
        font-size: 14px;
        font-weight: 600;
        color: #334155;
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .required {
        color: #ef4444;
    }

    .form-input {
        padding: 12px 16px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        font-size: 14px;
        transition: all 0.2s;
        background: white;
    }

    .form-input:focus {
        outline: none;
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }

    .form-input:disabled {
        background: #f1f5f9;
        color: #64748b;
        cursor: not-allowed;
    }

    .form-select {
        padding: 12px 16px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        font-size: 14px;
        background: white;
        cursor: pointer;
        transition: all 0.2s;
    }

    .form-select:focus {
        outline: none;
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }

    .form-actions {
        display: flex;
        gap: 12px;
        padding-top: 24px;
        border-top: 1px solid #e2e8f0;
    }

    .btn {
        padding: 12px 24px;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 600;
        text-decoration: none;
        border: none;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.2s;
    }

    .btn-primary {
        background: linear-gradient(135deg, #3b82f6, #2563eb);
        color: white;
        box-shadow: 0 2px 8px rgba(59, 130, 246, 0.3);
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.4);
    }

    .btn-secondary {
        background: white;
        color: #64748b;
        border: 1px solid #e2e8f0;
    }

    .btn-secondary:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
    }

    .btn-ghost {
        background: transparent;
        color: #64748b;
    }

    .btn-ghost:hover {
        background: #f1f5f9;
    }

    /* Statistics Cards */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 16px;
        margin-bottom: 32px;
    }

    .stat-card {
        padding: 20px;
        border-radius: 10px;
        background: white;
        border: 1px solid #e2e8f0;
        text-align: center;
    }

    .stat-value {
        font-size: 32px;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 4px;
    }

    .stat-label {
        font-size: 13px;
        color: #64748b;
    }

    .stat-card.primary {
        background: linear-gradient(135deg, #dbeafe, #bfdbfe);
        border-color: #93c5fd;
    }

    .stat-card.primary .stat-value {
        color: #1e40af;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .main-content {
            margin-left: 0;
        }

        .topbar {
            padding: 16px 20px;
        }

        .container {
            padding: 20px;
        }

        .profile-header {
            padding: 32px 20px;
        }

        .profile-body {
            padding: 20px;
        }

        .info-grid {
            grid-template-columns: 1fr;
            gap: 16px;
            padding: 20px;
        }

        .form-row {
            grid-template-columns: 1fr;
        }

        .stats-grid {
            grid-template-columns: 1fr;
        }

        .form-actions {
            flex-direction: column;
        }

        .btn {
            width: 100%;
            justify-content: center;
        }
    }
  </style>
</head>
<body>

<div class="layout">
    <?php include_once __DIR__ . '/../sinhvien/sidebarr.php'; ?>

    <div class="main-content">
        <div class="topbar">
            <div class="topbar-content">
                <h1> Thông tin cá nhân</h1>
                <div class="topbar-subtitle">Quản lý và cập nhật thông tin của bạn</div>
            </div>
        </div>

        <div class="container">
            <?php if ($message): ?>
                <div class="alert alert-<?= $messageType ?>">
                    <span class="alert-icon"><?= $messageType === 'success' ? '✅' : '⚠️' ?></span>
                    <span><?= htmlspecialchars($message) ?></span>
                </div>
            <?php endif; ?>

            <?php if (!$sv): ?>
                <div class="alert alert-error">
                    <span class="alert-icon">⚠️</span>
                    <span>Không tìm thấy thông tin sinh viên. Vui lòng liên hệ quản trị viên.</span>
                </div>
                <div style="text-align: center; padding: 40px;">
                    <a href="home.php" class="btn btn-primary">← Về trang chủ</a>
                </div>
            <?php else: ?>

                <!-- Profile Header Card -->
                <div class="profile-card">
                    <div class="profile-header">
                        <div class="profile-avatar">
                            <?= strtoupper(substr($sv['ten'], 0, 1)) ?>
                        </div>
                        <div class="profile-name"><?= htmlspecialchars(trim($sv['hodem'].' '.$sv['ten'])) ?></div>
                        <div class="profile-id">Mã sinh viên: <?= htmlspecialchars($sv['masv']) ?></div>
                    </div>

                    <div class="profile-body">
                        <!-- Quick Stats -->
                        <div class="stats-grid">
                            <?php
                            $totalBTL = $conn->query("SELECT COUNT(*) c FROM t_thuchien_btl WHERE masv='$masv_safe'")->fetch_assoc()['c'] ?? 0;
                            $avgScore = $conn->query("SELECT ROUND(AVG(diemso),2) avg FROM t_thuchien_btl WHERE masv='$masv_safe' AND diemso IS NOT NULL")->fetch_assoc()['avg'] ?? 0;
                            $completedBTL = $conn->query("SELECT COUNT(*) c FROM t_thuchien_btl WHERE masv='$masv_safe' AND trangthai='Hoàn thành'")->fetch_assoc()['c'] ?? 0;
                            ?>
                            <div class="stat-card primary">
                                <div class="stat-value"><?= $totalBTL ?></div>
                                <div class="stat-label">Tổng BTL</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-value"><?= number_format($avgScore, 2) ?></div>
                                <div class="stat-label">Điểm TB</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-value"><?= $completedBTL ?></div>
                                <div class="stat-label">Hoàn thành</div>
                            </div>
                        </div>

                        <!-- Read-only Info -->
                        <div class="form-section">
                            <h3 class="section-title">📚 Thông tin học vụ</h3>
                            <div class="info-grid">
                                <div class="info-item">
                                    <div class="info-label">Mã sinh viên</div>
                                    <div class="info-value"><?= htmlspecialchars($sv['masv']) ?></div>
                                </div>
                                <div class="info-item">
                                    <div class="info-label">Lớp</div>
                                    <div class="info-value"><?= htmlspecialchars($sv['tenlop']) ?></div>
                                </div>
                                <div class="info-item">
                                    <div class="info-label">Mã lớp</div>
                                    <div class="info-value"><?= htmlspecialchars($sv['malop']) ?></div>
                                </div>
                                <div class="info-item">
                                    <div class="info-label">Khóa học</div>
                                    <div class="info-value"><?= htmlspecialchars($sv['tenkhoahoc']) ?></div>
                                </div>
                            </div>
                        </div>

                        <!-- Editable Form -->
                        <form method="post" class="form-section">
                            <input type="hidden" name="action" value="update">
                            
                            <h3 class="section-title">✏️ Thông tin cá nhân </h3>

                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">
                                        Họ đệm <span class="required">*</span>
                                    </label>
                                    <input type="text" name="hodem" class="form-input" 
                                           value="<?= htmlspecialchars($sv['hodem']) ?>" required>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">
                                        Tên <span class="required">*</span>
                                    </label>
                                    <input type="text" name="ten" class="form-input" 
                                           value="<?= htmlspecialchars($sv['ten']) ?>" required>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Giới tính</label>
                                    <select name="gioitinh" class="form-select">
                                        <option value="">-- Chọn giới tính --</option>
                                        <option value="Nam" <?= ($sv['gioitinh'] === 'Nam') ? 'selected' : '' ?>>Nam</option>
                                        <option value="Nữ" <?= ($sv['gioitinh'] === 'Nữ') ? 'selected' : '' ?>>Nữ</option>
                                        <option value="Khác" <?= ($sv['gioitinh'] === 'Khác') ? 'selected' : '' ?>>Khác</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">Năm sinh</label>
                                    <input type="date" name="namsinh" class="form-input" 
                                           value="<?= htmlspecialchars($sv['namsinh'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Địa chỉ</label>
                                <input type="text" name="diachi" class="form-input" 
                                       value="<?= htmlspecialchars($sv['diachi'] ?? '') ?>"
                                       placeholder="Nhập địa chỉ của bạn">
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="email" class="form-input" 
                                           value="<?= htmlspecialchars($sv['email'] ?? '') ?>"
                                           placeholder="example@email.com">
                                </div>

                                <div class="form-group">
                                    <label class="form-label">Điện thoại</label>
                                    <input type="text" name="dienthoai" class="form-input" 
                                           value="<?= htmlspecialchars($sv['dienthoai'] ?? '') ?>"
                                           placeholder="0123456789">
                                </div>
                            </div>

                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">
                                    💾 Lưu thay đổi
                                </button>
                                <a href="home.php" class="btn btn-secondary">
                                    ← Quay lại
                                </a>
                                <a href="../auth/change_password.php" class="btn btn-ghost">
                                    🔒 Đổi mật khẩu
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

            <?php endif; ?>
        </div>
    </div>
</div>

<?php $conn->close(); ?>
</body>
</html>