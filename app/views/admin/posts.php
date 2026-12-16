<?php
$sql_count = [
    "sql_posts" => "SELECT COUNT(*) AS total FROM posts",
    "sql_published" => "SELECT COUNT(*) AS total FROM posts WHERE status = 'published'",
    "sql_draft" => "SELECT COUNT(*) AS total FROM posts WHERE status = 'draft'",
    "sql_likes" => "SELECT COUNT(*) AS total FROM likes"
];

$sql_posts = "SELECT * FROM posts ORDER BY id DESC";
$posts_result = mysqli_query($conn, $sql_posts);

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
            <p>Số bài viết:</p>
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
            <p>Tổng lượt thích:</p>
            <?php echo $stats['sql_likes'] ?>
        </div>
    </div>

    <div class="dashboard__new-posts">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <p class="mb-0">Danh sách bài viết</p>
            <a class="btn btn-sm btn-outline theme-primary" href="index.php?page=post-create">
                <i class="bi bi-plus-lg"></i> Thêm bài viết
            </a>
        </div>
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
                    <?php while ($row = mysqli_fetch_assoc($posts_result)) { ?>
                        <tr>
                            <td class="text-nowrap"><?php echo $row['id']; ?></td>
                            <td class="text-nowrap"><?php echo $row['user_id']; ?></td>
                            <td class="text-nowrap"><?php echo $row['category_id'] ?? ''; ?></td>
                            <td><?php echo htmlspecialchars((string)($row['content'] ?? '')); ?></td>
                            <td class="text-nowrap"><?php echo htmlspecialchars((string)($row['status'] ?? '')); ?></td>
                            <td><?php echo $row['created_at']; ?></td>
                            <td><?php echo $row['updated_at'] ?? ''; ?></td>
                            <td>
                                <div class="d-flex gap-2 justify-content-center text-nowrap">
                                    <a class="btn btn-sm btn-outline theme-primary" href="index.php?page=post-update&id=<?php echo $row['id'] ?>">Cập nhật</a>
                                    <a class="btn btn-sm btn-outline theme-danger" href="index.php?page=post-delete&id=<?php echo $row['id'] ?>" onclick="return confirm('Bạn có chắc muốn xoá bài viết này?');">Xoá</a>
                                </div>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
