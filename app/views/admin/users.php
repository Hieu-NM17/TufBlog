<?php
$sql_count = [
    "sql_users" => "SELECT COUNT(*) AS total FROM users",
    "sql_admins" => "SELECT COUNT(*) AS total FROM users WHERE role = 'admin'",
    "sql_members" => "SELECT COUNT(*) AS total FROM users WHERE role = 'user'",
    "sql_verified" => "SELECT COUNT(*) AS total FROM users WHERE is_verified = 1"
];

$sql_users = "SELECT * FROM users ORDER BY id DESC";
$users_result = mysqli_query($conn, $sql_users);

$stats = [];
foreach ($sql_count as $key => $value) {
    $result = mysqli_query($conn, $value);
    $row = $result ? mysqli_fetch_assoc($result) : null;
    $stats[$key] = $row['total'] ?? 0;
}
?>
<div class="dashboard">
    <div class="dashboard__count">
        <div class="dashboard__count-users">
            <p>Tổng người dùng:</p>
            <?php echo $stats['sql_users'] ?>
        </div>

        <div class="dashboard__count-published">
            <p>Quản trị viên:</p>
            <?php echo $stats['sql_admins'] ?>
        </div>

        <div class="dashboard__count-posts">
            <p>Người dùng thường:</p>
            <?php echo $stats['sql_members'] ?>
        </div>

        <div class="dashboard__count-draft">
            <p>Đã xác minh:</p>
            <?php echo $stats['sql_verified'] ?>
        </div>
    </div>

    <div class="dashboard__new-posts">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <p class="mb-0">Danh sách người dùng</p>
            <a class="btn btn-sm btn-outline theme-primary" href="index.php?page=user-create">
                <i class="bi bi-plus-lg"></i> Thêm người dùng
            </a>
        </div>
        <div class="table-responsive users">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th class="text-nowrap">id</th>
                        <th>username</th>
                        <th>password</th>
                        <th>display_name</th>
                        <th>email</th>
                        <th>avatar</th>
                        <th>bio</th>
                        <th class="text-nowrap">birth_date</th>
                        <th>hometown</th>
                        <th class="text-nowrap">gender</th>
                        <th class="text-nowrap">role</th>
                        <th class="text-nowrap">is_verified</th>
                        <th>verify_token</th>
                        <th>created_at</th>
                        <th>updated_at</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $genderLabels = ['male' => 'Nam', 'female' => 'Nữ', 'other' => 'Khác'];
                    while ($row = mysqli_fetch_assoc($users_result)) {
                    ?>
                        <tr>
                            <td class="text-nowrap"><?php echo $row['id']; ?></td>
                            <td><?php echo htmlspecialchars((string)($row['username'] ?? '')); ?></td>
                            <td><?php echo htmlspecialchars((string)($row['password'] ?? '')); ?></td>
                            <td><?php echo htmlspecialchars((string)($row['display_name'] ?? '')); ?></td>
                            <td><?php echo htmlspecialchars((string)($row['email'] ?? '')); ?></td>
                            <td><?php echo htmlspecialchars((string)($row['avatar'] ?? '')); ?></td>
                            <td><?php echo htmlspecialchars((string)($row['bio'] ?? '')); ?></td>
                            <td class="text-nowrap"><?php echo htmlspecialchars((string)($row['birth_date'] ?? '')); ?></td>
                            <td><?php echo htmlspecialchars((string)($row['hometown'] ?? '')); ?></td>
                            <td class="text-nowrap"><?php echo htmlspecialchars($genderLabels[$row['gender'] ?? ''] ?? ''); ?></td>
                            <td class="text-nowrap"><?php echo htmlspecialchars((string)($row['role'] ?? '')); ?></td>
                            <td class="text-nowrap"><?php echo (int)($row['is_verified'] ?? 0) === 1 ? 'Đã xác minh' : 'Chưa xác minh'; ?></td>
                            <td><?php echo htmlspecialchars((string)($row['verify_token'] ?? '')); ?></td>
                            <td><?php echo $row['created_at']; ?></td>
                            <td><?php echo $row['updated_at'] ?? ''; ?></td>
                            <td>
                                <div class="d-flex gap-2 justify-content-center text-nowrap">
                                    <a class="btn btn-sm btn-outline theme-primary" href="index.php?page=user-update&id=<?php echo $row['id'] ?>">Cập nhật</a>
                                    <a class="btn btn-sm btn-outline theme-danger" href="index.php?page=user-delete&id=<?php echo $row['id'] ?>" onclick="return confirm('Bạn có chắc muốn xoá người dùng này?');">Xoá</a>
                                </div>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
