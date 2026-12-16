// Hiển thị trạng thái khi chọn ảnh đính kèm
const postImageInput = document.getElementById('postImageInput');
if (postImageInput) {
    postImageInput.onchange = function () {
        const label = document.querySelector('.composer__upload');
        const text = document.querySelector('.composer__upload-text');
        if (this.files.length > 0) {
            text.textContent = 'Ảnh đã được đính kèm';
            label.classList.add('composer__upload--selected');
        } else {
            text.textContent = 'Chưa chọn ảnh';
            label.classList.remove('composer__upload--selected');
        }
    };
}

// Mở / đóng menu dấu ba chấm (...) của bài viết
function togglePostMenu(postId) {
    const dropdown = document.getElementById('post-menu-' + postId);
    const isHidden = dropdown.style.display === 'none';
    document.querySelectorAll('.post__menu-dropdown').forEach(el => {
        el.style.display = 'none';
    });
    if (isHidden) {
        dropdown.style.display = 'block';
    }
}

document.addEventListener('click', function (e) {
    if (!e.target.closest('.post__menu')) {
        document.querySelectorAll('.post__menu-dropdown').forEach(el => {
            el.style.display = 'none';
        });
    }
    if (searchTabs && !e.target.closest('.header-search')) {
        searchTabs.classList.remove('header-search__tabs--open');
    }
});

// Đẩy nội dung bài viết lên khung soạn thảo để sửa
function startEditPost(postId, content) {
    const editInput = document.getElementById('editPostId');
    const textarea = document.getElementById('composerInput');
    const submitBtn = document.getElementById('composerSubmitBtn');
    const cancelBtn = document.getElementById('composerCancelBtn');

    editInput.value = postId;
    textarea.value = content;
    textarea.style.height = 'auto';
    textarea.style.height = textarea.scrollHeight + 'px';
    submitBtn.textContent = 'Cập nhật';
    cancelBtn.style.display = 'inline-block';

    document.querySelectorAll('.post__menu-dropdown').forEach(el => {
        el.style.display = 'none';
    });

    window.scrollTo({ top: 0, behavior: 'smooth' });
    textarea.focus();
}

const composerCancelBtn = document.getElementById('composerCancelBtn');
if (composerCancelBtn) {
    composerCancelBtn.onclick = function () {
        document.getElementById('editPostId').value = '';
        const textarea = document.getElementById('composerInput');
        textarea.value = '';
        textarea.style.height = 'auto';
        document.getElementById('composerSubmitBtn').textContent = 'Đăng';
        this.style.display = 'none';
    };
}

// Thanh tìm kiếm trên header & tab lọc (Bài viết / Người dùng)
const searchInput = document.getElementById('searchInput');
const searchTabs = document.getElementById('searchTabs');
const searchTypeInput = document.getElementById('searchTypeInput');
const headerSearchForm = document.getElementById('headerSearchForm');

if (searchInput && searchTabs) {
    searchInput.addEventListener('focus', function () {
        searchTabs.classList.add('header-search__tabs--open');
    });

    searchTabs.querySelectorAll('.header-search__tab').forEach(tab => {
        tab.addEventListener('click', function () {
            searchTypeInput.value = this.dataset.type;
            searchTabs.querySelectorAll('.header-search__tab').forEach(t => {
                t.classList.remove('header-search__tab--active');
            });
            this.classList.add('header-search__tab--active');
            if (searchInput.value.trim() !== '') {
                headerSearchForm.submit();
            }
        });
    });
}

// Ẩn / hiện khung bình luận
function toggleComments(postId) {
    const box = document.getElementById('comments-' + postId);
    if (box.style.display === 'none') {
        box.style.display = 'block';
        box.querySelector('input[name="comment_content"]').focus();
    } else {
        box.style.display = 'none';
    }
}

// Xử lý Thả tim & Bình luận không tải lại trang
document.addEventListener('submit', function (e) {
    const form = e.target;

    // 1. Thả tim
    if (form.querySelector('input[name="like_post_id"]')) {
        e.preventDefault();
        const formData = new FormData(form);
        formData.append('ajax', '1');

        fetch('index.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                const btn = form.querySelector('.post__like');
                const icon = btn.querySelector('i');
                btn.classList.toggle('post__action--liked', data.liked);
                icon.className = data.liked ? 'bi bi-heart-fill' : 'bi bi-heart';
                btn.querySelector('span').textContent = data.count > 0 ? data.count : '';
            });
    }

    // 2. Bình luận
    if (form.querySelector('input[name="comment_post_id"]')) {
        e.preventDefault();
        const input = form.querySelector('input[name="comment_content"]');
        if (input.value.trim() === '') return;

        const formData = new FormData(form);
        formData.append('ajax', '1');

        fetch('index.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (!data.ok) return;

                const postId = formData.get('comment_post_id');
                const box = document.getElementById('comments-' + postId);
                let list = box.querySelector('.comments__list');
                if (!list) {
                    list = document.createElement('div');
                    list.className = 'comments__list';
                    box.insertBefore(list, form);
                }

                const item = document.createElement('div');
                item.className = 'comment-item';
                item.innerHTML = `
                    <div class="avatar comment-item__avatar">
                        <img src="${data.avatar || '/assets/images/default-avatar.jpg'}" alt="">
                    </div>
                    <div class="comment-item__bubble">
                        <div class="comment-item__head">
                            <a class="comment-item__author" href="profile.php?u=${encodeURIComponent(data.username)}"></a>
                            <span class="comment-item__time"></span>
                        </div>
                        <p class="comment-item__text"></p>
                    </div>
                `;
                item.querySelector('img').alt = data.author;
                item.querySelector('.comment-item__author').textContent = data.author;
                item.querySelector('.comment-item__time').textContent = data.time;
                item.querySelector('.comment-item__text').textContent = data.content;

                list.appendChild(item);
                box.style.display = 'block';

                const cmtCount = document.querySelector('#post-' + postId + ' .post__action:not(.post__like) span');
                if (cmtCount) cmtCount.textContent = data.count;

                input.value = '';
            });
    }
});
