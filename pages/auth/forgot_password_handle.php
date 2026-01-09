<?php
session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/mailer.php'; // có sendMail()

/** base url tự tính theo host + thư mục hiện tại */
function base_url(): string {
  $https  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
  $scheme = $https ? 'https' : 'http';
  $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
  $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
  return $scheme . '://' . $host . $dir; // .../pages/auth
}

$email = trim($_POST['email'] ?? '');
if ($email === '') {
  header('Location: forgot_password.php?err=' . urlencode('Vui lòng nhập email.'));
  exit;
}

/* Luôn trả thông báo chung để tránh dò email */
$genericMsg = 'Nếu email hợp lệ, hệ thống đã gửi liên kết đặt lại mật khẩu (kiểm tra cả spam).';

/* 1) Tìm user theo email */
$stmt = $conn->prepare("SELECT username, email FROM t_taikhoan WHERE email = ? AND trangthai = 1 LIMIT 1");
$stmt->bind_param("s", $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

/* Nếu không có user => vẫn trả về chung */
if (!$user || empty($user['email'])) {
  header('Location: forgot_password.php?msg=' . urlencode($genericMsg));
  exit;
}

/* 2) Tạo token (plain) + hash (bcrypt) */
$token     = bin2hex(random_bytes(32));               // gửi qua email
$tokenHash = password_hash($token, PASSWORD_DEFAULT); // lưu DB: $2y$...

/* 3) Vô hiệu token cũ của email này (đánh dấu used + used_at) */
$stmt = $conn->prepare("UPDATE t_password_resets SET used = 1, used_at = NOW() WHERE email = ? AND used = 0");
$stmt->bind_param("s", $user['email']);
$stmt->execute();
$stmt->close();

/* 4) Lưu token mới: expires_at do DB tự tính theo NOW() để không lệch giờ */
$minutes = 2; // hết hạn 2 phút 
$stmt = $conn->prepare("
  INSERT INTO t_password_resets (username, email, token_hash, expires_at, used, created_at)
  VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL $minutes MINUTE), 0, NOW())
");
$stmt->bind_param("sss", $user['username'], $user['email'], $tokenHash);
$stmt->execute();
$rid = $conn->insert_id;

$stmt->close();

/* 5) Link reset */
$resetLink = base_url() . '/reset_password.php?token=' . urlencode($token) . '&rid=' . (int)$rid;

/* 6) Gửi mail (không lộ lỗi ra ngoài) */
try {
  $subject = 'Đặt lại mật khẩu - dear ' . htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') . ' ';
  $html = '
  <div style="font-family:Arial,sans-serif;line-height:1.6;font-size:14px">
    <h2 style="margin:0 0 8px">Đặt lại mật khẩu</h2>

    <p>Bạn (hoặc ai đó) vừa yêu cầu đặt lại mật khẩu cho username: 
      <b>' . htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8') . '</b>
    </p>

    <p>Liên kết có hiệu lực trong <b>' . (int)$minutes . ' phút</b>.</p>

    <p style="margin:18px 0">
      <a href="' . htmlspecialchars($resetLink, ENT_QUOTES, 'UTF-8') . '"
         style="display:inline-block;padding:10px 16px;border-radius:10px;
                background:#2563eb;color:#fff;text-decoration:none;font-weight:600">
        Đặt lại mật khẩu
      </a>
    </p>

    <p style="color:#6b7280;font-size:12px;line-height:1.5">
      Nếu nút không bấm được, hãy copy liên kết này vào trình duyệt:
      <br>
      <span style="word-break:break-all;color:#374151">'
        . htmlspecialchars($resetLink, ENT_QUOTES, 'UTF-8') .
      '</span>
    </p>

    <p>Nếu bạn không yêu cầu, có thể bỏ qua email này.</p>
  </div>
';


  // dùng sendMail() chung
  sendMail($user['email'], $subject, $html);

} catch (Throwable $e) {
  error_log('[FORGOT_PASSWORD_MAIL_ERROR] ' . $e->getMessage());
}

/* 7) Trả về thông báo chung */
header('Location: forgot_password.php?msg=' . urlencode($genericMsg));
exit;
