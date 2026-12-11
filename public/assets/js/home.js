// 1. Ẩn / hiện khung bình luận khi bấm vào nút bình luận
function toggleComments(postId) {
    const commentBox = document.getElementById('comments-' + postId);

    if (commentBox.style.display === 'none') {
        commentBox.style.display = 'block';
        const input = commentBox.querySelector('input[name="comment_content"]');
        input.focus();
    } else {
        commentBox.style.display = 'none';
    }
}

// 2. Xử lý khi người dùng bấm Thả tim hoặc Gửi bình luận
document.addEventListener('submit', async function (event) {
    const form = event.target;

    // --- TRƯỜNG HỢP A: Bấm nút Thả tim ---
    const likeInput = form.querySelector('input[name="like_post_id"]');
    if (likeInput !== null) {
        event.preventDefault(); // Chặn tải lại trang

        const formData = new FormData(form);
        formData.append('ajax', '1');

        const response = await fetch('index.php', {
            method: 'POST',
            body: formData
        });
        const data = await response.json();

        // Đổi màu trái tim và cập nhật số lượt thích
        const likeButton = form.querySelector('.post__like');
        const countText = likeButton.querySelector('span');

        if (data.liked === true) {
            likeButton.classList.add('post__action--liked');
        } else {
            likeButton.classList.remove('post__action--liked');
        }

        if (data.count > 0) {
            countText.textContent = data.count;
        } else {
            countText.textContent = '';
        }
    }

    // --- TRƯỜNG HỢP B: Gửi bình luận mới ---
    if (form.classList.contains('comment-form')) {
        event.preventDefault(); // Chặn tải lại trang

        const input = form.querySelector('input[name="comment_content"]');
        const text = input.value.trim();
        if (text === '') {
            return;
        }

        const formData = new FormData(form);
        formData.append('ajax', '1');

        const response = await fetch('index.php', {
            method: 'POST',
            body: formData
        });
        const data = await response.json();

        if (data.ok === true) {
            const postId = formData.get('comment_post_id');
            const commentBox = document.getElementById('comments-' + postId);

            // Nếu bài viết chưa có danh sách bình luận thì tạo mới
            let commentList = commentBox.querySelector('.comments__list');
            if (commentList === null) {
                commentList = document.createElement('div');
                commentList.className = 'comments__list';
                commentBox.insertBefore(commentList, form);
            }

            // Tạo từng thành phần của một dòng bình luận mới
            const item = document.createElement('div');
            item.className = 'comment-item';

            const avatar = document.createElement('div');
            avatar.className = 'avatar comment-item__avatar';
            avatar.textContent = data.avatar;

            const bubble = document.createElement('div');
            bubble.className = 'comment-item__bubble';

            const head = document.createElement('div');
            head.className = 'comment-item__head';

            const authorLink = document.createElement('a');
            authorLink.className = 'comment-item__author';
            authorLink.href = 'profile.php?u=' + encodeURIComponent(data.username);
            authorLink.textContent = data.author;

            const timeSpan = document.createElement('span');
            timeSpan.className = 'comment-item__time';
            timeSpan.textContent = data.time;

            const contentDiv = document.createElement('div');
            contentDiv.className = 'comment-item__text';
            contentDiv.textContent = data.content;

            // Lắp ghép các thẻ lại với nhau và đưa vào danh sách
            head.appendChild(authorLink);
            head.appendChild(timeSpan);
            bubble.appendChild(head);
            bubble.appendChild(contentDiv);
            item.appendChild(avatar);
            item.appendChild(bubble);
            commentList.appendChild(item);

            // Xóa chữ trong ô nhập và cập nhật số lượng bình luận
            input.value = '';
            const cmtCount = document.querySelector('#post-' + postId + ' .post__action:not(.post__like) span');
            if (cmtCount !== null) {
                cmtCount.textContent = data.count;
            }
        }
    }
});