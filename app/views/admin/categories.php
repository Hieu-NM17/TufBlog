<?php
$sql_count = [
    "sql_categories" => "SELECT COUNT(*) AS total FROM categories",
    "sql_used_categories" => "SELECT COUNT(DISTINCT category_id) AS total FROM posts WHERE category_id IS NOT NULL",
    "sql_empty_categories" => "SELECT COUNT(*) AS total FROM categories c LEFT JOIN posts p ON c.id = p.category_id WHERE p.id IS NULL"
];

$sql_cats = "SELECT * FROM categories ORDER BY id DESC";
$cats_result = mysqli_query($conn, $sql_cats);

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
            <p>Tổng số danh mục:</p>
            <?php echo $stats['sql_categories'] ?>
        </div>

        <div class="dashboard__count-published">
            <p>Danh mục có bài viết:</p>
            <?php echo $stats['sql_used_categories'] ?>
        </div>

        <div class="dashboard__count-draft">
            <p>Danh mục chưa có bài viết:</p>
            <?php echo $stats['sql_empty_categories'] ?>
        </div>
    </div>

    <div class="dashboard__new-posts">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <p class="mb-0">Danh sách danh mục</p>
            <a class="btn btn-sm btn-outline theme-primary" href="index.php?page=category-create">
                <i class="bi bi-plus-lg"></i> Thêm danh mục
            </a>
        </div>
        <div class="table-responsive cats">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th class="text-nowrap">id</th>
                        <th>name</th>
                        <th>slug</th>
                        <th>description</th>
                        <th>created_at</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($cats_result)) { ?>
                        <tr>
                            <td class="text-nowrap"><?php echo $row['id']; ?></td>
                            <td><?php echo htmlspecialchars((string)($row['name'] ?? '')); ?></td>
                            <td><?php echo htmlspecialchars((string)($row['slug'] ?? '')); ?></td>
                            <td><?php echo htmlspecialchars((string)($row['description'] ?? '')); ?></td>
                            <td><?php echo $row['created_at']; ?></td>
                            <td>
                                <div class="d-flex gap-2 justify-content-center text-nowrap">
                                    <a class="btn btn-sm btn-outline theme-primary" href="index.php?page=category-update&id=<?php echo $row['id'] ?>">Cập nhật</a>
                                    <a class="btn btn-sm btn-outline theme-danger" href="index.php?page=category-delete&id=<?php echo $row['id'] ?>" onclick="return confirm('Bạn có chắc muốn xoá danh mục này?');">Xoá</a>
                                </div>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
