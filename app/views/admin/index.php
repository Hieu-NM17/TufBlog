<?php
$styles = ['base.css', 'admin.css'];

require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/admin/bar.php';

if (isset($_GET['page'])) {
    $page = $_GET['page'];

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
            include __DIR__ . '/dashboard.php';
            break;
        case 'update_post':
            include __DIR__ . '/update_post.php';
            break;
        default:
            include __DIR__ . '/dashboard.php';
            break;
    }
}
else {
    include __DIR__ . '/dashboard.php';
}
?>
</div>
</div>
</div>

<script src="/../assets/js/admin.js"></script>
</body>

</html>