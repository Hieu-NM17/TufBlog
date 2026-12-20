<?php
$currentPage = $page ?? 'dashboard';
$postPages = ['posts', 'post-create', 'post-update', 'post-delete'];
$categoryPages = ['categories', 'category-create', 'category-update', 'category-delete'];
$userPages = ['users', 'user-create', 'user-update', 'user-delete'];
$createPage = 'post-create';
if (in_array($currentPage, $categoryPages, true)) {
    $createPage = 'category-create';
} elseif (in_array($currentPage, $userPages, true)) {
    $createPage = 'user-create';
}

$defaultAvatar = '/assets/images/default-avatar.jpg';
$adminAvatar = $defaultAvatar;
if (isset($conn, $_SESSION['user_id'])) {
    $adminUserId = (int) $_SESSION['user_id'];
    $resAdmin = mysqli_query($conn, "SELECT avatar FROM users WHERE id = $adminUserId LIMIT 1");
    if ($resAdmin && ($adminRow = mysqli_fetch_assoc($resAdmin)) && !empty($adminRow['avatar'])) {
        $adminAvatar = $adminRow['avatar'];
    }
}
?>
<div class="admin-wrapper" id="adminWrapper" data-bs-theme="light">
    <nav class="side">
        <div class="side__heading">
            <p>
                <a href="index.php?page=dashboard"><b>Administration Site</b></a>
            </p>
        </div>

        <div class="side__function">
            <ul>
                <li>
                    <a href="index.php?page=dashboard" class="<?= $currentPage === 'dashboard' ? 'active' : '' ?>">Bảng điều khiển</a>
                </li>
                <li>
                    <a href="index.php?page=categories" class="<?= in_array($currentPage, $categoryPages, true) ? 'active' : '' ?>">Danh mục</a>
                </li>
                <li>
                    <a href="index.php?page=posts" class="<?= in_array($currentPage, $postPages, true) ? 'active' : '' ?>">Bài viết</a>
                </li>
                <li>
                    <a href="index.php?page=users" class="<?= in_array($currentPage, $userPages, true) ? 'active' : '' ?>">Người dùng</a>
                </li>
            </ul>
        </div>
    </nav>

    <div class="main-wrapper">
        <nav class="top-bar">
            <div class="top-bar__left">
                <div class="top-bar__minimize" onclick="minimize()">
                    <i class="bi bi-list" style="font-size: 25px"></i>
                </div>
            </div>

            <div class="top-bar__right">

                <div class="top-bar__profile" onclick="dropDown()">
                    <div class="top-bar__profile-pfp">
                        <img src="<?= htmlspecialchars($adminAvatar) ?>" alt="Avatar">
                        <i class="bi bi-chevron-down"></i>
                    </div>

                    <div style="display: none;" class="top-bar__profile-dropdown">
                        <a href="../../../index.php">Trang chủ</a>
                        <a href="index.php?page=settings">Cài đặt</a>
                        <a href="../../../logout.php">
                            Đăng xuất
                            <i class="bi bi-arrow-bar-right" style="color: red"></i>
                        </a>
                    </div>
                </div>
            </div>
        </nav>

        <div class="content">