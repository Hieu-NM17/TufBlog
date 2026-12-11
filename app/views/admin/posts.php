<?php
include __DIR__ . '/../../config/database.php';

$sql_posts = "SELECT * from posts";
$posts_result = mysqli_query($conn, $sql_posts);
?>
<div class="table-responsive" data-bs-theme="light">
    <table class="table">
        <thead>
            <tr>
                <th>id</th>
                <th>user_id</th>
                <th>category_id</th>
                <th>content</th>
                <th>status</th>
                <th>created_at</th>
                <th>updated_at</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = mysqli_fetch_assoc($posts_result)) { ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td><?php echo $row['user_id']; ?></td>
                    <td><?php echo $row['category_id']; ?></td>
                    <td><?php echo $row['content']; ?></td>
                    <td><?php echo $row['status']; ?></td>
                    <td><?php echo $row['created_at']; ?></td>
                    <td><?php echo $row['updated_at']; ?></td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
</div>
