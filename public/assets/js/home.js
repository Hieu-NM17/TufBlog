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
