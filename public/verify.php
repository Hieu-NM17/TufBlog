<?php
session_start();
require __DIR__ . '/../app/config/database.php';
$token = trim($_GET['token'] ?? '');
if (!empty($token)) {
    $verify = "SELECT id FROM users WHERE verify_token = '$token' AND is_verified = 0 LIMIT 1";
    $verify_result = mysqli_query($conn, $verify);
    $verify_result = mysqli_fetch_assoc($verify_result);

    if ($verify_result) {
        $verify_update = "UPDATE users SET is_verified = 1, verify_token = NULL WHERE id = '{$verify_result['id']}'";
        $verify_update_rs = mysqli_query($conn, $verify_update);

        $_SESSION['success'] = 'Xác nhận email thành công, bạn có thể đăng nhập!';
        header('Location: login.php');
        exit;
    } else {
        echo 'Link không hợp lệ hoặc tài khoản đã được xác nhận trước đó';
    }
}
else {
    echo 'Thiếu mã xác nhận!';
}
