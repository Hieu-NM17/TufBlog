<?php
include __DIR__ . '/../../config/database.php';

$sql_cats = "SELECT * from categories";
$cats_result = mysqli_query($conn, $sql_cats);
?>
<div class="table-responsive cats" data-bs-theme="light">
    <table class="table">
        <thead>
            <tr>
                <th>id</th>
                <th>name</th>
                <th>slug</th>
                <th>description</th>
                <th>created_at</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = mysqli_fetch_assoc($cats_result)) { ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td><?php echo $row['name']; ?></td>
                    <td><?php echo $row['slug']; ?></td>
                    <td><?php echo $row['description']; ?></td>
                    <td><?php echo $row['created_at']; ?></td>
                </tr>
                
            <?php } ?>
        </tbody>
    </table>
</div>
