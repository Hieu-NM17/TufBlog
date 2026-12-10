<?php
include __DIR__ . '/../../config/database.php';

$sql_posts = "SELECT * from posts";
$posts_result = mysqli_query($conn, $sql_posts);
?>
<div class="posts">
    <table>
        <tr>
            <th>id</th>
            <th>user_id</th>
            <th>category_id</th>
            <th>title</th>
            <th>slug</th>
            <th>summary</th>
            <th>content</th>
            <th>thumbnail</th>
            <th>status</th>
            <th>created_at</th>
            <th>updated_at</th>
        </tr>

        <?php while ($row = mysqli_fetch_assoc($posts_result)) { ?>
            <tr>
                <td><?php echo $row['id']; ?></td>
                <td><?php echo $row['user_id']; ?></td>
                <td><?php echo $row['category_id']; ?></td>
                <td><?php echo $row['title']; ?></td>
                <td><?php echo $row['slug']; ?></td>
                <td><?php echo $row['summary']; ?></td>
                <td><?php echo $row['content']; ?></td>
                <td><?php echo $row['thumbnail']; ?></td>
                <td><?php echo $row['status']; ?></td>
                <td><?php echo $row['created_at']; ?></td>
                <td><?php echo $row['updated_at']; ?></td>
            </tr>
        <?php } ?>
    </table>
</div>
