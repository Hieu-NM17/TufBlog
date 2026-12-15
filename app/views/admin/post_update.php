<?php
require_once __DIR__ . '/../../config/database.php';

$id = $_GET['id'];
$sql_post = "SELECT * FROM posts WHERE id = '$id'";
$post_result = mysqli_query($conn, $sql_post);
$post = mysqli_fetch_assoc($post_result);

$statuses = [
    'draft'     => 'Draft',
    'published' => 'Published',
];
$currentStatus = $post['status'] ?? 'draft';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_POST['user_id'];
    $cat_id = $_POST['cat_id'];
    $content = $_POST['content'];
    $status = $_POST['status'];

    if (!empty($user_id) && !empty($cat_id) && !empty($content) && !empty($status)) {
        $sql = "UPDATE `posts` SET `user_id`='$user_id', `category_id`='$cat_id', `content`='$content', `status`='$status' WHERE id = '$id'";
        $result = mysqli_query($conn, $sql);
        if ($result) {
            header('Location: index.php?page=posts');
            exit;
        } else {
            echo 'Cập nhật bài viết thất bại';
        }
    } else {
        echo "<p style='color: red'>Vui lòng nhập đầy đủ thông tin</p>";
    }
}
?>
<form class="vstack gap-3" data-bs-validate novalidate action="index.php?page=post-update&id=<?php echo $id ?>" method="POST">
    <div class="form-field">
        <label for="fieldId" class="form-label">ID</label>
        <input type="text" class="form-control" name="id" id="fieldId" placeholder="1" value="<?= htmlspecialchars((string)$post['id']) ?>" readonly>
    </div>

    <div class="form-field">
        <label for="fieldUserId" class="form-label">User ID</label>
        <input type="text" class="form-control" name="user_id" id="fieldUserId" placeholder="1" value="<?= htmlspecialchars((string)($post['user_id'] ?? '')) ?>">
    </div>

    <div class="form-field">
        <label for="fieldCatId" class="form-label">Category ID</label>
        <input type="text" class="form-control" name="cat_id" id="fieldCatId" placeholder="1" value="<?= htmlspecialchars((string)($post['category_id'] ?? '')) ?>">
    </div>

    <div class="form-field">
        <label for="fieldTextarea" class="form-label">Content</label>
        <textarea class="form-control" name="content" id="fieldTextarea" rows="3"><?= htmlspecialchars((string)($post['content'] ?? '')) ?></textarea>
        <div class="form-text">
            Be sure to include relevant details.
        </div>
    </div>

    <div class="form-field w-8">
        <label for="fieldSelect" class="form-label">Status</label>
        <select class="form-control" id="fieldSelect" name="status">
            <?php foreach ($statuses as $value => $label): ?>
                <option value="<?= $value ?>" <?= $currentStatus === $value ? 'selected' : '' ?>>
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
