-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 10, 2026 at 03:05 PM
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
(2, 'Lập trình', 'lap-trinh', 'Chia sẻ kinh nghiệm lập trình web', '2026-12-05 03:29:43'),
(3, 'Đời sống', 'doi-song', 'Góc nhìn và câu chuyện đời sống', '2026-12-05 03:29:43');

-- --------------------------------------------------------

--
-- Table structure for table `posts`
--

CREATE TABLE `posts` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `category_id` int DEFAULT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `summary` text COLLATE utf8mb4_unicode_ci,
  `content` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `thumbnail` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('draft','published') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'published',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `posts`
--

INSERT INTO `posts` (`id`, `user_id`, `category_id`, `title`, `slug`, `summary`, `content`, `thumbnail`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'Hướng dẫn học PHP và MySQL cơ bản cho người mới', 'huong-dan-hoc-php-va-mysql-co-ban', 'Tổng hợp lộ trình và kiến thức nền tảng để xây dựng website động với PHP thuần và cơ sở dữ liệu MySQL.', 'PHP và MySQL là bộ đôi phổ biến giúp bạn nhanh chóng xây dựng các ứng dụng web từ cơ bản đến nâng cao...', NULL, 'published', '2026-12-06 15:14:47', '2026-12-10 22:01:00'),
(2, 1, 2, 'Tìm hiểu về tấn công SQL Injection và cách phòng chống', 'tim-hieu-ve-tan-cong-sql-injection-va-cach-phong-chong', 'Phân tích cơ chế hoạt động của lỗ hổng SQL Injection và hướng dẫn sử dụng Prepared Statements để bảo vệ ứng dụng.', 'SQL Injection xảy ra khi dữ liệu đầu vào từ người dùng không được kiểm soát chặt chẽ trước khi đưa vào câu truy vấn...', NULL, 'published', '2026-12-06 15:14:47', '2026-12-10 22:01:00'),
(3, 2, 1, 'Cách thiết kế giao diện Responsive với CSS Grid và Flexbox', 'cach-thiet-ke-giao-dien-responsive-voi-css-grid-va-flexbox', 'So sánh khi nào nên dùng Flexbox, khi nào nên dùng Grid để tối ưu bố cục trang web trên mọi kích thước màn hình.', 'Flexbox phù hợp cho bố cục một chiều (hàng hoặc cột), trong khi CSS Grid mạnh mẽ hơn với bố cục hai chiều...', NULL, 'published', '2026-12-06 15:14:47', '2026-12-10 22:01:00'),
(4, 1, 3, 'Tổng hợp các phím tắt hữu ích trong Visual Studio Code', 'tong-hop-cac-phim-tat-huu-ich-trong-visual-studio-code', 'Tăng tốc độ viết code hàng ngày với danh sách phím tắt điều hướng, chỉnh sửa đa con trỏ và tìm kiếm nhanh.', 'Sử dụng thành thạo phím tắt trong VS Code giúp lập trình viên giảm thao tác chuột và tập trung hơn vào logic...', NULL, 'draft', '2026-12-06 15:14:47', '2026-12-10 22:01:00'),
(5, 2, 2, 'Cấu hình Virtual Host trên XAMPP để chạy nhiều dự án', 'cau-hinh-virtual-host-tren-xampp-de-chay-nhieu-du-an', 'Hướng dẫn tạo tên miền ảo dạng tufblog.test trên máy tính cá nhân giúp quản lý source code gọn gàng hơn.', 'Thay vì truy cập qua localhost/ten-du-an, bạn có thể cấu hình file httpd-vhosts.conf và file hosts của hệ điều hành...', NULL, 'published', '2026-12-06 15:14:47', '2026-12-10 22:01:00');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `display_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `avatar` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `role` enum('user','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `display_name`, `email`, `avatar`, `role`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'ad', 'Administrator', 'admin@tufblog.com', NULL, 'admin', '2026-11-18 20:24:29', '2026-12-05 10:30:08'),
(2, 'Trung', '123456', 'XEKNX', 'trung@gmail.com', NULL, 'user', '2026-11-21 16:34:18', NULL),
(3, 'user_2rczv_571', '123456', 'Tester 571', 'test_hn19l571@gmail.com', NULL, 'user', '2026-11-21 17:10:36', NULL),
(4, 'user_kmlsb_629', '123456', 'Tester 629', 'test_3aqer629@gmail.com', NULL, 'user', '2026-11-21 17:23:50', NULL);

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
-- Indexes for table `posts`
--
ALTER TABLE `posts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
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
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `posts`
--
ALTER TABLE `posts`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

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
