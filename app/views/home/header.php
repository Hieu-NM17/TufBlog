<?php
$searchQuery = $searchQuery ?? '';
$searchType = $searchType ?? 'posts';
?>
<div class="main-content__header">
    <a href="index.php" class="main-content__title">Trang chủ</a>

    <form method="get" action="index.php" class="header-search" id="headerSearchForm">
        <input type="hidden" name="type" id="searchTypeInput" value="<?= htmlspecialchars($searchType) ?>">
        <div class="header-search__box">
            <i class="bi bi-search"></i>
            <input
                type="text"
                name="q"
                id="searchInput"
                class="header-search__input"
                placeholder="Tìm kiếm..."
                value="<?= htmlspecialchars($searchQuery) ?>"
                autocomplete="off">
            <?php if ($searchQuery !== ''): ?>
                <a href="index.php" class="header-search__clear" title="Xóa tìm kiếm">
                    <i class="bi bi-x-lg"></i>
                </a>
            <?php endif; ?>
        </div>
        <div class="header-search__tabs <?= $searchQuery !== '' ? 'header-search__tabs--open' : '' ?>" id="searchTabs">
            <button type="button" class="header-search__tab <?= $searchType === 'posts' ? 'header-search__tab--active' : '' ?>" data-type="posts">Bài viết</button>
            <button type="button" class="header-search__tab <?= $searchType === 'users' ? 'header-search__tab--active' : '' ?>" data-type="users">Người dùng</button>
        </div>
    </form>
</div>
