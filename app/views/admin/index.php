<?php
$pageTitles = [
    'dashboard' => 'Bảng điều khiển',
    'categories' => 'Quản lý danh mục',
    'posts' => 'Quản lý bài viết',
    'users' => 'Quản lý người dùng',
];

$styles = ['base.css', 'admin.css'];
$pageTitle = $pageTitles[$page] ?? 'Bảng điều khiển';

require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/admin/bar.php';

switch ($page) {
    case 'categories':
        include __DIR__ . '/categories.php';
        break;
    case 'posts':
        include __DIR__ . '/posts.php';
        break;
    case 'users':
        include __DIR__ . '/users.php';
        break;
    case 'dashboard':
    default:
        include __DIR__ . '/dashboard.php';
        break;
}
?>
        </div>
    </div>
</div>
</body>
</html>
