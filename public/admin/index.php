<?php
ob_start();
require_once __DIR__ . '/../../app/helpers/admin_guard.php';
require_once __DIR__ . '/../../app/config/database.php';

$page = $_GET['page'] ?? 'dashboard';

require_once __DIR__ . '/../../app/views/admin/index.php';
