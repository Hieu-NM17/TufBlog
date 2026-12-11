<?php
require_once __DIR__ . '/../../config/database.php';

$username = '';
$password = '';
$display_name = '';
$email = '';
$avatar = '';
$role = 'user';

$roles = [
    'user'  => 'User',
    'admin' => 'Admin',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $display_name = $_POST['display_name'];
    $email = $_POST['email'];
    $avatar = $_POST['avatar'];
    $role = $_POST['role'];

    if (!empty($username) && !empty($password) && !empty($role)) {
        $sql = "INSERT INTO `users`(`username`, `password`, `display_name`, `email`, `avatar`, `role`) VALUES ('$username', '$password', '$display_name', '$email', '$avatar', '$role')";
        $result = mysqli_query($conn, $sql);
        if ($result) {
            header('Location: index.php?page=users');
            exit;
        } else {
            echo 'Thêm người dùng thất bại';
        }
    } else {
        echo "<p style='color: red'>Vui lòng nhập đầy đủ thông tin</p>";
    }
}
?>
<form class="vstack gap-3" data-bs-validate novalidate action="index.php?page=user-create" method="POST">
    <div class="form-field">
        <label for="userUsername" class="form-label">Username</label>
        <input type="text" class="form-control" name="username" id="userUsername" placeholder="username" value="<?= htmlspecialchars((string)$username) ?>">
    </div>

    <div class="form-field">
        <label for="userPassword" class="form-label">Password</label>
        <input type="text" class="form-control" name="password" id="userPassword" placeholder="123456" value="<?= htmlspecialchars((string)$password) ?>">
    </div>

    <div class="form-field">
        <label for="userDisplayName" class="form-label">Display Name</label>
        <input type="text" class="form-control" name="display_name" id="userDisplayName" placeholder="Tên hiển thị" value="<?= htmlspecialchars((string)$display_name) ?>">
    </div>

    <div class="form-field">
        <label for="userEmail" class="form-label">Email</label>
        <input type="email" class="form-control" name="email" id="userEmail" placeholder="user@example.com" value="<?= htmlspecialchars((string)$email) ?>">
    </div>

    <div class="form-field">
        <label for="userAvatar" class="form-label">Avatar</label>
        <input type="text" class="form-control" name="avatar" id="userAvatar" placeholder="Đường dẫn ảnh đại diện" value="<?= htmlspecialchars((string)$avatar) ?>">
    </div>

    <div class="form-field w-8">
        <label for="userRole" class="form-label">Role</label>
        <select class="form-control" id="userRole" name="role">
            <?php foreach ($roles as $value => $label): ?>
                <option value="<?= $value ?>" <?= $role === $value ? 'selected' : '' ?>>
                    <?= $label ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="d-flex gap-2">
        <button class="btn btn-solid theme-primary align-self-start" type="submit">Submit</button>
        <a class="btn btn-outline theme-primary align-self-start" href="index.php?page=users">Quay lại</a>
    </div>
</form>
