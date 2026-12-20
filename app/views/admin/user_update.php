<?php
require_once __DIR__ . '/../../config/database.php';

$id = $_GET['id'];
$sql_user = "SELECT * FROM users WHERE id = '$id'";
$user_result = mysqli_query($conn, $sql_user);
$user = mysqli_fetch_assoc($user_result);

$roles = [
    'user'  => 'User',
    'admin' => 'Admin',
];
$currentRole = $user['role'] ?? 'user';

$genders = [
    ''       => '-- Chọn giới tính --',
    'male'   => 'Nam',
    'female' => 'Nữ',
    'other'  => 'Khác',
];
$currentGender = $user['gender'] ?? '';

$verified_options = [
    '0' => 'Chưa xác minh (0)',
    '1' => 'Đã xác minh (1)',
];
$currentVerified = (string)($user['is_verified'] ?? '0');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $display_name = trim($_POST['display_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $avatar = trim($_POST['avatar'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $birth_date = trim($_POST['birth_date'] ?? '');
    $hometown = trim($_POST['hometown'] ?? '');
    $gender = $_POST['gender'] ?? '';
    $role = $_POST['role'] ?? 'user';
    $is_verified = isset($_POST['is_verified']) && $_POST['is_verified'] === '1' ? '1' : '0';
    $verify_token = trim($_POST['verify_token'] ?? '');

    if (!empty($username) && !empty($password) && !empty($role)) {
        $id_sql = mysqli_real_escape_string($conn, (string)$id);
        $username_sql = mysqli_real_escape_string($conn, $username);
        $password_sql = mysqli_real_escape_string($conn, $password);
        $display_name_sql = $display_name !== '' ? "'" . mysqli_real_escape_string($conn, $display_name) . "'" : "NULL";
        $email_sql = $email !== '' ? "'" . mysqli_real_escape_string($conn, $email) . "'" : "NULL";
        $avatar_sql = $avatar !== '' ? "'" . mysqli_real_escape_string($conn, $avatar) . "'" : "NULL";
        $bio_sql = $bio !== '' ? "'" . mysqli_real_escape_string($conn, $bio) . "'" : "NULL";
        $birth_date_sql = $birth_date !== '' ? "'" . mysqli_real_escape_string($conn, $birth_date) . "'" : "NULL";
        $hometown_sql = $hometown !== '' ? "'" . mysqli_real_escape_string($conn, $hometown) . "'" : "NULL";
        $gender_sql = in_array($gender, ['male', 'female', 'other'], true) ? "'$gender'" : "NULL";
        $role_sql = in_array($role, ['user', 'admin'], true) ? "'$role'" : "'user'";
        $verify_token_sql = $verify_token !== '' ? "'" . mysqli_real_escape_string($conn, $verify_token) . "'" : "NULL";

        $sql = "UPDATE `users` SET `username`='$username_sql', `password`='$password_sql', `display_name`=$display_name_sql, `email`=$email_sql, `avatar`=$avatar_sql, `bio`=$bio_sql, `birth_date`=$birth_date_sql, `hometown`=$hometown_sql, `gender`=$gender_sql, `role`=$role_sql, `is_verified`='$is_verified', `verify_token`=$verify_token_sql WHERE id = '$id_sql'";
        $result = mysqli_query($conn, $sql);
        if ($result) {
            header('Location: index.php?page=users');
            exit;
        } else {
            echo 'Cập nhật người dùng thất bại';
        }
    } else {
        echo "<p style='color: red'>Vui lòng nhập đầy đủ thông tin</p>";
    }
}
?>
<form class="vstack gap-3" data-bs-validate novalidate action="index.php?page=user-update&id=<?php echo $id ?>" method="POST">
    <div class="form-field">
        <label for="userId" class="form-label">ID</label>
        <input type="text" class="form-control" name="id" id="userId" value="<?= htmlspecialchars((string)$user['id']) ?>" readonly>
    </div>

    <div class="form-field">
        <label for="userUsername" class="form-label">Username</label>
        <input type="text" class="form-control" name="username" id="userUsername" value="<?= htmlspecialchars((string)($user['username'] ?? '')) ?>">
    </div>

    <div class="form-field">
        <label for="userPassword" class="form-label">Password</label>
        <input type="text" class="form-control" name="password" id="userPassword" value="<?= htmlspecialchars((string)($user['password'] ?? '')) ?>">
    </div>

    <div class="form-field">
        <label for="userDisplayName" class="form-label">Display Name</label>
        <input type="text" class="form-control" name="display_name" id="userDisplayName" value="<?= htmlspecialchars((string)($user['display_name'] ?? '')) ?>">
    </div>

    <div class="form-field">
        <label for="userEmail" class="form-label">Email</label>
        <input type="email" class="form-control" name="email" id="userEmail" value="<?= htmlspecialchars((string)($user['email'] ?? '')) ?>">
    </div>

    <div class="form-field">
        <label for="userAvatar" class="form-label">Avatar</label>
        <input type="text" class="form-control" name="avatar" id="userAvatar" value="<?= htmlspecialchars((string)($user['avatar'] ?? '')) ?>">
    </div>

    <div class="form-field">
        <label for="userBio" class="form-label">Bio</label>
        <textarea class="form-control" name="bio" id="userBio" rows="3"><?= htmlspecialchars((string)($user['bio'] ?? '')) ?></textarea>
    </div>

    <div class="form-field">
        <label for="userBirthDate" class="form-label">Birth Date</label>
        <input type="date" class="form-control" name="birth_date" id="userBirthDate" value="<?= htmlspecialchars((string)($user['birth_date'] ?? '')) ?>">
    </div>

    <div class="form-field">
        <label for="userHometown" class="form-label">Hometown</label>
        <input type="text" class="form-control" name="hometown" id="userHometown" value="<?= htmlspecialchars((string)($user['hometown'] ?? '')) ?>">
    </div>

    <div class="form-field w-8">
        <label for="userGender" class="form-label">Gender</label>
        <select class="form-control" id="userGender" name="gender">
            <?php foreach ($genders as $value => $label): ?>
                <option value="<?= $value ?>" <?= $currentGender === $value ? 'selected' : '' ?>>
                    <?= $label ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-field w-8">
        <label for="userRole" class="form-label">Role</label>
        <select class="form-control" id="userRole" name="role">
            <?php foreach ($roles as $value => $label): ?>
                <option value="<?= $value ?>" <?= $currentRole === $value ? 'selected' : '' ?>>
                    <?= $label ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-field w-8">
        <label for="userIsVerified" class="form-label">Is Verified</label>
        <select class="form-control" id="userIsVerified" name="is_verified">
            <?php foreach ($verified_options as $value => $label): ?>
                <option value="<?= $value ?>" <?= $currentVerified === $value ? 'selected' : '' ?>>
                    <?= $label ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-field">
        <label for="userVerifyToken" class="form-label">Verify Token</label>
        <input type="text" class="form-control" name="verify_token" id="userVerifyToken" value="<?= htmlspecialchars((string)($user['verify_token'] ?? '')) ?>">
    </div>

    <div class="d-flex gap-2">
        <button class="btn btn-solid theme-primary align-self-start" type="submit">Submit</button>
        <a class="btn btn-outline theme-primary align-self-start" href="index.php?page=users">Quay lại</a>
    </div>
</form>
