<?php
$page = $_GET['page'] ?? 'dashboard';
$styles = ['base.css', 'admin.css'];

if ($page === 'settings') {
    require_once __DIR__ . '/../../handlers/settings_handler.php';
    $styles[] = 'settings.css';
}

require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/admin/bar.php';

if (isset($_GET['page'])) {
    $page = $_GET['page'];

    switch ($page) {
        case 'categories':
            require_once __DIR__ . '/categories.php';
            break;
        case 'category-create':
            require_once __DIR__ . '/category_create.php';
            break;
        case 'category-update':
            require_once __DIR__ . '/category_update.php';
            break;
        case 'category-delete':
            require_once __DIR__ . '/category_delete.php';
            break;
        case 'posts':
            require_once __DIR__ . '/posts.php';
            break;
        case 'post-create':
            require_once __DIR__ . '/post_create.php';
            break;
        case 'post-update':
            require_once __DIR__ . '/post_update.php';
            break;
        case 'post-delete':
            require_once __DIR__ . '/post_delete.php';
            break;
        case 'users':
            require_once __DIR__ . '/users.php';
            break;
        case 'user-create':
            require_once __DIR__ . '/user_create.php';
            break;
        case 'user-update':
            require_once __DIR__ . '/user_update.php';
            break;
        case 'user-delete':
            require_once __DIR__ . '/user_delete.php';
            break;
        case 'settings':
            require_once __DIR__ . '/settings.php';
            break;
        case 'dashboard':
            require_once __DIR__ . '/dashboard.php';
            break;
        default:
            require_once __DIR__ . '/dashboard.php';
            break;
    }
}
else {
    require_once __DIR__ . '/dashboard.php';
}
?>
</div>
</div>
</div>

<script src="/../assets/js/admin.js"></script>
</body>

</html>