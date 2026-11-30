<?php
// app/handlers/profile_handler.php - Xử lý nghiệp vụ trang cá nhân (không in giao diện)
// Được nạp bởi public/profile.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Hàm chống XSS: dùng mỗi khi in dữ liệu người dùng ra HTML
function e($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

// Đổi số giây thành chữ "x phút trước"
function timeAgo($seconds)
{
    if ($seconds < 60)    return 'Vừa xong';
    if ($seconds < 3600)  return floor($seconds / 60) . ' phút trước';
    if ($seconds < 86400) return floor($seconds / 3600) . ' giờ trước';
    return floor($seconds / 86400) . ' ngày trước';
}

// ============================================================
// 1. KẾT NỐI DATABASE (nếu dự án đã có file kết nối, thay đoạn này bằng require file đó)
// ============================================================
try {
    $pdo = new PDO('mysql:host=localhost;dbname=tufblog;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $ex) {
    die('Không kết nối được database.');
}

// ============================================================
// 2. LẤY NGƯỜI DÙNG ĐANG ĐĂNG NHẬP
// (nếu login.php lưu session bằng tên khác, chỉ cần sửa đúng dòng này)
// ============================================================
$userId = $_SESSION['user_id'] ?? ($_SESSION['user']['id'] ?? 0);

if (!$userId) {
    header('Location: login.php'); // chưa đăng nhập -> về trang đăng nhập
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$userId]);
$current = $stmt->fetch();

if (!$current) {
    header('Location: login.php');
    exit;
}

// ============================================================
// 3. XỬ LÝ FORM POST
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $redirectHash = ''; // sau khi bình luận sẽ quay lại đúng bài viết đó

    // ---------- 3.1 Cập nhật thông tin cá nhân ----------
    if (isset($_POST['update_profile'])) {
        $name     = trim($_POST['name'] ?? '');
        $nickname = trim($_POST['nickname'] ?? '');
        $bio      = trim($_POST['bio'] ?? '');
        $errors   = [];

        // Kiểm tra dữ liệu nhập
        if (mb_strlen($name) < 2 || mb_strlen($name) > 50) {
            $errors[] = 'Họ tên phải từ 2 đến 50 ký tự.';
        }
        if (!preg_match('/^[a-zA-Z0-9_.]{3,30}$/', $nickname)) {
            $errors[] = 'Nickname chỉ gồm chữ không dấu, số, dấu . hoặc _ (3-30 ký tự).';
        }
        if (mb_strlen($bio) > 160) {
            $errors[] = 'Tiểu sử tối đa 160 ký tự.';
        }

        // Nickname (username) không được trùng người khác
        $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? AND id != ?');
        $stmt->execute([$nickname, $userId]);
        if ($stmt->fetch()) {
            $errors[] = 'Nickname này đã có người sử dụng.';
        }

        // Xử lý ảnh đại diện (nếu người dùng có chọn file)
        $avatar = $current['avatar']; // mặc định giữ ảnh cũ
        if (!empty($_FILES['avatar']['name'])) {
            $file = $_FILES['avatar'];
            $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

            if ($file['error'] !== 0) {
                $errors[] = 'Tải ảnh lên thất bại.';
            } elseif (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                $errors[] = 'Ảnh phải có định dạng jpg, png, gif hoặc webp.';
            } elseif ($file['size'] > 2 * 1024 * 1024) {
                $errors[] = 'Ảnh không được vượt quá 2MB.';
            } elseif (getimagesize($file['tmp_name']) === false) {
                $errors[] = 'File tải lên không phải là ảnh.';
            } else {
                // Thư mục lưu ảnh: public/uploads/
                $uploadDir = __DIR__ . '/../../public/uploads/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $newName = 'avatar_' . $userId . '_' . time() . '.' . $ext;
                move_uploaded_file($file['tmp_name'], $uploadDir . $newName);
                $avatar = '/uploads/' . $newName; // đường dẫn để trình duyệt hiển thị
            }
        }

        // Có lỗi -> báo lỗi, không lỗi -> UPDATE vào database
        if (count($errors) > 0) {
            $_SESSION['profile_flash'] = ['type' => 'error', 'message' => implode(' ', $errors)];
        } else {
            $stmt = $pdo->prepare('UPDATE users SET display_name = ?, username = ?, bio = ?, avatar = ? WHERE id = ?');
            $stmt->execute([$name, $nickname, $bio, $avatar, $userId]);
            $_SESSION['profile_flash'] = ['type' => 'success', 'message' => 'Cập nhật trang cá nhân thành công!'];
        }
    }

    // ---------- 3.2 Tạo bài viết mới ----------
    if (isset($_POST['create_post'])) {
        $content = trim($_POST['content'] ?? '');

        if ($content === '') {
            $_SESSION['profile_flash'] = ['type' => 'error', 'message' => 'Nội dung bài viết không được để trống.'];
        } elseif (mb_strlen($content) > 500) {
            $_SESSION['profile_flash'] = ['type' => 'error', 'message' => 'Bài viết tối đa 500 ký tự.'];
        } else {
            // Bảng posts bắt buộc có title và slug nên tự tạo từ nội dung
            $oneLine = preg_replace('/\s+/', ' ', $content);
            $title   = mb_substr($oneLine, 0, 50);
            $summary = mb_substr($oneLine, 0, 150);
            $slug    = 'post-' . time() . '-' . rand(100, 999); // slug phải là duy nhất

            $stmt = $pdo->prepare(
                "INSERT INTO posts (user_id, title, slug, summary, content, status)
                 VALUES (?, ?, ?, ?, ?, 'published')"
            );
            $stmt->execute([$userId, $title, $slug, $summary, $content]);
            $_SESSION['profile_flash'] = ['type' => 'success', 'message' => 'Đăng bài viết thành công!'];
        }
    }

    // ---------- 3.3 Gửi bình luận ----------
    if (isset($_POST['create_comment'])) {
        $postId  = (int) ($_POST['post_id'] ?? 0);
        $content = trim($_POST['content'] ?? '');

        // Kiểm tra bài viết có tồn tại không
        $stmt = $pdo->prepare("SELECT id FROM posts WHERE id = ? AND status = 'published'");
        $stmt->execute([$postId]);

        if (!$stmt->fetch()) {
            $_SESSION['profile_flash'] = ['type' => 'error', 'message' => 'Bài viết không tồn tại.'];
        } elseif ($content === '') {
            $_SESSION['profile_flash'] = ['type' => 'error', 'message' => 'Nội dung bình luận không được để trống.'];
        } elseif (mb_strlen($content) > 300) {
            $_SESSION['profile_flash'] = ['type' => 'error', 'message' => 'Bình luận tối đa 300 ký tự.'];
        } else {
            $stmt = $pdo->prepare('INSERT INTO comments (post_id, user_id, content) VALUES (?, ?, ?)');
            $stmt->execute([$postId, $userId, $content]);
            $_SESSION['profile_flash'] = ['type' => 'success', 'message' => 'Đã gửi bình luận!'];
        }
        $redirectHash = '#post-' . $postId;
    }

    // ---------- 3.4 PRG: chuyển hướng về trang giao diện ----------
    header('Location: profile.php' . $redirectHash);
    exit;
}

