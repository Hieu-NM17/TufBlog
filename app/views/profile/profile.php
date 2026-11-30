<?php
/** @var array $user */
/** @var array $posts */
/** @var array $reposts */
/** @var array $flash */
?>
<?php
// app/views/profile/profile.php - Giao diện trang cá nhân
// Được nạp bởi public/profile.php (sau khi profile_handler.php đã chạy xong)

// Các biến $user, $posts, $reposts, $flash đã được profile_handler.php chuẩn bị sẵn từ database

// Tổng tương tác = tổng lượt thích + bình luận của các bài viết

$interactions = 0;
foreach ($posts as $post) {
    $interactions += $post['likes'] + $post['comments'];
}

// Hàm in ra 1 bài viết (dùng cho cả 2 tab)
function renderPost($post, $user)
{
    ?>
    <article class="profile__post" id="post-<?= (int) $post['id'] ?>">
      <div class="profile__post-header">
        <img src="<?= e($user['avatar']) ?>" alt="Avatar" class="profile__post-avatar">
        <div class="profile__post-meta">
          <span class="profile__post-author"><?= e($user['name']) ?></span>
          <span class="profile__post-time"><?= e($post['time']) ?></span>
        </div>
      </div>
      <p class="profile__post-content"><?= nl2br(e($post['content'])) ?></p>
      <div class="profile__post-footer">
        <button type="button" class="profile__like">❤️ <span><?= (int) $post['likes'] ?></span></button>
        <button type="button" class="profile__comment-btn" data-comment-toggle="<?= (int) $post['id'] ?>">💬 <span><?= (int) $post['comments'] ?></span></button>
      </div>

      <!-- Khung bình luận (ẩn, bấm nút 💬 để mở) -->
      <div class="profile__comments" id="comments-<?= (int) $post['id'] ?>" hidden>
        <?php if (count($post['comment_list']) === 0): ?>
          <p class="profile__comments-empty">Chưa có bình luận nào.</p>
        <?php endif; ?>

        <?php foreach ($post['comment_list'] as $comment): ?>
          <div class="profile__comment">
            <img src="<?= e($comment['avatar']) ?>" alt="Avatar" class="profile__comment-avatar">
            <div class="profile__comment-body">
              <span class="profile__comment-author"><?= e($comment['author']) ?></span>
              <span class="profile__comment-time"><?= e($comment['time']) ?></span>
              <p class="profile__comment-text"><?= nl2br(e($comment['content'])) ?></p>
            </div>
          </div>
        <?php endforeach; ?>

        <form action="profile.php" method="POST" class="profile__comment-form">
          <input type="hidden" name="post_id" value="<?= (int) $post['id'] ?>">
          <input type="text" name="content" class="profile__form-input" placeholder="Viết bình luận..." maxlength="300" required>
          <button type="submit" name="create_comment" class="profile__save-btn">Gửi</button>
        </form>
      </div>
    </article>
    <?php
}

$pageTitle = 'Trang cá nhân';
$styles = ['base.css', 'profile.css'];
require_once __DIR__ . '/../layouts/header.php';
?>

