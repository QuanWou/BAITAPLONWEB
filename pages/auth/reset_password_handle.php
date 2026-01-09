<?php
session_start();
require_once __DIR__ . '/../../config/db.php';

$token  = trim($_POST['token'] ?? '');
$rid    = (int)($_POST['rid'] ?? 0);
$mk_moi = (string)($_POST['mk_moi'] ?? '');
$mk_lai = (string)($_POST['mk_lai'] ?? '');

function back_with_err(string $token, int $rid, string $err): void {
  header('Location: reset_password.php?token=' . urlencode($token) . '&rid=' . (int)$rid . '&err=' . urlencode($err));
  exit;
}

if ($token === '' || $rid <= 0) {
  header('Location: forgot_password.php?err=' . urlencode('Liên kết không hợp lệ. Vui lòng yêu cầu gửi lại.'));
  exit;
}

if ($mk_moi === '' || $mk_lai === '') {
  back_with_err($token, $rid, 'Vui lòng nhập đầy đủ.');
}
if ($mk_moi !== $mk_lai) {
  back_with_err($token, $rid, 'Mật khẩu nhập lại không khớp.');
}
if (mb_strlen($mk_moi) < 6) {
  back_with_err($token, $rid, 'Mật khẩu tối thiểu 6 ký tự.');
}

$conn->begin_transaction();

try {
  // 1) Khóa  reset bằng FOR UPDATE
  $stmt = $conn->prepare("
    SELECT id, username, token_hash, expires_at, used
    FROM t_password_resets
    WHERE id = ?
    LIMIT 1
    FOR UPDATE
  ");
  $stmt->bind_param("i", $rid);
  $stmt->execute();
  $row = $stmt->get_result()->fetch_assoc();
  $stmt->close();

  if (!$row) {
    throw new Exception('Reset row not found');
  }
  if ((int)$row['used'] === 1) {
    throw new Exception('Token already used');
  }
  if (strtotime($row['expires_at']) < time()) {
    throw new Exception('Token expired');
  }
  if (empty($row['token_hash']) || !password_verify($token, $row['token_hash'])) {
    throw new Exception('Token mismatch');
  }

  $username = $row['username'];

  // 2) Update password
  $newHash = password_hash($mk_moi, PASSWORD_DEFAULT);
  $stmt = $conn->prepare("
    UPDATE t_taikhoan
    SET password_hash = ?
    WHERE username = ? AND trangthai = 1
    LIMIT 1
  ");
  $stmt->bind_param("ss", $newHash, $username);
  $stmt->execute();

  // Nếu không update được dòng nào => user không hợp lệ
  if ($stmt->affected_rows <= 0) {
    $stmt->close();
    throw new Exception('User not active / not found');
  }
  $stmt->close();

  // 3) Mark token used + used_at
  $stmt = $conn->prepare("
    UPDATE t_password_resets
    SET used = 1, used_at = NOW()
    WHERE id = ?
    LIMIT 1
  ");
  $stmt->bind_param("i", $rid);
  $stmt->execute();
  $stmt->close();

  // 4) Vô hiệu các token khác của user
  $stmt = $conn->prepare("
    UPDATE t_password_resets
    SET used = 1, used_at = NOW()
    WHERE username = ? AND used = 0
  ");
  $stmt->bind_param("s", $username);
  $stmt->execute();
  $stmt->close();

  $conn->commit();

  header('Location: login.php?reset=1&u=' . urlencode($username));
  exit;

} catch (Throwable $e) {
  $conn->rollback();
  error_log('[RESET_PASSWORD_HANDLE_ERROR] ' . $e->getMessage());
  back_with_err($token, $rid, 'Liên kết không hợp lệ hoặc đã hết hạn.');
}
