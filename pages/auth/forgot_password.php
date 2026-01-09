<?php
session_start();

$msg = trim($_GET['msg'] ?? '');
$err = trim($_GET['err'] ?? '');
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Quên mật khẩu - Classwork</title>
  <link rel="stylesheet" href="../../public/css/login.css">
</head>
<body>
  <div class="login-container">
    <div class="login-box">
      <div class="login-header">
        <div class="login-logo">C</div>
        <h1>Quên mật khẩu</h1>
        <p>Nhập email để nhận liên kết đặt lại mật khẩu</p>
      </div>

      <?php if ($err !== ''): ?>
        <div class="error"><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></div>
      <?php endif; ?>

      <?php if ($msg !== ''): ?>
        <div class="alert-success" style="margin-bottom:12px;">
          <?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?>
        </div>
      <?php endif; ?>

      <form method="post" action="forgot_password_handle.php" autocomplete="off">
        <div class="form-group">
          <label>Email</label>
          <div class="input-wrapper">
            <input class="form-control"
                   type="email"
                   name="email"
                   placeholder="vd: 2311062xxx@hunre.edu.vn"
                   required>
          </div>
        </div>

        <button class="btn btn-primary" type="submit">Gửi liên kết</button>

        <div style="margin-top:12px;text-align:center;">
          <a class="forgot-link" href="login.php">Quay lại đăng nhập</a>
        </div>
      </form>
    </div>
  </div>
</body>
</html>
