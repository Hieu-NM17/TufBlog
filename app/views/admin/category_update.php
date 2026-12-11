<?php
require_once __DIR__ . '/../../config/database.php';

$id = $_GET['id'];
$sql_category = "SELECT * FROM categories WHERE id = '$id'";
$category_result = mysqli_query($conn, $sql_category);
$category = mysqli_fetch_assoc($category_result);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $slug = $_POST['slug'];
    $description = $_POST['description'];

    if (!empty($name) && !empty($slug)) {
        $sql = "UPDATE `categories` SET `name`='$name', `slug`='$slug', `description`='$description' WHERE id = '$id'";
        $result = mysqli_query($conn, $sql);
        if ($result) {
            header('Location: index.php?page=categories');
            exit;
        } else {
            echo 'Cập nhật danh mục thất bại';
        }
    } else {
        echo "<p style='color: red'>Vui lòng nhập đầy đủ thông tin</p>";
    }
}
?>
<form class="vstack gap-3" data-bs-validate novalidate action="index.php?page=category-update&id=<?php echo $id ?>" method="POST">
    <div class="form-field">
        <label for="catId" class="form-label">ID</label>
        <input type="text" class="form-control" name="id" id="catId" value="<?= htmlspecialchars((string)$category['id']) ?>" readonly>
    </div>

    <div class="form-field">
        <label for="catName" class="form-label">Name</label>
        <input type="text" class="form-control" name="name" id="catName" value="<?= htmlspecialchars((string)($category['name'] ?? '')) ?>">
    </div>

    <div class="form-field">
        <label for="catSlug" class="form-label">Slug</label>
        <input type="text" class="form-control" name="slug" id="catSlug" value="<?= htmlspecialchars((string)($category['slug'] ?? '')) ?>">
    </div>

    <div class="form-field">
        <label for="catDescription" class="form-label">Description</label>
        <textarea class="form-control" name="description" id="catDescription" rows="3"><?= htmlspecialchars((string)($category['description'] ?? '')) ?></textarea>
    </div>

    <div class="d-flex gap-2">
        <button class="btn btn-solid theme-primary align-self-start" type="submit">Submit</button>
        <a class="btn btn-outline theme-primary align-self-start" href="index.php?page=categories">Quay lại</a>
    </div>
</form>
