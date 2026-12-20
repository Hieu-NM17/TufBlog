-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 20, 2026 at 09:09 AM
-- Server version: 8.4.3
-- PHP Version: 8.3.36

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `tufblog`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int NOT NULL,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `created_at`) VALUES
(1, 'Công nghệ', 'cong-nghe', 'Tin tức và kiến thức công nghệ', '2026-12-05 03:29:43'),
(2, 'Lập trình', 'lap-trinh', 'Chia sẻ kinh nghiệm lập trình web, phần mềm và công cụ phát triển', '2026-12-05 03:29:43'),
(3, 'Đời sống', 'doi-song', 'Góc nhìn, tâm sự và câu chuyện đời sống hàng ngày', '2026-12-05 03:29:43'),
(4, 'An ninh mạng', 'an-ninh-mang', 'Kiến thức bảo mật, lỗ hổng web và an toàn thông tin', '2026-12-11 09:30:00'),
(5, 'Tin tức & Thời sự', 'tin-tuc-thoi-su', 'Cập nhật thời tiết, chính sách, pháp luật và sự kiện nóng', '2026-12-11 09:30:00'),
(6, 'Học tập & Trường lớp', 'hoc-tap-truong-lop', 'Thông tin đào tạo, hoạt động sinh viên và kinh nghiệm học tập', '2026-12-11 09:30:00'),
(7, 'Thông báo', 'thong-bao', 'Thông báo chính thức và quy định từ quản trị viên hệ thống', '2026-12-11 09:30:00'),
(8, 'Giải trí & Hài hước', 'giai-tri-hai-huoc', 'Chuyện vui, meme và nội dung giải trí thư giãn', '2026-12-11 09:30:00');

-- --------------------------------------------------------

--
-- Table structure for table `comments`
--

