<?php
// app/handlers/settings_handler.php - Xử lý cập nhật cài đặt tài khoản (dùng chung cho User & Admin)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit;
}

if (!isset($conn)) {
    include __DIR__ . '/../config/database.php';
}

$userId = (int) $_SESSION['user_id'];
$defaultAvatar = '/assets/images/default-avatar.jpg';

// Lấy thông tin người dùng hiện tại từ database
$sqlUser = "SELECT id, username, display_name, email, password, avatar, role, bio, birth_date, hometown, gender FROM users WHERE id = $userId LIMIT 1";
$resUser = mysqli_query($conn, $sqlUser);
$user = mysqli_fetch_assoc($resUser);

if (!$user) {
    header('Location: /login.php');
    exit;
}

$message = '';
$messageType = ''; // 'success' hoặc 'error'

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Đổi tên hiển thị
    if (isset($_POST['update_display_name'])) {
        $newDisplayName = trim($_POST['display_name'] ?? '');
        if ($newDisplayName === '' || mb_strlen($newDisplayName, 'UTF-8') > 100) {
            $message = 'Tên hiển thị phải từ 1 đến 100 ký tự.';
            $messageType = 'error';
        } else {
            $nameSafe = mysqli_real_escape_string($conn, $newDisplayName);
            mysqli_query($conn, "UPDATE users SET display_name = '$nameSafe' WHERE id = $userId");
            $user['display_name'] = $newDisplayName;
            $message = 'Đã cập nhật tên hiển thị thành công!';
            $messageType = 'success';
        }
    }

    // 1b. Đổi email
    if (isset($_POST['update_email'])) {
        $newEmail = trim($_POST['email'] ?? '');
        if ($newEmail === '' || mb_strlen($newEmail, 'UTF-8') > 100 || !filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            $message = 'Vui lòng nhập địa chỉ email hợp lệ.';
            $messageType = 'error';
        } else {
            $emailSafe = mysqli_real_escape_string($conn, $newEmail);
            $checkEmail = mysqli_query($conn, "SELECT id FROM users WHERE email = '$emailSafe' AND id != $userId LIMIT 1");
            if ($checkEmail && mysqli_num_rows($checkEmail) > 0) {
                $message = 'Email này đã được sử dụng bởi tài khoản khác.';
                $messageType = 'error';
            } else {
                mysqli_query($conn, "UPDATE users SET email = '$emailSafe' WHERE id = $userId");
                $user['email'] = $newEmail;
                $message = 'Đã cập nhật email thành công!';
                $messageType = 'success';
            }
        }
    }

    // 1c. Cập nhật thông tin cá nhân (bio, ngày sinh, quê quán, giới tính)
    if (isset($_POST['update_profile_info'])) {
        $newBio = trim($_POST['bio'] ?? '');
        $newBirthDate = trim($_POST['birth_date'] ?? '');
        $newHometown = trim($_POST['hometown'] ?? '');
        $newGender = $_POST['gender'] ?? '';

        $errors = [];

        if (mb_strlen($newBio, 'UTF-8') > 500) {
            $errors[] = 'Bio tối đa 500 ký tự.';
        }

        if ($newBirthDate !== '') {
            $dateObj = DateTime::createFromFormat('Y-m-d', $newBirthDate);
            $isValidDate = $dateObj && $dateObj->format('Y-m-d') === $newBirthDate;
            if (!$isValidDate) {
                $errors[] = 'Ngày sinh không hợp lệ.';
            } elseif ($newBirthDate > date('Y-m-d')) {
                $errors[] = 'Ngày sinh không thể ở trong tương lai.';
            }
        }

        if (mb_strlen($newHometown, 'UTF-8') > 100) {
            $errors[] = 'Quê quán tối đa 100 ký tự.';
        }

        if (!in_array($newGender, ['', 'male', 'female', 'other'], true)) {
            $errors[] = 'Giới tính không hợp lệ.';
        }

        if (!empty($errors)) {
            $message = implode(' ', $errors);
            $messageType = 'error';
        } else {
            $bioSql = $newBio !== '' ? "'" . mysqli_real_escape_string($conn, $newBio) . "'" : 'NULL';
            $birthDateSql = $newBirthDate !== '' ? "'" . mysqli_real_escape_string($conn, $newBirthDate) . "'" : 'NULL';
            $hometownSql = $newHometown !== '' ? "'" . mysqli_real_escape_string($conn, $newHometown) . "'" : 'NULL';
            $genderSql = $newGender !== '' ? "'" . mysqli_real_escape_string($conn, $newGender) . "'" : 'NULL';

            $updated = mysqli_query(
                $conn,
                "UPDATE users SET bio = $bioSql, birth_date = $birthDateSql, hometown = $hometownSql, gender = $genderSql WHERE id = $userId"
            );

            if ($updated) {
                $user['bio'] = $newBio !== '' ? $newBio : null;
                $user['birth_date'] = $newBirthDate !== '' ? $newBirthDate : null;
                $user['hometown'] = $newHometown !== '' ? $newHometown : null;
                $user['gender'] = $newGender !== '' ? $newGender : null;
                $message = 'Đã cập nhật thông tin cá nhân thành công!';
                $messageType = 'success';
            } else {
                $message = 'Không thể cập nhật thông tin cá nhân.';
                $messageType = 'error';
            }
        }
    }

    // 2. Đổi ảnh đại diện
    if (isset($_POST['update_avatar'])) {
        if (empty($_FILES['avatar']['name'])) {
            $message = 'Vui lòng chọn một file ảnh.';
            $messageType = 'error';
        } else {
            $file = $_FILES['avatar'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $validExt = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
            $isImage = !empty($file['tmp_name']) && getimagesize($file['tmp_name']) !== false;

            if ($file['error'] !== 0) {
                $message = 'Tải ảnh lên thất bại.';
                $messageType = 'error';
            } elseif (!$validExt || !$isImage) {
                $message = 'Chỉ chấp nhận file ảnh (jpg, jpeg, png, gif, webp).';
                $messageType = 'error';
            } elseif ($file['size'] > 10 * 1024 * 1024) {
                $message = 'Kích thước ảnh tối đa là 10MB.';
                $messageType = 'error';
            } else {
                $uploadDir = __DIR__ . '/../../public/upload/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $newFileName = 'avatar_' . $userId . '_' . time() . '.' . $ext;
                $targetPath = $uploadDir . $newFileName;

                if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                    $avatarUrl = '/upload/' . $newFileName;
                    $avatarSafe = mysqli_real_escape_string($conn, $avatarUrl);
                    mysqli_query($conn, "UPDATE users SET avatar = '$avatarSafe' WHERE id = $userId");
                    $user['avatar'] = $avatarUrl;
                    $message = 'Đã cập nhật ảnh đại diện thành công!';
                    $messageType = 'success';
                } else {
                    $message = 'Không thể lưu file ảnh.';
                    $messageType = 'error';
                }
            }
        }
    }

    // 3. Đổi mật khẩu
    if (isset($_POST['update_password'])) {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($currentPassword !== $user['password']) {
            $message = 'Mật khẩu hiện tại không đúng.';
            $messageType = 'error';
        } elseif (strlen($newPassword) < 2) {
            $message = 'Mật khẩu mới phải có ít nhất 2 ký tự.';
            $messageType = 'error';
        } elseif ($newPassword !== $confirmPassword) {
            $message = 'Xác nhận mật khẩu mới không khớp.';
            $messageType = 'error';
        } else {
            $passSafe = mysqli_real_escape_string($conn, $newPassword);
            mysqli_query($conn, "UPDATE users SET password = '$passSafe' WHERE id = $userId");
            $user['password'] = $newPassword;
            $message = 'Đổi mật khẩu thành công!';
            $messageType = 'success';
        }
    }
}

$currentAvatar = !empty($user['avatar']) ? $user['avatar'] : $defaultAvatar;
$currentDisplayName = $user['display_name'] ?: $user['username'];
