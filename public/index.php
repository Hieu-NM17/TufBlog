<?php
session_start();

// Chưa đăng nhập thì chuyển sang trang đăng nhập
if (!isset($_SESSION['user_id'])) {
    header('location: login.php');
    exit;
}

include_once __DIR__ . '/../app/config/database.php';

// Lấy các bài đã đăng, kèm tên người viết
$sql = "SELECT p.id, p.content, p.created_at, u.username, u.display_name
        FROM posts p
        JOIN users u ON p.user_id = u.id
        WHERE p.status = 'published'
        ORDER BY p.created_at DESC";
$result = mysqli_query($conn, $sql);

$pageTitle = 'Trang chủ';
$styles = ['base.css', 'home.css'];
include_once __DIR__ . '/../app/views/layouts/header.php';
?>

<body>
    <aside class="sidebar">
        <div class="sidebar__logo">
            <a href="index.php">TUFBLOG</a>
        </div>
        <ul class="sidebar__menu">
            <li class="sidebar__item"><a href="index.php" class="sidebar__link sidebar__link--active">Trang chủ</a></li>
            <li class="sidebar__item"><a href="profile.php" class="sidebar__link">Trang cá nhân</a></li>
            <li class="sidebar__item"><a href="search.php" class="sidebar__link">Tìm kiếm</a></li>
            <li class="sidebar__item"><a href="settings.php" class="sidebar__link">Cài đặt</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <div class="main-content__header">
            <a href="index.php" class="main-content__title">Trang chủ</a>
        </div>

        <?php
        while ($row = mysqli_fetch_assoc($result)) {
        ?>
            <article class="post">
                <div class="avatar">
                    <?php echo htmlspecialchars(mb_substr($row['display_name'] ?: $row['username'], 0, 1)) ?>
                </div>
                <div class="post__body">
                    <div class="post__head">
                        <a class="post__author" href="profile.php?u=<?php echo urlencode($row['username']) ?>"><?php echo htmlspecialchars($row['display_name'] ?: $row['username']) ?></a>
                        <span class="post__time"><?php echo date('d/m/Y H:i', strtotime($row['created_at'])) ?></span>
                    </div>
                    <p class="post__content"><?php echo htmlspecialchars($row['content']) ?></p>
                </div>
            </article>
        <?php
        }
        ?>
    </main>

    <aside class="right-sidebar"></aside>
</body>

</html>