<?php
require __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$mail = new PHPMailer(true);

try {
    $mail->CharSet = 'UTF-8';
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = '2311062771@hunre.edu.vn';
    $mail->Password = 'cohtjhvverzymdcl';
    $mail->SMTPSecure = 'tls';
    $mail->Port = 587;

    $mail->setFrom('2311062771@hunre.edu.vn', 'Classwork');
    $mail->addAddress('2311062771@hunre.edu.vn');

    $mail->isHTML(true);
    $mail->Subject = 'Test mail Classwork';
    $mail->Body = '<b>Gửi mail thành công 🔥🔥🔥</b>';

    $mail->send();
    echo 'MAIL OK';
} catch (Exception $e) {
    echo 'MAIL ERROR: ' . $mail->ErrorInfo;
}
