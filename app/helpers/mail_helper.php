<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/PHPMailer/Exception.php';
require_once __DIR__ . '/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/SMTP.php';

function sendVerificationEmail($toEmail, $displayName, $token)
{
    $mail = new PHPMailer(true);
    try {


        $mail->isSMTP();

        $mail->Host = 'sandbox.smtp.mailtrap.io';
        $mail->SMTPAuth = true;

        $mail->Username = '6a8c41f2752785';
        $mail->Password = '4204558d2d77e3';

        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;

        $mail->Port = 2525;

        $mail->CharSet = 'UTF-8';

        $mail->setFrom('no-reply@tufblog.local', 'TufBlog');
        $mail->addAddress($toEmail, $displayName);

        $verifyLink = 'http://tufblog.test/verify.php?token=' . $token;
        $safeName = htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8');
        $safeLink = htmlspecialchars($verifyLink, ENT_QUOTES, 'UTF-8');

        $mail->isHTML(true);
        $mail->Subject = 'Xác nhận đăng ký tài khoản TufBlog';
        $mail->Body = "
            <p>Xin chào <strong>{$safeName}</strong>,</p>
            <p>Cảm ơn bạn đã đăng ký tài khoản tại TufBlog. Vui lòng nhấn vào liên kết bên dưới để xác nhận email của bạn:</p>
            <p><a href=\"{$safeLink}\">Xác nhận tài khoản</a></p>
            <p>Nếu bạn không thực hiện đăng ký này, vui lòng bỏ qua email.</p>
        ";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log($mail->ErrorInfo);
        return false;
    }
}
