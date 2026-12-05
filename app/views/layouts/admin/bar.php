<?php
$currentPage = $page ?? 'dashboard';
$postPages = ['posts', 'post-create', 'post-edit'];
$categoryPages = ['categories', 'category-create', 'category-edit'];
$userPages = ['users', 'user-create', 'user-edit'];
?>
<div class="admin-wrapper" id="adminWrapper">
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
                <div class="top-bar__minimize">
                    <a href="#" id="sidebarToggle" title="Thu gọn / Mở rộng menu">
                        <i class="bi bi-list" style="font-size: 25px"></i>
                    </a>
                </div>

                <p><?= htmlspecialchars($pageTitle ?? 'Admin Panel') ?></p>
            </div>

            <div class="top-bar__right">
                <div class="top-bar__create">
                    <a href="#">
                        <i class="bi bi-plus-lg"></i>
                        Tạo
                    </a>
                </div>

                <div class="top-bar__profile" id="profileMenu">
                    <a href="#" id="profileToggle">
                        <img src="../assets/images/default-avatar.jpg" alt="Avatar">
                        <i class="bi bi-chevron-down"></i>
                    </a>
                    <div class="top-bar__dropdown" id="profileDropdown">
                        <div class="top-bar__dropdown-header">
                            Xin chào, <strong><?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?></strong>
                        </div>
                        <a href="../index.php">
                            <i class="bi bi-house"></i> Về trang chủ
                        </a>
                        <a href="../logout.php" class="text-danger">
                            <i class="bi bi-box-arrow-right"></i> Đăng xuất
                        </a>
                    </div>
                </div>
            </div>
        </nav>

        <div class="content">