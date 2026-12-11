<?php
include __DIR__ . '/../../config/database.php';

$sql_users = "SELECT * from users";
$users_result = mysqli_query($conn, $sql_users);
?>
<div class="table-responsive users" data-bs-theme="light">
    <table class="table">
        <thead>
            <tr>
                <th>id</th>
                <th>username</th>
                <th>password</th>
                <th>display_name</th>
                <th>email</th>
                <th>avatar</th>
                <th>role</th>
                <th>created_at</th>
                <th>updated_at</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = mysqli_fetch_assoc($users_result)) { ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td><?php echo $row['username']; ?></td>
                    <td><?php echo $row['password']; ?></td>
                    <td><?php echo $row['display_name']; ?></td>
                    <td><?php echo $row['email']; ?></td>
                    <td><?php echo $row['avatar']; ?></td>
                    <td><?php echo $row['role']; ?></td>
                    <td><?php echo $row['created_at']; ?></td>
                    <td><?php echo $row['updated_at']; ?></td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
</div>
