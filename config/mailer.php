<?php
// config/mailer.php
require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function make_mailer(): PHPMailer {
    $mail = new PHPMailer(true);

    // Charset
    $mail->CharSet = 'UTF-8';

    // SMTP
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = '2311062771@hunre.edu.vn';     // SMTP user
    $mail->Password   = 'cohtjhvverzymdcl';            // App Password
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;

    // Người gửi mặc định
    $mail->setFrom($mail->Username, 'Classwork');

    return $mail;
}

/**
 * Hàm gửi mail tổng quát
 *
 * @param string|array $to   Email hoặc mảng email
 * @param string       $subject
 * @param string       $htmlBody
 * @param string|null  $textBody
 * @param array        $cc
 * @param array        $bcc
 * @param array        $attachments  [['path'=>'','name'=>'']]
 *
 * @return bool
 */
function sendMail(
    string|array $to,
    string $subject,
    string $htmlBody,
    ?string $textBody = null,
    array $cc = [],
    array $bcc = [],
    array $attachments = []
): bool {
    try {
        $mail = make_mailer();

        /* ===== TO ===== */
        if (is_array($to)) {
            foreach ($to as $email) {
                $mail->addAddress($email);
            }
        } else {
            $mail->addAddress($to);
        }

        /* ===== CC ===== */
        foreach ($cc as $email) {
            $mail->addCC($email);
        }

        /* ===== BCC ===== */
        foreach ($bcc as $email) {
            $mail->addBCC($email);
        }

        /* ===== ATTACHMENTS ===== */
        foreach ($attachments as $file) {
            if (!empty($file['path'])) {
                $mail->addAttachment(
                    $file['path'],
                    $file['name'] ?? ''
                );
            }
        }

        /* ===== CONTENT ===== */
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;
        $mail->AltBody = $textBody ?? strip_tags($htmlBody);

        return $mail->send();

    } catch (Throwable $e) {
        error_log('[MAIL ERROR] ' . $e->getMessage());
        return false;
    }
}
