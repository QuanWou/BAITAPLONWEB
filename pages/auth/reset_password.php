<?php
session_start();
require_once __DIR__ . '/../../config/db.php';

$token = trim($_GET['token'] ?? '');
$rid   = (int)($_GET['rid'] ?? 0);
$err   = trim($_GET['err'] ?? '');

$showForm = false;

if ($token === '' || $rid <= 0) {
  $err = $err ?: 'Liên kết không hợp lệ (thiếu thông tin). Vui lòng yêu cầu gửi lại.';
} else {
  
  $stmt = $conn->prepare("
    SELECT id, username, email, token_hash, expires_at, used
    FROM t_password_resets
    WHERE id = ? LIMIT 1
  ");
  $stmt->bind_param("i", $rid);
  $stmt->execute();
  $row = $stmt->get_result()->fetch_assoc();
  $stmt->close();

  if (!$row) {
    $err = $err ?: 'Liên kết không hợp lệ hoặc đã bị xoá.';
  } elseif ((int)$row['used'] === 1) {
    $err = $err ?: 'Liên kết này đã được sử dụng. Vui lòng yêu cầu gửi lại.';
  } elseif (strtotime($row['expires_at']) < time()) {
    // hoặc bạn có thể dùng NOW() ở SQL, nhưng check tại PHP cũng OK
    $err = $err ?: 'Liên kết đã hết hạn. Vui lòng yêu cầu gửi lại.';
  } elseif (empty($row['token_hash']) || !password_verify($token, $row['token_hash'])) {
    $err = $err ?: 'Liên kết không hợp lệ. Vui lòng yêu cầu gửi lại.';
  } else {
    $showForm = true;
  }
}
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Đặt lại mật khẩu - Classwork</title>
  <link rel="stylesheet" href="../../public/css/login.css">
</head>
<body>
  <div class="login-container">
    <div class="login-box">
      <div class="login-header">
        <div class="login-logo">C</div>
        <h1>Đặt lại mật khẩu</h1>
        <p>Nhập mật khẩu mới cho tài khoản của bạn</p>
      </div>

      <?php if ($err !== ''): ?>
        <div class="error"><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></div>
      <?php endif; ?>

      <?php if ($showForm): ?>
      <form method="post" action="reset_password_handle.php" autocomplete="off">
        <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="rid" value="<?= (int)$rid ?>">

        <div class="form-group">
          <label>Mật khẩu mới</label>
          <div class="input-wrapper">
            <input class="form-control" type="password" name="mk_moi" required>
          </div>
        </div>

        <div class="form-group">
          <label>Nhập lại mật khẩu mới</label>
          <div class="input-wrapper">
            <input class="form-control" type="password" name="mk_lai" required>
          </div>
        </div>

        <button class="btn btn-primary" type="submit">Cập nhật mật khẩu</button>

        <div style="margin-top:12px;text-align:center;">
          <a class="forgot-link" href="login.php">Quay lại đăng nhập</a>
        </div>
      </form>
      <?php else: ?>
        <div style="margin-top:12px;text-align:center;">
          <a class="forgot-link" href="forgot_password.php">Yêu cầu gửi lại link</a>
        </div>
      <?php endif; ?>

    </div>
  </div>
</body>
</html>
