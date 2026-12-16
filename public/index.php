<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

include __DIR__ . '/../app/config/database.php';
include __DIR__ . '/../app/views/home/actions.php';

$pageTitle = 'Trang chủ - TufBlog';
$activePage = 'home';
$styles = ['base.css', 'layout.css', 'home.css'];

include __DIR__ . '/../app/views/layouts/header.php';
?>

<body>
    <?php include __DIR__ . '/../app/views/layouts/sidebar.php'; ?>

    <main class="main-content">
        <?php include __DIR__ . '/../app/views/home/header.php'; ?>
        <?php include __DIR__ . '/../app/views/home/posts.php'; ?>
    </main>

    <script src="/assets/js/home.js"></script>
</body>

</html>