<body>
  <?php if ($flash): ?>
    <div class="profile__toast profile__toast--<?= e($flash['type']) ?>">
      <?= e($flash['message']) ?>
    </div>
  <?php endif; ?>

  <div class="profile">
    <!-- CỘT TRÁI -->
    <aside class="profile__sidebar">
      <nav class="profile__nav">
        <a href="#" class="profile__nav-link">Dành cho bạn</a>
        <a href="#" class="profile__nav-link">Tìm kiếm</a>
        <a href="#" class="profile__nav-link">Hoạt động</a>
        <a href="profile.php" class="profile__nav-link profile__nav-link--active">Trang cá nhân</a>
        <a href="#" class="profile__nav-link">Đã lưu</a>
        <a href="#" class="profile__nav-link">Đã thích</a>
      </nav>
      <button type="button" class="profile__create-btn" data-open="post-modal">+ Viết bài mới</button>
    </aside>

    <!-- CỘT GIỮA -->
    <main class="profile__main">
      <section class="profile__card">
        <div class="profile__heading">
          <a href="admin/index.php" class="profile__back">&larr; Quay về trang chủ</a>
          <span>Tufblog</span>
        </div>

        <div class="profile__info">
          <div class="profile__details">
            <h1 class="profile__name"><?= e($user['name']) ?></h1>
            <p class="profile__nickname"><?= e($user['nickname']) ?></p>
            <p class="profile__bio"><?= e($user['bio']) ?></p>
            <p class="profile__follow"><?= number_format($user['followers'], 0, ',', '.') ?> người theo dõi</p>
          </div>
          <img src="<?= e($user['avatar']) ?>" alt="Avatar" class="profile__avatar">
        </div>

        <div class="profile__actions">
          <button type="button" class="profile__action-btn" data-open="edit-modal">Chỉnh sửa trang cá nhân</button>
          <button type="button" class="profile__action-btn" id="btn-more">Xem thông tin chi tiết</button>
        </div>

        <!-- Khối thông tin chi tiết (ẩn, bấm nút để hiện) -->
        <div class="profile__more" id="more-info" hidden>
          <p>Số bài viết: <?= count($posts) ?></p>
          <p>Số bài đăng lại: <?= count($reposts) ?></p>
          <p>Lượt xem: <?= (int) $user['views'] ?></p>
        </div>

        <!-- Thanh chuyển Tab -->
        <div class="profile__tabs">
          <button type="button" class="profile__tab profile__tab--active" data-tab="posts">Bài viết</button>
          <button type="button" class="profile__tab" data-tab="reposts">Bài đăng lại</button>
        </div>

        <!-- Tab Bài viết -->
        <div class="profile__posts" id="tab-posts">
          <?php if (count($posts) === 0): ?>
            <p class="profile__empty">Chưa có bài viết nào.</p>
          <?php endif; ?>
          <?php foreach ($posts as $post) { renderPost($post, $user); } ?>
        </div>

        <!-- Tab Bài đăng lại -->
        <div class="profile__posts" id="tab-reposts" hidden>
          <?php if (count($reposts) === 0): ?>
            <p class="profile__empty">Chưa có bài đăng lại nào.</p>
          <?php endif; ?>
          <?php foreach ($reposts as $post) { renderPost($post, $user); } ?>
        </div>
      </section>
    </main>

    <!-- CỘT PHẢI -->
    <aside class="profile__aside">
      <div class="profile__statistic">
        <h4 class="profile__statistic-title">Thông tin chi tiết</h4>
        <p class="profile__statistic-item">Lượt xem: <?= (int) $user['views'] ?></p>
        <p class="profile__statistic-item">Người xem: <?= (int) $user['viewers'] ?></p>
        <p class="profile__statistic-item">Lượt tương tác: <?= $interactions ?></p>
      </div>
    </aside>
  </div>

  <!-- POPUP CHỈNH SỬA TRANG CÁ NHÂN -->
  <div class="profile__modal" id="edit-modal">
    <div class="profile__modal-box">
      <div class="profile__modal-header">
        <h3 class="profile__modal-title">Chỉnh sửa trang cá nhân</h3>
        <button type="button" class="profile__modal-close" data-close>&times;</button>
      </div>

      <form action="profile.php" method="POST" enctype="multipart/form-data" class="profile__modal-form">
        <div class="profile__form-group">
          <label class="profile__form-label">Ảnh đại diện (xem trước)</label>
          <img src="<?= e($user['avatar']) ?>" alt="Xem trước" class="profile__avatar" id="avatar-preview">
          <input type="file" name="avatar" id="edit-avatar" accept="image/*" class="profile__form-input">
        </div>

        <div class="profile__form-group">
          <label class="profile__form-label" for="edit-name">Họ và tên</label>
          <input type="text" id="edit-name" name="name" class="profile__form-input" value="<?= e($user['name']) ?>" required>
        </div>

        <div class="profile__form-group">
          <label class="profile__form-label" for="edit-nickname">Tên người dùng (Nickname)</label>
          <input type="text" id="edit-nickname" name="nickname" class="profile__form-input" value="<?= e($user['nickname']) ?>" required>
        </div>

        <div class="profile__form-group">
          <label class="profile__form-label" for="edit-bio">Tiểu sử</label>
          <textarea id="edit-bio" name="bio" rows="3" class="profile__form-textarea"><?= e($user['bio']) ?></textarea>
        </div>

        <div class="profile__modal-footer">
          <button type="button" class="profile__action-btn" data-close>Hủy</button>
          <button type="submit" name="update_profile" class="profile__save-btn">Lưu thay đổi</button>
        </div>
      </form>
    </div>
  </div>

  <!-- POPUP VIẾT BÀI MỚI -->
  <div class="profile__modal" id="post-modal">
    <div class="profile__modal-box">
      <div class="profile__modal-header">
        <h3 class="profile__modal-title">Viết bài mới</h3>
        <button type="button" class="profile__modal-close" data-close>&times;</button>
      </div>

      <form action="profile.php" method="POST" class="profile__modal-form">
        <div class="profile__form-group">
          <textarea name="content" rows="5" maxlength="500" class="profile__form-textarea" placeholder="Bạn đang nghĩ gì?" required></textarea>
        </div>
        <div class="profile__modal-footer">
          <button type="button" class="profile__action-btn" data-close>Hủy</button>
          <button type="submit" name="create_post" class="profile__save-btn">Đăng bài</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    // 1. Chuyển qua lại giữa 2 tab
    const tabs = document.querySelectorAll('.profile__tab');
    const postsList = document.getElementById('tab-posts');
    const repostsList = document.getElementById('tab-reposts');

    tabs.forEach(tab => {
      tab.addEventListener('click', () => {
        tabs.forEach(t => t.classList.remove('profile__tab--active'));
        tab.classList.add('profile__tab--active');

        postsList.hidden = tab.dataset.tab !== 'posts';
        repostsList.hidden = tab.dataset.tab !== 'reposts';
      });
    });

    // 2. Mở / đóng popup (nút có data-open mở popup, nút có data-close đóng popup)
    document.querySelectorAll('[data-open]').forEach(btn => {
      btn.addEventListener('click', () => {
        document.getElementById(btn.dataset.open).classList.add('profile__modal--open');
      });
    });

    document.querySelectorAll('[data-close]').forEach(btn => {
      btn.addEventListener('click', () => {
        btn.closest('.profile__modal').classList.remove('profile__modal--open');
      });
    });

    // Bấm ra vùng tối bên ngoài cũng đóng popup
    document.querySelectorAll('.profile__modal').forEach(modal => {
      modal.addEventListener('click', (e) => {
        if (e.target === modal) modal.classList.remove('profile__modal--open');
      });
    });

    // 3. Xem trước ảnh đại diện khi chọn file
    const avatarInput = document.getElementById('edit-avatar');
    const avatarPreview = document.getElementById('avatar-preview');

    avatarInput.addEventListener('change', () => {
      const file = avatarInput.files[0];
      if (file) {
        avatarPreview.src = URL.createObjectURL(file);
      }
    });

    // 4. Nút thích: bấm lần 1 tăng 1, bấm lần 2 giảm 1
    document.querySelectorAll('.profile__like').forEach(btn => {
      btn.addEventListener('click', () => {
        const count = btn.querySelector('span');
        let number = parseInt(count.textContent);

        if (btn.classList.contains('profile__like--active')) {
          btn.classList.remove('profile__like--active');
          number--;
        } else {
          btn.classList.add('profile__like--active');
          number++;
        }
        count.textContent = number;
      });
    });

    // 5. Hiện / ẩn thông tin chi tiết
    const btnMore = document.getElementById('btn-more');
    const moreInfo = document.getElementById('more-info');

    btnMore.addEventListener('click', () => {
      moreInfo.hidden = !moreInfo.hidden;
      btnMore.textContent = moreInfo.hidden ? 'Xem thông tin chi tiết' : 'Ẩn thông tin chi tiết';
    });

    // 6. Bấm nút 💬 để mở / đóng khung bình luận của bài viết
    document.querySelectorAll('[data-comment-toggle]').forEach(btn => {
      btn.addEventListener('click', () => {
        const box = document.getElementById('comments-' + btn.dataset.commentToggle);
        box.hidden = !box.hidden;
      });
    });

    // Sau khi gửi bình luận, trang quay lại với #post-ID -> tự mở khung bình luận của bài đó
    if (location.hash.startsWith('#post-')) {
      const box = document.getElementById('comments-' + location.hash.replace('#post-', ''));
      if (box) box.hidden = false;
    }
  </script>
</body>
</html>