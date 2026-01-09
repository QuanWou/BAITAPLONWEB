<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';
include_once __DIR__ . '/../../includes/header.php';

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$username = $_SESSION['username'];
$thongbao = "";
$loi = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $mk_cu  = $_POST['mk_cu'] ?? '';
    $mk_moi = $_POST['mk_moi'] ?? '';
    $mk_lai = $_POST['mk_lai'] ?? '';

    if ($mk_cu === '' || $mk_moi === '' || $mk_lai === '') {
        $loi = "Vui lòng nhập đầy đủ các trường.";
    } elseif ($mk_moi !== $mk_lai) {
        $loi = "Mật khẩu mới nhập lại không khớp.";
    } else {
        // Lấy hash mật khẩu hiện tại
        $stmt = $conn->prepare("SELECT password_hash FROM t_taikhoan WHERE username = ? AND trangthai = 1");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$result || !password_verify($mk_cu, $result['password_hash'])) {
            $loi = "Mật khẩu hiện tại không đúng.";
        } else {
            // Cập nhật mật khẩu mới
            $new_hash = password_hash($mk_moi, PASSWORD_DEFAULT);
            $stmt2 = $conn->prepare("UPDATE t_taikhoan SET password_hash = ? WHERE username = ?");
            $stmt2->bind_param("ss", $new_hash, $username);
            if ($stmt2->execute()) {
                $thongbao = "Đổi mật khẩu thành công. Lần sau hãy đăng nhập bằng mật khẩu mới.";
            } else {
                $loi = "Lỗi khi cập nhật mật khẩu: " . $conn->error;
            }
            $stmt2->close();
        }
    }
}
?>

<div class="container" style="max-width:500px;margin:40px auto;background:#fff;border-radius:16px;padding:24px;text-align:center;box-shadow:0 10px 30px rgba(15,23,42,0.08);">
  <h2 style="margin-top:0;">Đổi mật khẩu</h2>
  <p>Tài khoản:<strong><?= htmlspecialchars($username) ?></strong></p>

  <?php if ($loi): ?>
    <p style="color:red;"><?= htmlspecialchars($loi) ?></p>
  <?php endif; ?>

  <?php if ($thongbao): ?>
    <p style="color:green;"><?= htmlspecialchars($thongbao) ?></p>
  <?php endif; ?>

  <form method="post" class="form-grid">
    <label>Mật khẩu hiện tại</label>
    <input class="input" type="password" name="mk_cu" required>

    <label>Mật khẩu mới</label>
    <input class="input" type="password" name="mk_moi" required>

    <label>Nhập lại mật khẩu mới</label>
    <input class="input" type="password" name="mk_lai" required>

    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Đổi mật khẩu</button>
      <a class="btn btn-ghost" href="../sinhvien/home.php">Quay về</a>
    </div>
  </form>
</div>

<?php include_once __DIR__ . '/../../includes/footer.php'; ?>