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

        $verifyLink = 'http://localhost:3000/verify.php?token=';
        $mail->isHTML(true);
        $mail->Subject;
        $mail->Body;

        $mail->send();
        return true;
        
    }
    catch (Exception $e) {
        error_log($mail->ErrorInfo);
        return false;
    }
}
