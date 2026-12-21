<?php

$pageTitle = $profileUser ? ($profileName . ' - TufBlog') : 'Không tìm thấy người dùng - TufBlog';
$activePage = $isOwnProfile ? 'profile' : '';
$styles = ['base.css', 'layout.css', 'home.css', 'profile.css'];
include __DIR__ . '/../layouts/header.php';
?>

<body>
    <?php include __DIR__ . '/../layouts/sidebar.php'; ?>

    <div class="profile-layout">
        <main class="main-content profile-main">
            <?php if (!$profileUser): ?>
                <div class="empty-state">
                    <p>Không tìm thấy người dùng này.</p>
                    <a href="index.php" class="btn btn--primary" style="display:inline-block;margin-top:12px;">Về trang chủ</a>
                </div>
            <?php else: ?>
                <!-- Thông tin cơ bản của trang cá nhân -->
                <section class="profile-header">
                    <div class="profile-header__info">
                        <h1 class="profile-header__name"><?= htmlspecialchars($profileName) ?></h1>
                        <p class="profile-header__username">@<?= htmlspecialchars($profileUser['username']) ?></p>
                        <?php if (!empty($profileUser['bio'])): ?>
                            <p class="profile-header__bio"><?= nl2br(htmlspecialchars($profileUser['bio'])) ?></p>
                        <?php endif; ?>
                        <?php
                        $genderLabels = ['male' => 'Nam', 'female' => 'Nữ', 'other' => 'Khác'];
                        $profileGenderLabel = $genderLabels[$profileUser['gender'] ?? ''] ?? '';
                        $profileBirthDate = !empty($profileUser['birth_date'])
                            ? date('d/m/Y', strtotime($profileUser['birth_date']))
                            : '';
                        $profileHometown = trim($profileUser['hometown'] ?? '');
                        ?>
                        <?php if ($profileGenderLabel !== '' || $profileBirthDate !== '' || $profileHometown !== ''): ?>
                            <div class="profile-header__meta">
                                <?php if ($profileGenderLabel !== ''): ?>
                                    <span class="profile-header__meta-item">
                                        <i class="bi bi-person"></i> <?= htmlspecialchars($profileGenderLabel) ?>
                                    </span>
                                <?php endif; ?>
                                <?php if ($profileBirthDate !== ''): ?>
                                    <span class="profile-header__meta-item">
                                        <i class="bi bi-calendar-event"></i> <?= htmlspecialchars($profileBirthDate) ?>
                                    </span>
                                <?php endif; ?>
                                <?php if ($profileHometown !== ''): ?>
                                    <span class="profile-header__meta-item">
                                        <i class="bi bi-geo-alt"></i> <?= htmlspecialchars($profileHometown) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <img src="<?= htmlspecialchars($profileAvatar) ?>" alt="<?= htmlspecialchars($profileName) ?>" class="profile-header__avatar">
                </section>

                <!-- Khung đăng bài giống trang chủ (chỉ hiện ở trang cá nhân của chính mình) -->
                <?php if ($isOwnProfile): ?>
                    <section class="composer">
                        <div class="avatar">
                            <img src="<?= htmlspecialchars($myAvatar) ?>" alt="<?= htmlspecialchars($myName) ?>">
                        </div>
                        <form method="post" action="profile.php" class="composer__form" id="composerForm" enctype="multipart/form-data">
                            <input type="hidden" name="edit_post_id" id="editPostId" value="">
                            <div class="composer__name">
                                <?= htmlspecialchars($myName) ?>
                            </div>
                            <textarea
                                class="composer__input"
                                id="composerInput"
                                name="content"
                                rows="2"
                                maxlength="5000"
                                placeholder="Có gì mới?"
                                required
                                oninput="this.style.height = 'auto'; this.style.height = this.scrollHeight + 'px';"></textarea>
                            <div class="composer__footer">
                                <label for="postImageInput" class="composer__upload">
                                    <i class="bi bi-image"></i>
                                    <span class="composer__upload-text">Chưa chọn ảnh</span>
                                </label>
                                <input type="file" id="postImageInput" name="fileToUpLoad" accept="image/*" hidden>
                                <div class="composer__actions">
                                    <button type="button" class="btn btn--cancel" id="composerCancelBtn" style="display:none;">Hủy</button>
                                    <button type="submit" class="btn btn--primary" id="composerSubmitBtn">Đăng</button>
                                </div>
                            </div>
                        </form>
                    </section>
                <?php endif; ?>

                <!-- Danh sách bài viết -->
                <div class="profile-posts-heading">Bài viết</div>
                <?php if ($postsResult && mysqli_num_rows($postsResult) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($postsResult)): ?>
                        <?php
                        $postId = $row['id'];
                        $author = $row['display_name'] ?: $row['username'];
                        $authorAvatar = !empty($row['avatar']) ? $row['avatar'] : '/assets/images/default-avatar.jpg';
                        $postComments = $commentsByPost[$postId] ?? [];
                        $isOwner = ((int) $row['user_id'] === $loggedInUserId);
                        ?>
                        <article class="post" id="post-<?= $postId ?>">
                            <div class="avatar">
                                <img src="<?= htmlspecialchars($authorAvatar) ?>" alt="<?= htmlspecialchars($author) ?>">
                            </div>
                            <div class="post__body">
                                <div class="post__head">
                                    <div class="post__head-info">
                                        <a class="post__author" href="profile.php?u=<?= urlencode($row['username']) ?>">
                                            <?= htmlspecialchars($author) ?>
                                        </a>
                                        <span class="post__time">
                                            <?= date('d/m/Y H:i', strtotime($row['created_at'])) ?>
                                        </span>
                                    </div>

                                    <?php if ($isOwner): ?>
                                        <div class="post__menu">
                                            <button type="button" class="post__menu-btn" aria-label="Tùy chọn bài viết" onclick="togglePostMenu(<?= $postId ?>)">
                                                <i class="bi bi-three-dots"></i>
                                            </button>
                                            <div class="post__menu-dropdown" id="post-menu-<?= $postId ?>" style="display:none;">
                                                <button
                                                    type="button"
                                                    class="post__menu-item"
                                                    onclick="startEditPost(<?= $postId ?>, <?= htmlspecialchars(json_encode($row['content']), ENT_QUOTES, 'UTF-8') ?>)">
                                                    <i class="bi bi-pencil"></i> Sửa bài
                                                </button>
                                                <form method="post" action="profile.php" onsubmit="return confirm('Bạn có chắc chắn muốn xóa bài viết này?');">
                                                    <input type="hidden" name="delete_post_id" value="<?= $postId ?>">
                                                    <button type="submit" class="post__menu-item post__menu-item--danger">
                                                        <i class="bi bi-trash"></i> Xóa bài
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <p class="post__content"><?= htmlspecialchars($row['content']) ?></p>
                                <?php if (!empty($row['image'])): ?>
                                    <img src="<?= htmlspecialchars($row['image']) ?>" alt="Ảnh bài viết" class="post__image">
                                <?php endif; ?>

                                <!-- Nút Thích & Bình luận -->
                                <div class="post__actions">
                                    <form method="post" style="display:inline;">
                                        <input type="hidden" name="like_post_id" value="<?= $postId ?>">
                                        <button type="submit" class="post__action post__like <?= $row['is_liked'] ? 'post__action--liked' : '' ?>" aria-label="Thích">
                                            <i class="bi <?= $row['is_liked'] ? 'bi-heart-fill' : 'bi-heart' ?>"></i>
                                            <span><?= $row['like_count'] > 0 ? $row['like_count'] : '' ?></span>
                                        </button>
                                    </form>

                                    <button type="button" class="post__action" aria-label="Bình luận" onclick="toggleComments(<?= $postId ?>)">
                                        <i class="bi bi-chat"></i>
                                        <span><?= $row['comment_count'] > 0 ? $row['comment_count'] : '' ?></span>
                                    </button>
                                </div>

                                <!-- Khung bình luận -->
                                <div class="comments" id="comments-<?= $postId ?>" style="<?= empty($postComments) ? 'display:none;' : '' ?>">
                                    <?php if (!empty($postComments)): ?>
                                        <div class="comments__list">
                                            <?php foreach ($postComments as $cmt): ?>
                                                <?php
                                                $cmtAuthor = $cmt['display_name'] ?: $cmt['username'];
                                                $cmtAvatar = !empty($cmt['avatar']) ? $cmt['avatar'] : '/assets/images/default-avatar.jpg';
                                                ?>
                                                <div class="comment-item">
                                                    <div class="avatar comment-item__avatar">
                                                        <img src="<?= htmlspecialchars($cmtAvatar) ?>" alt="<?= htmlspecialchars($cmtAuthor) ?>">
                                                    </div>
                                                    <div class="comment-item__bubble">
                                                        <div class="comment-item__head">
                                                            <a class="comment-item__author" href="profile.php?u=<?= urlencode($cmt['username']) ?>">
                                                                <?= htmlspecialchars($cmtAuthor) ?>
                                                            </a>
                                                            <span class="comment-item__time"><?= date('d/m H:i', strtotime($cmt['created_at'])) ?></span>
                                                        </div>
                                                        <p class="comment-item__text"><?= htmlspecialchars($cmt['content']) ?></p>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>

                                    <form method="post" class="comment-form">
                                        <input type="hidden" name="comment_post_id" value="<?= $postId ?>">
                                        <input type="text" class="comment-form__input" name="comment_content" placeholder="Viết bình luận..." maxlength="1000" required>
                                        <button type="submit" class="comment-form__btn">Gửi</button>
                                    </form>
                                </div>
                            </div>
                        </article>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="empty-state">Chưa có bài viết nào.</p>
                <?php endif; ?>
            <?php endif; ?>
        </main>

        <!-- Cột thông tin chi tiết bên phải -->
        <?php if ($profileUser): ?>
            <aside class="profile__aside">
                <div class="profile__statistic">
                    <h4 class="profile__statistic-title">Thông tin chi tiết</h4>
                    <div class="profile__statistic-item">
                        <span><i class="bi bi-heart"></i> Số lượt tim</span>
                        <strong><?= $totalLikes ?></strong>
                    </div>
                    <div class="profile__statistic-item">
                        <span><i class="bi bi-chat"></i> Số lượt bình luận</span>
                        <strong><?= $totalComments ?></strong>
                    </div>
                </div>
            </aside>
        <?php endif; ?>
    </div>

    <script src="/assets/js/home.js"></script>
</body>

</html>
