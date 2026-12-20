<?php
$userId = (int) $_SESSION['user_id'];

// Lấy thông tin người đang đăng nhập
$sqlMe = "SELECT username, display_name, avatar FROM users WHERE id = $userId LIMIT 1";
$resultMe = mysqli_query($conn, $sqlMe);
$me = mysqli_fetch_assoc($resultMe);
$myName = $me['display_name'] ?: $me['username'];
$myAvatar = !empty($me['avatar']) ? $me['avatar'] : '/assets/images/default-avatar.jpg';

// Xử lý AJAX cho Thả tim và Bình luận
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json; charset=utf-8');

    // 1. Thả tim / Bỏ tim
    if (isset($_POST['like_post_id'])) {
        $postId = (int) $_POST['like_post_id'];
        $sqlCheck = "SELECT * FROM likes WHERE post_id = $postId AND user_id = $userId";
        $resCheck = mysqli_query($conn, $sqlCheck);

        if (mysqli_num_rows($resCheck) > 0) {
            mysqli_query($conn, "DELETE FROM likes WHERE post_id = $postId AND user_id = $userId");
            $liked = false;
        } else {
            mysqli_query($conn, "INSERT INTO likes (post_id, user_id) VALUES ($postId, $userId)");
            $liked = true;
        }

        $resCount = mysqli_query($conn, "SELECT COUNT(*) AS total FROM likes WHERE post_id = $postId");
        $rowCount = mysqli_fetch_assoc($resCount);

        echo json_encode([
            'liked' => $liked,
            'count' => (int) $rowCount['total']
        ]);
        exit;
    }

    // 2. Thêm bình luận mới
    if (isset($_POST['comment_post_id'], $_POST['comment_content'])) {
        $postId = (int) $_POST['comment_post_id'];
        $cmtRaw = trim($_POST['comment_content']);

        if ($cmtRaw != '' && mb_strlen($cmtRaw, 'UTF-8') <= 1000) {
            $cmtSafe = mysqli_real_escape_string($conn, $cmtRaw);
            mysqli_query($conn, "INSERT INTO comments (post_id, user_id, content) VALUES ($postId, $userId, '$cmtSafe')");

            $resCount = mysqli_query($conn, "SELECT COUNT(*) AS total FROM comments WHERE post_id = $postId");
            $rowCount = mysqli_fetch_assoc($resCount);

            echo json_encode([
                'ok' => true,
                'author' => $myName,
                'username' => $me['username'],
                'avatar' => $myAvatar,
                'time' => date('d/m H:i'),
                'content' => $cmtRaw,
                'count' => (int) $rowCount['total']
            ]);
            exit;
        }
    }
    exit;
}

// Xử lý Xóa bài viết
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_post_id'])) {
    $deleteId = (int) $_POST['delete_post_id'];
    mysqli_query($conn, "DELETE FROM likes WHERE post_id = $deleteId");
    mysqli_query($conn, "DELETE FROM comments WHERE post_id = $deleteId");
    mysqli_query($conn, "DELETE FROM posts WHERE id = $deleteId AND user_id = $userId");
    header('Location: index.php');
    exit;
}

// Xử lý Đăng bài mới hoặc Cập nhật bài viết
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['content'])) {
    $contentRaw = trim($_POST['content']);
    $editPostId = isset($_POST['edit_post_id']) ? (int) $_POST['edit_post_id'] : 0;

    if ($contentRaw != '' && mb_strlen($contentRaw, 'UTF-8') <= 5000) {
        $contentSafe = mysqli_real_escape_string($conn, $contentRaw);
        $uploadedImage = null;

        // Xử lý ảnh đính kèm nếu có
        if (!empty($_FILES['fileToUpLoad']['name'])) {
            $target_dir = "upload/";
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            $target_file = $target_dir . time() . "_" . basename($_FILES["fileToUpLoad"]["name"]);
            $ext = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
            $isImage = getimagesize($_FILES["fileToUpLoad"]["tmp_name"]) !== false;
            $validSize = $_FILES["fileToUpLoad"]["size"] <= 5000000;
            $validExt = in_array($ext, ['jpg', 'jpeg', 'png', 'gif']);

            if ($isImage && $validSize && $validExt && move_uploaded_file($_FILES["fileToUpLoad"]["tmp_name"], $target_file)) {
                $uploadedImage = mysqli_real_escape_string($conn, $target_file);
            }
        }

        if ($editPostId > 0) {
            if ($uploadedImage !== null) {
                $sqlUpdate = "UPDATE posts SET content = '$contentSafe', image = '$uploadedImage' WHERE id = $editPostId AND user_id = $userId";
            } else {
                $sqlUpdate = "UPDATE posts SET content = '$contentSafe' WHERE id = $editPostId AND user_id = $userId";
            }
            mysqli_query($conn, $sqlUpdate);
        } else {
            $imageSql = $uploadedImage !== null ? "'$uploadedImage'" : "NULL";
            $sqlInsert = "INSERT INTO posts (user_id, content, image, status) VALUES ($userId, '$contentSafe', $imageSql, 'published')";
            mysqli_query($conn, $sqlInsert);
        }
    }

    header('Location: index.php');
    exit;
}

// Xử lý Tìm kiếm (Bài viết hoặc Người dùng)
$searchQuery = trim($_GET['q'] ?? '');
$searchType = ($_GET['type'] ?? 'posts') === 'users' ? 'users' : 'posts';
$searchResultsUsers = null;
$result = null;
$commentsByPost = [];

if ($searchQuery !== '' && $searchType === 'users') {
    $qSafe = mysqli_real_escape_string($conn, $searchQuery);
    $sqlUsers = "
        SELECT id, username, display_name, avatar
        FROM users
        WHERE username LIKE '%$qSafe%' OR display_name LIKE '%$qSafe%'
        ORDER BY display_name ASC, username ASC
    ";
    $searchResultsUsers = mysqli_query($conn, $sqlUsers);
} else {
    $whereSearch = "";
    if ($searchQuery !== '') {
        $qSafe = mysqli_real_escape_string($conn, $searchQuery);
        $whereSearch = "AND p.content LIKE '%$qSafe%'";
    }

    $sqlPosts = "
        SELECT p.id, p.user_id, p.content, p.image, p.created_at, u.username, u.display_name, u.avatar,
               (SELECT COUNT(*) FROM likes WHERE post_id = p.id) AS like_count,
               (SELECT COUNT(*) FROM likes WHERE post_id = p.id AND user_id = $userId) AS is_liked,
               (SELECT COUNT(*) FROM comments WHERE post_id = p.id) AS comment_count
        FROM posts p
        JOIN users u ON p.user_id = u.id
        WHERE p.status = 'published' $whereSearch
        ORDER BY p.created_at DESC
    ";
    $result = mysqli_query($conn, $sqlPosts);

    $sqlComments = "
        SELECT c.post_id, c.content, c.created_at, u.username, u.display_name, u.avatar
        FROM comments c
        JOIN users u ON c.user_id = u.id
        ORDER BY c.created_at ASC
    ";
    $resComments = mysqli_query($conn, $sqlComments);
    while ($cmt = mysqli_fetch_assoc($resComments)) {
        $commentsByPost[$cmt['post_id']][] = $cmt;
    }
}
