<?php $activePage = $activePage ?? ''; ?>
<aside class="sidebar">
    <div class="sidebar__logo">
        <a href="index.php">TUFBLOG</a>
    </div>
    <ul class="sidebar__menu">
        <li class="sidebar__item">
            <a href="index.php" class="sidebar__link <?= $activePage === 'home' ? 'sidebar__link--active' : '' ?>">Trang chủ</a>
        </li>
        <li class="sidebar__item">
            <a href="profile.php" class="sidebar__link <?= $activePage === 'profile' ? 'sidebar__link--active' : '' ?>">Trang cá nhân</a>
        </li>
        <li class="sidebar__item">
            <a href="search.php" class="sidebar__link <?= $activePage === 'search' ? 'sidebar__link--active' : '' ?>">Tìm kiếm</a>
        </li>
        <li class="sidebar__item">
            <a href="settings.php" class="sidebar__link <?= $activePage === 'settings' ? 'sidebar__link--active' : '' ?>">Cài đặt</a>
        </li>
    </ul>
</aside>