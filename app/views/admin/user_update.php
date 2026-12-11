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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $display_name = $_POST['display_name'];
    $email = $_POST['email'];
    $avatar = $_POST['avatar'];
    $role = $_POST['role'];

    if (!empty($username) && !empty($password) && !empty($role)) {
        $sql = "UPDATE `users` SET `username`='$username', `password`='$password', `display_name`='$display_name', `email`='$email', `avatar`='$avatar', `role`='$role' WHERE id = '$id'";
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

    <div class="d-flex gap-2">
        <button class="btn btn-solid theme-primary align-self-start" type="submit">Submit</button>
        <a class="btn btn-outline theme-primary align-self-start" href="index.php?page=users">Quay lại</a>
    </div>
</form>