CREATE TABLE `comments` (
  `id` int NOT NULL,
  `post_id` int NOT NULL,
  `user_id` int NOT NULL,
  `content` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `comments`
--

INSERT INTO `comments` (`id`, `post_id`, `user_id`, `content`, `created_at`) VALUES
(1, 13, 1, 'Trung và Khoa là 2 con tuất', '2026-12-20 15:18:55'),
(2, 12, 1, 'test', '2026-12-15 21:21:21'),
(3, 15, 2, 'Nâng tầm cuộc chơi', '2026-12-15 21:21:29'),
(4, 15, 2, 'Nâng tầm cuộc chơi 2.0', '2026-12-15 21:21:38'),
(5, 13, 3, 'đã hiểu', '2026-12-15 21:21:44'),
(6, 13, 1, 'test', '2026-12-15 23:22:34');

-- --------------------------------------------------------

--
-- Table structure for table `likes`
--

CREATE TABLE `likes` (
  `user_id` int NOT NULL,
  `post_id` int NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `likes`
--

INSERT INTO `likes` (`user_id`, `post_id`, `created_at`) VALUES
(1, 1, '2026-11-25 14:21:21'),
(1, 2, '2026-11-25 14:21:19'),
(1, 3, '2026-11-25 14:21:18'),
(1, 4, '2026-11-25 14:21:23'),
(1, 5, '2026-11-25 14:21:24'),
(1, 7, '2026-11-25 14:21:26'),
(1, 8, '2026-11-25 14:21:28'),
(1, 9, '2026-11-25 14:21:30'),
(1, 10, '2026-11-25 14:21:33'),
(1, 11, '2026-11-25 14:21:31'),
(1, 12, '2026-11-25 14:21:32'),
(1, 15, '2026-12-15 21:21:07'),
(1, 17, '2026-12-15 21:21:09'),
(1, 18, '2026-12-16 16:04:07'),
(1, 21, '2026-12-15 23:23:14'),
(2, 1, '2026-11-25 14:21:21');

-- --------------------------------------------------------

--
-- Table structure for table `posts`
--

CREATE TABLE `posts` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `category_id` int DEFAULT NULL,
  `content` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('draft','published') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'published',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `posts`
--

INSERT INTO `posts` (`id`, `user_id`, `category_id`, `content`, `image`, `status`, `created_at`, `updated_at`) VALUES
(1, 2, 2, 'Hello mn, mình là Trung, đây là bài viết đầu tiên của mình trong quá trình xây dựng data base cho blog của nhóm', NULL, 'published', '2026-11-12 16:25:31', '2026-11-25 14:01:11'),
(2, 3, 8, 'Mọi người có tin được là loài bò thật sự biết bay kh, hôm qua Khoa vừa gặp xong', NULL, 'published', '2026-11-14 17:25:31', '2026-11-25 14:01:17'),
(3, 4, 8, 'Hiếu nhóm trưởng đây, thật ra tôi là một người rất _ay', NULL, 'published', '2026-11-16 12:25:31', '2026-11-25 14:01:21'),
(4, 2, 5, 'Đài Khí tượng thủy văn Nam Bộ cho biết:\r\n⛅️Trong ngày 23/11: thời tiết phổ biến trời mây thay đổi, ngày chủ đạo là nắng, cường độ nắng mạnh dần về trưa chiều mang lại cảm giác khá oi nóng, miền Đông có nơi xuất hiện nắng nóng nhẹ ở TP Đồng Nai, Tây Ninh và TP HCM.\r\n🌡️Nhiệt độ cao nhất dao động trong khoảng 32-35 độ, có nơi trên 35 độ.\r\n⛈Trong thời điểm chiều tối nay khả năng khu vực Nam Bộ sẽ xuất hiện những cơn mưa rào và dông ở diện vài nơi (diện mưa gần khoảng 1/3 diện tích khu vực), cục bộ có mưa vừa. Các khu vực dọc ven biển phía Đông khả năng đôi lúc có mưa trong sáng nay do các vùng mây trên biển di chuyển về phía đất liền. Mưa dông khả năng còn kèm theo lốc sét, gió giật mạnh. Quý vị cần lưu ý.\r\n📌Ngoài ra, cần lưu ý mực nước trên các sông, kênh rạch TP HCM đang lên theo kỳ triều cường rằm tháng 10 Âm lịch, cần đề phòng gây ngập khu vực trũng thấp, vùng ven sông.', NULL, 'published', '2026-11-17 17:25:31', '2026-11-25 14:01:24'),
(5, 4, 2, 'Mình đang gặp 1 chút rắc rối với ngôn ngữ js, bạn nào rảnh chỉ mình phần này với', NULL, 'published', '2026-11-18 10:25:31', '2026-11-25 14:01:29'),
(6, 2, 5, 'Chiều 20/11, với 475/477 đại biểu tham gia biểu quyết tán thành, Quốc hội chính thức thông qua Luật sửa đổi, bổ sung một số điều của Luật Thuế thu nhập doanh nghiệp, Luật Thuế sử dụng đất phi nông nghiệp, Luật Thuế thu nhập cá nhân.\r\nĐiều hành phiên họp, Phó Chủ tịch Quốc hội Nguyễn Thị Hồng nhấn mạnh, Luật sửa đổi, bổ sung một số điều của Luật Thuế thu nhập doanh nghiệp, Luật Thuế sử dụng đất phi nông nghiệp, Luật Thuế thu nhập cá nhân gồm 04 Điều, có hiệu lực thi hành từ ngày 01/01/2027, trừ một số quy định cụ thể nêu trong báo cáo giải trình, tiếp thu.\r\nVới 475/477 đại biểu có mặt tham gia biểu quyết tán thành, Quốc hội chính thức thông qua Luật sửa đổi, bổ sung một số điều của Luật Thuế thu nhập doanh nghiệp, Luật Thuế sử dụng đất phi nông nghiệp, Luật Thuế thu nhập cá nhân.\r\nTrước khi các đại biểu Quốc hội biểu quyết, Quốc hội đã nghe Bộ trưởng Bộ Tài chính Ngô Văn Tuấn, thừa uỷ quyền của Thủ tướng Chính phủ trình bày Báo cáo về việc tiếp thu, giải trình, chỉnh lý và hoàn thiện dự thảo Luật sửa đổi, bổ sung một số điều của Luật Thuế thu nhập doanh nghiệp, Luật Thuế sử dụng đất phi nông nghiệp, Luật Thuế thu nhập cá nhân.', NULL, 'published', '2026-11-20 16:25:31', '2026-11-25 14:01:36'),
(7, 4, 3, 'Hí ae', NULL, 'published', '2026-11-20 22:25:31', '2026-11-25 14:01:39'),
(8, 2, 5, 'Cục Thuế đã có Công văn số 8743/CT-PC yêu cầu toàn ngành quán triệt nghiêm trách nhiệm của cơ quan thuế, công chức thuế trong thi hành công vụ. Theo đó, Cục Thuế đề nghị Thủ trưởng cơ quan thuế các cấp chỉ đạo công chức thuế trong phạm vi quản lý thực hiện đúng quy định của pháp luật trong việc tiếp nhận, xử lý hồ sơ thuế của người nộp thuế, tránh để xảy ra tình trạng chậm giải quyết cho người dân, doanh nghiệp, tổ chức gây bức xúc cho người nộp thuế, làm ảnh hưởng đến uy tín của cơ quan thuế.\r\nNếu người nộp thuế nộp đầy đủ hồ sơ đúng quy định của pháp luật mà công chức thuế tiếp nhận hồ sơ không xử lý, chậm xử lý thì phải kiên quyết xử lý trách nhiệm theo nguyên tắc lỗi của ai người đấy chịu, lỗi của công chức thuế thì công chức thuế phải chịu trách nhiệm theo nguyên tắc bình đẳng trước pháp luật. nội dung công văn nhấn mạnh.', NULL, 'published', '2026-11-21 15:36:31', '2026-11-25 14:01:44'),
(9, 3, 8, 'Loài bò thật sự biết bay đấy', NULL, 'published', '2026-11-22 16:55:31', '2026-11-25 14:01:47'),
(10, 1, 7, 'Thông báo từ quản trị viên: vui lòng giữ bình luận lịch sự và tôn trọng nhau', NULL, 'published', '2026-11-24 16:55:31', '2026-11-25 14:01:53'),
(11, 1, 6, 'Test chứng năng đăng bài từ admin\r\n\r\nTest xuống dòng, dãn ô\r\n\r\nTest icon  ⛅️⛅️⛅️⛅️⛅️⛅️⛅️\r\n\r\nTest nội dung bài đăng:  THƯ CẢM ƠN CỦA HIỆU TRƯỞNG TRƯỜNG ĐẠI HỌC MỎ - ĐỊA CHẤT NHÂN DỊP KỶ NIỆM 60 NĂM THÀNH LẬP TRƯỜNG VÀ ĐÓN NHẬN HUÂN CHƯƠNG LAO ĐỘNG HẠNG BA', NULL, 'published', '2026-11-23 18:22:47', NULL),
(12, 1, 3, 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaâ', NULL, 'published', '2026-11-25 13:21:19', NULL),
(13, 1, 2, 'PHP và MySQL là bộ đôi phổ biến giúp bạn nhanh chóng xây dựng các ứng dụng web từ cơ bản đến nâng cao...', NULL, 'published', '2026-12-06 15:14:47', '2026-12-10 22:01:00'),
(14, 1, 4, 'SQL Injection xảy ra khi dữ liệu đầu vào từ người dùng không được kiểm soát chặt chẽ trước khi đưa vào câu truy vấn...', NULL, 'published', '2026-12-06 15:14:47', '2026-12-10 22:01:00'),
(15, 2, 2, 'Flexbox phù hợp cho bố cục một chiều (hàng hoặc cột), trong khi CSS Grid mạnh mẽ hơn với bố cục hai chiều...', NULL, 'published', '2026-12-06 15:14:47', '2026-12-10 22:01:00'),
(16, 1, 1, 'Sử dụng thành thạo phím tắt trong VS Code giúp lập trình viên giảm thao tác chuột và tập trung hơn vào logic...', NULL, 'draft', '2026-12-06 15:14:47', '2026-12-10 22:01:00'),
(17, 2, 2, 'Thay vì truy cập qua localhost/ten-du-an, bạn có thể cấu hình file httpd-vhosts.conf và file hosts của hệ điều hành...', NULL, 'published', '2026-12-06 15:14:47', '2026-12-11 17:02:58'),
(18, 1, NULL, 'Test ảnh', 'upload/1797413971_shreak.jpg', 'published', '2026-12-15 22:59:23', '2026-12-16 16:39:31'),
(19, 7, NULL, 'Trung và Khoa là 2 con tuất', 'upload/1797756025_chapter-2-7–8.jpeg', 'published', '2026-12-20 15:40:25', NULL),
(20, 2, NULL, 'test', 'upload/1797755411_Screenshot 2025-09-03 114720.png', 'published', '2026-12-20 15:30:11', NULL),
(21, 1, NULL, 'test', 'upload/1797350387_1797171414801_267427519603914276_7047686876417600604_a05d514bce8a427a816e062b8544b064.jpg', 'published', '2026-12-15 22:59:47', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `display_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `avatar` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bio` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `birth_date` date DEFAULT NULL,
  `hometown` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gender` enum('male','female','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `role` enum('user','admin') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `is_verified` tinyint(1) NOT NULL DEFAULT '0',
  `verify_token` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `display_name`, `email`, `avatar`, `bio`, `birth_date`, `hometown`, `gender`, `role`, `created_at`, `updated_at`, `is_verified`, `verify_token`) VALUES
(1, 'admin', 'ad', 'Admin', 'admin@tufblog.com', '/upload/avatar_1_1797754698.png', NULL, NULL, NULL, NULL, 'admin', '2026-11-18 20:24:29', '2026-12-20 15:18:18', 1, NULL),
(2, 'Trung', '123', 'XEKNX', 'trung@gmail.com', NULL, NULL, NULL, NULL, NULL, 'user', '2026-11-21 16:34:18', '2026-12-15 20:10:07', 1, NULL),
(3, 'Khoa', '123', 'khoadeptrai', 'khoa@gmail.com', NULL, NULL, NULL, NULL, NULL, 'user', '2026-11-21 17:10:36', '2026-12-15 20:10:07', 1, NULL),
(4, 'Hieu', '123', 'hieudubai', 'hieu@gmail.com', NULL, NULL, NULL, NULL, NULL, 'user', '2026-11-21 17:23:50', '2026-12-15 20:10:07', 1, NULL),
(5, 'user_2rczv_571', '123456', 'Tester 571', 'test_hn19l571@gmail.com', NULL, NULL, NULL, NULL, NULL, 'user', '2026-11-21 17:10:36', '2026-12-15 20:10:07', 1, NULL),
(6, 'user_kmlsb_629', '123456', 'Tester 629', 'test_3aqer629@gmail.com', NULL, NULL, NULL, NULL, NULL, 'user', '2026-11-21 17:23:50', '2026-12-15 20:10:07', 1, NULL),
(7, 'user_bbcx6_392', 'Pass@392h0u', 'Tester 392', 'test_b6bra392@gmail.com', NULL, NULL, NULL, NULL, NULL, 'user', '2026-12-16 17:06:45', '2026-12-16 17:07:26', 1, NULL),
(8, 'user_cvwsl_818', 'Pass@8183u7', 'Tester 818', 'test_dc855818@gmail.com', NULL, NULL, NULL, NULL, NULL, 'user', '2026-12-20 15:26:39', '2026-12-20 15:27:14', 1, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `comments`
--
ALTER TABLE `comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_comments_post` (`post_id`),
  ADD KEY `fk_comments_user` (`user_id`);

--
-- Indexes for table `likes`
--
ALTER TABLE `likes`
  ADD PRIMARY KEY (`user_id`,`post_id`),
  ADD KEY `idx_likes_post` (`post_id`);

--
-- Indexes for table `posts`
--
ALTER TABLE `posts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_posts_created_at` (`created_at`),
  ADD KEY `fk_posts_user` (`user_id`),
  ADD KEY `fk_posts_category` (`category_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `comments`
--
ALTER TABLE `comments`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `posts`
--
ALTER TABLE `posts`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `comments`
--
ALTER TABLE `comments`
  ADD CONSTRAINT `fk_comments_post` FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_comments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `likes`
--
ALTER TABLE `likes`
  ADD CONSTRAINT `fk_likes_post` FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_likes_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `posts`
--
ALTER TABLE `posts`
  ADD CONSTRAINT `fk_posts_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_posts_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