// ============================================================
// 4. CHUẨN BỊ DỮ LIỆU CHO GIAO DIỆN (khi mở trang bằng GET)
// ============================================================

$defaultAvatar = 'https://i.pravatar.cc/120?img=11'; // ảnh mặc định khi chưa có avatar

// Thông tin người dùng (đổi tên cột database thành tên mà giao diện đang dùng)
$user = [
    'name'      => $current['display_name'] ?: $current['username'],
    'nickname'  => $current['username'],
    'bio'       => $current['bio'] ?? '',
    'avatar'    => $current['avatar'] ?: $defaultAvatar,
    'followers' => 0, // chưa có bảng theo dõi trong database
    'views'     => 0, // chưa có bảng thống kê
    'viewers'   => 0,
];

// Bước 1: lấy tất cả bình luận thuộc các bài viết của người dùng (kèm tên người bình luận)
$stmt = $pdo->prepare(
    "SELECT c.post_id, c.content, u.display_name, u.username, u.avatar,
            TIMESTAMPDIFF(SECOND, c.created_at, NOW()) AS seconds_ago
     FROM comments c
     JOIN users u ON u.id = c.user_id
     WHERE c.post_id IN (SELECT id FROM posts WHERE user_id = ? AND status = 'published')
     ORDER BY c.created_at ASC"
);
$stmt->execute([$userId]);

// Gom bình luận theo từng bài: $commentsByPost[id_bài] = [bình luận 1, bình luận 2, ...]
$commentsByPost = [];
foreach ($stmt->fetchAll() as $row) {
    $commentsByPost[$row['post_id']][] = [
        'author'  => $row['display_name'] ?: $row['username'],
        'avatar'  => $row['avatar'] ?: $defaultAvatar,
        'content' => $row['content'],
        'time'    => timeAgo((int) $row['seconds_ago']),
    ];
}

// Bước 2: lấy danh sách bài viết, bài mới nhất ở trên
$stmt = $pdo->prepare(
    "SELECT id, content, TIMESTAMPDIFF(SECOND, created_at, NOW()) AS seconds_ago
     FROM posts
     WHERE user_id = ? AND status = 'published'
     ORDER BY created_at DESC"
);
$stmt->execute([$userId]);

$posts = [];
foreach ($stmt->fetchAll() as $row) {
    $commentList = $commentsByPost[$row['id']] ?? [];
    $posts[] = [
        'id'           => $row['id'],
        'content'      => $row['content'],
        'likes'        => 0, // chưa có bảng lượt thích
        'comments'     => count($commentList),
        'comment_list' => $commentList,
        'time'         => timeAgo((int) $row['seconds_ago']),
    ];
}

$reposts = []; // chưa có bảng đăng lại

// Thông báo (flash): lấy ra rồi xóa để chỉ hiện 1 lần
$flash = $_SESSION['profile_flash'] ?? null;
unset($_SESSION['profile_flash']);