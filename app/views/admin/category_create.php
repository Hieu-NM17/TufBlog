<?php
require_once __DIR__ . '/../../config/database.php';

$name = '';
$slug = '';
$description = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $slug = $_POST['slug'];
    $description = $_POST['description'];

    if (!empty($name) && !empty($slug)) {
        $sql = "INSERT INTO `categories`(`name`, `slug`, `description`) VALUES ('$name', '$slug', '$description')";
        $result = mysqli_query($conn, $sql);
        if ($result) {
            header('Location: index.php?page=categories');
            exit;
        } else {
            echo 'Thêm danh mục thất bại';
        }
    } else {
        echo "<p style='color: red'>Vui lòng nhập đầy đủ thông tin</p>";
    }
}
?>
<form class="vstack gap-3" data-bs-validate novalidate action="index.php?page=category-create" method="POST">
    <div class="form-field">
        <label for="catName" class="form-label">Name</label>
        <input type="text" class="form-control" name="name" id="catName" placeholder="Công nghệ" value="<?= htmlspecialchars($name) ?>">
    </div>

    <div class="form-field">
        <label for="catSlug" class="form-label">Slug</label>
        <input type="text" class="form-control" name="slug" id="catSlug" placeholder="cong-nghe" value="<?= htmlspecialchars($slug) ?>">
    </div>

    <div class="form-field">
        <label for="catDescription" class="form-label">Description</label>
        <textarea class="form-control" name="description" id="catDescription" rows="3"><?= htmlspecialchars($description) ?></textarea>
    </div>

    <div class="d-flex gap-2">
        <button class="btn btn-solid theme-primary align-self-start" type="submit">Submit</button>
        <a class="btn btn-outline theme-primary align-self-start" href="index.php?page=categories">Quay lại</a>
    </div>
</form>
