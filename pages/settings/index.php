<?php
// pages/settings/index.php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

$username = $_SESSION['username'] ?? null;
$hoten    = $_SESSION['hoten'] ?? $username ?? 'Người dùng';
$roleSS   = $_SESSION['role'] ?? '';

$msg = '';
$err = '';

function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

$acc = null;
if ($username) {
  $stmt = $conn->prepare("SELECT username, hoten_hienthi, email, password_hash, role, trangthai, magv_lienket, masv_lienket
                          FROM t_taikhoan WHERE username = ? LIMIT 1");
  if ($stmt) {
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $acc = $stmt->get_result()->fetch_assoc();
    $stmt->close();
  }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = $_POST['action'] ?? '';

  if ($action === 'profile') {
    $hoten_hienthi = trim($_POST['hoten_hienthi'] ?? '');
    $email         = trim($_POST['email'] ?? '');

    if ($hoten_hienthi === '') {
      $err = 'Vui lòng nhập tên hiển thị.';
    } else {
      $stmt = $conn->prepare("UPDATE t_taikhoan SET hoten_hienthi = ?, email = ? WHERE username = ?");
      if (!$stmt) {
        $err = 'Lỗi prepare: ' . e($conn->error);
      } else {
        $emailBind = ($email === '') ? null : $email;
        $stmt->bind_param("sss", $hoten_hienthi, $emailBind, $username);
        if ($stmt->execute()) {
          $_SESSION['hoten'] = $hoten_hienthi;
          $msg = 'Đã cập nhật thông tin tài khoản.';
        } else {
          $err = 'Lỗi cập nhật: ' . e($stmt->error);
        }
        $stmt->close();
      }
    }
  }

  // 2) Đổi mật khẩu
  if ($action === 'password') {
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($new === '' || $confirm === '') {
      $err = 'Vui lòng nhập đầy đủ mật khẩu mới và xác nhận.';
    } elseif ($new !== $confirm) {
      $err = 'Xác nhận mật khẩu không khớp.';
    } elseif (!$acc || !password_verify($current, $acc['password_hash'] ?? '')) {
      $err = 'Mật khẩu hiện tại không đúng.';
    } else {
      $hash = password_hash($new, PASSWORD_BCRYPT);
      $stmt = $conn->prepare("UPDATE t_taikhoan SET password_hash = ? WHERE username = ?");
      if (!$stmt) {
        $err = 'Lỗi prepare: ' . e($conn->error);
      } else {
        $stmt->bind_param("ss", $hash, $username);
        if ($stmt->execute()) {
          $msg = 'Đã đổi mật khẩu thành công.';
        } else {
          $err = 'Lỗi đổi mật khẩu: ' . e($stmt->error);
        }
        $stmt->close();
      }
    }
  }

  // 3) Tạo tài khoản 
  if ($action === 'create_account') {
    if ($roleSS !== 'admin') {
      $err = 'Bạn không có quyền tạo tài khoản.';
    } else {
      $newRole   = trim($_POST['new_role'] ?? '');
      $newUser   = trim($_POST['new_username'] ?? '');
      $newPass   = $_POST['new_password2'] ?? '';
      $newName   = trim($_POST['new_hoten'] ?? '');
      $newEmail  = trim($_POST['new_email'] ?? '');
      $linkCode  = trim($_POST['link_code'] ?? ''); // masv hoặc magv

      if (!in_array($newRole, ['sinhvien','giangvien'], true)) {
        $err = 'Vai trò không hợp lệ.';
      } elseif ($newUser === '' || $newPass === '' || $newName === '') {
        $err = 'Vui lòng nhập Username, Mật khẩu và Họ tên.';
      } elseif ($newRole === 'sinhvien' && $linkCode === '') {
        $err = 'Vui lòng nhập Mã sinh viên để liên kết.';
      } elseif ($newRole === 'giangvien' && $linkCode === '') {
        $err = 'Vui lòng nhập Mã giảng viên để liên kết.';
      } else {
        // check username trùng
        $stmt = $conn->prepare("SELECT 1 FROM t_taikhoan WHERE username = ? LIMIT 1");
        $stmt->bind_param("s", $newUser);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
          $err = 'Username đã tồn tại.';
          $stmt->close();
        } else {
          $stmt->close();

          // check tồn tại masv/magv (nếu bảng có)
          if ($newRole === 'sinhvien') {
            $chk = $conn->prepare("SELECT masv FROM t_sinhvien WHERE masv = ? LIMIT 1");
            $chk->bind_param("s", $linkCode);
            $chk->execute();
            $rs = $chk->get_result()->fetch_assoc();
            $chk->close();
            if (!$rs) { $err = 'Không tìm thấy mã sinh viên trong t_sinhvien.'; }
          } else {
            // nếu bảng t_giangvien tồn tại
            $chk = $conn->prepare("SELECT magv FROM t_giangvien WHERE magv = ? LIMIT 1");
            if ($chk) {
              $chk->bind_param("s", $linkCode);
              $chk->execute();
              $rs = $chk->get_result()->fetch_assoc();
              $chk->close();
              if (!$rs) { $err = 'Không tìm thấy mã giảng viên trong t_giangvien.'; }
            }
          }

          if ($err === '') {
            $hash = password_hash($newPass, PASSWORD_BCRYPT);
            $emailBind = ($newEmail === '') ? null : $newEmail;

            // Insert: có cả magv_lienket và masv_lienket (NULL cái không dùng)
            $magv = null; $masv = null;
            if ($newRole === 'giangvien') $magv = $linkCode;
            if ($newRole === 'sinhvien') $masv = $linkCode;

            $stmt = $conn->prepare("
              INSERT INTO t_taikhoan (username, password_hash, hoten_hienthi, email, role, trangthai, magv_lienket, masv_lienket)
              VALUES (?, ?, ?, ?, ?, 1, ?, ?)
            ");
            if (!$stmt) {
              $err = 'Lỗi prepare: ' . e($conn->error) . ' (Nếu DB bạn không có cột masv_lienket, báo mình để sửa đúng tên cột)';
            } else {
              $stmt->bind_param("sssssss", $newUser, $hash, $newName, $emailBind, $newRole, $magv, $masv);
              if ($stmt->execute()) {
                $msg = 'Đã tạo tài khoản ' . $newRole . ' thành công.';
              } else {
                $err = 'Lỗi tạo tài khoản: ' . e($stmt->error);
              }
              $stmt->close();
            }
          }
        }
      }
    }
  }

  // refresh $acc sau POST
  if ($username) {
    $stmt = $conn->prepare("SELECT username, hoten_hienthi, email, password_hash, role, trangthai, magv_lienket, masv_lienket
                            FROM t_taikhoan WHERE username = ? LIMIT 1");
    if ($stmt) {
      $stmt->bind_param("s", $username);
      $stmt->execute();
      $acc = $stmt->get_result()->fetch_assoc();
      $stmt->close();
    }
  }
}

// ===== Layout =====
include_once __DIR__ . '/../../includes/header.php';
?>
<div class="app-layout">
  <?php $current = 'settings'; include __DIR__ . '/../../includes/sidebar.php'; ?>

  <section class="main">
    <div class="topbar">
      <div class="topbar-left">
        <button type="button" class="menu-btn" id="sidebarToggle" aria-label="Thu/Mở sidebar">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
          </svg>
        </button>

        <div class="topbar-title">
          <h1>Cài đặt</h1>
          <span>Quản lý thông tin tài khoản, mật khẩu và tuỳ chọn</span>
        </div>
      </div>
      <div class="topbar-right">
        <div class="user-pill">
          <a href="../dashboard/index.php"><div class="user-avatar"><?= e(strtoupper(substr($hoten, 0, 1))) ?></div></a>
        </div>
      </div>
    </div>

    <div class="settings-wrap">
      <?php if ($msg): ?>
        <div class="alert success" style="margin:12px 0; padding:10px; background:#e8fff1; border:1px solid #b6f0c9; border-radius:8px;">
          <?= e($msg) ?>
        </div>
      <?php endif; ?>
      <?php if ($err): ?>
        <div class="alert error" style="margin:12px 0; padding:10px; background:#fff1f0; border:1px solid #ffd1cf; border-radius:8px; color:#b3261e;">
          <?= e($err) ?>
        </div>
      <?php endif; ?>

      <div class="settings-grid">
        <!-- Thông tin tài khoản -->
        <div class="card">
          <div class="card-header">
            <div>
              <div class="card-title">Thông tin tài khoản</div>
              <div class="card-sub">Cập nhật tên hiển thị và email</div>
            </div>
          </div>

          <form method="post" class="form-grid">
            <input type="hidden" name="action" value="profile">

            <label>Username</label>
            <input class="input" type="text" value="<?= e($acc['username'] ?? $username ?? '') ?>" disabled>

            <label>Tên hiển thị *</label>
            <input class="input" type="text" name="hoten_hienthi" required value="<?= e($acc['hoten_hienthi'] ?? $hoten) ?>">

            <label>Email</label>
            <input class="input" type="email" name="email" value="<?= e($acc['email'] ?? '') ?>">

            <div class="form-actions">
              <button class="btn btn-primary" type="submit">Lưu</button>
            </div>
          </form>
        </div>

        <!-- Đổi mật khẩu -->
        <div class="card">
          <div class="card-header">
            <div>
              <div class="card-title">Đổi mật khẩu</div>
              <div class="card-sub">Nhập mật khẩu hiện tại để xác nhận</div>
            </div>
          </div>

          <form method="post" class="form-grid">
            <input type="hidden" name="action" value="password">

            <label>Mật khẩu hiện tại *</label>
            <input class="input" type="password" name="current_password" required>

            <label>Mật khẩu mới *</label>
            <input class="input" type="password" name="new_password" required>

            <label>Xác nhận *</label>
            <input class="input" type="password" name="confirm_password" required>

            <div class="form-actions">
              <button class="btn btn-primary" type="submit">Đổi</button>
            </div>
          </form>
        </div>

        <!-- Tạo tài khoản (Admin) -->
        <?php if (($roleSS ?? '') === 'admin'): ?>
          <div class="card full">
            <div class="card-header">
              <div>
                <div class="card-title">Tạo tài khoản (Sinh viên / Giảng viên)</div>
                <div class="card-sub">Đăng nhập bằng <b>username</b></div>
              </div>
            </div>

            <form method="post" class="form-grid">
              <input type="hidden" name="action" value="create_account">

              <label>Vai trò *</label>
              <select class="input" name="new_role" required id="roleSelect">
                <option value="sinhvien">Sinh viên</option>
                <option value="giangvien">Giảng viên</option>
              </select>

              <label>Username *</label>
              <input class="input" type="text" name="new_username" required placeholder="vd: 2311062771 hoặc gv2314">

              <label>Mật khẩu *</label>
              <input class="input" type="password" name="new_password2" required>

              <label>Họ tên *</label>
              <input class="input" type="text" name="new_hoten" required placeholder="Tên hiển thị">

              <label>Email</label>
              <input class="input" type="email" name="new_email" placeholder="( bắt buộc)">

              <label id="linkLabel">Mã sinh viên *</label>
              <input class="input" type="text" name="link_code" required placeholder="Nhập masv hoặc magv để liên kết">

              <div class="form-actions">
                <button class="btn btn-primary" type="submit">Tạo tài khoản</button>
              </div>
            </form>
          </div>
        <?php endif; ?>

      </div>
    </div>
  </section>
</div>

<script>
  // Đổi label masv/magv theo role
  (function(){
    const roleSelect = document.getElementById('roleSelect');
    const linkLabel  = document.getElementById('linkLabel');
    if(!roleSelect || !linkLabel) return;
    function sync(){
      linkLabel.textContent = (roleSelect.value === 'giangvien') ? 'Mã giảng viên *' : 'Mã sinh viên *';
    }
    roleSelect.addEventListener('change', sync);
    sync();
  })();
</script>

<script src="../../public/js/main.js?v=5"></script>

<?php
$conn->close();
include_once __DIR__ . '/../../includes/footer.php';
?>
