<?php
$sql = [
    "sql_posts" => "SELECT count(*) as total from posts",
    "sql_published" => "SELECT COUNT(*) AS total FROM posts WHERE status = 'published'",
    "sql_draft" => "SELECT COUNT(*) AS total FROM posts WHERE status = 'draft'",
    "sql_users" => "SELECT COUNT(*) AS total FROM users"
];

$stats = [];
foreach ($sql as $key => $value) {
    $result = mysqli_query($conn, $value);
    $row = $result ? mysqli_fetch_assoc($result) : null;
    $stats[$key] = $row['total'] ?? 0;
}



?>
<div class="dashboard">
    <div class="dashboard__posts">
        <p>Số bài viết: </p>

        <?php echo $stats['sql_posts'] ?>
        
    </div>
</div>
