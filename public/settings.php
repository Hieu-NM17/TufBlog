<?php
// public/settings.php - Điểm vào của trang Cài đặt
// 1. Chạy nghiệp vụ (xử lý form POST, chuẩn bị dữ liệu)
require_once __DIR__ . '/../app/handlers/settings_profile_handler.php';

// 2. Hiển thị giao diện
require_once __DIR__ . '/../app/views/profile/settings.php';
