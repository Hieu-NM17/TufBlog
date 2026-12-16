<?php
$sql_count = [
    "sql_posts" => "SELECT count(*) as total from posts",
    "sql_published" => "SELECT COUNT(*) AS total FROM posts WHERE status = 'published'",
    "sql_draft" => "SELECT COUNT(*) AS total FROM posts WHERE status = 'draft'",
    "sql_users" => "SELECT COUNT(*) AS total FROM users"
];

$sql_new_posts = "SELECT * from posts order by id desc limit 5";
$new_posts_result = mysqli_query($conn, $sql_new_posts);

$stats = [];
foreach ($sql_count as $key => $value) {
    $result = mysqli_query($conn, $value);
    $row = $result ? mysqli_fetch_assoc($result) : null;
    $stats[$key] = $row['total'] ?? 0;
}

?>
<div class="dashboard">
    <div class="dashboard__count">
        <div class="dashboard__count-posts">
            <p>Số bài viết: </p>
            <?php echo $stats['sql_posts'] ?>
        </div>

        <div class="dashboard__count-published">
            <p>Số bài viết đã đăng:</p>
            <?php echo $stats['sql_published'] ?>
        </div>

        <div class="dashboard__count-draft">
            <p>Số bài viết nháp:</p>
            <?php echo $stats['sql_draft'] ?>
        </div>

        <div class="dashboard__count-users">
            <p>Số người dùng:</p>
            <?php echo $stats['sql_users'] ?>
        </div>
    </div>


    <div class="dashboard__new-posts">
        <p>5 bài viết mới nhất</p>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th class="text-nowrap">id</th>
                        <th class="text-nowrap">user_id</th>
                        <th class="text-nowrap">category_id</th>
                        <th>content</th>
                        <th class="text-nowrap">status</th>
                        <th>created_at</th>
                        <th>updated_at</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    while ($new_posts = mysqli_fetch_assoc($new_posts_result)) {
                    ?>
                        <tr>
                            <td class="text-nowrap"><?php echo $new_posts['id'] ?></td>
                            <td class="text-nowrap"><?php echo $new_posts['user_id'] ?></td>
                            <td class="text-nowrap"><?php echo $new_posts['category_id'] ?></td>
                            <td><?php echo $new_posts['content'] ?></td>
                            <td class="text-nowrap"><?php echo $new_posts['status'] ?></td>
                            <td><?php echo $new_posts['created_at'] ?></td>
                            <td><?php echo $new_posts['updated_at'] ?></td>
                            <td>
                                <div class="d-flex gap-2 justify-content-center text-nowrap">
                                    <a class="btn btn-sm btn-outline theme-primary" href="index.php?page=post-update&id=<?php echo $new_posts['id'] ?>">Cập nhật</a>
                                    <a class="btn btn-sm btn-outline theme-danger" href="index.php?page=post-delete&id=<?php echo $new_posts['id'] ?>" onclick="return confirm('Bạn có chắc muốn xoá bài viết này?');">Xoá</a>
                                </div>
                            </td>
                        </tr>
                    <?php
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>