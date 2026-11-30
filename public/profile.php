<?php
// public/profile.php - Điểm vào của trang cá nhân
// 1. Chạy nghiệp vụ (xử lý form POST, chuẩn bị dữ liệu)
require_once __DIR__ . '/../app/handlers/profile_handler.php';

// 2. Hiển thị giao diện
require_once __DIR__ . '/../app/views/profile/profile.php';