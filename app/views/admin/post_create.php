<?php
require_once __DIR__ . '/../../config/database.php';

$user_id = $_SESSION['user_id'] ?? '';
$cat_id = '';
$content = '';
$status = 'published';

$statuses = [
    'draft'     => 'Draft',
    'published' => 'Published',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_POST['user_id'];
    $cat_id = $_POST['cat_id'];
    $content = $_POST['content'];
    $status = $_POST['status'];

    if (!empty($user_id) && !empty($cat_id) && !empty($content) && !empty($status)) {
        $sql = "INSERT INTO `posts`(`user_id`, `category_id`, `content`, `status`) VALUES ('$user_id', '$cat_id', '$content', '$status')";
        $result = mysqli_query($conn, $sql);
        if ($result) {
            header('Location: index.php?page=posts');
            exit;
        } else {
            echo 'Thêm bài viết thất bại';
        }
    } else {
        echo "<p style='color: red'>Vui lòng nhập đầy đủ thông tin</p>";
    }
}
?>
<form class="vstack gap-3" data-bs-validate novalidate action="index.php?page=post-create" method="POST">
    <div class="form-field">
        <label for="postUserId" class="form-label">User ID</label>
        <input type="text" class="form-control" name="user_id" id="postUserId" placeholder="1" value="<?= htmlspecialchars((string)$user_id) ?>">
    </div>

    <div class="form-field">
        <label for="postCatId" class="form-label">Category ID</label>
        <input type="text" class="form-control" name="cat_id" id="postCatId" placeholder="1" value="<?= htmlspecialchars((string)$cat_id) ?>">
    </div>

    <div class="form-field">
        <label for="postContent" class="form-label">Content</label>
        <textarea class="form-control" name="content" id="postContent" rows="3"><?= htmlspecialchars((string)$content) ?></textarea>
        <div class="form-text">
            Be sure to include relevant details.
        </div>
    </div>

    <div class="form-field w-8">
        <label for="postStatus" class="form-label">Status</label>
        <select class="form-control" id="postStatus" name="status">
            <?php foreach ($statuses as $value => $label): ?>
                <option value="<?= $value ?>" <?= $status === $value ? 'selected' : '' ?>>
                    <?= $label ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="d-flex gap-2">
        <button class="btn btn-solid theme-primary align-self-start" type="submit">Submit</button>
        <a class="btn btn-outline theme-primary align-self-start" href="index.php?page=posts">Quay lại</a>
    </div>
</form>
