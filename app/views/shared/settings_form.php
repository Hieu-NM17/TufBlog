<?php
$settingsAction = $settingsAction ?? 'settings.php';
$logoutUrl = $logoutUrl ?? 'logout.php';
$showLogoutCard = $showLogoutCard ?? true;
$message = $message ?? '';
$messageType = $messageType ?? '';
?>
<div class="settings-container">
    <?php if ($message !== ''): ?>
        <div class="settings-alert settings-alert--<?= htmlspecialchars($messageType) ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <!-- 1. Đổi tên hiển thị -->
    <section class="settings-card">
        <h2 class="settings-card__title">Tên hiển thị</h2>
        <form method="post" action="<?= htmlspecialchars($settingsAction) ?>" class="settings-form">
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
        <form method="post" action="<?= htmlspecialchars($settingsAction) ?>" class="settings-form">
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

    <!-- 2. Đổi ảnh đại diện -->
    <section class="settings-card">
        <h2 class="settings-card__title">Ảnh đại diện</h2>
        <form method="post" action="<?= htmlspecialchars($settingsAction) ?>" enctype="multipart/form-data" class="settings-form">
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
        <form method="post" action="<?= htmlspecialchars($settingsAction) ?>" class="settings-form">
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

    <?php if ($showLogoutCard): ?>
        <!-- 4. Đăng xuất -->
        <section class="settings-card settings-card--logout">
            <div>
                <h2 class="settings-card__title" style="margin-bottom: 4px;">Đăng xuất</h2>
                <p class="settings-form__hint" style="margin: 0;">Thoát khỏi tài khoản <strong>@<?= htmlspecialchars($user['username']) ?></strong></p>
            </div>
            <a href="<?= htmlspecialchars($logoutUrl) ?>" class="settings-logout-btn" onclick="return confirm('Bạn có chắc muốn đăng xuất?');">
                <i class="bi bi-box-arrow-right"></i> Đăng xuất
            </a>
        </section>
    <?php endif; ?>
</div>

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
