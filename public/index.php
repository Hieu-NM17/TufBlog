<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../app/config/database.php';

$userId = $_SESSION['user_id'];

// Lấy thông tin người đang đăng nhập
$stmt = $conn->prepare("SELECT username, display_name FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $userId);
$stmt->execute();
$me = $stmt->get_result()->fetch_assoc();
$myName = $me['display_name'] ?: $me['username'];

// Xử lý AJAX cho Thả tim và Bình luận
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json; charset=utf-8');

    if (isset($_POST['like_post_id'])) {
        $postId = (int) $_POST['like_post_id'];
        $check = $conn->prepare("SELECT 1 FROM likes WHERE post_id = ? AND user_id = ?");
        $check->bind_param('ii', $postId, $userId);
        $check->execute();

        if ($check->get_result()->num_rows > 0) {
            $del = $conn->prepare("DELETE FROM likes WHERE post_id = ? AND user_id = ?");
            $del->bind_param('ii', $postId, $userId);
            $del->execute();
            $liked = false;
        } else {
            $ins = $conn->prepare("INSERT INTO likes (post_id, user_id) VALUES (?, ?)");
            $ins->bind_param('ii', $postId, $userId);
            $ins->execute();
            $liked = true;
        }

        $cntStmt = $conn->prepare("SELECT COUNT(*) AS total FROM likes WHERE post_id = ?");
        $cntStmt->bind_param('i', $postId);
        $cntStmt->execute();
        $total = $cntStmt->get_result()->fetch_assoc()['total'];

        echo json_encode(['liked' => $liked, 'count' => (int) $total]);
        exit;
    }

    if (isset($_POST['comment_post_id'], $_POST['comment_content'])) {
        $postId = (int) $_POST['comment_post_id'];
        $cmtContent = trim($_POST['comment_content']);

        if ($cmtContent !== '' && mb_strlen($cmtContent, 'UTF-8') <= 1000) {
            $stmt = $conn->prepare("INSERT INTO comments (post_id, user_id, content) VALUES (?, ?, ?)");
            $stmt->bind_param('iis', $postId, $userId, $cmtContent);
            $stmt->execute();

            $cntStmt = $conn->prepare("SELECT COUNT(*) AS total FROM comments WHERE post_id = ?");
            $cntStmt->bind_param('i', $postId);
            $cntStmt->execute();
            $total = $cntStmt->get_result()->fetch_assoc()['total'];

            echo json_encode([
                'ok' => true,
                'author' => $myName,
                'username' => $me['username'],
                'avatar' => mb_substr($myName, 0, 1),
                'time' => date('d/m H:i'),
                'content' => $cmtContent,
                'count' => (int) $total
            ]);
            exit;
        }
    }
    exit;
}

// Xử lý đăng bài viết mới
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['content'])) {
    $content = trim($_POST['content']);
    if ($content !== '' && mb_strlen($content, 'UTF-8') <= 5000) {
        $stmt = $conn->prepare("INSERT INTO posts (user_id, content, status) VALUES (?, ?, 'published')");
        $stmt->bind_param('is', $userId, $content);
        $stmt->execute();
    }
    header('Location: index.php');
    exit;
}

