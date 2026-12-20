<?php
include __DIR__ . '/../app/handlers/settings_handler.php';

$settingsAction = 'settings.php';
$logoutUrl = 'logout.php';
$showLogoutCard = true;

$pageTitle = 'Cài đặt - TufBlog';
$activePage = 'settings';
$styles = ['base.css', 'layout.css', 'home.css', 'settings.css'];
include __DIR__ . '/../app/views/layouts/header.php';
?>

<body>
    <?php include __DIR__ . '/../app/views/layouts/sidebar.php'; ?>

    <main class="main-content settings-main">
        <div class="main-content__header">
            <span class="main-content__title">Cài đặt</span>
        </div>

        <?php include __DIR__ . '/../app/views/shared/settings_form.php'; ?>
    </main>
</body>

</html>
