<?php
// app/handlers/profile_handler.php - Xử lý dữ liệu cho trang cá nhân
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

include __DIR__ . '/../config/database.php';

$loggedInUserId = (int) $_SESSION['user_id'];
$defaultAvatar = '/assets/images/default-avatar.jpg';

// Lấy thông tin người đang đăng nhập (dùng cho khung đăng bài)
$sqlMe = "SELECT id, username, display_name, avatar, bio, birth_date, hometown, gender FROM users WHERE id = $loggedInUserId LIMIT 1";
$resMe = mysqli_query($conn, $sqlMe);
$me = mysqli_fetch_assoc($resMe);

if (!$me) {
    header('Location: login.php');
    exit;
}

$myName = $me['display_name'] ?: $me['username'];
$myAvatar = !empty($me['avatar']) ? $me['avatar'] : $defaultAvatar;

// Xử lý đăng bài mới, sửa bài, xóa bài ngay trên trang cá nhân
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Xóa bài viết (chỉ xóa được bài của chính mình)
    if (isset($_POST['delete_post_id'])) {
        $deleteId = (int) $_POST['delete_post_id'];
        mysqli_query($conn, "DELETE FROM likes WHERE post_id = $deleteId");
        mysqli_query($conn, "DELETE FROM comments WHERE post_id = $deleteId");
        mysqli_query($conn, "DELETE FROM posts WHERE id = $deleteId AND user_id = $loggedInUserId");
        header('Location: profile.php');
        exit;
    }

    // 2. Đăng bài mới hoặc cập nhật bài viết
    if (isset($_POST['content'])) {
        $contentRaw = trim($_POST['content']);
        $editPostId = isset($_POST['edit_post_id']) ? (int) $_POST['edit_post_id'] : 0;

        if ($contentRaw !== '' && mb_strlen($contentRaw, 'UTF-8') <= 5000) {
            $contentSafe = mysqli_real_escape_string($conn, $contentRaw);
            $uploadedImage = null;

            // Xử lý ảnh đính kèm nếu có
            if (!empty($_FILES['fileToUpLoad']['name'])) {
                $targetDir = 'upload/';
                if (!is_dir($targetDir)) {
                    mkdir($targetDir, 0777, true);
                }
                $targetFile = $targetDir . time() . '_' . basename($_FILES['fileToUpLoad']['name']);
                $ext = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));
                $isImage = getimagesize($_FILES['fileToUpLoad']['tmp_name']) !== false;
                $validSize = $_FILES['fileToUpLoad']['size'] <= 5000000;
                $validExt = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']);

                if ($isImage && $validSize && $validExt && move_uploaded_file($_FILES['fileToUpLoad']['tmp_name'], $targetFile)) {
                    $uploadedImage = mysqli_real_escape_string($conn, $targetFile);
                }
            }

            if ($editPostId > 0) {
                if ($uploadedImage !== null) {
                    $sqlUpdate = "UPDATE posts SET content = '$contentSafe', image = '$uploadedImage' WHERE id = $editPostId AND user_id = $loggedInUserId";
                } else {
                    $sqlUpdate = "UPDATE posts SET content = '$contentSafe' WHERE id = $editPostId AND user_id = $loggedInUserId";
                }
                mysqli_query($conn, $sqlUpdate);
            } else {
                $imageSql = $uploadedImage !== null ? "'$uploadedImage'" : 'NULL';
                $sqlInsert = "INSERT INTO posts (user_id, content, image, status) VALUES ($loggedInUserId, '$contentSafe', $imageSql, 'published')";
                mysqli_query($conn, $sqlInsert);
            }
        }

        header('Location: profile.php');
        exit;
    }
}

// Xác định đang xem trang cá nhân của ai (?u=username hoặc chính mình)
$targetUsername = trim($_GET['u'] ?? '');
if ($targetUsername !== '') {
    $uSafe = mysqli_real_escape_string($conn, $targetUsername);
    $sqlProfile = "SELECT id, username, display_name, avatar, bio, birth_date, hometown, gender FROM users WHERE username = '$uSafe' LIMIT 1";
} else {
    $sqlProfile = "SELECT id, username, display_name, avatar, bio, birth_date, hometown, gender FROM users WHERE id = $loggedInUserId LIMIT 1";
}

$resProfile = mysqli_query($conn, $sqlProfile);
$profileUser = mysqli_fetch_assoc($resProfile);

$postsResult = null;
$commentsByPost = [];
$totalLikes = 0;
$totalComments = 0;
$isOwnProfile = false;

if ($profileUser) {
    $profileId = (int) $profileUser['id'];
    $isOwnProfile = ($profileId === $loggedInUserId);
    $profileName = $profileUser['display_name'] ?: $profileUser['username'];
    $profileAvatar = !empty($profileUser['avatar']) ? $profileUser['avatar'] : $defaultAvatar;

    // Lấy danh sách bài viết của người dùng này
    $sqlPosts = "
        SELECT p.id, p.user_id, p.content, p.image, p.created_at, u.username, u.display_name, u.avatar,
               (SELECT COUNT(*) FROM likes WHERE post_id = p.id) AS like_count,
               (SELECT COUNT(*) FROM likes WHERE post_id = p.id AND user_id = $loggedInUserId) AS is_liked,
               (SELECT COUNT(*) FROM comments WHERE post_id = p.id) AS comment_count
        FROM posts p
        JOIN users u ON p.user_id = u.id
        WHERE p.user_id = $profileId AND p.status = 'published'
        ORDER BY p.created_at DESC
    ";
    $postsResult = mysqli_query($conn, $sqlPosts);

    // Lấy bình luận cho các bài viết của người dùng này
    $sqlComments = "
        SELECT c.post_id, c.content, c.created_at, u.username, u.display_name, u.avatar
        FROM comments c
        JOIN users u ON c.user_id = u.id
        WHERE c.post_id IN (SELECT id FROM posts WHERE user_id = $profileId AND status = 'published')
        ORDER BY c.created_at ASC
    ";
    $resComments = mysqli_query($conn, $sqlComments);
    while ($cmt = mysqli_fetch_assoc($resComments)) {
        $commentsByPost[$cmt['post_id']][] = $cmt;
    }

    // Thống kê tổng số lượt tim và tổng số lượt bình luận trên các bài viết của người dùng
    $sqlLikeSum = "
        SELECT COUNT(*) AS total
        FROM likes l
        JOIN posts p ON l.post_id = p.id
        WHERE p.user_id = $profileId AND p.status = 'published'
    ";
    $resLikeSum = mysqli_query($conn, $sqlLikeSum);
    $totalLikes = (int) mysqli_fetch_assoc($resLikeSum)['total'];

    $sqlCmtSum = "
        SELECT COUNT(*) AS total
        FROM comments c
        JOIN posts p ON c.post_id = p.id
        WHERE p.user_id = $profileId AND p.status = 'published'
    ";
    $resCmtSum = mysqli_query($conn, $sqlCmtSum);
    $totalComments = (int) mysqli_fetch_assoc($resCmtSum)['total'];
}