// Lấy danh sách bài viết
$stmtPosts = $conn->prepare("
    SELECT p.id, p.content, p.created_at, u.username, u.display_name,
           (SELECT COUNT(*) FROM likes WHERE post_id = p.id) AS like_count,
           (SELECT COUNT(*) FROM likes WHERE post_id = p.id AND user_id = ?) AS is_liked,
           (SELECT COUNT(*) FROM comments WHERE post_id = p.id) AS comment_count
    FROM posts p
    JOIN users u ON p.user_id = u.id
    WHERE p.status = 'published'
    ORDER BY p.created_at DESC
");
$stmtPosts->bind_param('i', $userId);
$stmtPosts->execute();
$result = $stmtPosts->get_result();

// Lấy bình luận theo bài viết
$commentsByPost = [];
$cmtResult = $conn->query("
    SELECT c.post_id, c.content, c.created_at, u.username, u.display_name
    FROM comments c
    JOIN users u ON c.user_id = u.id
    ORDER BY c.created_at ASC
");
while ($cmt = $cmtResult->fetch_assoc()) {
    $commentsByPost[$cmt['post_id']][] = $cmt;
}

$pageTitle = 'Trang chủ';
$activePage = 'home';
$styles = ['base.css', 'home.css'];
require_once __DIR__ . '/../app/views/layouts/header.php';
?>

<body>
    <?php require_once __DIR__ . '/../app/views/layouts/sidebar.php'; ?>

    <main class="main-content">
        <div class="main-content__header">
            <a href="index.php" class="main-content__title">Trang chủ</a>
        </div>

        <section class="composer">
            <div class="avatar"><?= htmlspecialchars(mb_substr($myName, 0, 1)) ?></div>
            <form method="post" class="composer__form">
                <div class="composer__name"><?= htmlspecialchars($myName) ?></div>
                <textarea
                    class="composer__input"
                    name="content"
                    rows="2"
                    maxlength="5000"
                    placeholder="Có gì mới?"
                    required
                    oninput="this.style.height = 'auto'; this.style.height = this.scrollHeight + 'px';"
                ></textarea>
                <div class="composer__footer">
                    <button type="submit" class="btn btn--primary">Đăng</button>
                </div>
            </form>
        </section>

        <?php while ($row = $result->fetch_assoc()): ?>
            <?php
            $postId = $row['id'];
            $author = $row['display_name'] ?: $row['username'];
            $postComments = $commentsByPost[$postId] ?? [];
            ?>
            <article class="post" id="post-<?= $postId ?>">
                <div class="avatar"><?= htmlspecialchars(mb_substr($author, 0, 1)) ?></div>
                <div class="post__body">
                    <div class="post__head">
                        <a class="post__author" href="profile.php?u=<?= urlencode($row['username']) ?>">
                            <?= htmlspecialchars($author) ?>
                        </a>
                        <span class="post__time"><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></span>
                    </div>
                    <p class="post__content"><?= htmlspecialchars($row['content']) ?></p>

                    <div class="post__actions">
                        <form method="post" style="display:inline;">
                            <input type="hidden" name="like_post_id" value="<?= $postId ?>">
                            <button type="submit" class="post__action post__like <?= $row['is_liked'] ? 'post__action--liked' : '' ?>" aria-label="Thích">
                                <svg viewBox="0 0 24 24">
                                    <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                                </svg>
                                <span><?= $row['like_count'] > 0 ? $row['like_count'] : '' ?></span>
                            </button>
                        </form>

                        <button type="button" class="post__action" aria-label="Bình luận" onclick="toggleComments(<?= $postId ?>)">
                            <svg viewBox="0 0 24 24">
                                <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
                            </svg>
                            <span><?= $row['comment_count'] > 0 ? $row['comment_count'] : '' ?></span>
                        </button>
                    </div>

                    <div class="comments" id="comments-<?= $postId ?>" style="<?= empty($postComments) ? 'display:none;' : '' ?>">
                        <?php if (!empty($postComments)): ?>
                            <div class="comments__list">
                                <?php foreach ($postComments as $cmt): ?>
                                    <?php $cmtAuthor = $cmt['display_name'] ?: $cmt['username']; ?>
                                    <div class="comment-item">
                                        <div class="avatar comment-item__avatar"><?= htmlspecialchars(mb_substr($cmtAuthor, 0, 1)) ?></div>
                                        <div class="comment-item__bubble">
                                            <div class="comment-item__head">
                                                <a class="comment-item__author" href="profile.php?u=<?= urlencode($cmt['username']) ?>">
                                                    <?= htmlspecialchars($cmtAuthor) ?>
                                                </a>
                                                <span class="comment-item__time"><?= date('d/m H:i', strtotime($cmt['created_at'])) ?></span>
                                            </div>
                                            <div class="comment-item__text"><?= htmlspecialchars($cmt['content']) ?></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <form method="post" class="comment-form">
                            <input type="hidden" name="comment_post_id" value="<?= $postId ?>">
                            <input type="text" name="comment_content" class="comment-form__input" placeholder="Viết bình luận..." maxlength="1000" required>
                            <button type="submit" class="comment-form__btn">Gửi</button>
                        </form>
                    </div>
                </div>
            </article>
        <?php endwhile; ?>
    </main>

    <aside class="right-sidebar"></aside>
    <script src="/assets/js/home.js"></script>
</body>
</html>