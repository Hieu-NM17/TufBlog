<?php
$pageTitle = $pageTitle ?? 'TufBlog';
?>
<!DOCTYPE html>
<html lang="vi" data-bs-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="TufBlog - Chia sẻ kiến thức, câu chuyện và ý tưởng.">

    <title><?= htmlspecialchars($pageTitle) ?></title>

    <script>
        // Đọc giao diện sáng/tối đã lưu trong trình duyệt để áp dụng ngay, tránh bị chớp màn hình
        (function () {
            var savedTheme = localStorage.getItem('tufblog_theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
            document.documentElement.setAttribute('data-bs-theme', savedTheme);
        })();
    </script>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@6.0.0-alpha.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-MKn5NWVBEuQXJE7TSKSgPUmMiSCmVTfCsR+VSSeQpHnoyJQZZFn/kBn+Ht5jZDPQ" crossorigin="anonymous">
    <script type="module" src="https://cdn.jsdelivr.net/npm/bootstrap@6.0.0-alpha.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-+PW0IDVGGwmpaBQvcXY+W0BcpHpITFB3dSfSoGvDdHtLbrLpSbpGcvtQRM/BJpz+" crossorigin="anonymous"></script>
    <?php if (!empty($styles) && is_array($styles)) { ?>
        <?php foreach ($styles as $style) { ?>
            <link rel="stylesheet" href="/assets/css/<?= htmlspecialchars($style) ?>">
        <?php } ?>
    <?php } ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>

<body>
