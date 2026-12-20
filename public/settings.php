<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

include __DIR__ . '/../app/config/database.php';

$userId = (int) $_SESSION['user_id'];
$defaultAvatar = '/assets/images/default-avatar.jpg';

// Lấy thông tin người dùng hiện tại từ database
$sqlUser = "SELECT id, username, display_name, email, password, avatar, role, bio, birth_date, hometown, gender FROM users WHERE id = $userId LIMIT 1";
$resUser = mysqli_query($conn, $sqlUser);
$user = mysqli_fetch_assoc($resUser);

if (!$user) {
    header('Location: login.php');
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
            $validExt = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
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
                $uploadDir = 'upload/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $newFileName = 'avatar_' . $userId . '_' . time() . '.' . $ext;
                $targetPath = $uploadDir . $newFileName;

                if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                    $avatarUrl = '/' . $targetPath;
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

$pageTitle = 'Cài đặt - TufBlog';
$activePage = 'settings';
$styles = ['base.css', 'layout.css', 'home.css', 'settings.css'];
include __DIR__ . '/../app/views/layouts/header.php';
?>

<body>
    <?php include __DIR__ . '/../app/views/layouts/sidebar.php'; ?>

    <main class="main-content settings-main">
        <div class="main-content__header">
            <span class="main-content__title">Cài đặt</span>
        </div>

        <div class="settings-container">
            <?php if ($message !== ''): ?>
                <div class="settings-alert settings-alert--<?= $messageType ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <!-- 1. Đổi tên hiển thị -->
            <section class="settings-card">
                <h2 class="settings-card__title">Tên hiển thị</h2>
                <form method="post" action="settings.php" class="settings-form">
                    <div class="settings-form__group">
                        <label for="displayNameInput" class="settings-form__label">Tên hiển thị mới</label>
                        <input
                            type="text"
                            id="displayNameInput"
                            name="display_name"
                            class="settings-form__input"
                            value="<?= htmlspecialchars($currentDisplayName) ?>"
                            maxlength="100"
                            required>
                    </div>
                    <button type="submit" name="update_display_name" class="btn btn--primary">Lưu tên</button>
                </form>
            </section>

            <!-- 1b. Đổi email -->
            <section class="settings-card">
                <h2 class="settings-card__title">Email</h2>
                <form method="post" action="settings.php" class="settings-form">
                    <div class="settings-form__group">
                        <label for="emailInput" class="settings-form__label">Địa chỉ email</label>
                        <input
                            type="email"
                            id="emailInput"
                            name="email"
                            class="settings-form__input"
                            value="<?= htmlspecialchars($user['email'] ?? '') ?>"
                            maxlength="100"
                            required>
                    </div>
                    <button type="submit" name="update_email" class="btn btn--primary">Lưu email</button>
                </form>
            </section>

            <!-- 1c. Thông tin cá nhân -->
            <section class="settings-card">
                <h2 class="settings-card__title">Thông tin cá nhân</h2>
                <form method="post" action="settings.php" class="settings-form">
                    <div class="settings-form__group">
                        <label for="bioInput" class="settings-form__label">Bio</label>
                        <textarea
                            id="bioInput"
                            name="bio"
                            class="settings-form__input settings-form__input--textarea"
                            maxlength="500"
                            rows="3"
                            placeholder="Giới thiệu đôi nét về bạn..."><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
                    </div>
                    <div class="settings-form__row">
                        <div class="settings-form__group">
                            <label for="birthDateInput" class="settings-form__label">Ngày sinh</label>
                            <input
                                type="date"
                                id="birthDateInput"
                                name="birth_date"
                                class="settings-form__input"
                                value="<?= htmlspecialchars($user['birth_date'] ?? '') ?>"
                                max="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="settings-form__group">
                            <label for="genderInput" class="settings-form__label">Giới tính</label>
                            <select id="genderInput" name="gender" class="settings-form__input">
                                <option value="">Chưa chọn</option>
                                <option value="male" <?= ($user['gender'] ?? '') === 'male' ? 'selected' : '' ?>>Nam</option>
                                <option value="female" <?= ($user['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Nữ</option>
                                <option value="other" <?= ($user['gender'] ?? '') === 'other' ? 'selected' : '' ?>>Khác</option>
                            </select>
                        </div>
                    </div>
                    <div class="settings-form__group">
                        <label for="hometownInput" class="settings-form__label">Quê quán</label>
                        <input
                            type="text"
                            id="hometownInput"
                            name="hometown"
                            class="settings-form__input"
                            value="<?= htmlspecialchars($user['hometown'] ?? '') ?>"
                            maxlength="100"
                            placeholder="Ví dụ: Hà Nội">
                    </div>
                    <button type="submit" name="update_profile_info" class="btn btn--primary">Lưu thông tin</button>
                </form>
            </section>

            <!-- 2. Đổi ảnh đại diện -->
            <section class="settings-card">
                <h2 class="settings-card__title">Ảnh đại diện</h2>
                <form method="post" action="settings.php" enctype="multipart/form-data" class="settings-form">
                    <div class="settings-avatar-row">
                        <img src="<?= htmlspecialchars($currentAvatar) ?>" alt="Ảnh đại diện" id="avatarPreview" class="settings-avatar-preview">
                        <div class="settings-avatar-controls">
                            <input type="file" name="avatar" id="avatarInput" accept="image/*" class="settings-file-input" required>
                            <p class="settings-form__hint">Hỗ trợ JPG, PNG, GIF, WEBP (tối đa 10MB).</p>
                        </div>
                    </div>
                    <button type="submit" name="update_avatar" class="btn btn--primary">Cập nhật ảnh</button>
                </form>
            </section>

            <!-- 3. Đổi mật khẩu -->
            <section class="settings-card">
                <h2 class="settings-card__title">Đổi mật khẩu</h2>
                <form method="post" action="settings.php" class="settings-form">
                    <div class="settings-form__group">
                        <label for="currentPassword" class="settings-form__label">Mật khẩu hiện tại</label>
                        <input type="password" id="currentPassword" name="current_password" class="settings-form__input" required>
                    </div>
                    <div class="settings-form__group">
                        <label for="newPassword" class="settings-form__label">Mật khẩu mới</label>
                        <input type="password" id="newPassword" name="new_password" class="settings-form__input" required>
                    </div>
                    <div class="settings-form__group">
                        <label for="confirmPassword" class="settings-form__label">Nhập lại mật khẩu mới</label>
                        <input type="password" id="confirmPassword" name="confirm_password" class="settings-form__input" required>
                    </div>
                    <button type="submit" name="update_password" class="btn btn--primary">Đổi mật khẩu</button>
                </form>
            </section>

            <?php if (($user['role'] ?? '') === 'admin'): ?>
                <!-- 4. Quay lại trang quản trị (chỉ admin) -->
                <section class="settings-card settings-card--logout">
                    <div>
                        <h2 class="settings-card__title" style="margin-bottom: 4px;">Trang quản trị</h2>
                        <p class="settings-form__hint" style="margin: 0;">Quay lại trang bảng dữ liệu để thêm, sửa, xóa.</p>
                    </div>
                    <a href="/admin/index.php?page=users" class="settings-admin-btn">
                        <i class="bi bi-speedometer2"></i> Quay lại trang quản trị
                    </a>
                </section>
            <?php endif; ?>

            <!-- 5. Đăng xuất -->
            <section class="settings-card settings-card--logout">
                <div>
                    <h2 class="settings-card__title" style="margin-bottom: 4px;">Đăng xuất</h2>
                    <p class="settings-form__hint" style="margin: 0;">Thoát khỏi tài khoản <strong>@<?= htmlspecialchars($user['username']) ?></strong></p>
                </div>
                <a href="logout.php" class="settings-logout-btn" onclick="return confirm('Bạn có chắc muốn đăng xuất?');">
                    <i class="bi bi-box-arrow-right"></i> Đăng xuất
                </a>
            </section>
        </div>
    </main>

    <script>
        // Xem trước ảnh đại diện khi chọn file mới
        const avatarInput = document.getElementById('avatarInput');
        const avatarPreview = document.getElementById('avatarPreview');
        if (avatarInput) {
            avatarInput.addEventListener('change', function () {
                const file = this.files[0];
                if (file) {
                    avatarPreview.src = URL.createObjectURL(file);
                }
            });
        }
    </script>
</body>

</html>
